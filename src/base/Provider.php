<?php
namespace verbb\postie\base;

use verbb\postie\Postie;
use verbb\postie\events\FetchLabelsEvent;
use verbb\postie\events\FetchRatesEvent;
use verbb\postie\events\PackOrderEvent;
use verbb\postie\helpers\PostieHelper;
use verbb\postie\helpers\ShippyHelper;
use verbb\postie\helpers\TestingHelper;
use verbb\postie\models\Box;
use verbb\postie\models\IndividualItem;
use verbb\postie\models\Item;
use verbb\postie\models\PackedBoxes;
use verbb\postie\records\Provider as ProviderRecord;

use Craft;
use craft\base\SavableComponent;
use craft\elements\Address;
use craft\elements\User;
use craft\helpers\App;
use craft\helpers\ArrayHelper;
use craft\helpers\Json;
use craft\helpers\StringHelper;
use craft\helpers\UrlHelper;
use craft\validators\UniqueValidator;

use craft\commerce\Plugin as Commerce;
use craft\commerce\elements\Order;
use craft\commerce\enums\LineItemType;
use craft\commerce\models\LineItem;

use PhpUnitsOfMeasure\PhysicalQuantity\Length;
use PhpUnitsOfMeasure\PhysicalQuantity\Mass;

use DVDoug\BoxPacker\ConstrainedItem;
use DVDoug\BoxPacker\ConstrainedPlacementItem;
use DVDoug\BoxPacker\InfalliblePacker;
use DVDoug\BoxPacker\PackedBox;
use DVDoug\BoxPacker\PackedBoxList;
use DVDoug\BoxPacker\PackedItem;
use DVDoug\BoxPacker\PackedItemList;

use verbb\shippy\Shippy;
use verbb\shippy\carriers\CarrierInterface;
use verbb\shippy\events\LabelEvent;
use verbb\shippy\events\RateEvent;
use verbb\shippy\models\Address as ShippyAddress;
use verbb\shippy\models\LabelResponse;
use verbb\shippy\models\Package;
use verbb\shippy\models\PickupPoint;
use verbb\shippy\models\PickupPointResponse;
use verbb\shippy\models\PriceTable;
use verbb\shippy\models\Rate;
use verbb\shippy\models\RateResponse;
use verbb\shippy\models\Shipment;

use InvalidArgumentException;
use Throwable;

abstract class Provider extends SavableComponent implements ProviderInterface
{
    // Constants
    // =========================================================================

    public const API_RATES = 'rates';
    public const API_TRACKING = 'tracking';
    public const API_SHIPPING = 'shipping';

    public const PERCENTAGE = 'percentage';
    public const VALUE = 'value';

    public const PACKING_PER_ITEM = 'perItem';
    public const PACKING_BOX = 'boxPacking';
    public const PACKING_SINGLE_BOX = 'singleBox';

    public const EVENT_BEFORE_FETCH_RATES = 'beforeFetchRates';
    public const EVENT_AFTER_FETCH_RATES = 'afterFetchRates';
    public const EVENT_BEFORE_FETCH_LABELS = 'beforeFetchLabels';
    public const EVENT_AFTER_FETCH_LABELS = 'afterFetchLabels';
    public const EVENT_BEFORE_PACK_ORDER = 'beforePackOrder';
    public const EVENT_AFTER_PACK_ORDER = 'afterPackOrder';

    private const BOX_SIZE_ATTRIBUTES = ['boxLength', 'boxWidth', 'boxHeight', 'boxWeight', 'maxWeight'];


    // Static Methods
    // =========================================================================

    public static function defineDefaultBoxes(): array
    {
        return [];
    }

    public static function defineDefaultBoxUnits(): array
    {
        // The dimension and weight units the default boxes are defined in
        return [static::getDimensionUnit(), static::getWeightUnit()];
    }

    public static function getServiceList(): array
    {
        return static::getCarrierClass()::getServiceCodes();
    }

    /**
     * Whether merchants can enter their own prices for this provider in a price table. Providers for carriers with
     * static rates opt in by returning `true`. The table replaces any list prices the carrier ships with.
     */
    public static function supportsPriceTable(): bool
    {
        return false;
    }

    /**
     * Whether customers can choose a pickup point for this provider, which follows its Shippy carrier.
     */
    public static function supportsPickupPoints(): bool
    {
        $carrierClass = static::getCarrierClass();

        // A missing provider has no carrier
        return $carrierClass && class_exists($carrierClass) && $carrierClass::supportsPickupPoints();
    }

    public static function getWeightUnit(): string
    {
        // Use a fake shipment to resolve the correct country for units
        $storeLocation = Postie::getStoreShippingAddress();

        $shipment = new Shipment([
            'from' => new ShippyAddress([
                'countryCode' => $storeLocation->countryCode,
            ]),
        ]);

        return static::getCarrierClass()::getWeightUnit($shipment);
    }

    public static function getDimensionUnit(): string
    {
        // Use a fake shipment to resolve the correct country for units
        $storeLocation = Postie::getStoreShippingAddress();

        $shipment = new Shipment([
            'from' => new ShippyAddress([
                'countryCode' => $storeLocation->countryCode,
            ]),
        ]);

        return static::getCarrierClass()::getDimensionUnit($shipment);
    }



    // Abstract Methods
    // =========================================================================

    abstract public static function getCarrierClass(): string;


    // Properties
    // =========================================================================

    public ?string $name = null;
    public ?string $handle = null;
    public ?int $sortOrder = null;
    public ?string $uid = null;
    public string|float|null $markUpRate = null;
    public ?string $markUpBase = null;
    public bool|string|null $restrictServices = false;
    public array $services = [];
    public string $packingMethod = self::PACKING_SINGLE_BOX;
    public array $boxSizes = [];
    public array $priceTable = [];
    public array $testingOriginAddress = [];
    public array $testingDestinationAddress = [];
    public ?string $apiType = null;

    private bool|string $_enabled = true;
    private bool|string $_isProduction = false;
    private CarrierInterface|null $_carrier = null;
    private CarrierInterface|null $_labelEventsCarrier = null;


    // Public Methods
    // =========================================================================

    public function init(): void
    {
        parent::init();

        // Not typed just `float` and `bool`, so Craft's typecasting keeps an env variable reference (`'$VAR'`) for the
        // getters to parse, and a markup that isn't a number for validation to refuse. Other values are typecast here.
        if ($this->markUpRate === '') {
            $this->markUpRate = null;
        } elseif (is_numeric($this->markUpRate)) {
            $this->markUpRate = (float)$this->markUpRate;
        }

        if (!is_string($this->restrictServices) || !str_starts_with($this->restrictServices, '$')) {
            $this->restrictServices = App::normalizeBooleanValue($this->restrictServices) ?? false;
        }
    }

