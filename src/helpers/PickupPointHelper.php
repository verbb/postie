<?php
namespace verbb\postie\helpers;

use craft\helpers\Json;

use verbb\shippy\models\Address;
use verbb\shippy\models\PickupPoint;

class PickupPointHelper
{
    // Static Methods
    // =========================================================================

    /**
     * A pickup point as plain data, for storing with an order's rate or caching. Shippy's own `toArray()` keeps the
     * address as an object, and the carrier's raw response isn't needed once the customer has chosen.
     */
    public static function toArray(PickupPoint $pickupPoint): array
    {
        $address = $pickupPoint->getAddress();

        return [
            'id' => $pickupPoint->getId(),
            'name' => $pickupPoint->getName(),
            'type' => $pickupPoint->getType(),
            'address' => $address ? self::addressToArray($address) : null,
            'latitude' => $pickupPoint->getLatitude(),
            'longitude' => $pickupPoint->getLongitude(),
            'distance' => $pickupPoint->getDistance(),
            'openingHours' => $pickupPoint->getOpeningHours(),
        ];
    }

    /**
     * Recreates a pickup point from `toArray()` data, or a JSON string of it, returning `null` when it has no ID.
     */
    public static function fromArray(mixed $data): ?PickupPoint
    {
        if (is_string($data) && $data !== '') {
            $data = Json::decodeIfJson($data);
        }

        if (!is_array($data) || !isset($data['id']) || (string)$data['id'] === '') {
            return null;
        }

        $address = $data['address'] ?? null;

        return new PickupPoint([
            'id' => (string)$data['id'],
            'name' => isset($data['name']) ? (string)$data['name'] : null,
            'type' => isset($data['type']) ? (string)$data['type'] : null,
            'address' => is_array($address) ? $address : null,
            'latitude' => $data['latitude'] ?? null,
            'longitude' => $data['longitude'] ?? null,
            'distance' => $data['distance'] ?? null,
            'openingHours' => is_array($data['openingHours'] ?? null) ? $data['openingHours'] : [],
        ]);
    }

    public static function addressToArray(Address $address): array
    {
        return [
            'companyName' => $address->getCompanyName(),
            'street1' => $address->getStreet1(),
            'street2' => $address->getStreet2(),
            'street3' => $address->getStreet3(),
            'city' => $address->getCity(),
            'postalCode' => $address->getPostalCode(),
            'stateProvince' => $address->getStateProvince(),
            'countryCode' => $address->getCountryCode(),
        ];
    }
}
