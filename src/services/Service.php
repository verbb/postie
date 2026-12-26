<?php
namespace verbb\postie\services;

use verbb\postie\Postie;
use verbb\postie\events\ModifyRateFingerprintEvent;
use verbb\postie\events\ModifyShippingMethodsEvent;
use verbb\postie\helpers\PostieHelper;
use verbb\postie\helpers\ShippyHelper;
use verbb\postie\models\Rate;
use verbb\postie\models\Settings;
use verbb\postie\models\ShippingMethod;
use verbb\postie\records\Provider as ProviderRecord;

use Craft;
use craft\base\MissingComponentInterface;
use craft\elements\Address;
use craft\helpers\App;
use craft\helpers\Json;

use yii\base\Component;

use DateTime;
use DateTimeInterface;
use DateTimeZone;
use Stringable;
use WeakMap;

use craft\commerce\Plugin as Commerce;
use craft\commerce\elements\Order;
use craft\commerce\events\RegisterAvailableShippingMethodsEvent;
use verbb\shippy\Shippy;
use verbb\shippy\events\RateEvent;
use verbb\shippy\models\Failure;
use verbb\shippy\models\RateResponse;
use verbb\shippy\models\Shipment;

class Service extends Component
{
    // Constants
    // =========================================================================

    public const EVENT_BEFORE_REGISTER_SHIPPING_METHODS = 'beforeRegisterShippingMethods';
    public const EVENT_MODIFY_RATE_FINGERPRINT = 'modifyRateFingerprint';

    // Installs from this date on show the setup checklist. Earlier installs never do.
    public const SETUP_CHECKLIST_SINCE = '2026-11-23';

    private const RATE_CACHE_VERSION = 2;
    private const RATE_CACHE_PREFIX = 'postie-rates-v2:';

    // How many seconds to wait before asking the carriers again, when one couldn't be reached while others returned rates
    private const FAILED_RATES_RETRY = 60;

    private const CHOSEN_RATES_PREFIX = 'postie-chosen-rates:';

    // How many seconds to keep the quote a customer chose from, which is as long as Commerce keeps an inactive cart by default
    private const CHOSEN_RATES_DURATION = 7776000;


    // Properties
    // =========================================================================

    private ?WeakMap $_availableShippingMethods = null;
    private ?WeakMap $_rateEventOrders = null;
    private array $_unreachableProviders = [];
    private ?WeakMap $_registeredShippingMethods = null;
    private ?WeakMap $_chosenQuoteOrders = null;


    // Public Methods
    // =========================================================================

    /**
     * The address of an order's store, or of the current store without an order. They can be different stores in the control
     * panel, where the current one always comes from the primary site.
     */
    public function getPrimaryStoreLocation(?Order $order = null): ?Address
    {
        $store = $order?->getStore() ?? Commerce::getInstance()->getStores()->getCurrentStore();

        return $store->getSettings()->getLocationAddress() ?? null;
    }

    /**
     * The setup checklist's steps for the Providers page, or null once the page has a provider to list. Sites that
     * installed Postie before the checklist existed never see it.
     */
    public function getSetupSteps(): ?array
    {
        // Craft records each install's date, so an existing site that updates Postie skips setup without a migration.
        // The stored date is UTC, and comparing it in the site's timezone could move a 23 November install a day back.
        $installDate = Craft::$app->getPlugins()->getStoredPluginInfo(Postie::$plugin->handle)['installDate'] ?? null;

        if (!$installDate instanceof DateTime || (clone $installDate)->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d') < self::SETUP_CHECKLIST_SINCE) {
            return null;
        }

        // The first provider ends setup. Postie soft-deletes providers, so a trashed one still counts.
        if (ProviderRecord::findWithTrashed()->exists()) {
            return null;
        }

        $store = Commerce::getInstance()->getStores()->getCurrentStore();
        $location = $store->getSettings()->getLocationAddress();

        // Postie packs each order by its variants' weight and dimensions, so every variant of a product type with
        // dimensions needs all four. Querying any of them limits the query to those product types. Commerce stores a
        // blank weight as null, which `>= 0` alone would leave out of the count.
        $variantQuery = Postie::$plugin->getShippableVariantQuery();
        $variantCount = (clone $variantQuery)->weight(['or', ':empty:', '>= 0'])->count();
        $packableCount = (clone $variantQuery)->weight('> 0')->width('> 0')->height('> 0')->length('> 0')->count();

        return [
            'location' => (bool)$location?->addressLine1,
            'locationAddress' => $location,
            'storeSettingsUrl' => $store->getStoreSettingsUrl(),
            'products' => $packableCount > 0 && $packableCount === $variantCount,
            'hasVariants' => $variantCount > 0,
        ];
    }

