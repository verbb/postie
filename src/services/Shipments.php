<?php
namespace verbb\postie\services;

use verbb\postie\Postie;
use verbb\postie\events\ShipmentEvent;
use verbb\postie\models\Rate;
use verbb\postie\models\Shipment;
use verbb\postie\records\Shipment as ShipmentRecord;

use Craft;
use craft\base\Component;
use craft\base\MemoizableArray;
use craft\db\Query;
use craft\helpers\Db;
use craft\helpers\Json;

use craft\commerce\Plugin as Commerce;
use craft\commerce\elements\Order;
use craft\commerce\models\LineItem;

use verbb\shippy\models\Label;
use verbb\shippy\models\LabelResponse;

class Shipments extends Component
{
    // Constants
    // =========================================================================

    public const EVENT_BEFORE_SAVE_SHIPMENT = 'beforeSaveShipment';
    public const EVENT_AFTER_SAVE_SHIPMENT = 'afterSaveShipment';
    public const EVENT_BEFORE_DELETE_SHIPMENT = 'beforeDeleteShipment';
    public const EVENT_AFTER_DELETE_SHIPMENT = 'afterDeleteShipment';


    // Properties
    // =========================================================================

    private ?MemoizableArray $_shipments = null;


    // Public Methods
    // =========================================================================

    public function getShipmentById(int $id): ?Shipment
    {
        return $this->_shipments()->firstWhere('id', $id);
    }

    public function getShipmentByUid(string $uid): ?Shipment
    {
        return $this->_shipments()->firstWhere('uid', $uid, true);
    }

    public function getShipmentsByOrderId(int $orderId): array
    {
        return $this->_shipments()->where('orderId', $orderId)->all();
    }

    public function saveShipment(Shipment $shipment, bool $runValidation = true): bool
    {
        $isNewShipment = !$shipment->id;

        if ($this->hasEventHandlers(self::EVENT_BEFORE_SAVE_SHIPMENT)) {
            $this->trigger(self::EVENT_BEFORE_SAVE_SHIPMENT, new ShipmentEvent([
                'shipment' => $shipment,
                'isNew' => $isNewShipment,
            ]));
        }

        if ($runValidation && !$shipment->validate()) {
            Craft::info('Shipment not saved due to validation error.', __METHOD__);

            return false;
        }

        $shipmentRecord = $this->_getShipmentRecord($shipment->id);
        $shipmentRecord->orderId = $shipment->orderId;
        $shipmentRecord->providerHandle = $shipment->providerHandle;
        $shipmentRecord->trackingNumber = $shipment->trackingNumber;
        $shipmentRecord->lineItems = $this->_normalizeLineItemQuantities($shipment->lineItems);
        $shipmentRecord->labels = $shipment->labels;
        $shipmentRecord->response = $shipment->response;
        $shipmentRecord->errors = $shipment->errors;

        // Save the record
        $shipmentRecord->save(false);

        // Now that we have an ID, save it on the model
        if ($isNewShipment) {
            $shipment->id = $shipmentRecord->id;
        }

        $this->_shipments = null;

        if ($this->hasEventHandlers(self::EVENT_AFTER_SAVE_SHIPMENT)) {
            $this->trigger(self::EVENT_AFTER_SAVE_SHIPMENT, new ShipmentEvent([
                'shipment' => $shipment,
                'isNew' => $isNewShipment,
            ]));
        }

        return true;
    }

    public function deleteShipmentById(int $shipmentId): bool
    {
        $shipment = $this->getShipmentById($shipmentId);

        if (!$shipment) {
            return false;
        }

        return $this->deleteShipment($shipment);
    }

    public function deleteShipment(Shipment $shipment): bool
    {
        if ($this->hasEventHandlers(self::EVENT_BEFORE_DELETE_SHIPMENT)) {
            $this->trigger(self::EVENT_BEFORE_DELETE_SHIPMENT, new ShipmentEvent([
                'shipment' => $shipment,
            ]));
        }

        Db::delete(ShipmentRecord::tableName(), [
            'id' => $shipment->id,
        ]);

        if ($this->hasEventHandlers(self::EVENT_AFTER_DELETE_SHIPMENT)) {
            $this->trigger(self::EVENT_AFTER_DELETE_SHIPMENT, new ShipmentEvent([
                'shipment' => $shipment,
            ]));
        }

        return true;
    }

