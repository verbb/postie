<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;
use verbb\postie\helpers\TestingHelper;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use verbb\shippy\carriers\Colissimo as ColissimoCarrier;

class Colissimo extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'Colissimo');
    }

    public static function getCarrierClass(): string
    {
        return ColissimoCarrier::class;
    }

    public static function supportsPriceTable(): bool
    {
        return true;
    }


    // Properties
    // =========================================================================

    public ?string $apiKey = null;
    public ?string $contractNumber = null;
    public ?string $password = null;
    public ?string $okapiKey = null;
    public ?string $commercialName = null;
    public bool $requireSignature = false;
    public string $trackingLanguage = 'fr_FR';


    // Public Methods
    // =========================================================================

    public function getApiKey(): ?string
    {
        return App::parseEnv($this->apiKey);
    }

    public function getContractNumber(): ?string
    {
        return App::parseEnv($this->contractNumber);
    }

    public function getPassword(): ?string
    {
        return App::parseEnv($this->password);
    }

    public function getOkapiKey(): ?string
    {
        return App::parseEnv($this->okapiKey);
    }

    public function getCommercialName(): ?string
    {
        return App::parseEnv($this->commercialName);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        // Rates need no credentials. The contract number and password only work as a pair, and the API key replaces both
        $rules[] = [['contractNumber', 'password'], 'required', 'when' => function($model) {
            return $model->enabled && !$model->apiKey && ($model->contractNumber || $model->password);
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();
        $config['apiKey'] = $this->getApiKey() ?: null;
        $config['contractNumber'] = $this->getContractNumber() ?: null;
        $config['password'] = $this->getPassword() ?: null;
        $config['okapiKey'] = $this->getOkapiKey() ?: null;
        $config['commercialName'] = $this->getCommercialName() ?: null;
        $config['requireSignature'] = $this->requireSignature;
        $config['trackingLanguage'] = $this->trackingLanguage;

        return $config;
    }

    public function getTrackingLanguageOptions(): array
    {
        return [
            ['label' => Craft::t('postie', 'French'), 'value' => 'fr_FR'],
            ['label' => Craft::t('postie', 'English'), 'value' => 'en_GB'],
            ['label' => Craft::t('postie', 'German'), 'value' => 'de_DE'],
            ['label' => Craft::t('postie', 'Spanish'), 'value' => 'es_ES'],
            ['label' => Craft::t('postie', 'Italian'), 'value' => 'it_IT'],
            ['label' => Craft::t('postie', 'Dutch'), 'value' => 'nl_NL'],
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
