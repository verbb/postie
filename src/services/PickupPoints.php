<?php
namespace verbb\postie\services;

use verbb\postie\Postie;
use verbb\postie\base\Provider;
use verbb\postie\base\ProviderInterface;
use verbb\postie\helpers\PickupPointHelper;
use verbb\postie\helpers\ShippyHelper;
use verbb\postie\models\Rate;
use verbb\postie\models\ShippingMethod;

use Craft;
use craft\base\Component;
use craft\elements\Address;
use craft\helpers\Json;

use yii\base\Event;
use yii\base\Exception;

use craft\commerce\Plugin as Commerce;
use craft\commerce\elements\Order;

use verbb\shippy\models\Address as ShippyAddress;
use verbb\shippy\models\PickupPoint;
use verbb\shippy\models\PickupPointResponse;

use Throwable;

class PickupPoints extends Component
{
    // Constants
    // =========================================================================

    private const CACHE_PREFIX = 'postie-pickup-points:';
    private const SHOWN_CACHE_PREFIX = 'postie-pickup-points-shown:';

    // Long enough for a customer to choose a point they were shown during checkout
    private const SHOWN_CACHE_DURATION = 86400;

    // Address fields a template can search near, in place of the order's shipping address
    private const SEARCH_ADDRESS_FIELDS = ['addressLine1', 'addressLine2', 'locality', 'postalCode', 'administrativeArea', 'countryCode'];


    // Public Methods
    // =========================================================================

    /**
     * The provider's pickup points near the order's shipping address. The `address` option searches near another
     * address instead, such as a postcode the customer entered, and other options are passed to the carrier.
     *
     * @return PickupPoint[]
     */
    public function getPickupPointsForOrder(Order $order, ProviderInterface $provider, array $options = []): array
    {
        /* @var Provider $provider */
        if (!$provider::supportsPickupPoints() || !$provider->getEnabled()) {
            return [];
        }

        $searchAddress = $options['address'] ?? null;
        unset($options['address']);

        $address = $this->_getSearchAddress($order, is_array($searchAddress) ? $searchAddress : []);

        if (!$address) {
            Postie::debugPaneLog('{provider}: No address to look up pickup points near.', ['provider' => $provider->name]);

            return [];
        }

        $settings = Postie::$plugin->getSettings();
        $cacheKey = self::CACHE_PREFIX . hash('sha256', Json::encode([
            'provider' => $provider->handle,
            'carrier' => $provider::getCarrierClass(),
            'production' => $provider->isProduction(),
            'address' => PickupPointHelper::addressToArray($address),
            'options' => $options,
        ]));

        $pickupPoints = $settings->getEnableCaching() ? Craft::$app->getCache()->get($cacheKey) : false;

        if (!is_array($pickupPoints)) {
            try {
                $response = $provider->getPickupPoints($address, $options);
            } catch (Throwable $e) {
                // Carriers throw when a setting they need is missing, which mustn't break the checkout
                $response = new PickupPointResponse(['errors' => [$e->getMessage()]]);
            }

            foreach ($response->getErrors() as $error) {
                Postie::error('{provider}: Unable to fetch pickup points: {error}', [
                    'provider' => $provider->name,
                    'error' => is_string($error) ? $error : Json::encode($error),
                ]);
            }

            $pickupPoints = array_map(fn(PickupPoint $pickupPoint) => PickupPointHelper::toArray($pickupPoint), $response->getPickupPoints());

            // Failed lookups aren't cached, so the next page load tries again
            if ($settings->getEnableCaching() && !$response->getErrors()) {
                Craft::$app->getCache()->set($cacheKey, $pickupPoints, $settings->getRateCacheDuration());
            }
        }

        $this->_rememberShownPickupPoints($order, $provider, $pickupPoints);

        return array_values(array_filter(array_map(fn($data) => PickupPointHelper::fromArray($data), $pickupPoints)));
    }

    /**
     * Finds a pickup point by ID among those shown for the order, so a customer can only choose a real point. When
     * the points shown have expired, they're looked up again.
     */
    public function findPickupPointForOrder(Order $order, ProviderInterface $provider, string $pickupPointId, array $options = []): ?PickupPoint
    {
        $shown = Craft::$app->getCache()->get($this->_getShownCacheKey($order, $provider));

        if (!is_array($shown) || !isset($shown[$pickupPointId])) {
            $this->getPickupPointsForOrder($order, $provider, $options);

            $shown = Craft::$app->getCache()->get($this->_getShownCacheKey($order, $provider));
        }

        return is_array($shown) ? PickupPointHelper::fromArray($shown[$pickupPointId] ?? null) : null;
    }