    public function getShippyShipmentForOrder(Order $order): ?Shipment
    {
        // Allow easy-testing of addresses at the plugin level
        $storeLocation = Postie::getStoreShippingAddress($order);

        // Allow easy-testing of addresses at the plugin level
        Postie::setOrderShippingAddress($order);

        // Shipping address can be the estimated address too
        $shippingAddress = $order->getShippingAddress() ?? $order->getEstimatedShippingAddress();

        // Set the Shippy logger for consolidated logging with Postie
        if (($logTarget = (Craft::$app->getLog()->targets['verbb\postie\*'] ?? null))) {
            Shippy::setLogger($logTarget->getLogger());
        }

        if (!$storeLocation || !$shippingAddress) {
            return null;
        }

        // Create a Shippy shipment first for the origin/destination
        return new Shipment([
            'currency' => $order->currency,
            'from' => ShippyHelper::toSenderAddress($storeLocation),
            'to' => ShippyHelper::toAddress($order, $shippingAddress),
        ]);
    }

    /**
     * @return ShippingMethod[]
     */
    public function getShippingMethodsForOrder(Order $order): array
    {
        /* @var Settings $settings */
        $settings = Postie::$plugin->getSettings();

        $this->_unreachableProviders = [];

        // Check if this route is enabled to fetch rates on. We're pretty guarded for rate-fetching for good reason.
        if ($settings->getEnableRouteCheck()) {
            if (!$settings->hasMatchedRoute()) {
                if (Craft::$app->getRequest()->getIsConsoleRequest()) {
                    return [];
                }

                Postie::debugPaneLog('Route `{route}` did not match required route to fetch rates.', ['route' => Craft::$app->getRequest()->url]);

                return [];
            }
        }

        if (!$this->_canPackOrder($order, $settings)) {
            return [];
        }

        $shippingMethods = [];

        $providersService = Postie::$plugin->getProviders();
        $providers = $providersService->getAllEnabledProviders();

        // Create a Shippy shipment to start getting rates for
        $shipment = $this->getShippyShipmentForOrder($order);

        if (!$shipment) {
            Postie::debugPaneLog('Unable to create Shipment for order.');

            return [];
        }

        $providerShipments = [];

        foreach ($providers as $provider) {
            // A provider whose class can't be found (such as a removed custom provider) has no carrier to fetch rates
            // with, so skip it rather than let it break rate fetching for every other provider
            if ($provider instanceof MissingComponentInterface) {
                Postie::debugPaneLog('{provider}: Skipped, as its provider class can’t be found.', [
                    'provider' => $provider->name,
                ]);

                continue;
            }

            // Tracking Only providers aren't used for quotes, even when they have what the carrier needs for them
            if ($provider->getApiType() === $provider::API_TRACKING) {
                continue;
            }

            // Each provider packs the order with its own packing method, box sizes and weight limit, as it does for
            // labels, so it gets its own copy of the shipment. In one shared shipment, every carrier would be quoted on
            // the packages of whichever provider packed first.
            $providerShipment = clone $shipment;
            $provider->prepareForShippy($providerShipment, $order);
            $providerShipments[$provider->handle] = $providerShipment;

            $carrier = $provider->getCarrier();

            // Providers keep their carrier for the whole request, so only attach the event handlers once per carrier.
            // Otherwise, every fetch adds another pair, and earlier pairs would run again with their own order.
            // The handlers look up the order currently being rated instead.
            $this->_rateEventOrders ??= new WeakMap();
            $hasHandlers = isset($this->_rateEventOrders[$carrier]);
            $this->_rateEventOrders[$carrier] = $order;

            if ($hasHandlers) {
                continue;
            }

            // Attach event handlers for Craft
            $carrier->on($carrier::EVENT_BEFORE_FETCH_RATES, function(RateEvent $event) use ($provider, $carrier) {
                $provider->beforeFetchRates($event, $this->_rateEventOrders[$carrier]);
            });

            $carrier->on($carrier::EVENT_AFTER_FETCH_RATES, function(RateEvent $event) use ($provider, $carrier) {
                $provider->afterFetchRates($event, $this->_rateEventOrders[$carrier]);
            });
        }

        // Actually fetch the rates, one shipment per provider
        $rates = [];

        foreach ($providerShipments as $handle => $providerShipment) {
            $response = $providerShipment->getRates();
            $rates[] = $response->getRates();

            if ($this->_hasTemporaryFailure($response)) {
                $this->_unreachableProviders[] = (string)$handle;
            }
        }

        // Shippy sorts each shipment's rates by cost, so sort all providers' rates together, as one shipment did. The
        // sort is stable, so equal rates keep the providers' order.
        $rates = $rates ? array_merge(...$rates) : [];
        usort($rates, fn($a, $b) => $a->getRate() <=> $b->getRate());

        // Convert all rates into shipping methods
        foreach ($rates as $rate) {
            // We've stored the provider against the rate's carrier, so we can make use of Shippy's rate consolidation
            $provider = $rate->getCarrier()->getSetting('provider');

            // Get the shipping method with our overrides for name, etc
            $shippingMethod = $providersService->getShippingMethodForService($provider, $rate->getServiceCode());
            $shippingMethod->rate = $rate->getRate();
            $shippingMethod->rateOptions = $rate->getResponse();

            if (!$shippingMethod->name) {
                $shippingMethod->name = $rate->getServiceName();
            }

            $shippingMethods[] = $shippingMethod;
        }

        return $shippingMethods;
    }

