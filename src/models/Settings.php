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
    public bool $enableCaching = true;
    public bool $enableRouteCheck = true;
    public ?string $shippedOrderStatus = 'shipped';
    public ?string $partiallyShippedOrderStatus = 'partiallyShipped';
    public ?string $storePhone = null;
    public ?string $phoneField = null;

    public array $routesChecks = [
        '/{cpTrigger}/commerce/orders/\d+',
        '/shop/shipping',
        '/shop/checkout/shipping',
    ];


    // Public Methods
    // =========================================================================

    public function getEnableCaching(): bool|string
    {
        return App::parseBooleanEnv($this->enableCaching);
    }

    public function getEnableRouteCheck(): bool|string
    {
        return App::parseBooleanEnv($this->enableRouteCheck);
    }

    public function hasMatchedRoute(): bool
    {
        if (Craft::$app->getRequest()->getIsConsoleRequest()) {
            return false;
        }

        foreach ($this->routesChecks as $url) {
            $url = str_replace(['{cpTrigger}'], [Craft::$app->getConfig()->getGeneral()->cpTrigger], $url);
            $url = str_replace('/', '\/', $url);
            $path = explode('?', Craft::$app->getRequest()->url)[0];

            if (preg_match('/^' . $url . '$/', $path, $matches)) {
                return true;
            }
        }

        return false;
    }

    public function getShippedOrderStatus()
    {
        return Commerce::getInstance()->getOrderStatuses()->getOrderStatusByHandle($this->shippedOrderStatus);
    }

    public function getPartiallyShippedOrderStatus()
    {
        return Commerce::getInstance()->getOrderStatuses()->getOrderStatusByHandle($this->partiallyShippedOrderStatus);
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
        $statuses = [
            [
                'label' => Craft::t('postie', 'Select an option'),
                'value' => '',
            ],
        ];

        $orderStatus = Commerce::getInstance()->getOrderStatuses()->getAllOrderStatuses();

        foreach ($orderStatus as $orderStatus) {
            $statuses[] = ['label' => $orderStatus->name, 'value' => $orderStatus->handle];
        }

        return $statuses;
    }

}