    /**
     * The pickup point chosen for the order with a provider, if any. A carrier's pickup services can each deliver to
     * different points, so one chosen for another of them doesn't count, and neither does one the service can't deliver to.
     * The service is the one in the order's stored rate, or else its shipping method, unless another is given.
     */
    public function getPickupPointForOrder(Order $order, ProviderInterface $provider, ?string $serviceCode = null): ?PickupPoint
    {
        if (!$order->id || !$provider->handle) {
            return null;
        }

        $rates = Postie::$plugin->getRates()->getRatesByOrderId($order->id);

        // The latest saved choice wins, should there be more than one
        foreach (array_reverse($rates) as $rate) {
            if ($rate->providerHandle !== $provider->handle || !($pickupPoint = $rate->getPickupPoint())) {
                continue;
            }

            $pointServiceCode = $serviceCode ?? ($rate->service ?: (string)$order->shippingMethodHandle);

            if (!$this->_canUsePickupPoint($order, $provider, $pointServiceCode, $serviceCode !== null)) {
                return null;
            }

            $chosenFor = $rate->getPickupPointServiceCode();
            $pickupServiceCode = $this->_getPickupPointServiceCode($pointServiceCode, $provider);

            return $chosenFor && $pickupServiceCode && $chosenFor !== $pickupServiceCode ? null : $pickupPoint;
        }

        return null;
    }

    /**
     * Saves the customer's chosen pickup point for a provider with the order's rate, or removes it when `null`.
     * Before the order is complete, the point waits in a rate with no service, which the completed order's rate
     * then takes over.
     */
    public function savePickupPointForOrder(Order $order, ProviderInterface $provider, ?PickupPoint $pickupPoint): bool
    {
        if (!$order->id || !$provider->handle) {
            return false;
        }

        $ratesService = Postie::$plugin->getRates();

        $rate = $ratesService->getPendingRateForOrder($order->id, $provider->handle) ?? new Rate([
            'orderId' => $order->id,
            'providerHandle' => $provider->handle,
        ]);

        $rate->pickupPoint = $pickupPoint ? array_merge(PickupPointHelper::toArray($pickupPoint), [
            'serviceCode' => $this->_getPickupPointServiceCode((string)$order->shippingMethodHandle, $provider),
        ]) : null;

        return $ratesService->saveRate($rate);
    }

    /**
     * The provider of the order's selected Postie shipping method, if it has one.
     */
    public function getProviderForOrder(Order $order): ?ProviderInterface
    {
        return $this->getShippingMethodForOrder($order)?->provider;
    }

    /**
     * The order's selected Postie shipping method. The one cached when the cart was last saved is used where it
     * matches, so this doesn't fetch rates again.
     */
    public function getShippingMethodForOrder(Order $order): ?ShippingMethod
    {
        if (!$order->shippingMethodHandle) {
            return null;
        }

        $data = $order->uid ? Craft::$app->getCache()->get('postie-shipping-method:' . $order->uid) : null;

        if (is_array($data) && ($data['serviceCode'] ?? null) === $order->shippingMethodHandle) {
            if ($shippingMethod = Postie::$plugin->getService()->createShippingMethodFromData($data)) {
                return $shippingMethod;
            }
        }

        $shippingMethod = Commerce::getInstance()->getShippingMethods()->getMatchingShippingMethods($order)[$order->shippingMethodHandle] ?? null;

        return $shippingMethod instanceof ShippingMethod ? $shippingMethod : null;
    }

    /**
     * The provider whose service the order uses when that service only delivers to a pickup point and none has
     * been chosen yet, or `null` when the order can be completed.
     */
    public function getProviderMissingPickupPoint(Order $order): ?ProviderInterface
    {
        $shippingMethod = $this->getShippingMethodForOrder($order);

        /* @var Provider|null $provider */
        $provider = $shippingMethod?->provider;

        if (!$provider || !$provider->isPickupPointService($shippingMethod->handle)) {
            return null;
        }

        return $this->getPickupPointForOrder($order, $provider) ? null : $provider;
    }

