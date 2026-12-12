<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;
use verbb\postie\helpers\TestingHelper;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use craft\commerce\elements\Order;

use verbb\shippy\carriers\DHLParcelBenelux as DHLParcelBeneluxCarrier;

class DHLParcelBenelux extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'DHL Parcel Benelux');
    }

    public static function getCarrierClass(): string
    {
        return DHLParcelBeneluxCarrier::class;
    }

    public static function supportsPriceTable(): bool
    {
        return true;
    }


    // Properties
    // =========================================================================

    public ?string $userId = null;
    public ?string $apiKey = null;
    public ?string $accountId = null;

    private int $maxWeight = 31000; // 31kg


    // Public Methods
    // =========================================================================

    public function getUserId(): ?string
    {
        return App::parseEnv($this->userId);
    }

    public function getApiKey(): ?string
    {
        return App::parseEnv($this->apiKey);
    }

    public function getAccountId(): ?string
    {
        return App::parseEnv($this->accountId);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        // Only labels need credentials, and they need all three
        $rules[] = [['userId', 'apiKey', 'accountId'], 'required', 'when' => function($model) {
            return $model->enabled && ($model->userId || $model->apiKey || $model->accountId);
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();
        $config['userId'] = $this->getUserId();
        $config['apiKey'] = $this->getApiKey();
        $config['accountId'] = $this->getAccountId();

        return $config;
    }

    public function getMaxPackageWeight(Order $order): ?int
    {
        return $this->maxWeight;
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
