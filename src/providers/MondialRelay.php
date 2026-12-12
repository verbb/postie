<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;
use verbb\postie\helpers\TestingHelper;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use verbb\shippy\carriers\MondialRelay as MondialRelayCarrier;

/**
 * Mondial Relay has two APIs with separate credentials. The Merchant ID and Private Key are for pickup points and
 * tracking, and the API Login, API Password and Customer ID are for labels. A merchant can use either set on its own.
 */
class MondialRelay extends Provider
{
    // Constants
    // =========================================================================

    public const COLLECTION_MODE_MERCHANT = 'CCC';
    public const COLLECTION_MODE_POINT_RELAIS = 'REL';


    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'Mondial Relay');
    }

    public static function getCarrierClass(): string
    {
        return MondialRelayCarrier::class;
    }

    public static function supportsPriceTable(): bool
    {
        return true;
    }


    // Properties
    // =========================================================================

    public ?string $merchantId = null;
    public ?string $privateKey = null;
    public ?string $apiLogin = null;
    public ?string $apiPassword = null;
    public ?string $customerId = null;
    public ?string $culture = 'fr-FR';
    public ?string $collectionMode = self::COLLECTION_MODE_MERCHANT;
    public ?string $collectionLocation = null;


    // Public Methods
    // =========================================================================

    public function getMerchantId(): ?string
    {
        return App::parseEnv($this->merchantId);
    }

    public function getPrivateKey(): ?string
    {
        return App::parseEnv($this->privateKey);
    }

    public function getApiLogin(): ?string
    {
        return App::parseEnv($this->apiLogin);
    }

    public function getApiPassword(): ?string
    {
        return App::parseEnv($this->apiPassword);
    }

    public function getCustomerId(): ?string
    {
        return App::parseEnv($this->customerId);
    }

    public function getCulture(): ?string
    {
        return App::parseEnv($this->culture);
    }

    public function getCollectionLocation(): ?string
    {
        return App::parseEnv($this->collectionLocation);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        // Rates need no credentials, so each set is only required in full once part of it is entered
        $rules[] = [['merchantId', 'privateKey'], 'required', 'when' => function($model) {
            return $model->enabled && ($model->merchantId || $model->privateKey);
        }];

        $rules[] = [['apiLogin', 'apiPassword', 'customerId'], 'required', 'when' => function($model) {
            return $model->enabled && ($model->apiLogin || $model->apiPassword || $model->customerId);
        }];

        $rules[] = [['collectionLocation'], 'required', 'when' => function($model) {
            return $model->enabled && $model->collectionMode === self::COLLECTION_MODE_POINT_RELAIS;
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();
        $config['merchantId'] = $this->getMerchantId();
        $config['privateKey'] = $this->getPrivateKey();
        $config['apiLogin'] = $this->getApiLogin();
        $config['apiPassword'] = $this->getApiPassword();
        $config['customerId'] = $this->getCustomerId();
        $config['culture'] = $this->getCulture() ?: 'fr-FR';

        return $config;
    }

    public function getLabelOptions(): array
    {
        $options = parent::getLabelOptions();

        if ($this->collectionMode === self::COLLECTION_MODE_POINT_RELAIS) {
            $options['collectionMode'] = $this->collectionMode;
            $options['collectionLocation'] = $this->getCollectionLocation();
        }

        return $options;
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
