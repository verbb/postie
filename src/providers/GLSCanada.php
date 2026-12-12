<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;
use verbb\postie\helpers\TestingHelper;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use craft\commerce\elements\Order;

use verbb\shippy\carriers\GLSCanada as GLSCanadaCarrier;
use verbb\shippy\models\LabelResponse;

class GLSCanada extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'GLS Canada');
    }

    public static function getCarrierClass(): string
    {
        return GLSCanadaCarrier::class;
    }


    // Properties
    // =========================================================================

    public ?string $username = null;
    public ?string $password = null;
    public ?string $billingAccount = null;
    public ?string $labelType = null;


    // Public Methods
    // =========================================================================

    public function getUsername(): ?string
    {
        return App::parseEnv($this->username);
    }

    public function getPassword(): ?string
    {
        return App::parseEnv($this->password);
    }

    public function getBillingAccount(): ?string
    {
        return App::parseEnv($this->billingAccount);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['username', 'password'], 'required', 'when' => function($model) {
            return $model->enabled;
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();
        $config['username'] = $this->getUsername();
        $config['password'] = $this->getPassword();
        $config['billingAccount'] = $this->getBillingAccount() ?: null;

        return $config;
    }

    public function getLabels(Order $order, string $serviceCode, array $lineItems = []): ?LabelResponse
    {
        // Rates and tracking work without a billing account, so say what labels need
        if (!$this->getBillingAccount()) {
            return new LabelResponse([
                'errors' => [Craft::t('postie', 'GLS Canada labels need a Billing Account.')],
            ]);
        }

        return parent::getLabels($order, $serviceCode, $lineItems);
    }

    public function getLabelOptions(): array
    {
        $options = parent::getLabelOptions();

        if ($this->labelType) {
            $options['labelType'] = $this->labelType;
        }

        return $options;
    }

    public function getLabelTypeOptions(): array
    {
        return [
            ['label' => Craft::t('postie', 'GLS Canada’s default'), 'value' => ''],
            ['label' => Craft::t('postie', '4 × 5 inches'), 'value' => 'FourByFive'],
            ['label' => Craft::t('postie', '4 × 5 inches, peel-off'), 'value' => 'FourByFivePeel'],
            ['label' => Craft::t('postie', '8.5 × 11 inches'), 'value' => 'EightFiveByEleven'],
        ];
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
