# DHL Parcel Benelux
DHL Parcel Benelux, now also called DHL eCommerce, is DHL's parcel service for businesses sending from the Netherlands, Belgium and Luxembourg. You'll need an address in one of these countries as your store location. You'll also need to ensure your Craft Commerce default currency is set to Euros.

DHL runs its parcel and express services separately, with their own accounts, APIs and prices. If you send with DHL Express, through a MyDHL API account, use [DHL Express](docs:shipping-providers/dhl-express). The **DHL Parcel Express** service on this page is DHL Parcel's own faster delivery, and isn't part of DHL Express. If you send parcels from Germany, use [DHL Parcel Germany](docs:shipping-providers/dhl-parcel-germany).

## Support
DHL Parcel Benelux supports the following APIs:
- Rates (from your own [price table](docs:feature-tour/price-tables))
- Tracking
- Labels
- [Pickup points](docs:feature-tour/pickup-points)

:::tip
Labels, tracking and pickup points are checked against DHL's published API specification. They haven't been tested with a DHL account yet, so try them with **Use Production API** off before you go live.
:::

## Services
| Handle | Service |
| --- | --- |
| `door` | DHL Parcel, delivered to the door. |
| `evening` | Delivered to the door in the evening. |
| `saturday` | Delivered to the door on a Saturday. |
| `express` | DHL Parcel Express, for faster delivery to the door. |
| `mailbox` | DHL Mailbox Parcel, for small parcels that fit through the letterbox. |
| `servicepoint` | Delivered to a DHL ServicePoint the customer chooses. |

DHL checks that your account can send each service when you create a label, so only enter prices for services in your DHL contract.

## Rates
DHL doesn't offer rates through its API, and agrees prices with each business rather than publishing them. Enter your DHL prices in the provider's **Price Table**, using the service handles above if you import them from a CSV file. Without any prices, DHL Parcel Benelux returns no rates. You don't need any API credentials to quote rates.

DHL's limit is 31kg for each parcel, so Postie splits heavier orders into several parcels when it packs them into a single box. Set lower limits for services such as mailbox parcels with **Max Weight** in the price table.

## API Credentials
Labels need an API key from My DHL Portal, which you can create once DHL's sales team has set up your business account. Tracking and pickup points don't need any credentials.

1. Go to My DHL Portal and log in to your business account.
1. Open **Settings** from the user menu, and go to the **API Keys** tab.
1. Click **Create API Key**. DHL only shows the key once, and creating another key replaces it.
1. Copy the user ID from DHL and paste in the **User ID** field in Postie.
1. Copy the key from DHL and paste in the **API Key** field in Postie.
1. Enter the account number DHL gave you for shipping in the **Account ID** field in Postie.

DHL's <a href="https://api-gw.dhlparcel.nl/docs/" target="_blank">API guide</a> has more on each step.

## Test Environment
With **Use Production API** off, Postie uses DHL's acceptance environment for labels, tracking and pickup points. It needs a separate test account from DHL, and a key created for that account. Turn **Use Production API** on when you enter your live key.

## Pickup Points
The `servicepoint` service only delivers to a DHL ServicePoint, so customers who choose it need to choose a pickup point before they can pay. Add a picker to your checkout as shown in [Pickup Points](docs:feature-tour/pickup-points). The other services deliver to the customer's address.

These options are available for `craft.postie.getPickupPoints()`.

| Option | Description |
| --- | --- |
| `limit` | The most points to return, up to 50. Defaults to 10. |
| `lockers` | Set to `false` to leave out parcel lockers. |
| `latitude`, `longitude` | Search around a point in place of the customer's address. |
| `radius` | How far to search around `latitude` and `longitude`, in metres. |

```twig
{% set pickupPoints = craft.postie.getPickupPoints('dhlParcelBenelux', {
    limit: 10,
    lockers: false,
}) %}
```

## Tracking
DHL only gives the full tracking details, such as who signed for a parcel, along with the recipient's postcode. Add it to the tracking number after a `+` when you fetch the [tracking status](docs:feature-tour/tracking-status). This example belongs in a template where `order` is the customer's order, and `trackingNumber` is the number from its shipment.

```twig
{% set postcode = order.shippingAddress.postalCode | replace({ ' ': '' }) %}
{% set trackingStatuses = craft.postie.getTrackingStatus('dhlParcelBenelux', [trackingNumber ~ '+' ~ postcode]) %}
```

## Shipping Outside the EU
DHL needs customs details for parcels leaving the EU, which Postie doesn't send. You can quote rates for these destinations, but create their labels in My DHL Portal, or add the `customsDeclaration` details to the request with the provider's `beforeFetchLabels` event, which works like the `beforeFetchRates` [event](docs:developers/events).
