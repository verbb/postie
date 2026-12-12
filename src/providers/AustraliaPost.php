<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;
use verbb\postie\helpers\TestingHelper;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use craft\commerce\elements\Order;

use verbb\shippy\carriers\AustraliaPost as AustraliaPostCarrier;

class AustraliaPost extends Provider
{
    // Constants
    // =========================================================================

    public const TYPE_BOX = 'box';
    public const TYPE_ENVELOPE = 'envelope';
    public const TYPE_PACKET = 'packet';
    public const TYPE_TUBE = 'tube';

    public const DEFAULT_LABEL_LAYOUT = 'A4-1pp';
    public const DEFAULT_STAR_TRACK_PACKAGING_TYPE = 'CTN';

    // The PDF layouts Australia Post accepts for each print group, matching Shippy's. A layout that isn't valid for a
    // group fails the whole label request, so each group is only offered its own.
    private const PRINT_GROUP_LAYOUTS = [
        'Parcel Post' => ['A4-1pp', 'A4-3pp', 'A4-4pp', 'A6-1pp', 'THERMAL-LABEL-A6-1PP'],
        'Express Post' => ['A4-1pp', 'A4-3pp', 'A4-4pp', 'A6-1pp', 'THERMAL-LABEL-A6-1PP'],
        'International' => ['A4-1pp', 'A4-4pp', 'THERMAL-LABEL-A6-1PP'],
        'Commercial' => ['A4-1pp', 'A4-4pp', 'A6-1pp', 'THERMAL-LABEL-A6-1PP'],
        'StarTrack' => ['A4-1pp', 'A4-2pp', 'A4-4pp', 'A4-1pp landscape', 'A4-2pp landscape', 'A6-1pp', 'THERMAL-LABEL-A6-1PP'],
        'Startrack Courier' => ['A4-1pp', 'A4-4pp', 'A6-1pp', 'THERMAL-LABEL-A6-1PP'],
        'On Demand' => ['A4-1pp', 'A4-4pp', 'A6-1pp', 'THERMAL-LABEL-A6-1PP'],
    ];


    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'Australia Post');
    }

    public static function getCarrierClass(): string
    {
        return AustraliaPostCarrier::class;
    }

    public static function defineDefaultBoxes(): array
    {
        return [
            [
                'id' => 'auspost-letter-1',
                'name' => 'DL 110 x 220',
                'boxLength' => 11,
                'boxWidth' => 22,
                'boxHeight' => 0.5,
                'boxWeight' => 0,
                'maxWeight' => 0.25,
                'boxType' => self::TYPE_ENVELOPE,
                'enabled' => true,
            ],
            [
                'id' => 'auspost-letter-2',
                'name' => 'DL 130 x 240',
                'boxLength' => 13,
                'boxWidth' => 24,
                'boxHeight' => 0.5,
                'boxWeight' => 0,
                'maxWeight' => 0.25,
                'boxType' => self::TYPE_ENVELOPE,
                'enabled' => true,
            ],
            [
                'id' => 'auspost-letter-3',
                'name' => 'C5 162 x 229',
                'boxLength' => 16.2,
                'boxWidth' => 22.9,
                'boxHeight' => 2,
                'boxWeight' => 0,
                'maxWeight' => 0.5,
                'boxType' => self::TYPE_ENVELOPE,
                'enabled' => true,
            ],
            [
                'id' => 'auspost-letter-4',
                'name' => 'C4 324 x 229',
                'boxLength' => 32.4,
                'boxWidth' => 22.9,
                'boxHeight' => 2,
                'boxWeight' => 0,
                'maxWeight' => 0.5,
                'boxType' => self::TYPE_ENVELOPE,
                'enabled' => true,
            ],
            [
                'id' => 'auspost-letter-5',
                'name' => 'B4 353 x 250',
                'boxLength' => 35.3,
                'boxWidth' => 25,
                'boxHeight' => 2,
                'boxWeight' => 0,
                'maxWeight' => 0.5,
                'boxType' => self::TYPE_ENVELOPE,
                'enabled' => true,
            ],
            [
                'id' => 'auspost-satchel-1',
                'name' => 'Small Satchel',
                'boxLength' => 35.5,
                'boxWidth' => 22.5,
                'boxHeight' => 8,
                'boxWeight' => 0,
                'maxWeight' => 5,
                'boxType' => self::TYPE_PACKET,
                'enabled' => true,
            ],
            [
                'id' => 'auspost-satchel-2',
                'name' => 'Medium Satchel',
                'boxLength' => 39,
                'boxWidth' => 27,
                'boxHeight' => 12,
                'boxWeight' => 0,
                'maxWeight' => 5,
                'boxType' => self::TYPE_PACKET,
                'enabled' => true,
            ],
            [
                'id' => 'auspost-satchel-3',
                'name' => 'Large Satchel',
                'boxLength' => 41.5,
                'boxWidth' => 31.5,
                'boxHeight' => 14,
                'boxWeight' => 0,
                'maxWeight' => 5,
                'boxType' => self::TYPE_PACKET,
                'enabled' => true,
            ],
            [
                'id' => 'auspost-satchel-4',
                'name' => 'Extra Large Satchel',
                'boxLength' => 44,
                'boxWidth' => 51,
                'boxHeight' => 15,
                'boxWeight' => 0,
                'maxWeight' => 5,
                'boxType' => self::TYPE_PACKET,
                'enabled' => true,
            ],
            [
                'id' => 'auspost-box-1',
                'name' => 'Small Box',
                'boxLength' => 16,
                'boxWidth' => 22,
                'boxHeight' => 7,
                'boxWeight' => 0,
                'maxWeight' => 5,
                'boxType' => self::TYPE_BOX,
                'enabled' => true,
            ],
            [
                'id' => 'auspost-box-2',
                'name' => 'Medium Box',
                'boxLength' => 19,
                'boxWidth' => 24,
                'boxHeight' => 12,
                'boxWeight' => 0,
                'maxWeight' => 5,
                'boxType' => self::TYPE_BOX,
                'enabled' => true,
            ],
            [
                'id' => 'auspost-box-3',
                'name' => 'Large Box',
                'boxLength' => 28,
                'boxWidth' => 39,
                'boxHeight' => 14,
                'boxWeight' => 0,
                'maxWeight' => 5,
                'boxType' => self::TYPE_BOX,
                'enabled' => true,
            ],
            [
                'id' => 'auspost-box-4',
                'name' => 'Extra Large Box',
                'boxLength' => 27.7,
                'boxWidth' => 44,
                'boxHeight' => 16.8,
                'boxWeight' => 0,
                'maxWeight' => 5,
                'boxType' => self::TYPE_BOX,
                'enabled' => true,
            ],
        ];
    }

    public static function getServiceList(): array
    {
        return array_merge(...array_values(parent::getServiceList()));
    }


    // Properties
    // =========================================================================

    public ?string $apiKey = null;
    public ?string $password = null;
    public ?string $accountNumber = null;
    public bool $useShipmentPrices = false;
    public bool $isStarTrack = false;
    public ?string $starTrackPackagingType = self::DEFAULT_STAR_TRACK_PACKAGING_TYPE;
    public bool $consolidateShipments = false;
    public ?string $labelLayout = self::DEFAULT_LABEL_LAYOUT;
    public array $labelLayouts = [];

    private int $maxDomesticWeight = 22000; // 22kg
    private int $maxInternationalWeight = 20000; // 20kg


    // Public Methods
    // =========================================================================

    public function getApiKey(): ?string
    {
        return App::parseEnv($this->apiKey);
    }

    public function getPassword(): ?string
    {
        return App::parseEnv($this->password);
    }

    public function getAccountNumber(): ?string
    {
        return App::parseEnv($this->accountNumber);
    }

    public function getStarTrackPackagingType(): string
    {
        return App::parseEnv($this->starTrackPackagingType) ?: self::DEFAULT_STAR_TRACK_PACKAGING_TYPE;
    }

    public function beforeSave(bool $isNew): bool
    {
        // Only save the print groups with their own layout
        $this->labelLayouts = array_filter($this->labelLayouts);

        return parent::beforeSave($isNew);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['apiKey'], 'required', 'when' => function($model) {
            return $model->enabled;
        }];

        $rules[] = [['password', 'accountNumber'], 'required', 'when' => function($model) {
            return $model->enabled && $model->getApiType() === self::API_SHIPPING;
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();
        $config['apiKey'] = $this->getApiKey();

        if ($this->getApiType() === self::API_SHIPPING) {
            $config['password'] = $this->getPassword();
            $config['accountNumber'] = $this->getAccountNumber();
            $config['useShipmentPrices'] = $this->useShipmentPrices;
            $config['isStarTrack'] = $this->isStarTrack;
            $config['starTrackPackagingType'] = $this->getStarTrackPackagingType();
        }

        return $config;
    }

    public function getLabelOptions(): array
    {
        $options = parent::getLabelOptions();

        if ($this->labelLayout && $this->labelLayout !== self::DEFAULT_LABEL_LAYOUT) {
            $options['layoutType'] = $this->labelLayout;
        }

        if ($labelLayouts = array_filter($this->labelLayouts)) {
            $options['layoutTypes'] = $labelLayouts;
        }

        if ($this->_usesStarTrack() && $this->consolidateShipments) {
            $options['consolidate'] = true;
        }

        return $options;
    }

    public function getApiTypeOptions(): array
    {
        return [
            ['label' => Craft::t('postie', 'Postage Assessment Calculation (Rates Only)'), 'value' => self::API_RATES],
            ['label' => Craft::t('postie', 'Shipping and Tracking (All)'), 'value' => self::API_SHIPPING],
        ];
    }

    /**
     * StarTrack's own packaging types, which it calls unit types. Contracts can allow others.
     */
    public function getStarTrackPackagingTypes(): array
    {
        return [
            'CTN' => Craft::t('postie', 'Carton'),
            'PAL' => Craft::t('postie', 'Pallet'),
            'SAT' => Craft::t('postie', 'Satchel'),
            'BAG' => Craft::t('postie', 'Bag'),
            'ENV' => Craft::t('postie', 'Envelope'),
            'ITM' => Craft::t('postie', 'Item'),
            'JIF' => Craft::t('postie', 'Jiffy Bag'),
            'SKI' => Craft::t('postie', 'Skid'),
        ];
    }

    /**
     * The label layouts for a print group, or every layout when no group is given.
     */
    public function getLabelLayoutOptions(?string $printGroup = null): array
    {
        $layouts = [
            'A4-1pp' => Craft::t('postie', 'A4, one label per page'),
            'A4-2pp' => Craft::t('postie', 'A4, two labels per page'),
            'A4-3pp' => Craft::t('postie', 'A4, three labels per page'),
            'A4-4pp' => Craft::t('postie', 'A4, four labels per page'),
            'A4-1pp landscape' => Craft::t('postie', 'A4 landscape, one label per page'),
            'A4-2pp landscape' => Craft::t('postie', 'A4 landscape, two labels per page'),
            'A6-1pp' => Craft::t('postie', 'A6, one label per page'),
            'THERMAL-LABEL-A6-1PP' => Craft::t('postie', 'A6 thermal, one label per page'),
        ];

        $options = [];

        if ($printGroup !== null) {
            $options[] = ['label' => Craft::t('postie', 'Same as Label Layout'), 'value' => ''];
            $layouts = array_intersect_key($layouts, array_flip(self::PRINT_GROUP_LAYOUTS[$printGroup] ?? []));
        }

        foreach ($layouts as $value => $label) {
            $options[] = ['label' => $label, 'value' => $value];
        }

        return $options;
    }

    /**
     * Australia Post's print groups, keyed by the name its API uses.
     */
    public function getPrintGroups(): array
    {
        return [
            'Parcel Post' => Craft::t('postie', 'Parcel Post'),
            'Express Post' => Craft::t('postie', 'Express Post'),
            'International' => Craft::t('postie', 'International'),
            'Commercial' => Craft::t('postie', 'Commercial'),
            'StarTrack' => Craft::t('postie', 'StarTrack'),
            'Startrack Courier' => Craft::t('postie', 'StarTrack Courier'),
            'On Demand' => Craft::t('postie', 'On Demand'),
        ];
    }

    public function getBoxSizesSettings(): array
    {
        $sizes = parent::getBoxSizesSettings();

        $boxTypes = [
            ['label' => Craft::t('postie', 'Box'), 'value' => self::TYPE_BOX],
            ['label' => Craft::t('postie', 'Envelope'), 'value' => self::TYPE_ENVELOPE],
            ['label' => Craft::t('postie', 'Packet'), 'value' => self::TYPE_PACKET],
            ['label' => Craft::t('postie', 'Tube'), 'value' => self::TYPE_TUBE],
        ];

        // StarTrack is sent a box's type when it's one of its own, and the default packaging type for any other
        if ($this->_usesStarTrack()) {
            foreach ($this->getStarTrackPackagingTypes() as $value => $label) {
                $boxTypes[] = ['label' => Craft::t('postie', 'StarTrack {type}', ['type' => $label]), 'value' => $value];
            }
        }

        $newCols = [
            'boxType' => [
                'type' => 'select',
                'heading' => Craft::t('postie', 'Type'),
                'thin' => true,
                'small' => true,
                'options' => $boxTypes,
            ],
        ];

        // Add the new column, but before the enabled lightswitch
        $index = array_search('enabled', array_keys($sizes));

        return array_merge(array_slice($sizes, 0, $index), $newCols, array_slice($sizes, $index));
    }

    public function getMaxPackageWeight(Order $order): ?int
    {
        // Australia Post's parcel limits don't apply to StarTrack, which also carries pallets
        if ($this->_usesStarTrack()) {
            return null;
        }

        if ($this->getIsInternational($order)) {
            return $this->maxInternationalWeight;
        }

        return $this->maxDomesticWeight;
    }

    public function getTestingOriginAddress(): Address
    {
        return TestingHelper::getTestAddress('AU', ['administrativeArea' => 'VIC']);
    }

    public function getTestingDestinationAddress(): Address
    {
        return TestingHelper::getTestAddress('AU', ['administrativeArea' => 'TAS']);
    }


    // Private Methods
    // =========================================================================

    private function _usesStarTrack(): bool
    {
        // StarTrack contracts are only available through the Shipping and Tracking API
        return $this->isStarTrack && $this->getApiType() === self::API_SHIPPING;
    }

}