    public function createShippingMethodData(ShippingMethod $shippingMethod): array
    {
        return [
            'providerHandle' => $shippingMethod->provider?->handle,
            'serviceCode' => $shippingMethod->handle,
            'serviceName' => $shippingMethod->name,
            'rate' => $shippingMethod->rate,
            'rateOptions' => $shippingMethod->rateOptions ?? [],
        ];
    }

    public function createShippingMethodFromData(array $data): ?ShippingMethod
    {
        $providerHandle = $data['providerHandle'] ?? null;
        $serviceCode = $data['serviceCode'] ?? null;

        if (!is_string($providerHandle) || !is_string($serviceCode) || !isset($data['rate']) || !is_numeric($data['rate'])) {
            return null;
        }

        $providersService = Postie::$plugin->getProviders();
        $provider = $providersService->getProviderByHandle($providerHandle);

        if (!$provider || !$provider->getEnabled()) {
            return null;
        }

        $shippingMethod = $providersService->getShippingMethodForService($provider, $serviceCode);
        $shippingMethod->rate = isset($data['rate']) ? (float)$data['rate'] : null;
        $shippingMethod->rateOptions = is_array($data['rateOptions'] ?? null) ? $data['rateOptions'] : [];

        if (!$shippingMethod->name && is_string($data['serviceName'] ?? null)) {
            $shippingMethod->name = $data['serviceName'];
        }

        return $shippingMethod;
    }

    /**
     * Keeps the quote for the shipping method a cart was just saved with. Once it expires, or when caching is off, its price
     * is still charged on routes that can't ask the carriers for another.
     */
    public function saveChosenRates(Order $order): void
    {
        $memoized = $this->_availableShippingMethods[$order] ?? null;

        if (!$order->uid || empty($memoized['rates']) || empty($memoized['quoteFingerprint'])) {
            return;
        }

        Craft::$app->getCache()->set(self::CHOSEN_RATES_PREFIX . $order->uid, [
            'version' => self::RATE_CACHE_VERSION,
            'quoteFingerprint' => $memoized['quoteFingerprint'],
            'shippingMethodHandle' => $order->shippingMethodHandle,
            'rates' => $memoized['rates'],
        ], self::CHOSEN_RATES_DURATION);
    }

    public function deleteChosenRates(Order $order): void
    {
        Craft::$app->getCache()->delete(self::CHOSEN_RATES_PREFIX . $order->uid);
    }

    public function registerShippingMethods(RegisterAvailableShippingMethodsEvent $event): void
    {
        $order = $event->order;

        $this->_removeRegisteredShippingMethods($event);

        if (!$order || !$order->getLineItems()) {
            return;
        }

        unset($this->_chosenQuoteOrders[$order]);

        // Allow easy-testing of addresses at the plugin level
        Postie::setOrderShippingAddress($order);

        if (!$order->shippingAddress && !$order->estimatedShippingAddress) {
            Postie::info('No shipping address for order.');

            return;
        }

        /* @var Settings $settings */
        $settings = Postie::$plugin->getSettings();

        $lockedShippingMethods = [];

        // Completed orders should keep the checkout rate locked, unless an admin is explicitly
        // recalculating the order in the control panel (RECALCULATION_MODE_ALL).
        if ($order->isCompleted && $order->getRecalculationMode() !== Order::RECALCULATION_MODE_ALL) {
            $shippingMethods = $this->getShippingMethodsForCompletedOrder($order);
            $lockedShippingMethods = array_map(fn($shippingMethod) => [$shippingMethod, $shippingMethod->rate], $shippingMethods);
        } else {
            $shippingMethods = $this->_getShippingMethodsForActiveOrder($order, $settings);
        }

        $quotedHandles = array_map(fn($shippingMethod) => $shippingMethod->handle, $shippingMethods);

        // Allow plugins to modify the shipping methods.
        $modifyShippingMethodsEvent = new ModifyShippingMethodsEvent([
            'order' => $order,
            'shippingMethods' => $shippingMethods,
        ]);

        if ($this->hasEventHandlers(self::EVENT_BEFORE_REGISTER_SHIPPING_METHODS)) {
            $this->trigger(self::EVENT_BEFORE_REGISTER_SHIPPING_METHODS, $modifyShippingMethodsEvent);
        }

        // A locked rate already has any change the event made at checkout, so don't let it be changed a second time. The event
        // may have replaced the method with a copy.
        foreach ($lockedShippingMethods as [$shippingMethod, $rate]) {
            $shippingMethod->rate = $rate;

            foreach ($modifyShippingMethodsEvent->shippingMethods as $modifiedShippingMethod) {
                if ($modifiedShippingMethod instanceof ShippingMethod && $modifiedShippingMethod->handle === $shippingMethod->handle) {
                    $modifiedShippingMethod->rate = $rate;
                }
            }
        }

        foreach ($modifyShippingMethodsEvent->shippingMethods as $shippingMethod) {
            // The event gets all of the quote the customer chose from, as it may compare, rename or copy methods, but only the
            // chosen one is offered
            if (isset($this->_chosenQuoteOrders[$order]) && $shippingMethod->handle !== $order->shippingMethodHandle) {
                if (in_array($shippingMethod, $shippingMethods, true) || in_array($shippingMethod->handle, $quotedHandles, true)) {
                    continue;
                }
            }

            // Integration-provided methods may not have a store yet, and Commerce requires one.
            $shippingMethod->storeId = Commerce::getInstance()->getStores()->getPrimaryStore()->id ?? null;

            $event->shippingMethods[] = $shippingMethod;

            $this->_registeredShippingMethods ??= new WeakMap();
            $this->_registeredShippingMethods[$shippingMethod] = true;
        }
    }


