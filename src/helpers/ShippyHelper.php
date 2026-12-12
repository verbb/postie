<?php
namespace verbb\postie\helpers;

use verbb\postie\Postie;
use verbb\postie\models\Settings;

use craft\base\ElementInterface;
use craft\elements\Address;
use craft\helpers\App;

use craft\commerce\Plugin as Commerce;
use craft\commerce\elements\Order;

use Stringable;

use verbb\shippy\models\Address as ShippyAddress;

class ShippyHelper
{
    // Static Methods
    // =========================================================================

    /**
     * An address for the order's customer, with their email and phone number.
     */
    public static function toAddress(Order $order, Address $address): ShippyAddress
    {
        return self::_createAddress($address, (string)$order->email, self::_getPhone($address) ?: self::_getPhone($order));
    }

    /**
     * An address for the store that's sending the order, with the store's own email and phone number.
     */
    public static function toSenderAddress(Address $address): ShippyAddress
    {
        /* @var Settings $settings */
        $settings = Postie::$plugin->getSettings();

        return self::_createAddress($address, self::_getStoreEmail(), self::_getPhone($address) ?: (string)$settings->getStorePhone());
    }


    // Private Methods
    // =========================================================================

    private static function _createAddress(Address $address, string $email, string $phone): ShippyAddress
    {
        // For things like the store address, there's no first/last name, but we need to supply a name regardless.
        // Note also the scenario where we are estimating shipping, and no custom details yet
        $firstName = ((string)$address->firstName ?: $address->title) ?? 'Customer';

        return new ShippyAddress([
            'email' => $email,
            'phone' => $phone,
            'firstName' => $firstName,
            'lastName' => (string)$address->lastName,
            'companyName' => (string)$address->organization,
            'street1' => (string)$address->addressLine1,
            'street2' => (string)$address->addressLine2,
            'city' => (string)$address->locality,
            'stateProvince' => (string)$address->administrativeArea,
            'postalCode' => (string)$address->postalCode,
            'countryCode' => $address->countryCode,
        ]);
    }

    /**
     * Commerce's own sender address for emails, or Craft's when it has none.
     */
    private static function _getStoreEmail(): string
    {
        $fromEmail = Commerce::getInstance()->getSettings()->emailSenderAddress ?: App::mailSettings()->fromEmail;

        return (string)App::parseEnv($fromEmail);
    }

    /**
     * The phone number in an address or order's custom field. Craft's addresses don't have a phone number of their own.
     */
    private static function _getPhone(ElementInterface $element): string
    {
        /* @var Settings $settings */
        $settings = Postie::$plugin->getSettings();
        $handle = (string)$settings->phoneField;

        // The field may have been removed since it was chosen
        if ($handle === '' || !$element->getFieldLayout()?->getFieldByHandle($handle)) {
            return '';
        }

        $value = $element->getFieldValue($handle);

        return is_scalar($value) || $value instanceof Stringable ? trim((string)$value) : '';
    }
}
