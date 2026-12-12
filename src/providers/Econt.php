<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use craft\commerce\elements\Order;

use verbb\shippy\carriers\Econt as EcontCarrier;
use verbb\shippy\models\Shipment;

class Econt extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'Econt');
    }

    public static function getCarrierClass(): string
    {
        return EcontCarrier::class;
    }


    // Properties
    // =========================================================================

    public ?string $username = null;
    public ?string $password = null;
    public ?string $senderOfficeCode = null;
    public ?string $senderPhone = null;
    public ?string $phoneField = null;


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

    public function getSenderOfficeCode(): ?string
    {
        return App::parseEnv($this->senderOfficeCode);
    }

    public function getSenderPhone(): ?string
    {
        return App::parseEnv($this->senderPhone);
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
        $config['senderOfficeCode'] = $this->getSenderOfficeCode() ?: null;

        return $config;
    }

    public function prepareForShippy(Shipment $shipment, Order $order, array $lineItems = []): void
    {
        parent::prepareForShippy($shipment, $order, $lineItems);

        // Addresses have no phone number, which Econt needs for labels
        if ($senderPhone = $this->getSenderPhone()) {
            $shipment->getFrom()->setPhone($senderPhone);
        }

        // The field may have been removed from orders since it was chosen
        if ($this->phoneField && $order->getFieldLayout()?->getFieldByHandle($this->phoneField)) {
            $shipment->getTo()->setPhone((string)$order->getFieldValue($this->phoneField));
        }

        // Show the store's order reference on the Econt shipment
        $shipment->setLabelOptions(array_merge($shipment->getLabelOptions(), [
            'orderNumber' => $order->reference ?: $order->getShortNumber(),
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
            'addressLine1' => 'бул. Витоша 1',
            'locality' => 'София',
            'postalCode' => '1000',
            'countryCode' => 'BG',
        ]);
    }

    public function getTestingDestinationAddress(): Address
    {
        return new Address([
            'addressLine1' => 'пл. Свобода 6',
            'locality' => 'Русе',
            'postalCode' => '7000',
            'countryCode' => 'BG',
        ]);
    }
}