    // Private Methods
    // =========================================================================

    /**
     * Commerce gives the event its own list of the store's shipping methods, which it keeps for the whole request. Methods
     * added for an earlier order, address or quote are still in it, so take them out before adding the current ones.
     */
    private function _removeRegisteredShippingMethods(RegisterAvailableShippingMethodsEvent $event): void
    {
        $shippingMethods = $event->getShippingMethods();

        foreach ($shippingMethods->all() as $key => $shippingMethod) {
            if (isset($this->_registeredShippingMethods[$shippingMethod])) {
                $shippingMethods->forget($key);
            }
        }
    }

    private function _getShippingMethodsForActiveOrder(Order $order, Settings $settings): array
    {
        if (!$this->_canPackOrder($order, $settings)) {
            return [];
        }

        $providers = Postie::$plugin->getProviders()->getAllEnabledProviders();
        $fingerprintData = $this->_getRateFingerprintData($order, $providers);
        $oldFingerprint = $this->_hashFingerprintData($fingerprintData);
        $fingerprintData = $this->_removeUnsavedFingerprintData($fingerprintData);
        $fingerprint = $this->_hashFingerprintData($fingerprintData);
        $quoteFingerprint = $this->_getQuoteFingerprint($fingerprintData, $providers);
        $memoized = $this->_availableShippingMethods?->offsetExists($order) ? $this->_availableShippingMethods[$order] : null;

        // Empty rates are a valid hit too. The carriers have already been asked about this order and returned no rates (or an
        // error), so don't ask them again for every lookup.
        if (($memoized['fingerprint'] ?? null) === $fingerprint && ($memoized['expiresAt'] ?? 0) > time() && is_array($memoized['rates'] ?? null)) {
            return $this->_createShippingMethodsFromData($memoized['rates']);
        }

        if ($memoized !== null) {
            unset($this->_availableShippingMethods[$order]);
        }

        $canFetchRates = !$settings->getEnableRouteCheck() || $settings->hasMatchedRoute();
        // Keep a quote for each version of the order, so changes staff try in the order editor without saving, for example,
        // don't replace the quote for the customer's cart
        $cacheKey = $order->uid ? self::RATE_CACHE_PREFIX . $order->uid . ':' . $quoteFingerprint : null;

        if ($settings->getEnableCaching() && $cacheKey) {
            // Carriers can't be contacted from other routes, so a quote is kept there unless something it was priced on
            // has changed. Order notes added on the payment page shouldn't drop the customer's shipping method.
            $cachedEntry = $this->_getCachedRateEntry($cacheKey, $fingerprint, $canFetchRates ? null : $quoteFingerprint)
                // Quotes cached before the update, when each order had one and more values were compared
                ?? $this->_getCachedRateEntry(self::RATE_CACHE_PREFIX . $order->uid, $oldFingerprint);

            if ($cachedEntry !== null && (!$canFetchRates || $cachedEntry['retryAt'] > time())) {
                $this->_memoizeRates($order, $fingerprint, $cachedEntry['rates'], $cachedEntry['expiresAt'], $quoteFingerprint);

                return $this->_createShippingMethodsFromData($cachedEntry['rates'], true);
            }
        }

        // Without a method to offer, Commerce would remove the one the customer chose and they'd pay no shipping. An older
        // price is better than none, even with caching off, but only for that method and while nothing it was priced on has
        // changed. It isn't memoized, so saving the cart doesn't keep an old price for longer.
        if (!$canFetchRates && ($chosenRates = $this->_getChosenRates($order, $quoteFingerprint))) {
            $this->_chosenQuoteOrders ??= new WeakMap();
            $this->_chosenQuoteOrders[$order] = true;

            return $this->_createShippingMethodsFromData($chosenRates, true);
        }

        if (!$settings->getEnableCaching() || !$cacheKey) {
            $shippingMethods = $this->getShippingMethodsForOrder($order);
            $rateData = $this->_createRateData($shippingMethods);

            // Memoize empty results too, unless the route check stopped the carriers from being asked
            if ($rateData || $canFetchRates) {
                $this->_memoizeRates($order, $fingerprint, $rateData, time() + $settings->getRateCacheDuration(), $quoteFingerprint);
            }

            return $this->_createShippingMethodsFromData($rateData);
        }

        $mutex = Craft::$app->getMutex();
        $lockName = 'postie:rates:' . hash('sha256', $cacheKey . ':' . $fingerprint);

        if (!$mutex->acquire($lockName, 5)) {
            $cachedEntry = $this->_getCachedRateEntry($cacheKey, $fingerprint);

            return $cachedEntry === null ? [] : $this->_createShippingMethodsFromData($cachedEntry['rates'], true);
        }

        try {
            $cachedEntry = $this->_getCachedRateEntry($cacheKey, $fingerprint);

            if ($cachedEntry !== null && $cachedEntry['retryAt'] > time()) {
                $rateData = $cachedEntry['rates'];
                $expiresAt = $cachedEntry['expiresAt'];
                $fromCache = true;
            } else {
                $shippingMethods = $this->getShippingMethodsForOrder($order);
                $rateData = $this->_createRateData($shippingMethods);
                $expiresAt = time() + $settings->getRateCacheDuration();
                $fromCache = false;

                // Services a carrier leaves out because it still can't be reached keep the rates from this quote, until they expire
                $services = array_map(fn($data) => [$data['providerHandle'], $data['serviceCode']], $rateData);
                $keptRates = array_filter($cachedEntry['rates'] ?? [], fn($data) => in_array($data['providerHandle'], $this->_unreachableProviders, true) && !in_array([$data['providerHandle'], $data['serviceCode']], $services, true));

                if ($keptRates) {
                    $rateData = array_merge($rateData, $keptRates);
                    usort($rateData, fn($a, $b) => $a['rate'] <=> $b['rate']);
                    $expiresAt = $cachedEntry['expiresAt'];
                }

                if ($rateData) {
                    Craft::$app->getCache()->set($cacheKey, [
                        'version' => self::RATE_CACHE_VERSION,
                        'fingerprint' => $fingerprint,
                        'quoteFingerprint' => $quoteFingerprint,
                        'rates' => $rateData,
                        'expiresAt' => $expiresAt,
                        'retryAt' => $this->_unreachableProviders ? min($expiresAt, time() + self::FAILED_RATES_RETRY) : $expiresAt,
                    ], $settings->getRateCacheDuration());
                }
            }

            // Only rates are cached, so a failed or empty fetch is tried again on the next request. Memoize empty results for
            // this one, unless the route check stopped the carriers from being asked.
            if ($rateData || $canFetchRates) {
                $this->_memoizeRates($order, $fingerprint, $rateData, $expiresAt, $quoteFingerprint);
            }

            return $this->_createShippingMethodsFromData($rateData, $fromCache);
        } finally {
            $mutex->release($lockName);
        }
    }