    /**
     * Stops the customer paying for an order whose shipping method needs a pickup point until they choose one.
     * Carts are validated each time they're updated, so this only applies to the payment request, as the customer
     * may choose a shipping method before its pickup point.
     */
    public function handleOrderValidate(Event $event): void
    {
        /** @var Order $order */
        $order = $event->sender;

        if ($order->isCompleted || !$this->_isRequestAction(['commerce', 'payments', 'pay'])) {
            return;
        }

        if ($this->getProviderMissingPickupPoint($order)) {
            $order->addError('shippingMethodHandle', $this->_getMissingPickupPointMessage());
        }
    }

    /**
     * Commerce completes orders that need no payment without validating them, so the check runs as they're
     * completed instead. Commerce turns the exception into a failed completion and returns the order's errors.
     *
     * @throws Exception
     */
    public function handleBeforeCompleteOrder(Event $event): void
    {
        /** @var Order $order */
        $order = $event->sender;

        if (!$this->_isRequestAction(['commerce', 'cart', 'complete']) || !$this->getProviderMissingPickupPoint($order)) {
            return;
        }

        $message = $this->_getMissingPickupPointMessage();
        $order->addError('shippingMethodHandle', $message);

        // Commerce has already marked the order complete in memory, and returns it with the errors
        $order->isCompleted = false;
        $order->dateOrdered = null;

        throw new Exception($message);
    }


    // Private Methods
    // =========================================================================

    /**
     * Whether a pickup point applies to an order using a service. An order's shipping method may not be one of the
     * provider's services, which says nothing about its point, unless it's the service a label is for.
     */
    private function _canUsePickupPoint(Order $order, ProviderInterface $provider, string $serviceCode, bool $isLabelService): bool
    {
        /* @var Provider $provider */
        if (!$provider::supportsPickupPoints()) {
            return true;
        }

        if (!$isLabelService) {
            // A customer can choose a point before they switch to the pickup service it's for
            $isUndecided = !$order->isCompleted && $provider::getCarrierClass()::getPickupPointServiceCodes();

            if ($isUndecided || !isset($provider::getServiceList()[$serviceCode])) {
                return true;
            }
        }

        return $provider->canDeliverToPickupPoint($order, $serviceCode);
    }

    /**
     * The service, when it's one of the provider's services just for pickup points.
     */
    private function _getPickupPointServiceCode(string $serviceCode, ProviderInterface $provider): ?string
    {
        /* @var Provider $provider */
        return $serviceCode !== '' && $provider->isPickupPointService($serviceCode) ? $serviceCode : null;
    }

    private function _getSearchAddress(Order $order, array $searchAddress): ?ShippyAddress
    {
        $shippingAddress = $order->getShippingAddress() ?? $order->getEstimatedShippingAddress();
        $searchAddress = array_filter(array_intersect_key($searchAddress, array_flip(self::SEARCH_ADDRESS_FIELDS)), fn($value) => is_string($value) && trim($value) !== '');

        if ($searchAddress) {
            // A postcode on its own is searched in the shipping address's country
            $searchAddress['countryCode'] ??= $shippingAddress->countryCode ?? null;
            $address = new Address(array_map('trim', array_filter($searchAddress)));
        } else {
            $address = $shippingAddress;
        }

        if (!$address || !$address->countryCode) {
            return null;
        }

        return ShippyHelper::toAddress($order, $address);
    }

    private function _rememberShownPickupPoints(Order $order, ProviderInterface $provider, array $pickupPoints): void
    {
        if (!$pickupPoints) {
            return;
        }

        $cacheKey = $this->_getShownCacheKey($order, $provider);
        $shown = Craft::$app->getCache()->get($cacheKey);
        $shown = is_array($shown) ? $shown : [];

        foreach ($pickupPoints as $pickupPoint) {
            $shown[(string)$pickupPoint['id']] = $pickupPoint;
        }

        // Keep the most recent points, as a customer may search many postcodes
        $shown = array_slice($shown, -200, null, true);

        Craft::$app->getCache()->set($cacheKey, $shown, self::SHOWN_CACHE_DURATION);
    }

    private function _getShownCacheKey(Order $order, ProviderInterface $provider): string
    {
        return self::SHOWN_CACHE_PREFIX . $order->number . ':' . $provider->handle;
    }

    private function _isRequestAction(array $segments): bool
    {
        $request = Craft::$app->getRequest();

        return !$request->getIsConsoleRequest() && $request->getIsSiteRequest() && $request->getActionSegments() === $segments;
    }

    private function _getMissingPickupPointMessage(): string
    {
        return Craft::t('postie', 'Choose a pickup point for your shipping method.');
    }
}