    public function lodgeShipment(Shipment $shipment, Order $order, Rate $rate): bool
    {
        $lockName = 'postie:shipment:order:' . $order->id;
        $mutex = Craft::$app->getMutex();

        if (!$mutex->acquire($lockName, 5)) {
            $shipment->addError('orderId', 'Another shipment is currently being created for this order.');

            return false;
        }

        try {
            return $this->_lodgeShipment($shipment, $order, $rate);
        } finally {
            $mutex->release($lockName);
        }
    }

    public function getLineItems(Order $order): array
    {
        $lineItems = [];

        foreach ($order->getLineItems() as $lineItem) {
            if ($qty = $this->getShippableQty($lineItem)) {
                $lineItems[] = [
                    'id' => $lineItem->id,
                    'title' => $lineItem->description ?? $lineItem->getDescription(),
                    'qty' => $qty,
                    'maxQty' => $qty,
                ];
            }
        }

        return $lineItems;
    }

    public function getUnshippedLineItems(Order $order): array
    {
        $lineItems = [];

        foreach (Commerce::getInstance()->getLineItems()->getAllLineItemsByOrderId($order->id) as $lineItem) {
            if ($this->getShippableQty($lineItem) > 0) {
                $lineItems[] = $lineItem;
            }
        }

        return $lineItems;
    }

    public function getShippableQty(LineItem $lineItem): int
    {
        $order = $lineItem->getOrder();

        $shipments = $this->getShipmentsByOrderId($order->id);

        $quantity = $lineItem->qty;

        foreach ($shipments as $shipment) {
            foreach ($shipment->lineItems as $lineItemId => $lineItemQty) {
                if ((string)$lineItemId === (string)$lineItem->id) {
                    $quantity -= $lineItemQty;
                }
            }
        }

        return max(0, $quantity);
    }


    // Private Methods
    // =========================================================================

    private function _lodgeShipment(Shipment $shipment, Order $order, Rate $rate): bool
    {
        if (!$this->_validateQuantities($shipment, $order)) {
            return false;
        }

        $provider = $rate->getProvider();

        if (!$provider) {
            $shipment->addError('providerHandle', 'Unable to find the shipping provider for this rate.');

            return false;
        }

        $labelResponse = $provider->getLabels($order, $rate->service, $shipment->lineItems);

        if (!$labelResponse) {
            $shipment->addError('labels', 'Unable to create shipping labels.');

            return false;
        }

        if ($labelResponse->errors) {
            $this->_saveLabelsBeforeError($shipment, $labelResponse);

            return false;
        }

        if (!$labelResponse->labels) {
            $shipment->addError('labels', 'The shipping provider did not return any labels.');

            return false;
        }

        if (!$this->_saveLabels($shipment, $labelResponse)) {
            return false;
        }

        // Move the order to either "Shipped" or "Partially Shipped"
        if (!$this->getUnshippedLineItems($order)) {
            $orderStatus = Postie::$plugin->getSettings()->getShippedOrderStatus();
        } else {
            $orderStatus = Postie::$plugin->getSettings()->getPartiallyShippedOrderStatus();
        }

        if ($orderStatus) {
            $order->orderStatusId = $orderStatus->id;

            Craft::$app->getElements()->saveElement($order);
        }

        return true;
    }

    /**
     * Checks the quantities against what's left to ship, counting any shipment created since this request started.
     */
    private function _validateQuantities(Shipment $shipment, Order $order): bool
    {
        $this->_shipments = null;

        $shippable = [];

        foreach (Commerce::getInstance()->getLineItems()->getAllLineItemsByOrderId($order->id) as $lineItem) {
            $shippable[$lineItem->id] = $this->getShippableQty($lineItem);
        }

        foreach ($this->_normalizeLineItemQuantities($shipment->lineItems) as $lineItemId => $quantity) {
            if ($quantity > ($shippable[$lineItemId] ?? 0)) {
                $shipment->addError('lineItems', 'A selected quantity is greater than the remaining shippable quantity.');

                return false;
            }
        }

        return true;
    }

