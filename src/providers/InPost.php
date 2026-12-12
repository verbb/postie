<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;
use verbb\postie\helpers\TestingHelper;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use verbb\shippy\carriers\InPost as InPostCarrier;

class InPost extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'InPost');
    }

    public static function getCarrierClass(): string
    {
        return InPostCarrier::class;
    }

    public static function supportsPriceTable(): bool
    {
        return true;
    }


    // Properties
    // =========================================================================

    public ?string $clientId = null;
    public ?string $clientSecret = null;
    public ?string $organizationId = null;
    public ?string $sendingMethod = InPostCarrier::SENDING_METHOD_ANY_POINT;
    public ?string $senderRegion = null;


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

    public function getOrganizationId(): ?string
    {
        return App::parseEnv($this->organizationId);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        // Rates only need the price table, so credentials are only required alongside each other
        $rules[] = [['clientId', 'clientSecret'], 'required', 'when' => function($model) {
            return $model->enabled && ($model->clientId || $model->clientSecret || $model->organizationId);
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();
        $config['clientId'] = $this->getClientId();
        $config['clientSecret'] = $this->getClientSecret();
        $config['organizationId'] = $this->getOrganizationId();
        $config['sendingMethod'] = $this->sendingMethod ?: InPostCarrier::SENDING_METHOD_ANY_POINT;
        $config['senderRegion'] = $this->senderRegion ?: null;

        return $config;
    }

    public function getTestingOriginAddress(): Address
    {
        return TestingHelper::getTestAddress('GB', ['locality' => 'London']);
    }

    public function getTestingDestinationAddress(): Address
    {
        return TestingHelper::getTestAddress('GB', ['locality' => 'Glasgow']);
    }
}
