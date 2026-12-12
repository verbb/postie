<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;
use verbb\postie\helpers\TestingHelper;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use craft\commerce\elements\Order;

use verbb\shippy\carriers\PostNL as PostNLCarrier;
use verbb\shippy\models\Address as ShippyAddress;
use verbb\shippy\models\LabelResponse;
use verbb\shippy\models\PickupPointResponse;

class PostNL extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'PostNL');
    }

    public static function getCarrierClass(): string
    {
        return PostNLCarrier::class;
    }

    public static function supportsPriceTable(): bool
    {
        return true;
    }


    // Properties
    // =========================================================================

    public ?string $apiKey = null;
    public ?string $customerNumber = null;
    public ?string $customerCode = null;


    // Public Methods
    // =========================================================================

    public function getApiKey(): ?string
    {
        return App::parseEnv($this->apiKey);
    }

    public function getCustomerNumber(): ?string
    {
        return App::parseEnv($this->customerNumber);
    }

    public function getCustomerCode(): ?string
    {
        return App::parseEnv($this->customerCode);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        // Rates need no credentials and tracking only needs the API key, but labels and pickup points need all three
        $rules[] = [['apiKey', 'customerNumber', 'customerCode'], 'required', 'when' => function($model) {
            return $model->enabled && ($model->customerNumber || $model->customerCode);
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();

        // Blank settings are left unset, so Shippy never sends PostNL a request without credentials
        $config['apiKey'] = $this->getApiKey() ?: null;
        $config['customerNumber'] = $this->getCustomerNumber() ?: null;
        $config['customerCode'] = $this->getCustomerCode() ?: null;

        return $config;
    }

    public function getLabels(Order $order, string $serviceCode, array $lineItems = []): ?LabelResponse
    {
        // Shippy throws an exception without credentials, which stores that only use PostNL's rates don't have
        if (!$this->getCarrier()->canCreateLabels()) {
            return new LabelResponse([
                'errors' => [Craft::t('postie', 'PostNL labels need an API Key, Customer Number and Customer Code.')],
            ]);
        }

        return parent::getLabels($order, $serviceCode, $lineItems);
    }

    public function getPickupPoints(ShippyAddress $address, array $options = []): PickupPointResponse
    {
        if (!$this->getCarrier()->canFetchPickupPoints()) {
            return new PickupPointResponse([
                'errors' => [Craft::t('postie', 'PostNL pickup points need an API Key, Customer Number and Customer Code.')],
            ]);
        }

        return parent::getPickupPoints($address, $options);
    }

    public function getTestingOriginAddress(): Address
    {
        return TestingHelper::getTestAddress('NL', ['locality' => 'Rotterdam']);
    }

    public function getTestingDestinationAddress(): Address
    {
        return TestingHelper::getTestAddress('NL', ['locality' => 'Amsterdam']);
    }
}
