<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;
use verbb\postie\helpers\TestingHelper;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use verbb\shippy\carriers\AmazonShipping as AmazonShippingCarrier;

class AmazonShipping extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'Amazon Shipping');
    }

    public static function getCarrierClass(): string
    {
        return AmazonShippingCarrier::class;
    }

    public static function getServiceList(): array
    {
        // Amazon's services are grouped by shipping business
        return array_merge(...array_values(parent::getServiceList()));
    }


    // Properties
    // =========================================================================

    public ?string $clientId = null;
    public ?string $clientSecret = null;
    public ?string $refreshToken = null;
    public ?string $shippingBusinessId = null;


    // Public Methods
    // =========================================================================

    public function getClientId(): ?string
    {
        return App::parseEnv($this->clientId);
    }

    public function getClientSecret(): ?string
    {
        return App::parseEnv($this->clientSecret);
    }

    public function getRefreshToken(): ?string
    {
        return App::parseEnv($this->refreshToken);
    }

    public function getShippingBusinessId(): ?string
    {
        return App::parseEnv($this->shippingBusinessId);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['clientId', 'clientSecret', 'refreshToken', 'shippingBusinessId'], 'required', 'when' => function($model) {
            return $model->enabled;
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();
        $config['clientId'] = $this->getClientId();
        $config['clientSecret'] = $this->getClientSecret();
        $config['refreshToken'] = $this->getRefreshToken();

        // Left unset when blank, so Shippy reports it missing instead of using Amazon's European servers
        $config['shippingBusinessId'] = $this->getShippingBusinessId() ?: null;

        return $config;
    }

    public function getShippingBusinessOptions(): array
    {
        // There's no default, as the wrong business uses another country's services and prices
        $options = [
            ['label' => Craft::t('postie', 'Select an option'), 'value' => ''],
        ];

        foreach (AmazonShippingCarrier::getShippingBusinesses() as $value => $label) {
            $options[] = ['label' => Craft::t('postie', $label), 'value' => $value];
        }

        return $options;
    }

    public function getTestingOriginAddress(): Address
    {
        // Each shipping business ships from its own country
        return match ($this->getShippingBusinessId()) {
            AmazonShippingCarrier::BUSINESS_UK => TestingHelper::getTestAddress('GB', ['locality' => 'Dunchurch']),
            AmazonShippingCarrier::BUSINESS_FR => TestingHelper::getTestAddress('FR', ['locality' => 'Paris']),
            AmazonShippingCarrier::BUSINESS_IT => new Address([
                'addressLine1' => 'Piazza del Campidoglio 1',
                'locality' => 'Roma',
                'postalCode' => '00186',
                'administrativeArea' => 'RM',
                'countryCode' => 'IT',
            ]),
            AmazonShippingCarrier::BUSINESS_ES => new Address([
                'addressLine1' => 'Calle de Montalbán 1',
                'locality' => 'Madrid',
                'postalCode' => '28014',
                'administrativeArea' => 'M',
                'countryCode' => 'ES',
            ]),
            default => TestingHelper::getTestAddress('US', ['locality' => 'Cupertino']),
        };
    }

    public function getTestingDestinationAddress(): Address
    {
        return match ($this->getShippingBusinessId()) {
            AmazonShippingCarrier::BUSINESS_UK => TestingHelper::getTestAddress('GB', ['locality' => 'Glasgow']),
            AmazonShippingCarrier::BUSINESS_FR => TestingHelper::getTestAddress('FR', ['locality' => 'Nice']),
            AmazonShippingCarrier::BUSINESS_IT => new Address([
                'addressLine1' => 'Piazza della Scala 2',
                'locality' => 'Milano',
                'postalCode' => '20121',
                'administrativeArea' => 'MI',
                'countryCode' => 'IT',
            ]),
            AmazonShippingCarrier::BUSINESS_ES => new Address([
                'addressLine1' => 'Plaça de Sant Jaume 1',
                'locality' => 'Barcelona',
                'postalCode' => '08002',
                'administrativeArea' => 'B',
                'countryCode' => 'ES',
            ]),
            default => TestingHelper::getTestAddress('US', ['locality' => 'Mountain View']),
        };
    }
}
