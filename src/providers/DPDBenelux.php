<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;
use verbb\postie\helpers\TestingHelper;

use Craft;
use craft\elements\Address;
use craft\helpers\App;
use craft\helpers\Json;

use craft\commerce\elements\Order;

use verbb\shippy\carriers\DPDBenelux as DPDBeneluxCarrier;
use verbb\shippy\models\LabelResponse;
use verbb\shippy\models\Shipment;

class DPDBenelux extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'DPD Benelux');
    }

    public static function getCarrierClass(): string
    {
        return DPDBeneluxCarrier::class;
    }

    public static function supportsPriceTable(): bool
    {
        return true;
    }


    // Constants
    // =========================================================================

    // DPD's login tokens last a day. Shippy checks each token's own expiry, so this only clears out old ones.
    private const TOKEN_CACHE_DURATION = 86400;


    // Properties
    // =========================================================================

    public ?string $delisId = null;
    public ?string $password = null;
    public string $businessUnit = DPDBeneluxCarrier::BUSINESS_UNIT_NL;
    public ?string $depot = null;
    public ?string $language = null;
    public string $labelSize = 'A6';
    public string $labelStartPosition = 'UPPER_LEFT';

    private int $maxWeight = 31500; // 31.5kg


    // Public Methods
    // =========================================================================

    public function getDelisId(): ?string
    {
        return App::parseEnv($this->delisId);
    }

    public function getPassword(): ?string
    {
        return App::parseEnv($this->password);
    }

    public function getDepot(): ?string
    {
        return App::parseEnv($this->depot);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        // Rates come from the price table without any credentials, but everything else needs both
        $rules[] = [['delisId', 'password'], 'required', 'when' => function($model) {
            return $model->enabled && ($model->delisId || $model->password);
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();

        // Blank credentials are left unset, so Shippy never sends DPD a request without them
        $config['delisId'] = $this->getDelisId() ?: null;
        $config['password'] = $this->getPassword() ?: null;
        $config['businessUnit'] = $this->businessUnit;
        $config['depot'] = $this->getDepot() ?: null;
        $config['language'] = $this->language ?: null;
        $config['labelSize'] = $this->labelSize;
        $config['labelStartPosition'] = $this->labelStartPosition;

        if ($config['delisId'] && $config['password']) {
            // DPD can block an account that logs in more than 10 times a day, so each login's token is kept for later
            // requests. The password is part of the key, so changing it logs in again.
            $cacheKey = 'postie-dpd-benelux-token:' . md5(Json::encode([
                $config['isProduction'],
                $config['businessUnit'],
                $config['delisId'],
                $config['password'],
            ]));

            if (is_array($token = Craft::$app->getCache()->get($cacheKey))) {
                $config['authToken'] = $token['authToken'] ?? null;
                $config['authTokenExpires'] = $token['authTokenExpires'] ?? null;

                // Labels need the depot DPD gives with the login, unless the provider has its own
                $config['depot'] ??= $token['depot'] ?? null;
            }

            $config['authTokenCallback'] = static function(array $token) use ($cacheKey): void {
                Craft::$app->getCache()->set($cacheKey, $token, self::TOKEN_CACHE_DURATION);
            };
        }

        return $config;
    }

    public function prepareForShippy(Shipment $shipment, Order $order, array $lineItems = []): void
    {
        parent::prepareForShippy($shipment, $order, $lineItems);

        // DPD prints each package's reference on its label, which is otherwise the name of its box. A cart has no order
        // number yet, and doesn't need one for rates.
        if ($order->isCompleted) {
            $packages = array_values($shipment->getPackages());

            foreach ($packages as $index => $package) {
                $package->setReference(($order->reference ?: $order->getShortNumber()) . (count($packages) > 1 ? '-' . ($index + 1) : ''));
            }
        }
    }

    public function getLabels(Order $order, string $serviceCode, array $lineItems = []): ?LabelResponse
    {
        // Shippy throws an exception without credentials, which stores that only quote rates don't have
        if (!$this->getCarrier()->canCreateLabels()) {
            return new LabelResponse([
                'errors' => [Craft::t('postie', 'DPD Benelux labels need a DelisID and Password.')],
            ]);
        }

        return parent::getLabels($order, $serviceCode, $lineItems);
    }

    public function getMaxPackageWeight(Order $order): ?int
    {
        return $this->maxWeight;
    }

    public function getTestingOriginAddress(): Address
    {
        return TestingHelper::getTestAddress('NL', ['locality' => 'Rotterdam']);
    }

    public function getTestingDestinationAddress(): Address
    {
        return TestingHelper::getTestAddress('NL', ['locality' => 'Amsterdam']);
    }
}
