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

use craft\commerce\Plugin as Commerce;
use craft\commerce\elements\Order;

class Rates extends Component
{
    // Constants
    // =========================================================================

    public const EVENT_BEFORE_SAVE_RATE = 'beforeSaveRate';
    public const EVENT_AFTER_SAVE_RATE = 'afterSaveRate';
    public const EVENT_BEFORE_DELETE_RATE = 'beforeDeleteRate';
    public const EVENT_AFTER_DELETE_RATE = 'afterDeleteRate';


    // Public Methods
    // =========================================================================

    public function handleCompletedOrder(Event $event): void
    {
        /** @var Order $order */
        $order = $event->sender;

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

            // Carriers with services just for pickup points deliver other services to the customer's address, so a
            // point chosen before switching to one of those mustn't be sent with its labels
            $provider = Postie::$plugin->getProviders()->getProviderByHandle($providerHandle);

            if ($rate->pickupPoint && $provider && $provider::supportsPickupPoints() && $provider::getCarrierClass()::getPickupPointServiceCodes() && !$provider->isPickupPointService($serviceCode)) {
                $rate->pickupPoint = null;
            }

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

    public function handleOrderSave(ModelEvent $event): void
    {
        /** @var Order $order */
        $order = $event->sender;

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
