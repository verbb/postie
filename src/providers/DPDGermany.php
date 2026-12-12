<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;
use verbb\postie\helpers\TestingHelper;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use craft\commerce\elements\Order;

use verbb\shippy\carriers\DPDGermany as DPDGermanyCarrier;
use verbb\shippy\models\LabelResponse;
use verbb\shippy\models\Shipment;

class DPDGermany extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'DPD Germany');
    }

    public static function getCarrierClass(): string
    {
        return DPDGermanyCarrier::class;
    }

    public static function supportsPriceTable(): bool
    {
        return true;
    }


    // Properties
    // =========================================================================

    public ?string $partnerName = null;
    public ?string $partnerToken = null;
    public ?string $cloudUserId = null;
    public ?string $userToken = null;
    public string $language = 'en_EN';
    public string $labelSize = 'PDF_A6';
    public string $labelStartPosition = 'UpperLeft';

    private int $maxWeight = 31500; // 31.5kg


    // Public Methods
    // =========================================================================

    public function getPartnerName(): ?string
    {
        return App::parseEnv($this->partnerName);
    }

    public function getPartnerToken(): ?string
    {
        return App::parseEnv($this->partnerToken);
    }

    public function getCloudUserId(): ?string
    {
        return App::parseEnv($this->cloudUserId);
    }

    public function getUserToken(): ?string
    {
        return App::parseEnv($this->userToken);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        // Rates come from the price table without any credentials, but everything else needs all four
        $rules[] = [['partnerName', 'partnerToken', 'cloudUserId', 'userToken'], 'required', 'when' => function($model) {
            return $model->enabled && ($model->partnerName || $model->partnerToken || $model->cloudUserId || $model->userToken);
        }];

        return $rules;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();

        // Blank credentials are left unset, so Shippy never sends DPD a request without them
        $config['partnerName'] = $this->getPartnerName() ?: null;
        $config['partnerToken'] = $this->getPartnerToken() ?: null;
        $config['cloudUserId'] = $this->getCloudUserId() ?: null;
        $config['userToken'] = $this->getUserToken() ?: null;
        $config['language'] = $this->language;
        $config['labelSize'] = $this->labelSize;
        $config['labelStartPosition'] = $this->labelStartPosition;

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
                'errors' => [Craft::t('postie', 'DPD Germany labels need a Partner Name, Partner Token, Cloud User ID and User Token.')],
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
        return TestingHelper::getTestAddress('DE', ['locality' => 'Berlin']);
    }

    public function getTestingDestinationAddress(): Address
    {
        return TestingHelper::getTestAddress('DE', ['locality' => 'München']);
    }
}
