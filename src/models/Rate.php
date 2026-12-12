<?php
namespace verbb\postie\models;

use verbb\postie\Postie;
use verbb\postie\base\ProviderInterface;
use verbb\postie\helpers\PickupPointHelper;

use craft\base\Model;
use craft\helpers\Json;

use DateTime;

use verbb\shippy\models\PickupPoint;

class Rate extends Model
{
    // Properties
    // =========================================================================

    public ?int $id = null;
    public ?int $orderId = null;
    public ?string $providerHandle = null;
    public ?string $rate = null;
    public ?string $service = null;
    public mixed $response = null;
    public mixed $errors = null;
    public mixed $pickupPoint = null;
    public ?DateTime $dateCreated = null;
    public ?DateTime $dateUpdated = null;
    public ?string $uid = null;

    private ?ProviderInterface $_provider = null;


    // Public Methods
    // =========================================================================

    public function getProvider(): ?ProviderInterface
    {
        if ($this->_provider) {
            return $this->_provider;
        }

        if ($this->providerHandle) {
            return $this->_provider = Postie::$plugin->getProviders()->getProviderByHandle($this->providerHandle);
        }

        return null;
    }

    /**
     * The pickup point the customer chose at checkout, if any.
     */
    public function getPickupPoint(): ?PickupPoint
    {
        return PickupPointHelper::fromArray($this->pickupPoint);
    }

    /**
     * The pickup service the point was chosen for, or `null` when it was chosen before the shipping method or suits
     * any service.
     */
    public function getPickupPointServiceCode(): ?string
    {
        $data = is_string($this->pickupPoint) ? Json::decodeIfJson($this->pickupPoint) : $this->pickupPoint;

        return is_array($data) && isset($data['serviceCode']) ? (string)$data['serviceCode'] : null;
    }
}
