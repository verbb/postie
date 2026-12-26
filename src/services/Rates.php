<?php
namespace verbb\postie\services;

use verbb\postie\Postie;
use verbb\postie\events\RateEvent;
use verbb\postie\models\Rate;
use verbb\postie\models\ShippingMethod;
use verbb\postie\records\Rate as RateRecord;

use Craft;
use craft\base\Component;
use craft\db\Query;
use craft\events\ModelEvent;
use craft\helpers\Db;
use craft\helpers\Json;

use yii\base\Event;

use Throwable;
use WeakMap;

use craft\commerce\Plugin as Commerce;
use craft\commerce\db\Table as CommerceTable;
use craft\commerce\elements\Order;

class Rates extends Component
{
    // Constants
    // =========================================================================

    public const EVENT_BEFORE_SAVE_RATE = 'beforeSaveRate';
    public const EVENT_AFTER_SAVE_RATE = 'afterSaveRate';
    public const EVENT_BEFORE_DELETE_RATE = 'beforeDeleteRate';
    public const EVENT_AFTER_DELETE_RATE = 'afterDeleteRate';


    // Properties
    // =========================================================================

    private ?WeakMap $_savedShippingMethodHandles = null;


    // Public Methods
    // =========================================================================

    public function handleCompletedOrder(Event $event): void
    {
        /** @var Order $order */
        $order = $event->sender;

        Postie::$plugin->getService()->deleteChosenRates($order);

        // Did we have a cached shipping rate for Postie, set during the checkout?
        $cacheKey = 'postie-shipping-method:' . $order->uid;
        $shippingMethodData = Craft::$app->getCache()->get($cacheKey);

        if (!$shippingMethodData) {
            return;
        }

        try {
            if ($shippingMethodData instanceof ShippingMethod) {
                $shippingMethodData = Postie::$plugin->getService()->createShippingMethodData($shippingMethodData);
            }

            if (!is_array($shippingMethodData)) {
                return;
            }

            $providerHandle = $shippingMethodData['providerHandle'] ?? null;
            $serviceCode = $shippingMethodData['serviceCode'] ?? null;

            if (!is_string($providerHandle) || !is_string($serviceCode) || $serviceCode !== $order->shippingMethodHandle || !isset($shippingMethodData['rate']) || !is_numeric($shippingMethodData['rate'])) {
                return;
            }

            // A pickup point chosen during checkout waits in a rate with no service, which this rate takes over
            $rate = $this->getPendingRateForOrder($order->id, $providerHandle) ?? new Rate();
            $rate->orderId = $order->id;
            $rate->providerHandle = $providerHandle;
            $rate->rate = (float)($shippingMethodData['rate'] ?? 0);
            $rate->service = $serviceCode;
            $rate->response = is_array($shippingMethodData['rateOptions'] ?? null) ? $shippingMethodData['rateOptions'] : [];
            $this->_clearPickupPointForService($rate, $order);

            if (!$this->saveRate($rate)) {
                Postie::error('Unable to save rate for order {id}: “{errors}”.', [
                    'id' => $order->id,
                    'errors' => Json::encode($rate->getErrors()),
                ]);
            } else {
                Craft::$app->getCache()->delete($cacheKey);

                // Points chosen for other providers' shipping methods no longer apply
                $this->deletePendingRatesForOrder($order->id);
            }
        } catch (Throwable $e) {
            Postie::error('Unable to store Postie shipping rate for order {id}: “{message}” {file}:{line}', [
                'id' => $order->id,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
        }
    }

    /**
     * Notes the shipping method a completed order had before this save, so `handleOrderSave()` can tell whether an admin
     * changed it. An order being completed now isn't complete in the database yet, and gets its rate from
     * `handleCompletedOrder()` instead.
     */
    public function handleBeforeOrderSave(ModelEvent $event): void
    {
        /** @var Order $order */
        $order = $event->sender;

        if (!$order->isCompleted || !$order->id) {
            return;
        }

        $savedOrder = (new Query())
            ->select(['isCompleted', 'shippingMethodHandle'])
            ->from(CommerceTable::ORDERS)
            ->where(['id' => $order->id])
            ->one();

        if ($savedOrder && $savedOrder['isCompleted']) {
            $this->_savedShippingMethodHandles ??= new WeakMap();
            $this->_savedShippingMethodHandles[$order] = (string)$savedOrder['shippingMethodHandle'];
        }
    }

    public function handleOrderSave(ModelEvent $event): void
    {
        /** @var Order $order */
        $order = $event->sender;

        if (isset($this->_savedShippingMethodHandles[$order])) {
            $savedHandle = $this->_savedShippingMethodHandles[$order];
            unset($this->_savedShippingMethodHandles[$order]);

            if ($savedHandle !== (string)$order->shippingMethodHandle) {
                $this->_updateRateForChangedShippingMethod($order);
            }
        }

        if (!$order->shippingMethodHandle) {
            return;
        }

        // The only real way to get the shipping method on an order now. `getShippingMethod()` doesn't include Postie's
        // and is also deprecated. We don't want to get ShippingMethodOptions either.
        $shippingMethod = Commerce::getInstance()->getShippingMethods()->getMatchingShippingMethods($order)[$order->shippingMethodHandle] ?? null;

        if (!$shippingMethod || !($shippingMethod instanceof ShippingMethod)) {
            return;
        }

        // Store the shipping method to cache, so we can pick it up when the order is completed
        $cacheKey = 'postie-shipping-method:' . $order->uid;
        Craft::$app->getCache()->set($cacheKey, Postie::$plugin->getService()->createShippingMethodData($shippingMethod));

        if (!$order->isCompleted) {
            Postie::$plugin->getService()->saveChosenRates($order);
        }
    }

    public function getRateById(int $id): ?Rate
    {
        $result = $this->_createRatesQuery()
            ->where(['id' => $id])
            ->one();

        return $result ? new Rate($result) : null;
    }

    public function getRatesByOrderId(int $orderId): array
    {
        $rates = [];

        $results = $this->_createRatesQuery()
            ->where(['orderId' => $orderId])
            ->orderBy(['id' => SORT_ASC])
            ->all();

        foreach ($results as $result) {
            $rates[] = new Rate($result);
        }

        return $rates;
    }

    /**
     * The rate holding a pickup point chosen for an incomplete order, which has no service until the order is complete.
     */
    public function getPendingRateForOrder(int $orderId, string $providerHandle): ?Rate
    {
        foreach ($this->getRatesByOrderId($orderId) as $rate) {
            if ($rate->providerHandle === $providerHandle && !$rate->service) {
                return $rate;
            }
        }

        return null;
    }

    public function deletePendingRatesForOrder(int $orderId): void
    {
        foreach ($this->getRatesByOrderId($orderId) as $rate) {
            if (!$rate->service) {
                $this->deleteRate($rate);
            }
        }
    }

    public function saveRate(Rate $rate, bool $runValidation = true): bool
    {
        $isNewRate = !$rate->id;

        if ($this->hasEventHandlers(self::EVENT_BEFORE_SAVE_RATE)) {
            $this->trigger(self::EVENT_BEFORE_SAVE_RATE, new RateEvent([
                'rate' => $rate,
                'isNew' => $isNewRate,
            ]));
        }

        if ($runValidation && !$rate->validate()) {
            Craft::info('Rate not saved due to validation error.', __METHOD__);

            return false;
        }

        $rateRecord = $this->_getRateRecord($rate->id);
        $rateRecord->orderId = $rate->orderId;
        $rateRecord->providerHandle = $rate->providerHandle;
        $rateRecord->rate = $rate->rate;
        $rateRecord->service = $rate->service;
        $rateRecord->response = $rate->response;
        $rateRecord->errors = $rate->errors;
        $rateRecord->pickupPoint = $rate->pickupPoint;

        // Save the record
        $rateRecord->save(false);

        // Now that we have an ID, save it on the model
        if ($isNewRate) {
            $rate->id = $rateRecord->id;
        }

        if ($this->hasEventHandlers(self::EVENT_AFTER_SAVE_RATE)) {
            $this->trigger(self::EVENT_AFTER_SAVE_RATE, new RateEvent([
                'rate' => $rate,
                'isNew' => $isNewRate,
            ]));
        }

        return true;
    }

    public function deleteRateById(int $rateId): bool
    {
        $rate = $this->getRateById($rateId);

        if (!$rate) {
            return false;
        }

        return $this->deleteRate($rate);
    }

    public function deleteRate(Rate $rate): bool
    {
        if ($this->hasEventHandlers(self::EVENT_BEFORE_DELETE_RATE)) {
            $this->trigger(self::EVENT_BEFORE_DELETE_RATE, new RateEvent([
                'rate' => $rate,
            ]));
        }

        Db::delete(RateRecord::tableName(), [
            'id' => $rate->id,
        ]);

        if ($this->hasEventHandlers(self::EVENT_AFTER_DELETE_RATE)) {
            $this->trigger(self::EVENT_AFTER_DELETE_RATE, new RateEvent([
                'rate' => $rate,
            ]));
        }

        return true;
    }


    // Private Methods
    // =========================================================================

    /**
     * Makes a completed order's stored rate follow a shipping method an admin changed, so the Shipments tab and labels
     * use the new service. When the new method has no Postie rate, such as Commerce's local pickup, the old rate is
     * removed so no shipment is made with it.
     */
    private function _updateRateForChangedShippingMethod(Order $order): void
    {
        try {
            // Shipments already made keep the rate they were made with, which the Shipments tab needs to list them
            if (Postie::$plugin->getShipments()->getShipmentsByOrderId($order->id)) {
                return;
            }

            $rates = array_values(array_filter($this->getRatesByOrderId($order->id), fn(Rate $rate) => (bool)$rate->service));
            $shippingMethod = $this->_getPostieShippingMethodForOrder($order);

            if (!$shippingMethod) {
                foreach ($rates as $rate) {
                    $this->deleteRate($rate);
                }

                if ($rates) {
                    Postie::info('Removed the stored rate for order {id}, because Postie couldn’t get a rate for its shipping method `{handle}`.', [
                        'id' => $order->id,
                        'handle' => (string)$order->shippingMethodHandle,
                    ]);
                }

                return;
            }

            $shippingMethodData = Postie::$plugin->getService()->createShippingMethodData($shippingMethod);

            // An order completed with a Commerce shipping method can still have a pickup point waiting in a rate with no service
            $pendingRate = $this->getPendingRateForOrder($order->id, $shippingMethodData['providerHandle']);

            // Orders keep one rate, so update the latest in place and remove any others
            $rate = array_pop($rates) ?? $pendingRate ?? new Rate();

            foreach ($rates as $otherRate) {
                $this->deleteRate($otherRate);
            }

            // A pickup point belongs to the provider it was chosen for
            if ($rate->providerHandle !== $shippingMethodData['providerHandle']) {
                $rate->pickupPoint = null;
            }

            if ($pendingRate?->pickupPoint) {
                $rate->pickupPoint = $pendingRate->pickupPoint;
            }

            $rate->orderId = $order->id;
            $rate->providerHandle = $shippingMethodData['providerHandle'];
            $rate->rate = (float)($shippingMethodData['rate'] ?? 0);
            $rate->service = $shippingMethodData['serviceCode'];
            $rate->response = is_array($shippingMethodData['rateOptions'] ?? null) ? $shippingMethodData['rateOptions'] : [];
            $this->_clearPickupPointForService($rate, $order);

            if (!$this->saveRate($rate)) {
                Postie::error('Unable to save rate for order {id}: “{errors}”.', [
                    'id' => $order->id,
                    'errors' => Json::encode($rate->getErrors()),
                ]);
            } else {
                $this->deletePendingRatesForOrder($order->id);
            }
        } catch (Throwable $e) {
            Postie::error('Unable to update Postie shipping rate for order {id}: “{message}” {file}:{line}', [
                'id' => $order->id,
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
        }
    }

    private function _getPostieShippingMethodForOrder(Order $order): ?ShippingMethod
    {
        $handle = (string)$order->shippingMethodHandle;

        if ($handle === '') {
            return null;
        }

        // Commerce's own shipping methods never have a Postie rate, so carriers aren't asked about them. Methods added
        // through Commerce's event can end up in its list of all methods too, but only its own have an ID.
        $isCommerceMethod = Commerce::getInstance()->getShippingMethods()->getAllShippingMethods($order->storeId)
            ->contains(fn($shippingMethod) => $shippingMethod->getHandle() === $handle && $shippingMethod->getId());

        if ($isCommerceMethod) {
            return null;
        }

        // Postie only offers a completed order its stored rate, unless the order is being recalculated. Look the method up
        // as the order editor's recalculation does, which reuses the rates it fetched while they're cached for the order,
        // and otherwise fetches them where the route check allows.
        $recalculationMode = $order->getRecalculationMode();
        $order->setRecalculationMode(Order::RECALCULATION_MODE_ALL);

        try {
            $shippingMethod = Commerce::getInstance()->getShippingMethods()->getMatchingShippingMethods($order)[$handle] ?? null;
        } finally {
            $order->setRecalculationMode($recalculationMode);
        }

        return $shippingMethod instanceof ShippingMethod ? $shippingMethod : null;
    }

    /**
     * A pickup point chosen before switching to a service that delivers to the customer's address mustn't be shown with the
     * order or sent with its labels.
     */
    private function _clearPickupPointForService(Rate $rate, Order $order): void
    {
        $provider = Postie::$plugin->getProviders()->getProviderByHandle((string)$rate->providerHandle);

        if ($rate->pickupPoint && $provider && $provider::supportsPickupPoints() && !$provider->canDeliverToPickupPoint($order, (string)$rate->service)) {
            $rate->pickupPoint = null;
        }
    }

    private function _createRatesQuery(): Query
    {
        return (new Query())
            ->select([
                'id',
                'orderId',
                'providerHandle',
                'rate',
                'service',
                'response',
                'errors',
                'pickupPoint',
                'dateCreated',
                'dateUpdated',
                'uid',
            ])
            ->from([RateRecord::tableName()]);
    }

    private function _getRateRecord(int|string|null $id): RateRecord
    {
        /** @var RateRecord $rate */
        if ($id && $rate = RateRecord::find()->where(['id' => $id])->one()) {
            return $rate;
        }

        return new RateRecord();
    }
}
