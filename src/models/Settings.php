<?php
namespace verbb\postie\models;

use Craft;
use craft\base\Model;
use craft\elements\Address;
use craft\helpers\App;

use craft\commerce\Plugin as Commerce;
use craft\commerce\elements\Order;

class Settings extends Model
{
    // Properties
    // =========================================================================

    public string $pluginName = 'Postie';

    // Not typed `bool`, so Craft's settings typecasting keeps an env variable reference (`'$VAR'`) for the getters to parse
    public bool|string|null $enableCaching = true;
    public bool|string|null $enableRouteCheck = true;

    public int $rateCacheDuration = 3600;
    public int $maxPackingQuantity = 1000;
    public ?string $shippedOrderStatus = 'shipped';
    public ?string $partiallyShippedOrderStatus = 'partiallyShipped';
    public ?string $storePhone = null;
    public ?string $phoneField = null;

    public array $routesChecks = [
        '/{cpTrigger}/commerce/orders/\d+',
        '/{actionTrigger}/commerce/orders/refresh',
        '/{actionTrigger}/commerce/orders/get-shipping-method-options',
        '/shop/shipping',
        '/shop/checkout/shipping',
    ];


    // Public Methods
    // =========================================================================

    public function getEnableCaching(): bool
    {
        // A missing or unreadable value is off, as it was when this was typecast to `bool`
        return App::parseBooleanEnv($this->enableCaching) ?? false;
    }

    public function getEnableRouteCheck(): bool
    {
        // A missing or unreadable value is off, as it was when this was typecast to `bool`
        return App::parseBooleanEnv($this->enableRouteCheck) ?? false;
    }

    public function getRateCacheDuration(): int
    {
        return max(60, $this->rateCacheDuration);
    }

    public function getMaxPackingQuantity(): int
    {
        return max(1, $this->maxPackingQuantity);
    }

    public function hasMatchedRoute(): bool
    {
        $request = Craft::$app->getRequest();

        if ($request->getIsConsoleRequest()) {
            return false;
        }

        // Check the requested URL and the path Craft resolved from it, as action URLs can carry the path
        // in the query string (`index.php?p=admin/actions/...`) instead of the URL path.
        $paths = array_unique([
            explode('?', $request->url)[0],
            '/' . $request->getFullPath(),
        ]);

        // Craft allows no CP trigger when the control panel has its own domain, so its URLs don't start with one
        $cpTrigger = rtrim((string)Craft::$app->getConfig()->getGeneral()->cpTrigger, '/');

        foreach ($this->routesChecks as $url) {
            if ($cpTrigger === '') {
                $url = str_replace('/{cpTrigger}', '', $url);
            }

            $url = str_replace([
                '{cpTrigger}',
                '{actionTrigger}',
            ], [
                $cpTrigger,
                rtrim(Craft::$app->getConfig()->getGeneral()->actionTrigger, '/'),
            ], $url);

            foreach ($paths as $path) {
                // Escape slashes for regex, and allow a trailing slash for sites that use `addTrailingSlashesToUrls`
                if (preg_match('/' . str_replace('/', '\/', $url) . '\/?$/', $path, $matches)) {
                    return true;
                }
            }
        }

        return false;
    }

    public function getShippedOrderStatus(?int $storeId = null)
    {
        // No status selected means shipments leave the order status alone
        if (!$this->shippedOrderStatus) {
            return null;
        }

        return Commerce::getInstance()->getOrderStatuses()->getOrderStatusByHandle($this->shippedOrderStatus, $storeId);
    }

    public function getPartiallyShippedOrderStatus(?int $storeId = null)
    {
        // No status selected means shipments leave the order status alone
        if (!$this->partiallyShippedOrderStatus) {
            return null;
        }

        return Commerce::getInstance()->getOrderStatuses()->getOrderStatusByHandle($this->partiallyShippedOrderStatus, $storeId);
    }

    public function getStorePhone(): ?string
    {
        return App::parseEnv($this->storePhone);
    }

    /**
     * The custom fields on addresses and orders, which can hold a customer's phone number.
     */
    public function getPhoneFieldOptions(): array
    {
        $options = [
            '' => [
                'label' => Craft::t('postie', 'Select an option'),
                'value' => '',
            ],
        ];

        foreach ([Address::class, Order::class] as $elementType) {
            foreach (Craft::$app->getFields()->getLayoutByType($elementType)->getCustomFields() as $field) {
                // Addresses are checked first, so a field that's on both is only listed once
                $options[$field->handle] ??= ['label' => $field->name, 'value' => $field->handle];
            }
        }

        return array_values($options);
    }

    public function getOrderStatusOptions(): array
    {
        $statuses = [];

        // The setting applies to every store, so list each handle once, whichever stores have it
        foreach (Commerce::getInstance()->getStores()->getAllStores() as $store) {
            foreach (Commerce::getInstance()->getOrderStatuses()->getAllOrderStatuses($store->id) as $orderStatus) {
                $statuses[$orderStatus->handle] ??= ['label' => $orderStatus->name, 'value' => $orderStatus->handle];
            }
        }

        return [
            ['label' => Craft::t('postie', 'Select an option'), 'value' => ''],
            ...array_values($statuses),
        ];
    }

    protected function defineRules(): array
    {
        $rules = parent::defineRules();
        $rules[] = [['pluginName'], 'trim'];
        $rules[] = [['pluginName'], 'required'];
        $rules[] = [['pluginName'], 'string', 'max' => 52];
        $rules[] = [['rateCacheDuration'], 'integer', 'min' => 60];
        $rules[] = [['maxPackingQuantity'], 'integer', 'min' => 1];

        return $rules;
    }

}