    public function __toString(): string
    {
        return (string)$this->name;
    }

    public static function className(): string
    {
        $classNameParts = explode('\\', static::class);

        return array_pop($classNameParts);
    }

    public function settingsAttributes(): array
    {
        $attributes = parent::settingsAttributes();
        $attributes[] = 'apiType';
        $attributes[] = 'testingOriginAddress';
        $attributes[] = 'testingDestinationAddress';

        // The price table is saved with the provider's own settings, so it needs no column of its own
        if (static::supportsPriceTable()) {
            $attributes[] = 'priceTable';
        }

        return $attributes;
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['name'], 'required'];

        // Shipments, rates and config overrides refer to a provider by its handle, which the database keeps unique.
        // A new provider can reuse a deleted provider's handle, as `Providers::handleChangedProvider()` takes over its row.
        $rules[] = [['handle'], 'required'];
        $rules[] = [['handle'], UniqueValidator::class, 'targetClass' => ProviderRecord::class, 'caseInsensitive' => true];
        $rules[] = [['handle'], 'validateDeletedHandle', 'when' => fn() => !$this->getIsNew()];
        $rules[] = ['markUpRate', 'validateMarkUpRate'];
        $rules[] = ['boxSizes', 'validateBoxSizes', 'skipOnEmpty' => false, 'skipOnError' => false];

        if (static::supportsPriceTable()) {
            $rules[] = ['priceTable', 'validatePriceTable'];
        }

