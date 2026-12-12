<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;
use verbb\postie\helpers\TestingHelper;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use verbb\shippy\carriers\Chronopost as ChronopostCarrier;

class Chronopost extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'Chronopost');
    }

    public static function getCarrierClass(): string
    {
        return ChronopostCarrier::class;
    }

    public static function supportsPriceTable(): bool
    {
        return true;
    }


    // Properties
    // =========================================================================

    public ?string $accountNumber = null;
    public ?string $password = null;
    public ?string $subAccount = null;
    public bool $includeTax = true;
    public string $trackingLanguage = 'fr_FR';


    // Public Methods
    // =========================================================================

    public function getAccountNumber(): ?string
    {
        return App::parseEnv($this->accountNumber);
    }

    public function getPassword(): ?string
    {
        return App::parseEnv($this->password);
    }

    public function getSubAccount(): ?string
    {
        return App::parseEnv($this->subAccount);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        // A price table quotes rates without credentials, but a half-entered pair never works
        $rules[] = [['accountNumber', 'password'], 'required', 'when' => function($model) {
            return $model->enabled && ($model->accountNumber || $model->password || !$model->getPriceTableRows());
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();
        $config['accountNumber'] = $this->getAccountNumber() ?: null;
        $config['password'] = $this->getPassword() ?: null;
        $config['subAccount'] = $this->getSubAccount() ?: null;
        $config['includeTax'] = $this->includeTax;
        $config['trackingLanguage'] = $this->trackingLanguage;

        return $config;
    }

    public function getTrackingLanguageOptions(): array
    {
        return [
            ['label' => Craft::t('postie', 'French'), 'value' => 'fr_FR'],
            ['label' => Craft::t('postie', 'English'), 'value' => 'en_GB'],
        ];
    }

    public function getTestingOriginAddress(): Address
    {
        return TestingHelper::getTestAddress('FR', ['locality' => 'Paris']);
    }

    public function getTestingDestinationAddress(): Address
    {
        return TestingHelper::getTestAddress('FR', ['locality' => 'Nice']);
    }
}
