<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;
use verbb\postie\helpers\TestingHelper;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use verbb\shippy\carriers\RoyalMail as RoyalMailCarrier;

class RoyalMail extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'Royal Mail');
    }

    public static function getCarrierClass(): string
    {
        return RoyalMailCarrier::class;
    }

    public static function supportsPriceTable(): bool
    {
        return true;
    }


    // Properties
    // =========================================================================

    public ?string $clientId = null;
    public ?string $clientSecret = null;
    public ?string $clickAndDropApiKey = null;
    public ?string $ratesType = 'online';
    public bool $acceptTerms = true;
    public bool $checkCompensation = true;
    public bool $includeVat = true;
    public bool $useClickAndDropLabels = false;
    public array|string $clickAndDropServiceCodes = [];
    public bool $includeReturnsLabel = true;
    public ?string $clickAndDropShippingAccountName = null;
    public ?string $parcelforceShippingAccountName = null;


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

    public function getClickAndDropApiKey(): ?string
    {
        return App::parseEnv($this->clickAndDropApiKey);
    }

    /**
     * The Click & Drop account's service codes, keyed by Postie service handle. Services without a code are left out,
     * as Click & Drop uses the account's default for them.
     */
    public function getClickAndDropServiceCodes(): array
    {
        $serviceCodes = [];

        foreach ($this->getClickAndDropServiceCodeRows() as $row) {
            $serviceCodes[$row['service']] = (string)App::parseEnv($row['code']);
        }

        return array_filter($serviceCodes, fn($serviceCode) => $serviceCode !== '');
    }

    /**
     * The service code table's rows as a list, leaving out rows without a code. Editable tables post rows keyed by
     * their row ID.
     */
    public function getClickAndDropServiceCodeRows(): array
    {
        $rows = [];

        foreach ((array)$this->clickAndDropServiceCodes as $row) {
            if (!is_array($row)) {
                continue;
            }

            $service = trim((string)($row['service'] ?? ''));
            $code = trim((string)($row['code'] ?? ''));

            if ($service !== '' && $code !== '') {
                $rows[] = ['service' => $service, 'code' => $code];
            }
        }

        return $rows;
    }

    public function getClickAndDropShippingAccountName(): ?string
    {
        return App::parseEnv($this->clickAndDropShippingAccountName);
    }

    public function getParcelforceShippingAccountName(): ?string
    {
        return App::parseEnv($this->parcelforceShippingAccountName);
    }

    public function beforeSave(bool $isNew): bool
    {
        $this->clickAndDropServiceCodes = $this->getClickAndDropServiceCodeRows();

        return parent::beforeSave($isNew);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        // These are only for tracking, so a provider that creates Click & Drop labels can leave both blank
        $rules[] = [['clientId', 'clientSecret'], 'required', 'when' => function($model) {
            return $model->enabled && $model->getApiType() === self::API_SHIPPING && (!$model->useClickAndDropLabels || $model->clientId || $model->clientSecret);
        }];

        $rules[] = [['clickAndDropApiKey'], 'required', 'when' => function($model) {
            return $model->enabled && $model->useClickAndDropLabels && $model->getApiType() === self::API_SHIPPING;
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();
        $config['clientId'] = $this->getClientId();
        $config['clientSecret'] = $this->getClientSecret();
        $config['clickAndDropApiKey'] = $this->getClickAndDropApiKey();
        $config['ratesType'] = $this->ratesType;
        $config['acceptTerms'] = $this->acceptTerms;
        $config['checkCompensation'] = $this->checkCompensation;
        $config['includeVat'] = $this->includeVat;
        $config['useClickAndDropLabels'] = $this->useClickAndDropLabels;
        $config['clickAndDropServiceCodes'] = $this->getClickAndDropServiceCodes();
        $config['includeReturnsLabel'] = $this->includeReturnsLabel;
        $config['clickAndDropShippingAccountName'] = $this->getClickAndDropShippingAccountName() ?: null;
        $config['parcelforceShippingAccountName'] = $this->getParcelforceShippingAccountName() ?: null;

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