        return $rules;
    }

    public function beforeSave(bool $isNew): bool
    {
        // Saves the price table as a plain list, without the editable table's row keys or blank rows
        if (static::supportsPriceTable()) {
            $this->priceTable = $this->getPriceTableRows();
        }

        return parent::beforeSave($isNew);
    }

    public function validateDeletedHandle(string $attribute): void
    {
        // An existing provider can't take over a deleted provider's row, so it can't be renamed to that handle
        $isTaken = ProviderRecord::findTrashed()
            ->andWhere(['handle' => $this->$attribute])
            ->andWhere(['not', ['id' => $this->id]])
            ->exists();

        if ($isTaken) {
            $this->addError($attribute, Craft::t('yii', '{attribute} "{value}" has already been taken.', [
                'attribute' => $this->getAttributeLabel($attribute),
                'value' => $this->$attribute,
            ]));
        }
    }

    public function validateMarkUpRate(string $attribute): void
    {
        $markUpRate = $this->getMarkUpRate();

        // An amount such as `$5` looks like an env variable, but their names can't start with a number
        $isAmount = is_string($this->markUpRate) && preg_match('/^\$\d/', $this->markUpRate);

        // An env variable that isn't defined has no value to check, as only other environments may define it
        if ($isAmount || ($markUpRate !== null && $markUpRate !== '' && !is_numeric($markUpRate))) {
            $this->addError($attribute, Craft::t('postie', 'Enter the markup rate as a number, such as 7.5.'));
        }
    }

    public function validatePriceTable($attribute, $params, $validator): void
    {
        try {
            $rows = $this->createPriceTable($this->getPriceTableRows())->getRows();
        } catch (InvalidArgumentException $e) {
            $this->addError($attribute, $e->getMessage());

            return;
        }

        // Shippy leaves out rates of 0, so the service would never be offered. Only checked when saving, so a table that
        // already has one keeps its other prices.
        foreach (array_values($rows) as $index => $row) {
            if (!$row->getPrice() && !$row->getExtraWeightPrice()) {
                $this->addError($attribute, Craft::t('postie', 'Row {row}: Enter a price above 0, as carriers’ rates of 0 aren’t offered. For free shipping, add a shipping method in Commerce.', [
                    'row' => $index + 1,
                ]));

                return;
            }
        }
    }

    public function validateBoxSizes($attribute, $params, $validator): void
    {
        if ($this->getPackingMethod() === self::PACKING_BOX) {
            if ($this->$attribute) {
                $enabledBoxes = ArrayHelper::where($this->$attribute, 'enabled');

                if (!$enabledBoxes) {
                    $this->addError($attribute, Craft::t('postie', 'You must provide at least one enabled box.'));
                }

                foreach ($enabledBoxes as $k => $box) {
                    $name = $box['name'] ?? '';
                    $boxLength = $box['boxLength'] ?? '';
                    $boxWidth = $box['boxWidth'] ?? '';
                    $boxHeight = $box['boxHeight'] ?? '';
                    $boxWeight = $box['boxWeight'] ?? '';
                    $maxWeight = $box['maxWeight'] ?? '';
                    $enabled = $box['enabled'] ?? '';
                    $default = $box['default'] ?? '';

                    if ($name === '' || $boxLength === '' || $boxWidth === '' || $boxHeight === '' || $boxWeight === '' || $maxWeight === '') {
                        $this->addError($attribute, Craft::t('postie', 'You must provide values for all fields.'));

                        break;
                    }

                    // Packing converts these to grams and millimetres, which throws for anything but a plain number (such as "0,5" or "20kg")
                    foreach ([$boxLength, $boxWidth, $boxHeight, $boxWeight, $maxWeight] as $value) {
                        if (!is_numeric($value)) {
                            $this->addError($attribute, Craft::t('postie', 'Enter box dimensions and weights as numbers, such as 0.5.'));

                            break 2;
                        }
                    }
                }
            } else {
                $this->addError($attribute, Craft::t('postie', 'You must provide at least one box.'));
            }
        }
    }

    public function getEnabled(bool $parse = true): bool|string
    {
        if ($parse) {
            return App::parseBooleanEnv($this->_enabled) ?? true;
        }

        return $this->_enabled;
    }

    public function setEnabled(bool|string|null $name): void
    {
        // An env variable that isn't defined is `null` in a config file, and uses the default as an `'$VAR'` value does
        $this->_enabled = $name ?? true;
    }

    public function isProduction(bool $parse = true): bool|string
    {
        if ($parse) {
            // A missing or unreadable value uses the test API, the provider default, so an environment that doesn't
            // define the variable never switches to the live API
            return App::parseBooleanEnv($this->_isProduction) ?? false;
        }

        return $this->_isProduction;
    }

    public function setIsProduction(bool|string|null $name): void
    {
        // An env variable that isn't defined is `null` in a config file, and uses the default as an `'$VAR'` value does
        $this->_isProduction = $name ?? false;
    }

    public function getApiType(): ?string
    {
        return App::parseEnv($this->apiType);
    }

    public function getMarkUpRate(): ?string
    {
        return App::parseEnv($this->markUpRate);
    }

    public function getMarkUpBase(): ?string
    {
        return App::parseEnv($this->markUpBase);
    }

    public function getRestrictServices(): bool|string
    {
        // A missing or unreadable value is off, as it was when this was typecast to `bool`
        return App::parseBooleanEnv($this->restrictServices) ?? false;
    }

    public function getPackingMethod(): ?string
    {
        return App::parseEnv($this->packingMethod);
    }

    public function getIconUrl(): string
    {
        try {
            $handle = StringHelper::toKebabCase(self::className());

            return Craft::$app->getAssetManager()->getPublishedUrl("@verbb/postie/web/assets/cp/dist/img/{$handle}.svg", true);
        } catch (Throwable $e) {
            return '';
        }
    }

    public function getSettingsHtml(): ?string
    {
        $handle = StringHelper::toKebabCase(self::className());

        return Craft::$app->getView()->renderTemplate("postie/providers/_includes/$handle", [
            'provider' => $this,
        ]);
    }

    public function getCpEditUrl(): string
    {
        return UrlHelper::cpUrl('postie/providers/edit/' . $this->id);
    }

    public function getMarkUpBaseOptions(): array
    {
        return [
            self::PERCENTAGE => StringHelper::toTitleCase(self::PERCENTAGE),
            self::VALUE => StringHelper::toTitleCase(self::VALUE),
        ];
    }

    public function getCarrier(): CarrierInterface
    {
        if ($this->_carrier !== null) {
            return $this->_carrier;
        }

        $className = static::getCarrierClass();

        return $this->_carrier = new $className($this->getCarrierConfig());
    }

    public function getCarrierConfig(): array
    {
        $services = [];

        if ($this->getRestrictServices()) {
            $services = array_filter($this->services, function($service) {
                return $service['enabled'] ?? false;
            });

            $services = array_keys($services);

            // If we're restricting service, but not enabling any, this will send an empty array
            // which is the same as sending all services are enabled. So send a dummy service.
            if (!$services) {
                $services = ['PLACEHOLDER'];
            }
        }

        $config = [
            'isProduction' => $this->isProduction(),
            'allowedServiceCodes' => $services,
            'settings' => [
                'provider' => $this,
            ],
        ];

        if ($priceTable = $this->getPriceTable()) {
            $config['priceTable'] = $priceTable;
        }

        return $config;
    }

    /**
     * The price table's columns, in the same editable table style as box sizes.
     */
    public function getPriceTableSettings(): array
    {
        $services = [];

        foreach (static::getServiceList() as $code => $name) {
            $services[] = ['label' => $name, 'value' => $code];
        }

        return [
            'service' => $services ? [
                'type' => 'select',
                'heading' => Craft::t('postie', 'Service'),
                'options' => $services,
            ] : [
                'type' => 'singleline',
                'heading' => Craft::t('postie', 'Service'),
                'code' => true,
            ],
            'countries' => [
                'type' => 'singleline',
                'heading' => Craft::t('postie', 'Countries'),
                'placeholder' => Craft::t('postie', 'domestic, DE, AT'),
                'code' => true,
            ],
            'maxWeight' => [
                'type' => 'singleline',
                'heading' => Craft::t('postie', 'Max Weight'),
                'placeholder' => 'kg',
                'thin' => true,
            ],
            'price' => [
                'type' => 'singleline',
                'heading' => Craft::t('postie', 'Price'),
                'thin' => true,
            ],
            'extraWeightPrice' => [
                'type' => 'singleline',
                'heading' => Craft::t('postie', 'Price per Extra kg'),
                'placeholder' => Craft::t('postie', 'Optional'),
                'thin' => true,
            ],
        ];
    }

    /**
     * The price table's rows as a list, leaving out rows with nothing entered. Editable tables post rows keyed by
     * their row ID, and a table with every row removed posts an empty string.
     */
    public function getPriceTableRows(): array
    {
        $rows = [];

        foreach ($this->priceTable as $row) {
            if (!is_array($row)) {
                continue;
            }

            $values = [];

            foreach (PriceTable::CSV_HEADERS as $attribute) {
                $values[$attribute] = trim((string)($row[$attribute] ?? ''));
            }

            // A select column always has a value, so only the other columns show whether a row was filled in
            if (implode('', array_slice($values, 1)) === '') {
                continue;
            }

            $rows[] = $values;
        }

        return $rows;
    }

    /**
     * Creates a Shippy price table from rows, naming the row of the first invalid one.
     *
     * @throws InvalidArgumentException
     */
    public function createPriceTable(array $rows): PriceTable
    {
        $priceTable = new PriceTable();
        $services = static::getServiceList();

        foreach (array_values($rows) as $index => $row) {
            try {
                $service = trim((string)($row['service'] ?? ''));

                // Shippy ignores rows for services the carrier doesn't list, so they'd never price anything
                if ($services && $service !== '' && !array_key_exists($service, $services)) {
                    throw new InvalidArgumentException(Craft::t('postie', '“{service}” isn’t one of {name}’s services.', [
                        'service' => $service,
                        'name' => static::displayName(),
                    ]));
                }

                $priceTable->addRow($row);
            } catch (InvalidArgumentException $e) {
                throw new InvalidArgumentException(Craft::t('postie', 'Row {row}: {message}', [
                    'row' => $index + 1,
                    'message' => $e->getMessage(),
                ]), 0, $e);
            }
        }

        return $priceTable;
    }

    /**
     * The provider's price table for its Shippy carrier, or `null` when it has none, so the carrier uses its own
     * prices. Postie's markup still applies to rates from the table.
     */
    public function getPriceTable(): ?PriceTable
    {
        if (!static::supportsPriceTable() || !($rows = $this->getPriceTableRows())) {
            return null;
        }

        try {
            return $this->createPriceTable($rows);
        } catch (InvalidArgumentException $e) {
            // Saved tables are validated, but a config file can still set an invalid one
            Postie::error('Ignoring the price table for “{handle}”, as it’s invalid: {message}', [
                'handle' => $this->handle,
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Whether a service only delivers to a pickup point, so the customer must choose one before checking out.
     */
    public function isPickupPointService(string $serviceCode): bool
    {
        return static::supportsPickupPoints() && $this->getCarrier()->isPickupPointService($serviceCode);
    }

    /**
     * Whether an order using a service can be delivered to a pickup point. Carriers with services just for pickup points
     * deliver their other services to the customer's address.
     */
    public function canDeliverToPickupPoint(Order $order, string $serviceCode): bool
    {
        if (!static::supportsPickupPoints()) {
            return false;
        }

        return !static::getCarrierClass()::getPickupPointServiceCodes() || $this->isPickupPointService($serviceCode);
    }

    /**
     * Looks up the carrier's pickup points near an address. Options are passed to the carrier, such as `limit`.
     */
    public function getPickupPoints(ShippyAddress $address, array $options = []): PickupPointResponse
    {
        // Set the Shippy logger for consolidated logging with Postie
        if ($logTarget = (Craft::$app->getLog()->targets['verbb\postie\*'] ?? null)) {
            Shippy::setLogger($logTarget->getLogger());
        }

        return $this->getCarrier()->getPickupPoints($address, $options) ?? new PickupPointResponse();
    }

    public function prepareForShippy(Shipment $shipment, Order $order, array $lineItems = []): void
    {
        // Add the carrier we want to fetch rates for
        $shipment->addCarrier($this->getCarrier());

        // Only create packages once, so preparing a shipment that already has packages doesn't add them again. Postie
        // gives each provider its own shipment, for rates and labels, so each packs the order with its own settings.
        if (!$shipment->getPackages()) {
            // Allow providers to pack the order, if they have specific boxes or just using the line items
            $packedBoxes = $this->packOrder($order, $lineItems);

            // Convert Postie packed boxes to Shippy packages
            foreach ($packedBoxes->getSerializedPackedBoxList() as $packedBox) {
                $shipment->addPackage(new Package([
                    'length' => $packedBox['length'],
                    'width' => $packedBox['width'],
                    'height' => $packedBox['height'],
                    'weight' => $packedBox['weight'],
                    'price' => $packedBox['price'],
                    'packageType' => $packedBox['type'],
                    'reference' => $packedBox['name'],
                    'dimensionUnit' => $packedBoxes->getDimensionUnit(),
                    'weightUnit' => $packedBoxes->getWeightUnit(),
                ]));
            }
        }
    }

    public function getLabels(Order $order, string $serviceCode, array $lineItems = []): ?LabelResponse
    {
        // Create a Shippy shipment to get labels for
        $shipment = Postie::$plugin->getService()->getShippyShipmentForOrder($order);

        if (!$shipment) {
            return null;
        }

        // Prepare the shipment based on the provider
        $this->prepareForShippy($shipment, $order, $lineItems);

        // Items with no weight or dimensions aren't packed, and a carrier can't make a label without a package
        if (!$shipment->getPackages()) {
            return new LabelResponse([
                'errors' => [Craft::t('postie', 'None of the selected items have a weight or dimensions, so there’s nothing to create a label for. Add them to a shipment with an item that does.')],
            ]);
        }

        $carrier = $this->getCarrier();

        // Attach event handlers for Craft, once per carrier. The provider keeps its carrier for the whole request, so
        // attaching them for every shipment would run them again for each one before it.
        if ($this->_labelEventsCarrier !== $carrier) {
            $carrier->on($carrier::EVENT_BEFORE_FETCH_LABELS, [$this, 'beforeFetchLabels']);
            $carrier->on($carrier::EVENT_AFTER_FETCH_LABELS, [$this, 'afterFetchLabels']);

            $this->_labelEventsCarrier = $carrier;
        }

        // Create a new rate with the supplied service. No need to re-fetch the rate
        $rate = new Rate([
            'carrier' => $carrier,
            'serviceCode' => $serviceCode,
            'response' => $this->_getQuotedResponse($order, $serviceCode, $lineItems),
        ]);

        $labelOptions = $this->getLabelOptions();

        // Deliver to the pickup point the customer chose at checkout, if any
        if ($pickupPoint = $this->getPickupPointForLabel($order, $serviceCode)) {
            $labelOptions['pickupPoint'] = $pickupPoint;
        }

        // Fetch the labels and shipping info
        return $shipment->getLabels($rate, $labelOptions);
    }

    /**
     * Carrier-specific label options from the provider's settings, merged over the shipment's own label options.
     */
    public function getLabelOptions(): array
    {
        return [];
    }

    public function getMaxPackageWeight(Order $order): ?int
    {
        return null;
    }

    public function getIsInternational(Order $order): bool
    {
        $storeLocation = Postie::$plugin->getService()->getPrimaryStoreLocation($order);

        $sourceCountry = $storeLocation->countryCode ?? '';
        // Rates are also fetched for an estimated address, so check it the same way as a real one
        $shippingAddress = $order->getShippingAddress() ?? $order->getEstimatedShippingAddress();
        $destinationCountry = $shippingAddress->countryCode ?? '';

        return $sourceCountry !== $destinationCountry;
    }

    public function getApiTypeOptions(): array
    {
        return [
            ['label' => Craft::t('postie', 'Rates Only'), 'value' => self::API_RATES],
            ['label' => Craft::t('postie', 'All'), 'value' => self::API_SHIPPING],
        ];
    }

    public function getBoxSizesSettings(): array
    {
        return [
            'name' => [
                'type' => 'singleline',
                'heading' => Craft::t('postie', 'Name'),
            ],
            'boxLength' => [
                'type' => 'singleline',
                'heading' => Craft::t('postie', 'Box Length'),
                'placeholder' => Craft::t('postie', '{unit}', ['unit' => static::getDimensionUnit()]),
                'thin' => true,
            ],
            'boxWidth' => [
                'type' => 'singleline',
                'heading' => Craft::t('postie', 'Box Width'),
                'placeholder' => Craft::t('postie', '{unit}', ['unit' => static::getDimensionUnit()]),
                'thin' => true,
            ],
            'boxHeight' => [
                'type' => 'singleline',
                'heading' => Craft::t('postie', 'Box Height'),
                'placeholder' => Craft::t('postie', '{unit}', ['unit' => static::getDimensionUnit()]),
                'thin' => true,
            ],
            'boxWeight' => [
                'type' => 'singleline',
                'heading' => Craft::t('postie', 'Box Weight'),
                'placeholder' => Craft::t('postie', '{unit}', ['unit' => static::getWeightUnit()]),
                'thin' => true,
            ],
            'maxWeight' => [
                'type' => 'singleline',
                'heading' => Craft::t('postie', 'Max Weight'),
                'placeholder' => Craft::t('postie', '{unit}', ['unit' => static::getWeightUnit()]),
                'thin' => true,
            ],
            'enabled' => [
                'type' => 'lightswitch',
                'heading' => Craft::t('postie', 'Enabled'),
                'thin' => true,
                'small' => true,
            ],
            'default' => [
                'type' => 'hidden',
                'class' => 'hidden',
            ],
            'id' => [
                'type' => 'hidden',
                'class' => 'hidden',
            ],
        ];
    }

    public function getBoxSizesRows(): array
    {
        $defaultBoxes = $this->_getDefaultBoxes();

        // For brand-new providers, use the defaults.
        if (!$this->boxSizes) {
            $boxSizes = [];

            foreach ($defaultBoxes as $defaultBox) {
                $defaultBox['default'] = true;

                $boxSizes[] = $defaultBox;
            }

            return $boxSizes;
        }

        $boxSizes = $this->boxSizes;

        // Default boxes used to be saved without converting them to the provider's units, so convert any that are still unchanged
        $unconvertedBoxes = ArrayHelper::index(static::defineDefaultBoxes(), 'id');
        $convertedBoxes = ArrayHelper::index($defaultBoxes, 'id');

        foreach ($boxSizes as $key => $boxSize) {
            $id = $boxSize['id'] ?? null;

            if (!$id || !isset($unconvertedBoxes[$id]) || $unconvertedBoxes[$id] === $convertedBoxes[$id]) {
                continue;
            }

            foreach (self::BOX_SIZE_ATTRIBUTES as $attribute) {
                if (!is_numeric($boxSize[$attribute] ?? null) || (float)$boxSize[$attribute] !== (float)$unconvertedBoxes[$id][$attribute]) {
                    continue 2;
                }
            }

            foreach (self::BOX_SIZE_ATTRIBUTES as $attribute) {
                $boxSizes[$key][$attribute] = $convertedBoxes[$id][$attribute];
            }
        }

        return $boxSizes;
    }

    public function getTestRates(array $payload): RateResponse
    {
        // Set the Shippy logger for consolidated logging with Postie
        if ($logTarget = (Craft::$app->getLog()->targets['verbb\postie\*'] ?? null)) {
            Shippy::setLogger($logTarget->getLogger());
        }

        $order = new Order([
            'currency' => 'USD',
            'customer' => new User([
                'email' => 'test@test.com',
            ]),
        ]);

        $from = new Address(array_merge([
            'firstName' => 'Testing',
            'lastName' => 'Sender',
            'organization' => 'Test Company',
        ], $payload['from']));

        $to = new Address(array_merge([
            'firstName' => 'Testing',
            'lastName' => 'Recipient',
            'organization' => 'Test Company',
        ], $payload['to']));

        // Create a Shippy shipment first for the origin/destination
        $shipment = new Shipment([
            'currency' => $order->currency,
            'from' => ShippyHelper::toSenderAddress($from),
            'to' => ShippyHelper::toAddress($order, $to),
        ]);

        // Add all the carriers we want to fetch rates for
        $shipment->addCarrier($this->getCarrier());

        $shipment->addPackage(new Package([
            'length' => $payload['length'],
            'width' => $payload['width'],
            'height' => $payload['height'],
            'weight' => $payload['weight'],
            'price' => 15,
            'dimensionUnit' => $this->dimensionUnit,
            'weightUnit' => $this->weightUnit,
        ]));

        return $shipment->getRates();
    }

    public function beforeFetchRates(RateEvent $event, Order $order): void
    {
        $fetchRatesEvent = new FetchRatesEvent([
            'order' => $order,
            'carrier' => $event->getCarrier(),
            'request' => $event->getRequest(),
        ]);

        if ($this->hasEventHandlers(self::EVENT_BEFORE_FETCH_RATES)) {
            $this->trigger(self::EVENT_BEFORE_FETCH_RATES, $fetchRatesEvent);
        }

        $event->setRequest($fetchRatesEvent->request);
    }

    public function afterFetchRates(RateEvent $event, Order $order): void
    {
        $fetchRatesEvent = new FetchRatesEvent([
            'order' => $order,
            'carrier' => $event->getCarrier(),
            'request' => $event->getRequest(),
            'response' => $event->getData(),
        ]);

        if ($this->hasEventHandlers(self::EVENT_AFTER_FETCH_RATES)) {
            $this->trigger(self::EVENT_AFTER_FETCH_RATES, $fetchRatesEvent);
        }

        $event->setRequest($fetchRatesEvent->request);
        $event->setData($fetchRatesEvent->response);
    }

    public function beforeFetchLabels(LabelEvent $event): void
    {
        $fetchLabelsEvent = new FetchLabelsEvent([
            'carrier' => $event->getCarrier(),
            'request' => $event->getRequest(),
        ]);

        if ($this->hasEventHandlers(self::EVENT_BEFORE_FETCH_LABELS)) {
            $this->trigger(self::EVENT_BEFORE_FETCH_LABELS, $fetchLabelsEvent);
        }

        $event->setRequest($fetchLabelsEvent->request);
    }

    public function afterFetchLabels(LabelEvent $event): void
    {
        $fetchLabelsEvent = new FetchLabelsEvent([
            'carrier' => $event->getCarrier(),
            'request' => $event->getRequest(),
            'response' => $event->getData(),
        ]);

        if ($this->hasEventHandlers(self::EVENT_AFTER_FETCH_LABELS)) {
            $this->trigger(self::EVENT_AFTER_FETCH_LABELS, $fetchLabelsEvent);
        }

        $event->setRequest($fetchLabelsEvent->request);
        $event->setData($fetchLabelsEvent->response);
    }


    // Protected Methods
    // =========================================================================

    /**
     * The customer's chosen pickup point to send with a label, or `null` to deliver to their address.
     */
    protected function getPickupPointForLabel(Order $order, string $serviceCode): ?PickupPoint
    {
        return Postie::$plugin->getPickupPoints()->getPickupPointForOrder($order, $this, $serviceCode);
    }

    protected function getLineItemDimensions(LineItem $lineItem): array|bool
    {
        $settings = Commerce::getInstance()->getSettings();

        // For custom line items, they must contain weight and dimension options
        if ($lineItem->type === LineItemType::Custom) {
            foreach (['weight', 'length', 'height', 'width'] as $prop) {
                $lineItem->$prop = PostieHelper::getCustomItemValue($lineItem, $prop);
            }
        }

        // We always deal with g/mm for box-packing, which is suitable for int's
        $weight = (new Mass($lineItem->weight, $settings->weightUnits))->toUnit('g');
        $length = (new Length($lineItem->length, $settings->dimensionUnits))->toUnit('mm');
        $width = (new Length($lineItem->width, $settings->dimensionUnits))->toUnit('mm');
        $height = (new Length($lineItem->height, $settings->dimensionUnits))->toUnit('mm');

        $dimensions = [
            'length' => $length,
            'width' => $width,
            'height' => $height,
            'weight' => $weight,
        ];

        // Check if this line item actually has dimensions or weight
        if (!array_filter($dimensions)) {
            return false;
        }

        return $dimensions;
    }

    protected function getOrderDimensions(Order $order, string $weightUnit, string $dimensionUnit): array
    {
        $settings = Commerce::getInstance()->getSettings();

        $maxWidth = 0;
        $maxLength = 0;
        $totalHeight = 0;

        // Get box package dimensions based on order line items
        foreach (PostieHelper::getOrderLineItems($order) as $key => $lineItem) {
            $maxLength = $maxLength < $lineItem->length ? $maxLength = $lineItem->length : $maxLength;
            $maxWidth = $maxWidth < $lineItem->width ? $maxWidth = $lineItem->width : $maxWidth;
            $totalHeight += ($lineItem->qty * $lineItem->height);
        }

        // We always deal with g/mm for box-packing, which is suitable for int's
        $weight = (new Mass($order->getTotalWeight(), $settings->weightUnits))->toUnit('g');
        $length = (new Length($maxLength, $settings->dimensionUnits))->toUnit('mm');
        $width = (new Length($maxWidth, $settings->dimensionUnits))->toUnit('mm');
        $height = (new Length($totalHeight, $settings->dimensionUnits))->toUnit('mm');

        return [
            'length' => $length,
            'width' => $width,
            'height' => $height,
            'weight' => $weight,
        ];
    }

    protected function getBoxItemFromLineItem(LineItem $lineItem): bool|Item
    {
        $dimensions = $this->getLineItemDimensions($lineItem);

        // Check if any dimensions are blank, return false
        if (!$dimensions) {
            return false;
        }

        // A box fitted to a large item can also hold several small ones, so keep each item on its own
        $itemClass = $this->getPackingMethod() === self::PACKING_PER_ITEM ? IndividualItem::class : Item::class;

        return new $itemClass([
            'description' => "Item {$lineItem->id}",
            'width' => $dimensions['width'],
            'length' => $dimensions['length'],
            'depth' => $dimensions['height'],
            'weight' => $dimensions['weight'],
            // The sale price, as carriers insure and declare the parcel for what the item sold for
            'itemValue' => $lineItem->salePrice,
            'keepFlat' => false,
        ]);
    }

    protected function getBoxFromLineItem(LineItem $lineItem): bool|Box
    {
        $dimensions = $this->getLineItemDimensions($lineItem);

        // Check if any dimensions are blank, return false
        if (!$dimensions) {
            return false;
        }

        return new Box([
            'reference' => "Box {$lineItem->id}",
            'outerWidth' => $dimensions['width'],
            'outerLength' => $dimensions['length'],
            'outerDepth' => $dimensions['height'],
            'emptyWeight' => 0,
            'innerWidth' => $dimensions['width'],
            'innerLength' => $dimensions['length'],
            'innerDepth' => $dimensions['height'],
            'maxWeight' => $dimensions['weight'],
        ]);
    }

    protected function getBoxSizes(): array
    {
        $boxes = [];

        // Because our box-packer only deals with integers, we should convert whatever unit this provider is using
        // (which is the same as what unit boxes are created in) and convert to g/mm to resolve as int's effectively.
        foreach ($this->getBoxSizesRows() as $i => $boxInfo) {
            if (!(bool)$boxInfo['enabled']) {
                continue;
            }

            $boxInfo['maxWeight'] = (new Mass($boxInfo['maxWeight'], static::getWeightUnit()))->toUnit('g');
            $boxInfo['boxWeight'] = (new Mass($boxInfo['boxWeight'], static::getWeightUnit()))->toUnit('g');
            $boxInfo['boxLength'] = (new Length($boxInfo['boxLength'], static::getDimensionUnit()))->toUnit('mm');
            $boxInfo['boxWidth'] = (new Length($boxInfo['boxWidth'], static::getDimensionUnit()))->toUnit('mm');
            $boxInfo['boxHeight'] = (new Length($boxInfo['boxHeight'], static::getDimensionUnit()))->toUnit('mm');

            $boxes[] = $boxInfo;
        }

        return $boxes;
    }

    public function packOrder(Order $order, ?array $lineItems = [])
    {
        $packer = $defaultPacker = new InfalliblePacker();
        $singleBox = null;

        $packOrderEvent = new PackOrderEvent([
            'packer' => $packer,
            'order' => $order,
        ]);

        if ($this->hasEventHandlers(self::EVENT_BEFORE_PACK_ORDER)) {
            $this->trigger(self::EVENT_BEFORE_PACK_ORDER, $packOrderEvent);

            // Allow event hander to override $packer
            $packer = $packOrderEvent->packer;

            // Allow event handler to override $order
            $order = $packOrderEvent->order;
        }

        // We can pass in specific line items to pack, but default to the entire order
        $packWholeOrder = !$lineItems;

        if ($packWholeOrder) {
            $lineItems = PostieHelper::getOrderLineItems($order);
        }

        if ($this->getPackingMethod() === self::PACKING_SINGLE_BOX) {
            // Size the box to the items being packed, so a shipment for some line items isn't given the whole order's box
            if ($packWholeOrder) {
                $dimensions = $this->getOrderDimensions($order, static::getWeightUnit(), static::getDimensionUnit());
            } else {
                $dimensions = $this->_getLineItemsDimensions($lineItems);
            }

            // Let providers define the max weight for boxes
            $maxWeight = $this->getMaxPackageWeight($order) ?? $dimensions['weight'];

            $singleBox = new Box([
                'reference' => "Single Box",
                'outerWidth' => $dimensions['width'],
                'outerLength' => $dimensions['length'],
                'outerDepth' => $dimensions['height'],
                'emptyWeight' => 0,
                'innerWidth' => $dimensions['width'],
                'innerLength' => $dimensions['length'],
                'innerDepth' => $dimensions['height'],
                'maxWeight' => $maxWeight,
            ]);

            $packer->addBox($singleBox);

            foreach ($lineItems as $lineItem) {
                if ($boxItem = $this->getBoxItemFromLineItem($lineItem)) {
                    $packer->addItem($boxItem, $lineItem->qty);
                }
            }
        }

        // Each item's box is already known when packing individually, and the packer is slow to work that out for a mixed
        // order. Only a packer that a `beforePackOrder` handler has swapped in needs to pack them itself.
        $packIndividually = $this->getPackingMethod() === self::PACKING_PER_ITEM;
        $useIndividualBoxes = $packIndividually && $packer::class === InfalliblePacker::class;
        $individualBoxes = [];

        if ($useIndividualBoxes) {
            foreach ($lineItems as $lineItem) {
                $box = $this->getBoxFromLineItem($lineItem);

                for ($i = 0; $i < $lineItem->qty; $i++) {
                    if (!$boxItem = $this->getBoxItemFromLineItem($lineItem)) {
                        continue;
                    }

                    if ($box) {
                        $packedItemList = new PackedItemList();
                        $packedItemList->insert(new PackedItem($boxItem, 0, 0, 0, $boxItem->getWidth(), $boxItem->getLength(), $boxItem->getDepth()));

                        $individualBoxes[] = new PackedBox($box, $packedItemList);
                    } else {
                        // A custom provider might not give an item a box, so it gets an extra box below
                        $packer->addItem($boxItem, 1);
                    }
                }
            }
        }

        // If packing boxes individually, create boxes exactly the same size as each item
        if ($packIndividually && !$useIndividualBoxes) {
            foreach ($lineItems as $lineItem) {
                // Don't forget to factor in quantities
                for ($i = 0; $i < $lineItem->qty; $i++) {
                    // Generate a box that's exactly fitted to the item. Only add it once per line item, as the packer can use each
                    // box any number of times, and trying identical copies of it for every item gets very slow.
                    if ($i === 0 && ($box = $this->getBoxFromLineItem($lineItem))) {
                        $packer->addBox($box);
                    }

                    // Add the single item to the single box
                    if ($boxItem = $this->getBoxItemFromLineItem($lineItem)) {
                        $packer->addItem($boxItem, 1);
                    }
                }
            }
        }

        // Run 4D bin-packing to the best of our ability
        if ($this->getPackingMethod() === self::PACKING_BOX) {
            // For all boxes we've defined, add them.
            foreach ($this->getBoxSizes() as $boxInfo) {
                $packer->addBox(new Box([
                    'reference' => $boxInfo['name'],
                    'outerWidth' => $boxInfo['boxWidth'],
                    'outerLength' => $boxInfo['boxLength'],
                    'outerDepth' => $boxInfo['boxHeight'],
                    'emptyWeight' => $boxInfo['boxWeight'],
                    'innerWidth' => $boxInfo['boxWidth'],
                    'innerLength' => $boxInfo['boxLength'],
                    'innerDepth' => $boxInfo['boxHeight'],
                    'maxWeight' => $boxInfo['maxWeight'],

                    // Optional - for some providers
                    'type' => $boxInfo['boxType'] ?? '',
                ]));
            }

            // For each item in the cart, add them to the packer to figure out the best fit
            foreach ($lineItems as $lineItem) {
                if ($boxItem = $this->getBoxItemFromLineItem($lineItem)) {
                    $packer->addItem($boxItem, $lineItem->qty);
                }
            }
        }

        // Get a collection of packed boxes
        $packedBoxes = $packer->pack();

        foreach ($individualBoxes as $individualBox) {
            $packedBoxes->insert($individualBox);
        }

        // Any unpacked items need to be re-packed with their own individual boxes. This is to ensure that no
        // large items get left behind in shipping calculations. Only `InfalliblePacker` keeps unpacked items, and
        // `beforePackOrder` handlers can swap in any other `Packer`.
        $unpackedItems = method_exists($packer, 'getUnpackedItems') ? $packer->getUnpackedItems() : null;

        if ($unpackedItems) {
            foreach ($unpackedItems as $i => $unpackedItem) {
                // Create a single box, and create a packed item manually
                $box = new Box([
                    'reference' => "Extra Box {$i}",
                    'outerWidth' => $unpackedItem->getWidth(),
                    'outerLength' => $unpackedItem->getLength(),
                    'outerDepth' => $unpackedItem->getDepth(),
                    'emptyWeight' => 0,
                    'innerWidth' => $unpackedItem->getWidth(),
                    'innerLength' => $unpackedItem->getLength(),
                    'innerDepth' => $unpackedItem->getDepth(),
                    'maxWeight' => $unpackedItem->getWeight(),
                ]);

                $packedItem = new PackedItem($unpackedItem, 0, 0, 0, $unpackedItem->getWidth(), $unpackedItem->getLength(), $unpackedItem->getDepth());

                // Create a packed list
                $packedItemList = new PackedItemList();
                $packedItemList->insert($packedItem);

                // Add the list items to the box
                $packedBox = new PackedBox($box, $packedItemList);

                // Add the packed box to any other boxes, natively packed.
                $packedBoxes->insert($packedBox);
            }
        }

        // A packer from a `beforePackOrder` handler might split the order on purpose, so leave what it packed
        if ($singleBox && $packer === $defaultPacker && count($packedBoxes) > 1 && ($stackedBox = $this->_getStackedBox($singleBox, $packedBoxes))) {
            $packedBoxes = new PackedBoxList();
            $packedBoxes->insert($stackedBox);
        }

        // The single box is sized to fit the whole order. When the order ends up in several packages, usually because it's
        // too heavy for one, size each package to what's packed in it, instead of giving them all the whole order's size.
        if ($singleBox && count($packedBoxes) > 1) {
            $resizedBoxes = new PackedBoxList();

            foreach ($packedBoxes as $packedBox) {
                // Leave extra boxes, and any boxes that `beforePackOrder` handlers added
                if ($packedBox->getBox() === $singleBox) {
                    // Items without dimensions take up no space, so keep the single box's size for any side they leave at zero
                    $width = $packedBox->getUsedWidth() ?: $singleBox->getInnerWidth();
                    $length = $packedBox->getUsedLength() ?: $singleBox->getInnerLength();
                    $depth = $packedBox->getUsedDepth() ?: $singleBox->getInnerDepth();

                    // Packed boxes share the one box, so each needs its own copy
                    $box = clone $singleBox;
                    $box->setOuterWidth($width);
                    $box->setOuterLength($length);
                    $box->setOuterDepth($depth);
                    $box->setInnerWidth($width);
                    $box->setInnerLength($length);
                    $box->setInnerDepth($depth);

                    $packedBox = new PackedBox($box, $packedBox->getItems());
                }

                $resizedBoxes->insert($packedBox);
            }

            $packedBoxes = $resizedBoxes;
        }

        $packedBoxes = new PackedBoxes($packedBoxes, static::getWeightUnit(), static::getDimensionUnit());

        $packOrderEvent = new PackOrderEvent([
            'packer' => $packer,
            'order' => $order,
            'packedBoxes' => $packedBoxes,
        ]);

        if ($this->hasEventHandlers(self::EVENT_AFTER_PACK_ORDER)) {
            $this->trigger(self::EVENT_AFTER_PACK_ORDER, $packOrderEvent);
        }

        return $packOrderEvent->packedBoxes;
    }

    public function getTestingOriginAddress(): Address
    {
        return TestingHelper::getTestAddress('US', ['locality' => 'Cupertino']);
    }

    public function getTestingDestinationAddress(): Address
    {
        return TestingHelper::getTestAddress('US', ['locality' => 'Mountain View']);
    }

    /**
     * Returns the addresses to test rates with, keyed as `getTestRates()` expects them. Providers override the methods
     * above for their built-in addresses, which are used until an address is saved for this provider.
     */
    public function getTestingAddresses(): array
    {
        return [
            'from' => $this->_createSavedTestingAddress($this->testingOriginAddress) ?? $this->getTestingOriginAddress(),
            'to' => $this->_createSavedTestingAddress($this->testingDestinationAddress) ?? $this->getTestingDestinationAddress(),
        ];
    }

    public function getTestingPackage(): array
    {
        return TestingHelper::getTestPackedBoxes(static::getDimensionUnit(), static::getWeightUnit())[0];
    }


    // Private Methods
    // =========================================================================

    /**
     * The carrier's response for the rate the customer was quoted, as some carriers' labels need details from it.
     */
    private function _getQuotedResponse(Order $order, string $serviceCode, array $lineItems): array
    {
        // The quote was for the whole order, so its details might not suit a shipment for part of it
        if ($lineItems) {
            $quantities = [];

            foreach ($lineItems as $lineItem) {
                $quantities[$lineItem->id] = $lineItem->qty;
            }

            foreach (PostieHelper::getOrderLineItems($order) as $lineItem) {
                if (($quantities[$lineItem->id] ?? 0) < $lineItem->qty) {
                    return [];
                }
            }
        }

        foreach (array_reverse(Postie::$plugin->getRates()->getRatesByOrderId($order->id)) as $rate) {
            if ($rate->providerHandle === $this->handle && $rate->service === $serviceCode) {
                $response = is_string($rate->response) ? Json::decodeIfJson($rate->response) : $rate->response;

                return is_array($response) ? $response : [];
            }
        }

        return [];
    }

    private function _createSavedTestingAddress(array $address): ?Address
    {
        $values = TestingHelper::getAddressValues($address);

        return implode('', $values) !== '' ? new Address($values) : null;
    }

    private function _getDefaultBoxes(): array
    {
        $boxes = static::defineDefaultBoxes();
        [$dimensionUnit, $weightUnit] = static::defineDefaultBoxUnits();
        $toDimensionUnit = static::getDimensionUnit();
        $toWeightUnit = static::getWeightUnit();

        if ($dimensionUnit === $toDimensionUnit && $weightUnit === $toWeightUnit) {
            return $boxes;
        }

        // Box sizes are read in the provider's units, so convert any defaults defined in other units
        foreach ($boxes as $key => $box) {
            foreach (['boxLength', 'boxWidth', 'boxHeight'] as $attribute) {
                $boxes[$key][$attribute] = round((new Length($box[$attribute], $dimensionUnit))->toUnit($toDimensionUnit), 2);
            }

            foreach (['boxWeight', 'maxWeight'] as $attribute) {
                $boxes[$key][$attribute] = round((new Mass($box[$attribute], $weightUnit))->toUnit($toWeightUnit), 3);
            }
        }

        return $boxes;
    }

    /**
     * The single box is as long and wide as the largest items, and as high as all of them together, so they always fit in
     * it when stacked. The packer doesn't always find that, so stack them here if they're within the box's weight limit.
     */
    private function _getStackedBox(Box $singleBox, PackedBoxList $packedBoxes): ?PackedBox
    {
        $packedItems = new PackedItemList();
        $depth = 0;
        $weight = 0;

        foreach ($packedBoxes as $packedBox) {
            // Leave extra boxes, and any boxes that `beforePackOrder` handlers added
            if ($packedBox->getBox() !== $singleBox) {
                return null;
            }

            foreach ($packedBox->getItems() as $packedItem) {
                $item = $packedItem->getItem();

                // A custom provider's items can limit what they're packed with
                if ($item instanceof ConstrainedItem || $item instanceof ConstrainedPlacementItem) {
                    return null;
                }

                if ($item->getWidth() > $singleBox->getInnerWidth() || $item->getLength() > $singleBox->getInnerLength()) {
                    return null;
                }

                $packedItems->insert(new PackedItem($item, 0, 0, $depth, $item->getWidth(), $item->getLength(), $item->getDepth()));
                $depth += $item->getDepth();
                $weight += $item->getWeight();
            }
        }

        if ($depth > $singleBox->getInnerDepth() || $weight > $singleBox->getMaxWeight()) {
            return null;
        }

        return new PackedBox($singleBox, $packedItems);
    }

    private function _getLineItemsDimensions(array $lineItems): array
    {
        $maxWidth = 0;
        $maxLength = 0;
        $totalHeight = 0;
        $totalWeight = 0;

        // Size the box like `getOrderDimensions()`, but for the given line items only. Measure them with
        // `getLineItemDimensions()` (in g/mm) as the packed items are, so custom line items' options are used.
        foreach ($lineItems as $lineItem) {
            if (!$dimensions = $this->getLineItemDimensions($lineItem)) {
                continue;
            }

            $maxLength = max($maxLength, $dimensions['length']);
            $maxWidth = max($maxWidth, $dimensions['width']);
            $totalHeight += ($lineItem->qty * $dimensions['height']);
            $totalWeight += ($lineItem->qty * $dimensions['weight']);
        }

        return [
            'length' => $maxLength,
            'width' => $maxWidth,
            'height' => $totalHeight,
            'weight' => $totalWeight,
        ];
    }
}
