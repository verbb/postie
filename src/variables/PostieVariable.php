<?php
namespace verbb\postie\variables;

use verbb\postie\Postie;
use verbb\postie\base\ProviderInterface;
use verbb\postie\models\Rate;

use craft\commerce\Plugin as Commerce;
use craft\commerce\elements\Order;

use verbb\shippy\models\PickupPoint;

class PostieVariable
{
    // Public Methods
    // =========================================================================

    public function getPlugin(): Postie
    {
        return Postie::$plugin;
    }

    public function getPluginName(): string
    {
        return Postie::$plugin->getPluginName();
    }

    public function getTrackingStatus(string $handle, array $trackingNumbers): array
    {
        return Postie::$plugin->getProviders()->getTrackingStatus($handle, $trackingNumbers);
    }

    public function getRateByOrder(Order $order): ?Rate
    {
        // A new visitor's cart isn't saved until they add something to it
        if (!$order->id) {
            return null;
        }

        $rates = Postie::$plugin->getRates()->getRatesByOrderId($order->id);

        // Rates without a service only hold a pickup point chosen before the order was complete
        $rates = array_filter($rates, fn(Rate $rate) => (bool)$rate->service);

        return array_pop($rates);
    }

    /**
     * The provider's pickup points near the order's shipping address, defaulting to the current cart.
     *
     * @return PickupPoint[]
     */
    public function getPickupPoints(string $providerHandle, array $options = [], ?Order $order = null): array
    {
        $provider = Postie::$plugin->getProviders()->getProviderByHandle($providerHandle);
        $order ??= Commerce::getInstance()->getCarts()->getCart();

        if (!$provider) {
            return [];
        }

        return Postie::$plugin->getPickupPoints()->getPickupPointsForOrder($order, $provider, $options);
    }

    /**
     * The pickup point the customer chose for the provider, defaulting to the current cart. A service can be given to
     * get the point its labels are sent with, if any.
     */
    public function getPickupPoint(string $providerHandle, ?Order $order = null, ?string $serviceCode = null): ?PickupPoint
    {
        $provider = Postie::$plugin->getProviders()->getProviderByHandle($providerHandle);
        $order ??= Commerce::getInstance()->getCarts()->getCart();

        if (!$provider) {
            return null;
        }

        return Postie::$plugin->getPickupPoints()->getPickupPointForOrder($order, $provider, $serviceCode);
    }

    /**
     * The provider of the order's selected shipping method, if it's one of Postie's, defaulting to the current cart.
     */
    public function getProviderForOrder(?Order $order = null): ?ProviderInterface
    {
        $order ??= Commerce::getInstance()->getCarts()->getCart();

        return Postie::$plugin->getPickupPoints()->getProviderForOrder($order);
    }
}
