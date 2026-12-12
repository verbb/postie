<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use craft\commerce\elements\Order;

use verbb\shippy\carriers\NovaPost as NovaPostCarrier;
use verbb\shippy\models\Shipment;

class NovaPost extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'Nova Post');
    }

    public static function getCarrierClass(): string
    {
        return NovaPostCarrier::class;
    }


    // Properties
    // =========================================================================

    public ?string $apiKey = null;
    public string $payerType = NovaPostCarrier::PAYER_SENDER;
    public ?string $payerContractNumber = null;
    public ?string $senderDivision = null;
    public ?string $companyTin = null;
    public ?string $senderPhone = null;
    public ?string $phoneField = null;


    // Public Methods
    // =========================================================================

    public function getApiKey(): ?string
    {
        return App::parseEnv($this->apiKey);
    }

    public function getPayerContractNumber(): ?string
    {
        return App::parseEnv($this->payerContractNumber);
    }

    public function getSenderDivision(): ?string
    {
        return App::parseEnv($this->senderDivision);
    }

    public function getCompanyTin(): ?string
    {
        return App::parseEnv($this->companyTin);
    }

    public function getSenderPhone(): ?string
    {
        return App::parseEnv($this->senderPhone);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['apiKey'], 'required', 'when' => function($model) {
            return $model->enabled;
        }];

        $rules[] = [['payerType'], 'in', 'range' => array_column($this->getPayerTypeOptions(), 'value')];

        // Nova Post bills a third person by their contract
        $rules[] = [['payerContractNumber'], 'required', 'when' => function($model) {
            return $model->enabled && $model->payerType === NovaPostCarrier::PAYER_THIRD_PERSON;
        }];

        return $rules;
    }

    public function getPayerTypeOptions(): array
    {
        return [
            ['label' => Craft::t('postie', 'Sender'), 'value' => NovaPostCarrier::PAYER_SENDER],
            ['label' => Craft::t('postie', 'Recipient'), 'value' => NovaPostCarrier::PAYER_RECIPIENT],
            ['label' => Craft::t('postie', 'Third person'), 'value' => NovaPostCarrier::PAYER_THIRD_PERSON],
        ];
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();
        $config['apiKey'] = $this->getApiKey();
        $config['payerType'] = $this->payerType;
        $config['payerContractNumber'] = $this->getPayerContractNumber() ?: null;
        $config['senderDivision'] = $this->getSenderDivision() ?: null;
        $config['companyTin'] = $this->getCompanyTin() ?: null;

        return $config;
    }

    public function prepareForShippy(Shipment $shipment, Order $order, array $lineItems = []): void
    {
        parent::prepareForShippy($shipment, $order, $lineItems);

        // Addresses have no phone number, which Nova Post needs for labels
        if ($senderPhone = $this->getSenderPhone()) {
            $shipment->getFrom()->setPhone($senderPhone);
        }

        // The field may have been removed from orders since it was chosen
        if ($this->phoneField && $order->getFieldLayout()?->getFieldByHandle($this->phoneField)) {
            $shipment->getTo()->setPhone((string)$order->getFieldValue($this->phoneField));
        }

        // Without it, Nova Post gets the first package's box name as the order number. It takes up to 50 characters
        $shipment->setLabelOptions(array_merge($shipment->getLabelOptions(), [
            'clientOrder' => mb_substr($order->reference ?: $order->getShortNumber(), 0, 50),
        ]));
    }

    public function getPhoneFieldOptions(): array
    {
        $options = [
            ['label' => Craft::t('postie', 'Select an option'), 'value' => ''],
        ];

        foreach (Craft::$app->getFields()->getLayoutByType(Order::class)->getCustomFields() as $field) {
            $options[] = ['label' => $field->name, 'value' => $field->handle];
        }

        return $options;
    }

    public function getTestingOriginAddress(): Address
    {
        return new Address([
            'addressLine1' => 'Plac Zamkowy 4',
            'locality' => 'Warszawa',
            'postalCode' => '00-277',
            'countryCode' => 'PL',
        ]);
    }

    public function getTestingDestinationAddress(): Address
    {
        return new Address([
            'addressLine1' => 'Rynek Główny 1',
            'locality' => 'Kraków',
            'postalCode' => '31-042',
            'countryCode' => 'PL',
        ]);
    }
}
