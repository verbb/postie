<?php
namespace verbb\postie\providers;

use verbb\postie\Postie;
use verbb\postie\base\Provider;
use verbb\postie\helpers\ShippyHelper;

use Craft;
use craft\helpers\App;

use craft\commerce\elements\Order;

use verbb\shippy\carriers\UPS as UPSCarrier;
use verbb\shippy\events\RateEvent;
use verbb\shippy\models\Shipment;

use Throwable;

class UPS extends Provider
{
    // Constants
    // =========================================================================

    // The countries Shippy names with its `EU` services, unless they have a list of their own
    private const EU_COUNTRY_CODES = [
        'AT', 'BE', 'BG', 'CY', 'CZ', 'DE', 'DK', 'EE', 'ES', 'FI', 'FR', 'GR', 'HR', 'HU',
        'IE', 'IT', 'LT', 'LU', 'LV', 'MT', 'NL', 'PL', 'PT', 'RO', 'SE', 'SI', 'SK',
    ];


    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'UPS');
    }

    public static function getCarrierClass(): string
    {
        return UPSCarrier::class;
    }

    public static function defineDefaultBoxUnits(): array
    {
        // Default boxes are sized in inches and pounds, and converted for stores that use other units
        return ['in', 'lb'];
    }

    public static function defineDefaultBoxes(): array
    {
        return [
            [
                'id' => 'ups-1',
                'name' => 'UPS Letter',
                'boxLength' => 12.5,
                'boxWidth' => 9.5,
                'boxHeight' => 0.25,
                'boxWeight' => 0,
                'maxWeight' => 0.5,
                'enabled' => true,
            ],
            [
                'id' => 'ups-2',
                'name' => 'Tube',
                'boxLength' => 38,
                'boxWidth' => 6,
                'boxHeight' => 6,
                'boxWeight' => 0,
                'maxWeight' => 100,
                'enabled' => true,
            ],
            [
                'id' => 'ups-3',
                'name' => '10KG Box',
                'boxLength' => 16.5,
                'boxWidth' => 13.25,
                'boxHeight' => 10.75,
                'boxWeight' => 0,
                'maxWeight' => 22,
                'enabled' => true,
            ],
            [
                'id' => 'ups-4',
                'name' => '25KG Box',
                'boxLength' => 19.75,
                'boxWidth' => 17.75,
                'boxHeight' => 13.2,
                'boxWeight' => 0,
                'maxWeight' => 55,
                'enabled' => true,
            ],
            [
                'id' => 'ups-5',
                'name' => 'Small Express Box',
                'boxLength' => 13,
                'boxWidth' => 11,
                'boxHeight' => 2,
                'boxWeight' => 0,
                'maxWeight' => 100,
                'enabled' => true,
            ],
            [
                'id' => 'ups-6',
                'name' => 'Medium Express Box',
                'boxLength' => 16,
                'boxWidth' => 11,
                'boxHeight' => 3,
                'boxWeight' => 0,
                'maxWeight' => 100,
                'enabled' => true,
            ],
            [
                'id' => 'ups-7',
                'name' => 'Large Express Box',
                'boxLength' => 18,
                'boxWidth' => 13,
                'boxHeight' => 3,
                'boxWeight' => 0,
                'maxWeight' => 30,
                'enabled' => true,
            ],
        ];
    }

    public static function getServiceList(): array
    {
        $allServices = parent::getServiceList();

        // Shippy names each rate from the store's own region, so list that region first and its names win for codes
        // other regions share. The rest still follow, so every UPS code has a row.
        $countryCode = Postie::getStoreShippingAddress()->countryCode;

        if (!isset($allServices[$countryCode]) && in_array($countryCode, self::EU_COUNTRY_CODES, true)) {
            $countryCode = 'EU';
        }

        $storeServices = $allServices[$countryCode] ?? $allServices['international'];

        $services = [];

        // Codes like `11` and `65` become integer keys in PHP, which `array_merge()` would renumber, so keep every code as-is
        foreach ([$storeServices, ...array_values($allServices)] as $regionServices) {
            foreach ($regionServices as $code => $name) {
                $services[$code] ??= $name;
            }
        }

        return $services;
    }


    // Properties
    // =========================================================================

    public ?string $clientId = null;
    public ?string $clientSecret = null;
    public ?string $accountNumber = null;
    public ?string $requireSignature = null;
    public ?string $pickupType = null;
    public ?string $phoneField = null;
    public bool $includeInsurance = false;
    public bool $addDeclaredValue = false;

    private float $maxWeight = 68038.9; // 150lbs

    private array $pickupCode = [
        '01' => 'Daily Pickup',
        '03' => 'Customer Counter',
        '06' => 'One Time Pickup',
        '07' => 'On Call Air',
        '19' => 'Letter Center',
        '20' => 'Air Service Center',
    ];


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

    public function getAccountNumber(): ?string
    {
        return App::parseEnv($this->accountNumber);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['clientId', 'clientSecret'], 'required', 'when' => function($model) {
            return $model->enabled;
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();
        $config['clientId'] = $this->getClientId();
        $config['clientSecret'] = $this->getClientSecret();
        $config['accountNumber'] = $this->getAccountNumber();
        $config['requireSignature'] = $this->requireSignature;
        $config['pickupType'] = $this->pickupType;
        $config['includeInsurance'] = $this->includeInsurance;
        $config['addDeclaredValue'] = $this->addDeclaredValue;

        return $config;
    }

    public function getPickupTypeOptions(): array
    {
        $options = [];

        foreach ($this->pickupCode as $key => $value) {
            $options[] = ['label' => $value, 'value' => $key];
        }

        return $options;
    }

    public function getPhoneFieldOptions(): array
    {
        $options = [
            ['label' => Craft::t('postie', 'Select an option'), 'value' => ''],
        ];

        $fieldLayout = Craft::$app->getFields()->getLayoutByType(Order::class);

        if ($fieldLayout) {
            foreach ($fieldLayout->getCustomFields() as $field) {
                $options[] = ['label' => $field->name, 'value' => $field->handle];
            }
        }

        return $options;
    }

    public function getMaxPackageWeight(Order $order): ?int
    {
        return $this->maxWeight;
    }

    public function prepareForShippy(Shipment $shipment, Order $order, array $lineItems = []): void
    {
        parent::prepareForShippy($shipment, $order, $lineItems);

        // Labels use the general phone number setting, so fall back to this one for stores that only set it here. Set on a copy,
        // as every provider's rates shipment has the same address.
        $to = $shipment->getTo();

        if (!$to->getPhone() && ($phone = ShippyHelper::getPhoneFromField($order, (string)$this->phoneField))) {
            $shipment->setTo((clone $to)->setPhone($phone));
        }
    }

    public function beforeFetchRates(RateEvent $event, Order $order): void
    {
        // Add in the phone number for the recipient, which isn't included in an order address, but is required for international rates
        if ($this->phoneField) {
            try {
                // Read from the order being rated, which may not be the current user's cart. Order field values are
                // already part of the rate fingerprint, so a changed phone number fetches fresh rates.
                $phoneValue = (string)$order->getFieldValue($this->phoneField);

                if ($phoneValue) {
                    $payload = $event->getRequest()->getPayload();
                    $payload['json']['RateRequest']['Shipment']['ShipTo']['Phone']['Number'] = $phoneValue;

                    $event->getRequest()->setPayload($payload);
                }
            } catch (Throwable $e) {

            }
        }

        parent::beforeFetchRates($event, $order);
    }
}
