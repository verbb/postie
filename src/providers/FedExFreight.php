<?php
namespace verbb\postie\providers;

use verbb\postie\models\Box;
use verbb\postie\models\Item;

use Craft;
use craft\helpers\App;

use craft\commerce\elements\Order;

use PhpUnitsOfMeasure\PhysicalQuantity\Length;
use PhpUnitsOfMeasure\PhysicalQuantity\Mass;

use DVDoug\BoxPacker\Packer;

use verbb\shippy\carriers\FedExFreight as FedExFreightCarrier;
use verbb\shippy\models\Address;

class FedExFreight extends FedEx
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'FedEx Freight');
    }

    public static function getCarrierClass(): string
    {
        return FedExFreightCarrier::class;
    }

    public static function defineDefaultBoxes(): array
    {
        return [];
    }


    // Properties
    // =========================================================================

    public ?string $freightAccountNumber = null;
    public ?string $freightBillingStreetAddress = null;
    public ?string $freightBillingStreetAddress2 = null;
    public ?string $freightBillingCity = null;
    public ?string $freightBillingZipcode = null;
    public ?string $freightBillingStateCode = null;
    public ?string $freightBillingCountryCode = null;
    public ?string $freightShipperStreetAddress = null;
    public ?string $freightShipperStreetAddress2 = null;
    public ?string $freightShipperCity = null;
    public ?string $freightShipperZipcode = null;
    public ?string $freightShipperStateCode = null;
    public ?string $freightShipperCountryCode = null;
    public ?string $freightClass = null;
    public ?string $subPackagingType = null;

    private float $maxWeight = 68038.9; // 150lbs


    // Public Methods
    // =========================================================================

    public function getFreightAccountNumber(): ?string
    {
        return App::parseEnv($this->freightAccountNumber);
    }

    public function getFreightBillingStreetAddress(): ?string
    {
        return App::parseEnv($this->freightBillingStreetAddress);
    }

    public function getFreightBillingStreetAddress2(): ?string
    {
        return App::parseEnv($this->freightBillingStreetAddress2);
    }

    public function getFreightBillingCity(): ?string
    {
        return App::parseEnv($this->freightBillingCity);
    }

    public function getFreightBillingZipcode(): ?string
    {
        return App::parseEnv($this->freightBillingZipcode);
    }

    public function getFreightBillingStateCode(): ?string
    {
        return App::parseEnv($this->freightBillingStateCode);
    }

    public function getFreightBillingCountryCode(): ?string
    {
        return App::parseEnv($this->freightBillingCountryCode);
    }

    public function getFreightShipperStreetAddress(): ?string
    {
        return App::parseEnv($this->freightShipperStreetAddress);
    }

    public function getFreightShipperStreetAddress2(): ?string
    {
        return App::parseEnv($this->freightShipperStreetAddress2);
    }

    public function getFreightShipperCity(): ?string
    {
        return App::parseEnv($this->freightShipperCity);
    }

    public function getFreightShipperZipcode(): ?string
    {
        return App::parseEnv($this->freightShipperZipcode);
    }

    public function getFreightShipperStateCode(): ?string
    {
        return App::parseEnv($this->freightShipperStateCode);
    }

    public function getFreightShipperCountryCode(): ?string
    {
        return App::parseEnv($this->freightShipperCountryCode);
    }

    public function getFreightClassOptions(): array
    {
        // FedEx's freight classes, which follow the NMFC classes
        return [
            ['label' => Craft::t('postie', 'Class {class}', ['class' => '50']), 'value' => 'CLASS_050'],
            ['label' => Craft::t('postie', 'Class {class}', ['class' => '55']), 'value' => 'CLASS_055'],
            ['label' => Craft::t('postie', 'Class {class}', ['class' => '60']), 'value' => 'CLASS_060'],
            ['label' => Craft::t('postie', 'Class {class}', ['class' => '65']), 'value' => 'CLASS_065'],
            ['label' => Craft::t('postie', 'Class {class}', ['class' => '70']), 'value' => 'CLASS_070'],
            ['label' => Craft::t('postie', 'Class {class}', ['class' => '77.5']), 'value' => 'CLASS_077_5'],
            ['label' => Craft::t('postie', 'Class {class}', ['class' => '85']), 'value' => 'CLASS_085'],
            ['label' => Craft::t('postie', 'Class {class}', ['class' => '92.5']), 'value' => 'CLASS_092_5'],
            ['label' => Craft::t('postie', 'Class {class}', ['class' => '100']), 'value' => 'CLASS_100'],
            ['label' => Craft::t('postie', 'Class {class}', ['class' => '110']), 'value' => 'CLASS_110'],
            ['label' => Craft::t('postie', 'Class {class}', ['class' => '125']), 'value' => 'CLASS_125'],
            ['label' => Craft::t('postie', 'Class {class}', ['class' => '150']), 'value' => 'CLASS_150'],
            ['label' => Craft::t('postie', 'Class {class}', ['class' => '175']), 'value' => 'CLASS_175'],
            ['label' => Craft::t('postie', 'Class {class}', ['class' => '200']), 'value' => 'CLASS_200'],
            ['label' => Craft::t('postie', 'Class {class}', ['class' => '250']), 'value' => 'CLASS_250'],
            ['label' => Craft::t('postie', 'Class {class}', ['class' => '300']), 'value' => 'CLASS_300'],
            ['label' => Craft::t('postie', 'Class {class}', ['class' => '400']), 'value' => 'CLASS_400'],
            ['label' => Craft::t('postie', 'Class {class}', ['class' => '500']), 'value' => 'CLASS_500'],
        ];
    }

    public function getSubPackagingTypeOptions(): array
    {
        return [
            ['label' => Craft::t('postie', 'Default (bag for rates, pallet for labels)'), 'value' => ''],
            ['label' => Craft::t('postie', 'Box'), 'value' => 'BOX'],
            ['label' => Craft::t('postie', 'Carton'), 'value' => 'CARTON'],
            ['label' => Craft::t('postie', 'Crate'), 'value' => 'CRATE'],
            ['label' => Craft::t('postie', 'Drum'), 'value' => 'DRUM'],
            ['label' => Craft::t('postie', 'Pallet'), 'value' => 'PALLET'],
            ['label' => Craft::t('postie', 'Skid'), 'value' => 'SKID'],
            ['label' => Craft::t('postie', 'Other'), 'value' => 'OTHER'],
        ];
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        // The second address lines are optional, as they are for any other address
        $rules[] = [['freightAccountNumber', 'freightBillingStreetAddress', 'freightBillingCity', 'freightBillingZipcode', 'freightBillingStateCode', 'freightBillingCountryCode', 'freightShipperStreetAddress', 'freightShipperCity', 'freightShipperZipcode', 'freightShipperStateCode', 'freightShipperCountryCode'], 'required', 'when' => function($model) {
            return $model->enabled;
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();
        $config['freightAccountNumber'] = $this->getFreightAccountNumber();

        // Shippy uses class 50, and bags for rates and pallets for labels, when these are blank
        $config['freightClass'] = $this->freightClass ?: null;
        $config['subPackagingType'] = $this->subPackagingType ?: null;

        // Format address information. Shippy needs strings, even for the optional second line or an env variable that isn't
        // defined, which would otherwise stop every provider's rates.
        $config['billing'] = new Address([
            'street1' => (string)$this->getFreightBillingStreetAddress(),
            'street2' => (string)$this->getFreightBillingStreetAddress2(),
            'city' => (string)$this->getFreightBillingCity(),
            'stateProvince' => (string)$this->getFreightBillingStateCode(),
            'postalCode' => (string)$this->getFreightBillingZipcode(),
            'countryCode' => (string)$this->getFreightBillingCountryCode(),
        ]);

        $config['shipper'] = new Address([
            'street1' => (string)$this->getFreightShipperStreetAddress(),
            'street2' => (string)$this->getFreightShipperStreetAddress2(),
            'city' => (string)$this->getFreightShipperCity(),
            'stateProvince' => (string)$this->getFreightShipperStateCode(),
            'postalCode' => (string)$this->getFreightShipperZipcode(),
            'countryCode' => (string)$this->getFreightShipperCountryCode(),
        ]);

        return $config;
    }

    public function getMaxPackageWeight(Order $order): ?int
    {
        return $this->maxWeight;
    }

    public function getTestingPackage(): array
    {
        $packer = new Packer();

        // For testing, use the max weight for the box/item
        $box = new Box();
        $box->setDimensions('Pallet', 1160, 1160, 1160, $this->maxWeight);
        $packer->addBox($box);

        $item = new Item();
        $item->setDimensions('Test Item #1', 1160, 1160, 1160, $this->maxWeight);
        $packer->addItem($item, 1);

        $packedBoxes = $packer->pack();

        $dimensionUnit = static::getDimensionUnit();
        $weightUnit = static::getWeightUnit();

        $list = [];

        foreach ($packedBoxes as $packedBox) {
            // Convert back to the provider's units
            $list[] = [
                'width' => (new Length($packedBox->getBox()->getOuterWidth(), 'mm'))->toUnit($dimensionUnit),
                'length' => (new Length($packedBox->getBox()->getOuterLength(), 'mm'))->toUnit($dimensionUnit),
                'height' => (new Length($packedBox->getBox()->getOuterDepth(), 'mm'))->toUnit($dimensionUnit),
                'weight' => (new Mass($packedBox->getWeight(), 'g'))->toUnit($weightUnit),
            ];
        }

        return $list[0] ?? [];
    }
}
