<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;
use verbb\postie\helpers\TestingHelper;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use craft\commerce\elements\Order;

use verbb\shippy\carriers\GLSGroup as GLSGroupCarrier;
use verbb\shippy\models\LabelResponse;

class GLSGroup extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'GLS Group');
    }

    public static function getCarrierClass(): string
    {
        return GLSGroupCarrier::class;
    }

    public static function supportsPriceTable(): bool
    {
        return true;
    }


    // Properties
    // =========================================================================

    public ?string $clientId = null;
    public ?string $clientSecret = null;
    public ?string $contactId = null;
    public ?string $apiUrl = null;
    public ?string $username = null;
    public ?string $password = null;
    public bool $sendShipperAddress = false;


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

    public function getContactId(): ?string
    {
        return App::parseEnv($this->contactId);
    }

    public function getApiUrl(): ?string
    {
        return App::parseEnv($this->apiUrl);
    }

    public function getUsername(): ?string
    {
        return App::parseEnv($this->username);
    }

    public function getPassword(): ?string
    {
        return App::parseEnv($this->password);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        // Rates need no credentials, but a half-entered pair never works. A web backend replaces the client ID and secret
        $rules[] = [['clientId', 'clientSecret'], 'required', 'when' => function($model) {
            return $model->enabled && !$model->apiUrl && ($model->clientId || $model->clientSecret);
        }];

        $rules[] = [['apiUrl', 'username', 'password'], 'required', 'when' => function($model) {
            return $model->enabled && ($model->apiUrl || $model->username || $model->password);
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();

        // Blank settings are left unset, so Shippy never sends GLS a request without credentials
        $config['clientId'] = $this->getClientId() ?: null;
        $config['clientSecret'] = $this->getClientSecret() ?: null;
        $config['contactId'] = $this->getContactId() ?: null;
        $config['apiUrl'] = $this->getApiUrl() ?: null;
        $config['username'] = $this->getUsername() ?: null;
        $config['password'] = $this->getPassword() ?: null;
        $config['middleware'] = 'Postie';
        $config['sendShipperAddress'] = $this->sendShipperAddress;

        return $config;
    }

    public function getLabels(Order $order, string $serviceCode, array $lineItems = []): ?LabelResponse
    {
        // Stores that only quote rates have no credentials, so say which settings labels need
        if (!$this->getCarrier()->canCreateLabels()) {
            return new LabelResponse([
                'errors' => [Craft::t('postie', 'GLS Group labels need a Contact ID, with either a Client ID and Client Secret or a web backend’s URL, Username and Password.')],
            ]);
        }

        return parent::getLabels($order, $serviceCode, $lineItems);
    }

    public function getTestingOriginAddress(): Address
    {
        return TestingHelper::getTestAddress('DE', ['locality' => 'Berlin']);
    }

    public function getTestingDestinationAddress(): Address
    {
        return TestingHelper::getTestAddress('DE', ['locality' => 'München']);
    }
}
