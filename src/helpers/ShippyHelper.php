<?php
namespace verbb\postie\helpers;

use verbb\postie\Postie;
use verbb\postie\models\Settings;

use craft\base\ElementInterface;
use craft\elements\Address;
use craft\helpers\App;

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

    /**
     * The phone number in an element's custom field, or an empty string when it has none.
     */
    public static function getPhoneFromField(ElementInterface $element, string $handle): string
    {
        // The field may have been removed since it was chosen
        if ($handle === '' || !$element->getFieldLayout()?->getFieldByHandle($handle)) {
            return '';
        }

        $value = $element->getFieldValue($handle);

        return is_scalar($value) || $value instanceof Stringable ? trim((string)$value) : '';
    }


    // Private Methods
    // =========================================================================

    private static function _createAddress(Address $address, string $email, string $phone): ShippyAddress
    {
        [$firstName, $lastName] = self::_getNameParts($address);

        // For things like the store address, there's no first/last name, but we need to supply a name regardless.
        // Note also the scenario where we are estimating shipping, and no custom details yet
        $firstName = ($firstName ?: $address->title) ?? 'Customer';

        // Close any gap between the lines, such as a blank line 2, as some carriers' requests are invalid with one
        $addressLines = array_values(array_filter([
            (string)$address->addressLine1,
            (string)$address->addressLine2,
            (string)$address->addressLine3,
        ], fn($line) => trim($line) !== ''));

        return new ShippyAddress([
            'email' => $email,
            'phone' => $phone,
            'firstName' => $firstName,
            'lastName' => $lastName,
            'companyName' => (string)$address->organization,
            'street1' => $addressLines[0] ?? '',
            'street2' => $addressLines[1] ?? '',
            'street3' => $addressLines[2] ?? '',
            'city' => (string)$address->locality,
            'stateProvince' => (string)$address->administrativeArea,
            'postalCode' => (string)$address->postalCode,
            'countryCode' => $address->countryCode,
        ]);
    }

    /**
     * Craft fills `firstName` and `lastName` by parsing the entered full name, which drops middle names and reads
     * short first names as initials ("Mary Jane Watson" becomes "Mary" and "Watson"). Carriers print the two parts
     * joined, so split the full name where the parsed last name starts instead, keeping everything that was entered.
     * Falls back to the stored parts when the full name doesn't contain the last name.
     */
    private static function _getNameParts(Address $address): array
    {
        $firstName = (string)$address->firstName;
        $lastName = (string)$address->lastName;
        $fullName = trim((string)$address->fullName);

        if ($fullName === '' || $lastName === '') {
            return [$firstName, $lastName];
        }

        // Craft can change the last name's casing, spacing and full stops ("St John" is stored as "st. John"), so match its
        // words loosely. Match whole words, from the last one, so "Lee" isn't found inside "Leeanne" or "Ann-Lee".
        $words = array_map(fn($word) => preg_quote($word, '/'), preg_split('/[\s.]+/u', $lastName, -1, PREG_SPLIT_NO_EMPTY));
        $pattern = '/^(.*)(?<![\p{L}\p{M}\p{N}\'’-])(' . implode('(?:\.\s*|\s+)', $words) . ')(?![\p{L}\p{M}\p{N}\'’-])(.*)$/isu';

        if (!$words || !preg_match($pattern, $fullName, $matches)) {
            return [$firstName, $lastName];
        }

        [, $before, $lastName, $after] = $matches;

        if (trim($before) !== '') {
            return [trim($before), trim($lastName . $after)];
        }

        $rest = trim($after, ", \t\n\r");

        // "Watson, Mary Jane" has the last name first
        if ($rest !== '' && str_starts_with(trim($after), ',')) {
            return [$rest, $lastName];
        }

        // "Smith (Reception)" has nothing before the last name, but some carriers need both parts
        if ($rest !== '') {
            return [$lastName, trim($after)];
        }

        return [$fullName, ''];
    }

    /**
     * The address Craft sends emails from.
     */
    private static function _getStoreEmail(): string
    {
        return (string)App::parseEnv(App::mailSettings()->fromEmail);
    }

    /**
     * The phone number in an address or order's custom field. Craft's addresses don't have a phone number of their own.
     */
    private static function _getPhone(ElementInterface $element): string
    {
        /* @var Settings $settings */
        $settings = Postie::$plugin->getSettings();

        return self::getPhoneFromField($element, (string)$settings->phoneField);
    }
}