    private function _canPackOrder(Order $order, Settings $settings): bool
    {
        $maxPackingQuantity = $settings->getMaxPackingQuantity();
        $packingQuantity = 0;

        foreach (PostieHelper::getOrderLineItems($order) as $lineItem) {
            // Check before accumulating so an oversized total cannot overflow.
            if ($lineItem->qty > $maxPackingQuantity || $packingQuantity > $maxPackingQuantity - $lineItem->qty) {
                Postie::debugPaneLog('Order exceeds the maximum packing quantity of {quantity}.', [
                    'quantity' => $maxPackingQuantity,
                ]);

                return false;
            }

            $packingQuantity += $lineItem->qty;
        }

        return true;
    }

    private function _getRateFingerprintData(Order $order, array $providers): array
    {
        $commerceSettings = Commerce::getInstance()->getSettings();
        $shippingAddress = $order->getShippingAddress() ?? $order->getEstimatedShippingAddress();
        $providerConfigs = [];

        foreach ($providers as $provider) {
            // Runtime overrides affect rates even though they must not be persisted to project config.
            $config = Postie::$plugin->getProviders()->createProviderConfig($provider, includeOverrides: true);

            // These are only used on the Rates Testing tab
            unset($config['settings']['testingOriginAddress'], $config['settings']['testingDestinationAddress']);

            // A markup such as `10%` is charged as 10, and was compared as 10 before the setting could hold text
            if (is_string($config['markUpRate']) && !str_starts_with($config['markUpRate'], '$')) {
                $config['markUpRate'] = (float)$config['markUpRate'];
            }

            $providerConfigs[] = [
                'handle' => $provider->handle,
                'digest' => $this->_hashFingerprintData($config, true),
            ];
        }

        $lineItems = [];

        foreach (PostieHelper::getOrderLineItems($order) as $lineItem) {
            $lineItems[] = PostieHelper::getLineItemFingerprintData($lineItem);
        }

        // Leave out totals that come from adjustments, such as the discount total. Commerce clears adjustments before
        // running its Shipping adjuster, so those totals differ within one recalculation and the cached quote would
        // never match from inside the adjuster.
        $data = [
            'version' => self::RATE_CACHE_VERSION,
            'order' => [
                'id' => $order->id,
                'uid' => $order->uid,
                'storeId' => $order->storeId,
                'siteId' => $order->siteId,
                'currency' => $order->currency,
                'email' => $order->email,
                'totalQty' => $order->getTotalQty(),
                'totalWeight' => $order->getTotalWeight(),
                'itemSubtotal' => $order->getItemSubtotal(),
                'fields' => $order->getSerializedFieldValues(),
                'lineItems' => $lineItems,
            ],
            'origin' => PostieHelper::getAddressLines(Postie::getStoreShippingAddress($order)),
            'destination' => PostieHelper::getAddressLines($shippingAddress),
            // The phone number sent to carriers can come from a custom field on the address, which isn't an address line
            'destinationPhone' => $shippingAddress ? ShippyHelper::toAddress($order, $shippingAddress)->getPhone() : '',
            'units' => [
                'dimension' => $commerceSettings->dimensionUnits,
                'weight' => $commerceSettings->weightUnits,
            ],
            'providers' => $providerConfigs,
        ];

        $event = new ModifyRateFingerprintEvent([
            'order' => $order,
            'fingerprintData' => $data,
        ]);

        if ($this->hasEventHandlers(self::EVENT_MODIFY_RATE_FINGERPRINT)) {
            $this->trigger(self::EVENT_MODIFY_RATE_FINGERPRINT, $event);
        }

        return $event->fingerprintData;
    }

