<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;
use verbb\postie\helpers\TestingHelper;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use verbb\shippy\carriers\CouriersPlease as CouriersPleaseCarrier;

class CouriersPlease extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'CouriersPlease');
    }

    public static function getCarrierClass(): string
    {
        return CouriersPleaseCarrier::class;
    }


    // Properties
    // =========================================================================

    public ?string $accountNumber = null;
    public ?string $apiKey = null;


    // Public Methods
    // =========================================================================

    public function getAccountNumber(): ?string
    {
        return App::parseEnv($this->accountNumber);
    }

    public function getApiKey(): ?string
    {
        return App::parseEnv($this->apiKey);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['accountNumber', 'apiKey'], 'required', 'when' => function($model) {
            return $model->enabled;
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();
        $config['accountNumber'] = $this->getAccountNumber();
        $config['apiKey'] = $this->getApiKey();

        return $config;
    }

    public function getTestingOriginAddress(): Address
    {
        return TestingHelper::getTestAddress('AU', ['administrativeArea' => 'VIC']);
    }

    public function getTestingDestinationAddress(): Address
    {
        return TestingHelper::getTestAddress('AU', ['administrativeArea' => 'TAS']);
    }

}
