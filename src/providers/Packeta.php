<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;

use Craft;
use craft\elements\Address;
use craft\helpers\App;

use craft\commerce\elements\Order;

use verbb\shippy\carriers\Packeta as PacketaCarrier;
use verbb\shippy\models\Shipment;

class Packeta extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'Packeta');
    }

    public static function getCarrierClass(): string
    {
        return PacketaCarrier::class;
    }

    public static function supportsPriceTable(): bool
    {
        return true;
    }


    // Properties
    // =========================================================================

    public ?string $apiPassword = null;
    public ?string $apiKey = null;
    public ?string $senderLabel = null;

    // An editable table with no rows posts an empty string, which the rates test sets without typecasting it
    public array|string $homeDeliveryCarrierIds = [];


    // Public Methods
    // =========================================================================

    public function getApiPassword(): ?string
    {
        return App::parseEnv($this->apiPassword);
    }

    public function getApiKey(): ?string
    {
        return App::parseEnv($this->apiKey);
    }

    public function getSenderLabel(): ?string
    {
        return App::parseEnv($this->senderLabel);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        // Rates only need the price table, so the password is only required alongside the settings it's used with
        $rules[] = [['apiPassword'], 'required', 'when' => function($model) {
            return $model->enabled && ($model->apiKey || $model->senderLabel);
        }];

        $rules[] = ['homeDeliveryCarrierIds', 'validateHomeDeliveryCarrierIds'];

        return $rules;
    }

    public function beforeSave(bool $isNew): bool
    {
        // Saves a plain list, without the editable table's row keys or blank rows
        $this->homeDeliveryCarrierIds = $this->getHomeDeliveryCarrierRows();

        return parent::beforeSave($isNew);
    }

    public function validateHomeDeliveryCarrierIds($attribute, $params, $validator): void
    {
        foreach ($this->getHomeDeliveryCarrierRows() as $index => $row) {
            if (!preg_match('/^[A-Z]{2}$/', $row['countryCode']) || !ctype_digit($row['carrierId'])) {
                $this->addError($attribute, Craft::t('postie', 'Row {row}: Enter a two-letter country code and a numeric carrier ID.', [
                    'row' => $index + 1,
                ]));

                break;
            }
        }
    }

    /**
     * The home delivery carriers as a list, leaving out rows with nothing entered.
     */
    public function getHomeDeliveryCarrierRows(): array
    {
        $rows = [];

        foreach ((array)$this->homeDeliveryCarrierIds as $row) {
            if (!is_array($row)) {
                continue;
            }

            $countryCode = strtoupper(trim((string)($row['countryCode'] ?? '')));
            $carrierId = trim((string)($row['carrierId'] ?? ''));

            if ($countryCode !== '' || $carrierId !== '') {
                $rows[] = [
                    'countryCode' => $countryCode,
                    'carrierId' => $carrierId,
                ];
            }
        }

        return $rows;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();
        $config['apiPassword'] = $this->getApiPassword();
        $config['apiKey'] = $this->getApiKey();
        $config['senderLabel'] = $this->getSenderLabel();
        $config['homeDeliveryCarrierIds'] = array_column($this->getHomeDeliveryCarrierRows(), 'carrierId', 'countryCode');

        return $config;
    }

    public function prepareForShippy(Shipment $shipment, Order $order, array $lineItems = []): void
    {
        parent::prepareForShippy($shipment, $order, $lineItems);

        // Labels are only created for completed orders, and a cart has no order number yet
        if (!$order->isCompleted) {
            return;
        }

        // Packeta takes each packet's order number from the package's reference, which is otherwise the name of its box
        $orderNumber = $order->reference ?: $order->getShortNumber();
        $packages = array_values($shipment->getPackages());

        foreach ($packages as $index => $package) {
            $suffix = count($packages) > 1 ? '-' . ($index + 1) : '';

            // Shortened here so the suffix that tells an order's packets apart isn't cut off
            $package->setReference(mb_substr($orderNumber, 0, PacketaCarrier::ORDER_NUMBER_LENGTH - strlen($suffix)) . $suffix);
        }
    }

    public function getTestingOriginAddress(): Address
    {
        return new Address([
            'addressLine1' => 'Mariánské náměstí 2/2',
            'locality' => 'Praha',
            'postalCode' => '110 00',
            'countryCode' => 'CZ',
        ]);
    }

    public function getTestingDestinationAddress(): Address
    {
        return new Address([
            'addressLine1' => 'Dominikánské náměstí 196/1',
            'locality' => 'Brno',
            'postalCode' => '602 00',
            'countryCode' => 'CZ',
        ]);
    }
}
