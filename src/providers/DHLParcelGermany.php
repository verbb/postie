<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;
use verbb\postie\helpers\TestingHelper;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use craft\commerce\elements\Order;

use verbb\shippy\carriers\DHLParcelGermany as DHLParcelGermanyCarrier;
use verbb\shippy\models\Address as ShippyAddress;
use verbb\shippy\models\PickupPoint;
use verbb\shippy\models\PickupPointResponse;

class DHLParcelGermany extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'DHL Parcel Germany');
    }

    public static function getCarrierClass(): string
    {
        return DHLParcelGermanyCarrier::class;
    }

    public static function supportsPriceTable(): bool
    {
        return true;
    }


    // Properties
    // =========================================================================

    public ?string $apiKey = null;
    public ?string $apiSecret = null;
    public ?string $username = null;
    public ?string $password = null;
    public ?string $accountNumber = null;
    public ?string $participation = null;
    public array $billingNumbers = [];
    public ?string $profile = null;
    public ?string $trackingUsername = null;
    public ?string $trackingPassword = null;
    public ?string $locationFinderApiKey = null;

    private int $maxWeight = 31500; // 31.5kg


    // Public Methods
    // =========================================================================

    public function getApiKey(): ?string
    {
        return App::parseEnv($this->apiKey);
    }

    public function getApiSecret(): ?string
    {
        return App::parseEnv($this->apiSecret);
    }

    public function getUsername(): ?string
    {
        return App::parseEnv($this->username);
    }

    public function getPassword(): ?string
    {
        return App::parseEnv($this->password);
    }

    public function getAccountNumber(): ?string
    {
        return App::parseEnv($this->accountNumber);
    }

    public function getParticipation(): ?string
    {
        return App::parseEnv($this->participation);
    }

    public function getProfile(): ?string
    {
        return App::parseEnv($this->profile);
    }

    public function getTrackingUsername(): ?string
    {
        return App::parseEnv($this->trackingUsername);
    }

    public function getTrackingPassword(): ?string
    {
        return App::parseEnv($this->trackingPassword);
    }

    public function getLocationFinderApiKey(): ?string
    {
        return App::parseEnv($this->locationFinderApiKey);
    }

    /**
     * Full billing numbers keyed by service code, leaving out services without one. The settings table saves each
     * as a row, and a config file can set them as plain values.
     */
    public function getBillingNumbers(): array
    {
        $billingNumbers = [];

        foreach ($this->billingNumbers as $serviceCode => $row) {
            $billingNumber = trim((string)App::parseEnv((string)(is_array($row) ? ($row['billingNumber'] ?? '') : $row)));

            if ($billingNumber !== '') {
                $billingNumbers[$serviceCode] = $billingNumber;
            }
        }

        return $billingNumbers;
    }

    /**
     * A row for each service in the billing numbers settings table, with the values as entered.
     */
    public function getBillingNumberRows(): array
    {
        $rows = [];

        foreach (static::getServiceList() as $serviceCode => $name) {
            $row = $this->billingNumbers[$serviceCode] ?? '';

            $rows[$serviceCode] = [
                'service' => $name,
                'billingNumber' => is_array($row) ? ($row['billingNumber'] ?? '') : $row,
            ];
        }

        return $rows;
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        // Rates only need the price table, so credentials are only required alongside others they're used with
        $rules[] = [['apiKey', 'apiSecret'], 'required', 'when' => function($model) {
            return $model->enabled && ($model->apiSecret || $model->username || $model->password || $model->accountNumber || $model->trackingUsername || $model->trackingPassword);
        }];

        $rules[] = [['username', 'password'], 'required', 'when' => function($model) {
            return $model->enabled && ($model->username || $model->password || $model->accountNumber);
        }];

        $rules[] = [['accountNumber'], 'required', 'when' => function($model) {
            return $model->enabled && ($model->username || $model->password) && !$model->getBillingNumbers();
        }];

        $rules[] = [['trackingUsername', 'trackingPassword'], 'required', 'when' => function($model) {
            return $model->enabled && ($model->trackingUsername || $model->trackingPassword);
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();
        $config['apiKey'] = $this->getApiKey();
        $config['apiSecret'] = $this->getApiSecret();
        $config['username'] = $this->getUsername();
        $config['password'] = $this->getPassword();
        $config['accountNumber'] = $this->getAccountNumber();
        $config['participation'] = $this->getParticipation();
        $config['billingNumbers'] = $this->getBillingNumbers();
        $config['profile'] = $this->getProfile();
        $config['trackingUsername'] = $this->getTrackingUsername();
        $config['trackingPassword'] = $this->getTrackingPassword();
        $config['locationFinderApiKey'] = $this->getLocationFinderApiKey();

        return $config;
    }

    public function getPickupPoints(ShippyAddress $address, array $options = []): PickupPointResponse
    {
        // A label to a Packstation needs the customer's DHL PostNumber, which Postie doesn't collect, so only list
        // the post offices and parcel shops that DHL can deliver to with the customer's email address
        $options['locationTypes'] ??= ['postoffice', 'postbank', 'servicepoint'];

        return parent::getPickupPoints($address, $options);
    }

    public function getMaxPackageWeight(Order $order): ?int
    {
        return $this->maxWeight;
    }

    public function getTestingOriginAddress(): Address
    {
        return TestingHelper::getTestAddress('DE', ['locality' => 'Berlin']);
    }

    public function getTestingDestinationAddress(): Address
    {
        return TestingHelper::getTestAddress('DE', ['locality' => 'München']);
    }


    // Protected Methods
    // =========================================================================

    protected function getPickupPointForLabel(Order $order, string $serviceCode): ?PickupPoint
    {
        // DHL only delivers domestic parcels to a point, and a customer may have chosen one before changing their
        // address or shipping method
        if (!in_array($serviceCode, ['V01PAK', 'V62KP'], true) || $order->getShippingAddress()?->countryCode !== 'DE') {
            return null;
        }

        return parent::getPickupPointForLabel($order, $serviceCode);
    }
}
