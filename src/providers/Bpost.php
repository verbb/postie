<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use craft\commerce\elements\Order;

use verbb\shippy\carriers\Bpost as BpostCarrier;
use verbb\shippy\models\LabelResponse;

class Bpost extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'bpost');
    }

    public static function getCarrierClass(): string
    {
        return BpostCarrier::class;
    }

    public static function supportsPriceTable(): bool
    {
        return true;
    }


    // Properties
    // =========================================================================

    public ?string $accountId = null;
    public ?string $passphrase = null;
    public ?string $trackingPassword = null;
    public ?string $geoLocatorApiKey = null;
    public ?string $costCenter = null;
    public string $language = 'EN';
    public string $labelFormat = 'PDF';
    public string $labelSize = 'A6';


    // Public Methods
    // =========================================================================

    public function getAccountId(): ?string
    {
        return App::parseEnv($this->accountId);
    }

    public function getPassphrase(): ?string
    {
        return App::parseEnv($this->passphrase);
    }

    public function getTrackingPassword(): ?string
    {
        return App::parseEnv($this->trackingPassword);
    }

    public function getGeoLocatorApiKey(): ?string
    {
        return App::parseEnv($this->geoLocatorApiKey);
    }

    public function getCostCenter(): ?string
    {
        return App::parseEnv($this->costCenter);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        // Rates need no credentials, but each bpost API needs the account ID along with its own
        $rules[] = [['accountId'], 'required', 'when' => function($model) {
            return $model->enabled && ($model->passphrase || $model->trackingPassword || $model->geoLocatorApiKey);
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();

        // Blank settings are left unset, so Shippy never sends bpost a request without credentials
        $config['accountId'] = $this->getAccountId() ?: null;
        $config['passphrase'] = $this->getPassphrase() ?: null;
        $config['trackingPassword'] = $this->getTrackingPassword() ?: null;
        $config['geoLocatorApiKey'] = $this->getGeoLocatorApiKey() ?: null;
        $config['costCenter'] = $this->getCostCenter() ?: null;
        $config['language'] = $this->language;
        $config['labelFormat'] = $this->labelFormat;
        $config['labelSize'] = $this->labelSize;

        return $config;
    }

    public function getLabels(Order $order, string $serviceCode, array $lineItems = []): ?LabelResponse
    {
        // Stores that only quote rates have no credentials, so say which settings labels need
        if (!$this->getCarrier()->canCreateLabels()) {
            return new LabelResponse([
                'errors' => [Craft::t('postie', 'bpost labels need an Account ID and Passphrase.')],
            ]);
        }

        return parent::getLabels($order, $serviceCode, $lineItems);
    }

    public function getLanguageOptions(): array
    {
        return [
            ['label' => Craft::t('postie', 'English'), 'value' => 'EN'],
            ['label' => Craft::t('postie', 'Dutch'), 'value' => 'NL'],
            ['label' => Craft::t('postie', 'French'), 'value' => 'FR'],
            ['label' => Craft::t('postie', 'German'), 'value' => 'DE'],
        ];
    }

    public function getTestingOriginAddress(): Address
    {
        return new Address([
            'firstName' => 'Testing',
            'lastName' => 'Name',
            'organization' => 'Test Company',
            'addressLine1' => 'Rue de la Loi 16',
            'locality' => 'Bruxelles',
            'postalCode' => '1000',
            'countryCode' => 'BE',
        ]);
    }

    public function getTestingDestinationAddress(): Address
    {
        return new Address([
            'firstName' => 'Testing',
            'lastName' => 'Name',
            'organization' => 'Test Company',
            'addressLine1' => 'Grote Markt 1',
            'locality' => 'Antwerpen',
            'postalCode' => '2000',
            'countryCode' => 'BE',
        ]);
    }
}
