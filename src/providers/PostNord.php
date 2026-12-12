<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use verbb\shippy\carriers\PostNord as PostNordCarrier;

class PostNord extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'PostNord');
    }

    public static function getCarrierClass(): string
    {
        return PostNordCarrier::class;
    }

    public static function supportsPriceTable(): bool
    {
        return true;
    }


    // Properties
    // =========================================================================

    public ?string $apiKey = null;
    public ?string $customerNumber = null;
    public ?string $applicationId = null;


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

    public function getApplicationId(): ?string
    {
        return App::parseEnv($this->applicationId);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        // Rates only need the price table, so the key is only required alongside the settings it's used with
        $rules[] = [['apiKey'], 'required', 'when' => function($model) {
            return $model->enabled && ($model->customerNumber || $model->applicationId);
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();
        $config['apiKey'] = $this->getApiKey();
        $config['customerNumber'] = $this->getCustomerNumber();
        $config['applicationId'] = $this->getApplicationId();

        return $config;
    }

    public function getTestingOriginAddress(): Address
    {
        return new Address([
            'addressLine1' => 'Hantverkargatan 1',
            'locality' => 'Stockholm',
            'postalCode' => '111 52',
            'countryCode' => 'SE',
        ]);
    }

    public function getTestingDestinationAddress(): Address
    {
        return new Address([
            'addressLine1' => 'Gustaf Adolfs torg 1',
            'locality' => 'Göteborg',
            'postalCode' => '411 10',
            'countryCode' => 'SE',
        ]);
    }
}
