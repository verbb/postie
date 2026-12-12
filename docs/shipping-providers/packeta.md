# Packeta
Packeta, known as Zásilkovna in Czechia, delivers to its own pickup points and Z-BOX parcel lockers in Czechia, Slovakia, Hungary, Romania and the rest of its network. It also delivers to customers' addresses, through its own couriers and partner carriers in each country.

Packeta do not offer live rates via their API, and their prices for businesses depend on your volume and agreement. Add your prices to the provider's [price table](docs:feature-tour/price-tables), and Postie quotes rates from it. Packeta won't return any rates until you do.

## Support
Packeta supports the following APIs:
- Rates (from your own [price table](docs:feature-tour/price-tables))
- Tracking
- Labels
- [Pickup points](docs:feature-tour/pickup-points)

:::tip
Packeta support is at Spec level. Its requests are checked against Packeta's published API documentation, but they haven't yet been run against a Packeta account. Test tracking, pickup points and labels with your own account before you rely on them.
:::

## API Credentials
Rates don't need any credentials, so you can leave these fields blank if you only quote rates. Tracking, labels and pickup points need a connection to Packeta's API with a Packeta business account.

1. Go to Packeta's <a href="https://client.packeta.com" target="_blank">client section</a> and login to your account.
1. Go to **Client support** and copy your **API password**. Paste it in the **API Password** field in Postie.
1. If your account has more than one sender, go to **Senders** and copy the label of the one your parcels are sent from. Paste it in the **Sender Label** field in Postie.

Looking up pickup points uses your API key, which is the first 16 characters of your API password. Leave the **API Key** field blank unless Packeta has given you a different one.

:::warning
Packeta has no test environment, so the **Use Production API** setting makes no difference and every label creates a real packet in your Packeta account. Packeta only charges for packets once they're handed over, so you can create test labels on your own account, or on a second account from the client section.
:::

## Services
Use these services in your price table. Their handles go in the `service` column when you import prices from a CSV file.

| Service | Handle | Delivers To |
| --- | --- | --- |
| Packeta Pick-up Point | `pickup-point` | The Packeta pickup point or Z-BOX the customer chooses. |
| Packeta Home Delivery | `home-delivery` | The customer's address. |

## Home Delivery Carriers
Packeta delivers to addresses through a different carrier in each country, and needs that carrier's ID to create a label. Postie already knows the IDs of Packeta's own home delivery in Czechia (`106`) and Slovakia (`131`). To offer home delivery to other countries, add each one to the **Home Delivery Carriers** table in Postie, with its two-letter country code and the carrier's ID. A row for Czechia or Slovakia replaces Packeta's own home delivery there.

You'll find the IDs in Packeta's list of carriers, at `https://pickup-point.api.packeta.com/v5/{apiKey}/carrier.json?lang=en`, with your API key in place of `{apiKey}`.

Some partner carriers need the customer's phone number, and are listed with `requiresPhone` set to `true`. To use one, choose the field you collect it in under Postie's settings. See [phone numbers](docs:feature-tour/shipments#phone-numbers). Packeta's own home delivery and pickup points only need the customer's email, which Postie sends.

Only add home delivery prices to your price table for countries that have a carrier. A customer can otherwise choose home delivery and pay for it, but creating the label fails because Packeta doesn't know which carrier to use.

In a [configuration file](docs:get-started/configuration), set the carriers with `homeDeliveryCarrierIds`.

```php
'providers' => [
    'packeta' => [
        'homeDeliveryCarrierIds' => [
            ['countryCode' => 'PL', 'carrierId' => '4162'],
        ],
    ],
],
```

The ID above is an example, so check it against Packeta's list.

## Pickup Points
Packeta Pick-up Point only delivers to a pickup point, so customers who choose it need to choose a pickup point or Z-BOX before they can pay. If you offer it, add a picker to your checkout as shown in [Pickup Points](docs:feature-tour/pickup-points). Postie sends the chosen point to Packeta with the label.

Points in the customer's postcode are listed first, then points in their city, then those with the nearest postcodes. You can pass these options to `craft.postie.getPickupPoints()`.

| Option | Description |
| --- | --- |
| `limit` | The most points to return, which is 10 by default. |
| `type` | `branch` for pickup points only, or `box` for Z-BOXes and other parcel lockers only. Both are returned by default. |
| `latitude`, `longitude` | Coordinates to search from, such as the customer's geocoded address. The nearest points are returned first, with their distance. |
| `maxDistance` | How far from the coordinates to search, in metres. |
| `weight` | The parcel's weight in kilograms, to leave out points that can't take it. |
| `language` | The language for point details, as a two-letter code such as `cs`. This is `en` by default. |

```twig
{% set pickupPoints = craft.postie.getPickupPoints('packeta', {
    limit: 5,
    type: 'box',
    language: 'cs',
}) %}
```

Packeta has no search, so Postie downloads Packeta's full list of points the first time each address is looked up, which can be slow. Keep Postie's caching turned on, and only list pickup points on the checkout step that needs them.

## Labels
Postie creates a Packeta packet for each package in the shipment and returns an A6 PDF label for it. Each packet is given the order's reference as its order number, followed by the package's number when the order has more than one. For home delivery through a partner carrier, you'll get that carrier's own label when they offer one.

## Tracking
Packeta's tracking covers a parcel while it's in Packeta's network. Once a parcel is handed to a partner carrier it shows as in transit, and Packeta can take a few hours to show that it's been delivered.