    /**
     * Saves each label as its own shipment, as a carrier can return one for every package, with its own tracking number.
     * Only the first has the line items, because every shipment's quantities count towards what's been shipped.
     */
    private function _saveLabels(Shipment $shipment, LabelResponse $labelResponse): bool
    {
        $shipment->response = $labelResponse->response;

        foreach (array_values($labelResponse->labels) as $index => $label) {
            $labelShipment = $index === 0 ? $shipment : $this->_createLabelShipment($shipment, $labelResponse);

            $this->_populateLabel($labelShipment, $label);

            if (!$this->saveShipment($labelShipment)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Keeps the labels a carrier created, and may charge for, before an error stopped the rest. Nothing says which items
     * are in them, so they're saved without any, and the items can still be shipped.
     */
    private function _saveLabelsBeforeError(Shipment $shipment, LabelResponse $labelResponse): void
    {
        foreach ($labelResponse->labels as $label) {
            $labelShipment = $this->_createLabelShipment($shipment, $labelResponse);
            $labelShipment->errors = $labelResponse->errors;

            $this->_populateLabel($labelShipment, $label);
            $this->saveShipment($labelShipment);
        }

        $shipment->addErrors($labelResponse->errors);

        if ($labelResponse->labels) {
            $shipment->addError('labels', 'The labels created before this error have been saved to the order. Check them before you try again.');
        }
    }

    private function _createLabelShipment(Shipment $shipment, LabelResponse $labelResponse): Shipment
    {
        return new Shipment([
            'orderId' => $shipment->orderId,
            'providerHandle' => $shipment->providerHandle,
            'response' => $labelResponse->response,
        ]);
    }

    private function _populateLabel(Shipment $shipment, Label $label): void
    {
        $shipment->trackingNumber = $label->trackingNumber;

        $shipment->labels = [
            'id' => $label->labelId,
            'data' => $label->labelData,
            'mime' => $label->labelMime,
        ];
    }

    private function _shipments(): MemoizableArray
    {
        if (!isset($this->_shipments)) {
            $shipments = [];

            foreach ($this->_createShipmentsQuery()->all() as $result) {
                $result['lineItems'] = $this->_normalizeLineItemQuantities($result['lineItems'] ?? []);

                $shipments[] = new Shipment($result);
            }

            $this->_shipments = new MemoizableArray($shipments);
        }

        return $this->_shipments;
    }

    /**
     * The quantity shipped of each line item, keyed by its ID. Shipments used to be saved with whole line items instead.
     */
    private function _normalizeLineItemQuantities(mixed $lineItems): array
    {
        if (is_string($lineItems)) {
            $lineItems = Json::decodeIfJson($lineItems);
        }

        if (!is_array($lineItems)) {
            return [];
        }

        $quantities = [];

        foreach ($lineItems as $lineItemId => $quantity) {
            if ($quantity instanceof LineItem) {
                $lineItemId = $quantity->id;
                $quantity = $quantity->qty;
            } elseif (is_array($quantity)) {
                $lineItemId = $quantity['id'] ?? null;
                $quantity = $quantity['qty'] ?? null;
            }

            if ((int)$lineItemId > 0 && (int)$quantity > 0) {
                $quantities[(int)$lineItemId] = ($quantities[(int)$lineItemId] ?? 0) + (int)$quantity;
            }
        }

        return $quantities;
    }

    private function _createShipmentsQuery(): Query
    {
        return (new Query())
            ->select([
                'id',
                'orderId',
                'providerHandle',
                'trackingNumber',
                'lineItems',
                'labels',
                'response',
                'errors',
                'dateCreated',
                'dateUpdated',
                'uid',
            ])
            ->from([ShipmentRecord::tableName()]);
    }

    private function _getShipmentRecord(int|string|null $id): ShipmentRecord
    {
        /** @var ShipmentRecord $shipment */
        if ($id && $shipment = ShipmentRecord::find()->where(['id' => $id])->one()) {
            return $shipment;
        }

        return new ShipmentRecord();
    }
}