    /**
     * A fingerprint without the order's email and custom fields, or the name on the address, which carriers don't price. The
     * fields with the customer's phone number, which carriers are sent, and anything added by the `modifyRateFingerprint`
     * event are still included.
     */
    private function _getQuoteFingerprint(array $fingerprintData, array $providers): string
    {
        // The totals count items that aren't in the quote, such as donations. The items that are have their own amounts.
        unset($fingerprintData['order']['totalQty'], $fingerprintData['order']['totalWeight'], $fingerprintData['order']['itemSubtotal']);

        // Carriers aren't sent these, and customers can add a tax ID with their payment details
        foreach (['dependentLocality', 'sortingCode', 'organizationTaxId', 'latitude', 'longitude', 'status'] as $attribute) {
            unset($fingerprintData['destination'][$attribute]);
        }

        $phoneFields = [Postie::$plugin->getSettings()->phoneField];

        // UPS has its own setting
        foreach ($providers as $provider) {
            $phoneFields[] = property_exists($provider, 'phoneField') ? $provider->phoneField : null;
        }

        // An item's name and SKU aren't sent to carriers. Commerce refreshes them from the product, so they change with the
        // site's language or when the product is edited.
        foreach (array_keys($fingerprintData['order']['lineItems'] ?? []) as $key) {
            unset($fingerprintData['order']['lineItems'][$key]['sku'], $fingerprintData['order']['lineItems'][$key]['description']);
        }

        // Commerce loads an order's items newest first, but the order editor adds new ones to the end
        if (is_array($fingerprintData['order']['lineItems'] ?? null)) {
            usort($fingerprintData['order']['lineItems'], fn($a, $b) => ($a['uid'] ?? '') <=> ($b['uid'] ?? ''));
        }

        $orderFields = $fingerprintData['order']['fields'] ?? [];
        $fingerprintData['order']['fields'] = array_intersect_key($orderFields, array_flip(array_filter($phoneFields)));

        unset($fingerprintData['order']['email']);

        // Commerce titles an address by what it's used for, and changes that while saving an order whose billing address is
        // the same as its shipping address. The full name is empty until the address is saved when it's given in parts.
        unset($fingerprintData['destination']['title'], $fingerprintData['destination']['fullName']);

        return $this->_hashFingerprintData($fingerprintData);
    }

