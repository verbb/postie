<?php
namespace verbb\postie\providers;

use verbb\postie\base\Provider;
use verbb\postie\records\Shipment as ShipmentRecord;

use Craft;
use craft\db\Query;
use craft\elements\Address;
use craft\helpers\App;
use craft\helpers\Json;

use craft\commerce\elements\Order;

use verbb\shippy\carriers\CarrierInterface;
use verbb\shippy\carriers\Chilexpress as ChilexpressCarrier;
use verbb\shippy\events\TrackingEvent;
use verbb\shippy\models\Shipment;

class Chilexpress extends Provider
{
    // Static Methods
    // =========================================================================

    public static function displayName(): string
    {
        return Craft::t('postie', 'Chilexpress');
    }

    public static function getCarrierClass(): string
    {
        return ChilexpressCarrier::class;
    }


    // Properties
    // =========================================================================

    public ?string $coverageApiKey = null;
    public ?string $ratesApiKey = null;
    public ?string $shipmentsApiKey = null;
    public ?string $customerCardNumber = null;
    public ?string $rut = null;
    public ?string $originCountyCode = null;
    public bool $businessRates = false;
    public ?string $senderPhone = null;
    public ?string $phoneField = null;

    private bool $_addsTrackingReferences = false;


    // Public Methods
    // =========================================================================

    public function getCoverageApiKey(): ?string
    {
        return App::parseEnv($this->coverageApiKey);
    }

    public function getRatesApiKey(): ?string
    {
        return App::parseEnv($this->ratesApiKey);
    }

    public function getShipmentsApiKey(): ?string
    {
        return App::parseEnv($this->shipmentsApiKey);
    }

    public function getCustomerCardNumber(): ?string
    {
        return App::parseEnv($this->customerCardNumber);
    }

    public function getRut(): ?string
    {
        return App::parseEnv($this->rut);
    }

    public function getOriginCountyCode(): ?string
    {
        return App::parseEnv($this->originCountyCode);
    }

    public function getSenderPhone(): ?string
    {
        return App::parseEnv($this->senderPhone);
    }

    public function defineRules(): array
    {
        $rules = parent::defineRules();

        $rules[] = [['coverageApiKey', 'ratesApiKey'], 'required', 'when' => function($model) {
            return $model->enabled;
        }];

        $rules[] = [['customerCardNumber'], 'required', 'when' => function($model) {
            return $model->enabled && $model->businessRates;
        }];

        return $rules;
    }

    public function getCarrier(): CarrierInterface
    {
        $carrier = parent::getCarrier();

        // The carrier is kept for the provider's lifetime, so only listen to it once
        if (!$this->_addsTrackingReferences) {
            $carrier->on($carrier::EVENT_BEFORE_FETCH_TRACKING, [$this, 'beforeFetchTracking']);

            $this->_addsTrackingReferences = true;
        }

        return $carrier;
    }

    public function getCarrierConfig(): array
    {
        $config = parent::getCarrierConfig();
        $config['coverageApiKey'] = $this->getCoverageApiKey();
        $config['ratesApiKey'] = $this->getRatesApiKey();
        $config['businessRates'] = $this->businessRates;

        // Left out when blank, so Shippy names the missing setting instead of sending it to Chilexpress
        $config['shipmentsApiKey'] = $this->getShipmentsApiKey() ?: null;
        $config['customerCardNumber'] = $this->getCustomerCardNumber() ?: null;
        $config['rut'] = $this->getRut() ?: null;
        $config['originCountyCode'] = $this->getOriginCountyCode() ?: null;

        return $config;
    }

    public function prepareForShippy(Shipment $shipment, Order $order, array $lineItems = []): void
    {
        parent::prepareForShippy($shipment, $order, $lineItems);

        // Addresses have no phone number, which Chilexpress needs for labels
        if ($senderPhone = $this->getSenderPhone()) {
            $shipment->getFrom()->setPhone($senderPhone);
        }

        // The field may have been removed from orders since it was chosen
        if ($this->phoneField && $order->getFieldLayout()?->getFieldByHandle($this->phoneField)) {
            $shipment->getTo()->setPhone((string)$order->getFieldValue($this->phoneField));
        }

        // Chilexpress needs the reference again to track the shipment. Without one, Shippy sends the box's name
        $shipment->setLabelOptions(array_merge($shipment->getLabelOptions(), [
            'reference' => $this->_getOrderReference($order),
        ]));
    }

    /**
     * Chilexpress finds a transport order by its number and the reference it was created with, but Postie tracks
     * shipments by number alone. So this adds the reference from the shipment Postie saved with the label.
     */
    public function beforeFetchTracking(TrackingEvent $event): void
    {
        $request = $event->getRequest();
        $payload = $request?->getPayload() ?? [];
        $trackingNumber = (string)($payload['json']['transportOrderNumber'] ?? '');

        // Shippy sends the number as the reference when it wasn't given one, so any other reference is left alone
        if ($trackingNumber === '' || (string)($payload['json']['reference'] ?? '') !== $trackingNumber) {
            return;
        }

        if ($reference = $this->_getShipmentReference($trackingNumber)) {
            $payload['json']['reference'] = $reference;

            $request->setPayload($payload);
        }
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
            'addressLine1' => 'Avenida Libertador Bernardo O’Higgins 651',
            'locality' => 'Santiago',
            'postalCode' => '8320000',
            'administrativeArea' => 'RM',
            'countryCode' => 'CL',
        ]);
    }

    public function getTestingDestinationAddress(): Address
    {
        return new Address([
            'addressLine1' => 'Plaza Sotomayor 592',
            'locality' => 'Valparaíso',
            'postalCode' => '2340000',
            'administrativeArea' => 'VS',
            'countryCode' => 'CL',
        ]);
    }


    // Private Methods
    // =========================================================================

    private function _getOrderReference(Order $order): string
    {
        // Chilexpress returns references of up to 100 characters
        return mb_substr($order->reference ?: $order->getShortNumber(), 0, 100);
    }

    private function _getShipmentReference(string $trackingNumber): ?string
    {
        $shipment = (new Query())
            ->select(['orderId', 'response'])
            ->from([ShipmentRecord::tableName()])
            ->where(['providerHandle' => $this->handle, 'trackingNumber' => $trackingNumber])
            ->orderBy(['id' => SORT_DESC])
            ->one();

        if (!$shipment) {
            return null;
        }

        // The label's response has the reference as Chilexpress stored it, even if the order's has changed since
        $response = Json::decodeIfJson($shipment['response'] ?? '');

        foreach ((array)($response['data']['detail'] ?? []) as $detail) {
            if ((string)($detail['transportOrderNumber'] ?? '') === $trackingNumber && !empty($detail['reference'])) {
                return (string)$detail['reference'];
            }
        }

        $order = Order::find()->id($shipment['orderId'])->status(null)->one();

        return $order ? $this->_getOrderReference($order) : null;
    }
}
