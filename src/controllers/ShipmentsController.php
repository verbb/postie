<?php
namespace verbb\postie\controllers;

use verbb\postie\Postie;
use verbb\postie\models\Shipment;

use Craft;
use craft\helpers\StringHelper;
use craft\web\Controller;

use craft\commerce\Plugin as Commerce;
use craft\commerce\elements\Order;

use yii\web\ForbiddenHttpException;
use yii\web\Response;

class ShipmentsController extends Controller
{
    // Public Methods
    // =========================================================================

    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        $this->requireCpRequest();
        $this->requirePermission('commerce-manageOrders');

        return true;
    }

    public function actionShipmentModal(): ?Response
    {
        $this->requirePermission('postie-createShipments');

        $rateId = $this->request->getRequiredParam('rateId');
        $orderId = $this->request->getRequiredParam('orderId');

        if (!$order = Commerce::getInstance()->getOrders()->getOrderById($orderId)) {
            return $this->asFailure('Unable to find Commerce Order for ' . $orderId);
        }

        $this->_requireOrderAccess($order);

        if (!$rate = Postie::$plugin->getRates()->getRateById($rateId)) {
            return $this->asFailure('Unable to find Postie Rate for ' . $rateId);
        }

        if ((int)$rate->orderId !== (int)$order->id) {
            return $this->asFailure('The selected shipping rate does not belong to this order.');
        }

        return $this->asJson([
            'html' => $this->getView()->renderTemplate('postie/shipments/_modal', [
                'order' => $order,
                'lineItems' => Postie::$plugin->getShipments()->getLineItems($order),
                'rate' => $rate,
            ]),
        ]);
    }

    public function actionCreateShipment(): ?Response
    {
        $this->requirePostRequest();
        $this->requirePermission('postie-createShipments');

        $rateId = $this->request->getRequiredParam('rateId');
        $orderId = $this->request->getRequiredParam('orderId');
        $lineItems = $this->request->getRequiredParam('lineItems');

        if (!$order = Commerce::getInstance()->getOrders()->getOrderById($orderId)) {
            return $this->asFailure('Unable to find Commerce Order for ' . $orderId);
        }

        $this->_requireOrderAccess($order);

        if (!$rate = Postie::$plugin->getRates()->getRateById($rateId)) {
            return $this->asFailure('Unable to find Postie Rate for ' . $rateId);
        }

        if ((int)$rate->orderId !== (int)$order->id) {
            return $this->asFailure('The selected shipping rate does not belong to this order.');
        }

        if (!is_array($lineItems)) {
            return $this->asFailure('Select at least one line item for the shipment.');
        }

        $lineItemObjects = [];

        foreach ($lineItems as $lineItemId => $qty) {
            if ((int)$qty > 0 && $lineItem = Commerce::getInstance()->getLineItems()->getLineItemById($lineItemId)) {
                // Only line items from this order can be shipped with it.
                if ((int)$lineItem->orderId !== (int)$order->id) {
                    continue;
                }

                // Be sure to update the qty with what we've picked
                $lineItem->qty = (int)$qty;

                $lineItemObjects[] = $lineItem;
            }
        }

        if (!$lineItemObjects) {
            return $this->asFailure('Select at least one line item for the shipment.');
        }

        $shipment = new Shipment([
            'orderId' => $order->id,
            'providerHandle' => $rate->providerHandle,
            'lineItems' => $lineItemObjects,
        ]);

        if (!Postie::$plugin->getShipments()->lodgeShipment($shipment, $order, $rate)) {
            return $this->asFailure($this->_getErrorMessage($shipment));
        }

        return $this->asJson(['success' => true]);
    }

    public function actionDownloadLabels(): ?Response
    {
        $this->_requireShipmentViewPermission();

        $shipmentUid = $this->request->getRequiredParam('shipment');

        if (!$shipment = Postie::$plugin->getShipments()->getShipmentByUid($shipmentUid)) {
            return $this->asFailure('Unable to find Postie Shipment for ' . $shipmentUid);
        }

        if (!$order = Commerce::getInstance()->getOrders()->getOrderById($shipment->orderId)) {
            return $this->asFailure('Unable to find the Commerce Order for this shipment.');
        }

        $this->_requireOrderAccess($order);

        $data = $shipment->labels['data'] ?? null;
        $mime = $shipment->labels['mime'] ?? 'application/pdf';

        if (!$data) {
            return $this->asFailure('Invalid label data for ' . $shipmentUid);
        }

        $extension = explode('/', $mime)[1] ?? 'pdf';
        $filePath = Craft::$app->getPath()->getTempPath() . '/' . StringHelper::UUID() . '.' . $extension;
        file_put_contents($filePath, base64_decode($data));

        return $this->response->sendFile($filePath, null, [
            'mimeType' => $mime,
        ]);
    }


    // Private Methods
    // =========================================================================

    /**
     * All of a shipment's errors in one message, as a carrier can return several.
     */
    private function _getErrorMessage(Shipment $shipment): string
    {
        $messages = [];
        $errors = $shipment->getErrors();

        array_walk_recursive($errors, function(mixed $error) use (&$messages): void {
            $message = is_scalar($error) ? trim((string)$error) : '';

            if ($message !== '') {
                $messages[] = preg_match('/[.!?]$/', $message) ? $message : "$message.";
            }
        });

        return implode(' ', array_unique($messages)) ?: 'Unable to create the shipment.';
    }

    private function _requireOrderAccess(Order $order): void
    {
        $user = Craft::$app->getUser()->getIdentity();

        if (!$user || !$order->canView($user)) {
            throw new ForbiddenHttpException('User is not authorized to view this order.');
        }
    }

    private function _requireShipmentViewPermission(): void
    {
        $userService = Craft::$app->getUser();

        if (!$userService->checkPermission('postie-viewShipments') && !$userService->checkPermission('postie-createShipments')) {
            throw new ForbiddenHttpException('User is not authorized to view shipments.');
        }
    }
}