    /**
     * Leaves out values that Commerce fills in or changes while it saves an order, and that carriers don't price. Otherwise
     * the order stops matching rates fetched earlier in the same request, and the carriers are asked for them again.
     */
    private function _removeUnsavedFingerprintData(array $fingerprintData): array
    {
        unset($fingerprintData['destination']['title'], $fingerprintData['destination']['fullName']);

        // The item's UID identifies it, and is there from the start
        foreach (array_keys($fingerprintData['order']['lineItems'] ?? []) as $key) {
            unset($fingerprintData['order']['lineItems'][$key]['id']);
        }

        return $fingerprintData;
    }

    private function _normalizeFingerprintValue(mixed $value, bool $parseEnv = false): mixed
    {
        if (is_array($value)) {
            if (!array_is_list($value)) {
                ksort($value);
            }

            foreach ($value as $key => $item) {
                $value[$key] = $this->_normalizeFingerprintValue($item, $parseEnv);
            }

            return $value;
        }

        if (is_string($value)) {
            return $parseEnv ? App::parseEnv($value) : $value;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format(DateTimeInterface::ATOM);
        }

        if ($value instanceof Stringable) {
            return (string)$value;
        }

        if (is_object($value)) {
            return get_class($value);
        }

        return $value;
    }

    private function _hashFingerprintData(array $data, bool $parseEnv = false): string
    {
        $normalizedData = $this->_normalizeFingerprintValue($data, $parseEnv);
        $encodedData = Json::encode($normalizedData, JSON_PRESERVE_ZERO_FRACTION);

        return hash('sha256', Craft::$app->getSecurity()->hashData($encodedData));
    }

    private function _getCachedRateEntry(string $cacheKey, string $fingerprint, ?string $quoteFingerprint = null): ?array
    {
        $cached = Craft::$app->getCache()->get($cacheKey);

        if (!is_array($cached)) {
            return null;
        }

        $matches = ($cached['fingerprint'] ?? null) === $fingerprint || ($quoteFingerprint !== null && ($cached['quoteFingerprint'] ?? null) === $quoteFingerprint);

        if (!$matches || ($cached['version'] ?? null) !== self::RATE_CACHE_VERSION || !is_int($cached['expiresAt'] ?? null) || $cached['expiresAt'] <= time() || empty($cached['rates']) || !is_array($cached['rates'])) {
            return null;
        }

        return [
            'rates' => $cached['rates'],
            'expiresAt' => $cached['expiresAt'],
            'retryAt' => $cached['retryAt'] ?? $cached['expiresAt'],
        ];
    }

    private function _getChosenRates(Order $order, string $quoteFingerprint): array
    {
        if ($order->isCompleted || !$order->shippingMethodHandle) {
            return [];
        }

        $cached = Craft::$app->getCache()->get(self::CHOSEN_RATES_PREFIX . $order->uid);

        if (!is_array($cached) || ($cached['version'] ?? null) !== self::RATE_CACHE_VERSION || ($cached['quoteFingerprint'] ?? null) !== $quoteFingerprint || ($cached['shippingMethodHandle'] ?? null) !== $order->shippingMethodHandle || !is_array($cached['rates'] ?? null)) {
            return [];
        }

        return $cached['rates'];
    }

    /**
     * Whether the carrier couldn't be reached or had a problem of its own, rather than having no rates for the order or
     * rejecting the request, which asking again won't change.
     */
    private function _hasTemporaryFailure(RateResponse $response): bool
    {
        foreach ($response->getFailures() as $failure) {
            $statusCode = $failure->getStatusCode();

            if ($failure->getCategory() === Failure::CATEGORY_TRANSPORT || $statusCode >= 500 || in_array($statusCode, [408, 429], true)) {
                return true;
            }
        }

        return false;
    }

    private function _memoizeRates(Order $order, string $fingerprint, array $rates, int $expiresAt, ?string $quoteFingerprint = null): void
    {
        $this->_availableShippingMethods ??= new WeakMap();
        $this->_availableShippingMethods[$order] = [
            'fingerprint' => $fingerprint,
            'rates' => $rates,
            'expiresAt' => $expiresAt,
            'quoteFingerprint' => $quoteFingerprint,
        ];
    }

    private function _createRateData(array $shippingMethods): array
    {
        $rateData = [];

        foreach ($shippingMethods as $shippingMethod) {
            $data = $this->createShippingMethodData($shippingMethod);

            if ($data['providerHandle'] && $data['serviceCode']) {
                $rateData[] = $data;
            }
        }

        return $rateData;
    }

