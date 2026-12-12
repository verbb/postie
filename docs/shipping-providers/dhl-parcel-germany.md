# DHL Parcel Germany
DHL Parcel Germany (DHL Paket) is DHL's parcel service for businesses sending from Germany, to addresses in Germany and abroad. You'll need a DHL business customer account with a customer number (EKP), and a German address as your store location. You'll also need to ensure your Craft Commerce default currency is set to Euros.

DHL runs its parcel and express services separately, with their own accounts, APIs and prices. If you send with DHL Express, through a MyDHL API account, use [DHL Express](docs:shipping-providers/dhl-express). If you send parcels from the Netherlands, Belgium or Luxembourg, use [DHL Parcel Benelux](docs:shipping-providers/dhl-parcel-benelux).

## Support
DHL Parcel Germany supports the following APIs:
- Rates (from your own [price table](docs:feature-tour/price-tables))
- Tracking
- Labels
- [Pickup points](docs:feature-tour/pickup-points)

:::tip
Labels and pickup points are checked against DHL's published API specifications. Tracking is checked against DHL's example requests, as DHL has no public specification for it. None of them have been tested with a DHL account yet, so try them with **Use Production API** off before you go live.
:::

## Services
| Handle | Service |
| --- | --- |
| `V01PAK` | DHL Paket, for parcels within Germany. |
| `V62KP` | DHL Kleinpaket, for small parcels within Germany. |
| `V53WPAK` | DHL Paket International. |
| `V54EPAK` | DHL Europaket, for parcels to businesses in Europe. |
| `V66WPI` | Warenpost International, for small goods sent abroad. |

## Rates
DHL doesn't offer rates through its API, and agrees prices with each business rather than publishing them. Enter your DHL prices in the provider's **Price Table**, using the service handles above if you import them from a CSV file. Without any prices, DHL Parcel Germany returns no rates. You don't need any API credentials to quote rates.

DHL's limit is 31.5kg for each parcel, so Postie splits heavier orders into several parcels when it packs them into a single box. Other services have lower limits, which you can set with **Max Weight** in the price table.

## API Credentials
Labels, tracking and pickup points need an app on the DHL Developer Portal. Labels also need your login for the DHL business customer portal (Geschäftskundenportal).

1. Go to the <a href="https://developer.dhl.com/" target="_blank">DHL Developer Portal</a> and log in to your account.
1. Create an app, and add the **Parcel DE Shipping (Post & Parcel Germany)** and **Parcel DE Tracking (Post & Parcel Germany)** APIs to it. Add **Location Finder - Unified** too if you want pickup points.
1. Copy the **API Key** from DHL and paste in the **API Key** field in Postie.
1. Copy the **API Secret** from DHL and paste in the **API Secret** field in Postie.
1. Enter the username and password of your DHL business customer portal login in the **Username** and **Password** fields in Postie.
1. Enter your 10-digit DHL customer number (EKP) in the **Account Number** field in Postie.

If DHL gave you a separate login for tracking, enter it in the **Tracking Username** and **Tracking Password** fields. If your Location Finder API is in a different app, enter that app's key in the **Location Finder API Key** field.

### Billing Numbers
DHL bills each shipment to a 14-character billing number, made from your customer number, two digits for the service and your two-character participation number. Postie builds it for you, using `01` as the participation number unless you enter another **Participation Number**. For example, DHL Paket for the customer number `3333333333` is billed to `33333333330101`.

If a service has a different participation number in your contract, enter its full billing number in the **Billing Numbers** table. In a [configuration file](docs:get-started/configuration), set them by service handle.

```php
'providers' => [
    'dhlParcelGermany' => [
        'billingNumbers' => [
            'V01PAK' => '33333333330102',
        ],
    ],
],
```

## Test Environment
With **Use Production API** off, Postie uses DHL's sandbox for labels and tracking, so labels created there can't be sent. The sandbox uses your app's API key and secret, with the test username, password and customer number from DHL's Parcel DE Shipping documentation in place of your own. Turn **Use Production API** on when you switch to your own login. Pickup points always use DHL's live API, as DHL has no test environment for them.

## Pickup Points
DHL can deliver any of its domestic parcels to a post office or DHL parcel shop in Germany, so choosing a pickup point is optional for your customers. In your [checkout template](docs:feature-tour/pickup-points), check `provider.supportsPickupPoints()` rather than `provider.isPickupPointService()`, which is always `false` for DHL Parcel Germany. Points are only listed for addresses in Germany. If a customer chooses one and then changes to an address or service outside Germany, the label is made for their address.

To deliver to a post office or parcel shop, DHL needs the customer's email address. Postie sends the one on their order with the label.

Packstations (DHL's parcel lockers) aren't listed. DHL only delivers to one with the customer's DHL PostNumber, which Postie doesn't collect, so a label for a Packstation would fail.

As well as `limit`, `craft.postie.getPickupPoints()` takes a `radius` in metres.

```twig
{% set pickupPoints = craft.postie.getPickupPoints('dhlParcelGermany', {
    limit: 10,
    radius: 5000,
}) %}
```

## Shipping Outside the EU
DHL needs customs details for parcels leaving the EU, which Postie doesn't send. You can quote rates for these destinations, but create their labels in the DHL business customer portal, or add the `customs` details to the request with the provider's `beforeFetchLabels` event, which works like the `beforeFetchRates` [event](docs:developers/events).
