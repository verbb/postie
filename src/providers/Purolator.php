<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;
use verbb\postie\helpers\TestingHelper;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use craft\commerce\elements\Order;

use verbb\shippy\carriers\Purolator as PurolatorCarrier;

class Purolator extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'Purolator');
    }

    public static function getCarrierClass(): string
    {
        return PurolatorCarrier::class;
    }


    // Properties
    // =========================================================================

    public ?string $clientId = null;
    public ?string $clientSecret = null;
    public ?string $apiKey = null;
    public ?string $accountNumber = null;
    public string $printerFormat = 'Regular';

    private int $maxWeight = 68000; // 68kg (150lb)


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

    public function getApiKey(): ?string
    {
        return App::parseEnv($this->apiKey);
    }

    public function getAccountNumber(): ?string
    {
        return App::parseEnv($this->accountNumber);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['clientId', 'clientSecret', 'apiKey', 'accountNumber'], 'required', 'when' => function($model) {
            return $model->enabled;
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();
        $config['clientId'] = $this->getClientId();
        $config['clientSecret'] = $this->getClientSecret();
        $config['apiKey'] = $this->getApiKey();
        $config['accountNumber'] = $this->getAccountNumber();

        return $config;
    }

    public function getLabelOptions(): array
    {
        $options = parent::getLabelOptions();
        $options['printerFormat'] = $this->printerFormat;

        return $options;
    }

    public function getPrinterFormatOptions(): array
    {
        return [
            ['label' => Craft::t('postie', 'Letter (8.5 × 11 inches)'), 'value' => 'Regular'],
            ['label' => Craft::t('postie', 'Thermal (4 × 6 inches)'), 'value' => 'Thermal'],
        ];
    }

    public function getMaxPackageWeight(Order $order): ?int
    {
        return $this->maxWeight;
    }

    public function getTestingOriginAddress(): Address
    {
        return TestingHelper::getTestAddress('CA', ['locality' => 'Toronto']);
    }

    public function getTestingDestinationAddress(): Address
    {
        return TestingHelper::getTestAddress('CA', ['locality' => 'Montreal']);
    }
}