    private function _createShippingMethodsFromData(array $rateData, bool $fromCache = false): array
    {
        $shippingMethods = [];

        foreach ($rateData as $data) {
            if (!is_array($data)) {
                continue;
            }

            $shippingMethod = $this->createShippingMethodFromData($data);

            if (!$shippingMethod) {
                continue;
            }

            if ($fromCache) {
                Postie::debugPaneLog('{provider}: Fetched rate `{rate}` for service `{service}` from cache.', [
                    'provider' => $shippingMethod->provider->name,
                    'service' => $shippingMethod->handle,
                    'rate' => $shippingMethod->rate,
                ]);
            }

            $shippingMethods[] = $shippingMethod;
        }

        return $shippingMethods;
    }

    /**
     * Return the shipping method locked in at checkout for a completed order.
     *
     * Prefers the rate stored in `postie_rates`, then the checkout shipping-method cache,
     * then Commerce's `storedTotalShippingCost` for a matching Postie service handle.
     *
     * @return ShippingMethod[]
     */
    private function getShippingMethodsForCompletedOrder(Order $order): array
    {
        if (!$order->shippingMethodHandle) {
            return [];
        }

        $providersService = Postie::$plugin->getProviders();
        $storedRate = $this->_getStoredRateForOrder($order);

        if ($storedRate) {
            $provider = $storedRate->getProvider();

            if ($provider) {
                $shippingMethod = $providersService->getShippingMethodForService($provider, $storedRate->service);
                $shippingMethod->rate = (float)$storedRate->rate;
                $shippingMethod->rateOptions = $this->_rateOptionsFromStoredRate($storedRate);

                if (!$shippingMethod->name && $order->shippingMethodName) {
                    $shippingMethod->name = $order->shippingMethodName;
                }

                Postie::debugPaneLog('{provider}: Using stored rate `{rate}` for completed order service `{service}`.', [
                    'provider' => $provider->name,
                    'service' => $shippingMethod->handle,
                    'rate' => $shippingMethod->rate,
                ]);

                return [$shippingMethod];
            }
        }

        // Fall back to the shipping method cached during checkout, if still available
        $cacheKey = 'postie-shipping-method:' . $order->uid;
        $cachedShippingMethod = Craft::$app->getCache()->get($cacheKey);

        if ($cachedShippingMethod instanceof ShippingMethod) {
            $cachedShippingMethod = $this->createShippingMethodFromData($this->createShippingMethodData($cachedShippingMethod));
        } elseif (is_array($cachedShippingMethod)) {
            $cachedShippingMethod = $this->createShippingMethodFromData($cachedShippingMethod);
        }

        if ($cachedShippingMethod instanceof ShippingMethod && $cachedShippingMethod->handle === $order->shippingMethodHandle) {
            Postie::debugPaneLog('{provider}: Using checkout-cached rate `{rate}` for completed order service `{service}`.', [
                'provider' => $cachedShippingMethod->provider->name ?? 'Postie',
                'service' => $cachedShippingMethod->handle,
                'rate' => $cachedShippingMethod->rate,
            ]);

            return [$cachedShippingMethod];
        }

        // Last resort: resolve the Postie service from the order handle and use Commerce's stored shipping total
        foreach ($providersService->getAllEnabledProviders() as $provider) {
            if (!isset($provider->services[$order->shippingMethodHandle])) {
                continue;
            }

            $shippingMethod = $providersService->getShippingMethodForService($provider, $order->shippingMethodHandle);
            $shippingMethod->rate = (float)$order->storedTotalShippingCost;
            $shippingMethod->rateOptions = [];

            if (!$shippingMethod->name && $order->shippingMethodName) {
                $shippingMethod->name = $order->shippingMethodName;
            }

            Postie::debugPaneLog('{provider}: Using order storedTotalShippingCost `{rate}` for completed order service `{service}`.', [
                'provider' => $provider->name,
                'service' => $shippingMethod->handle,
                'rate' => $shippingMethod->rate,
            ]);

            return [$shippingMethod];
        }

        Postie::debugPaneLog('No locked Postie shipping method found for completed order `{number}`.', [
            'number' => $order->number,
        ]);

        return [];
    }

    private function _getStoredRateForOrder(Order $order): ?Rate
    {
        $rates = Postie::$plugin->getRates()->getRatesByOrderId((int)$order->id);

        if (!$rates) {
            return null;
        }

        // Rates without a service only hold a pickup point chosen before the order was complete
        $rates = array_values(array_filter($rates, fn(Rate $rate) => (bool)$rate->service));

        foreach ($rates as $rate) {
            if ($rate->service === $order->shippingMethodHandle) {
                return $rate;
            }
        }

        // Orders should only have one Postie rate, so fall back to the latest saved row
        return end($rates) ?: null;
    }

    private function _rateOptionsFromStoredRate(Rate $rate): array
    {
        $response = $rate->response;

        if (is_string($response) && $response !== '') {
            $response = Json::decodeIfJson($response);
        }

        return is_array($response) ? $response : [];
    }
}
