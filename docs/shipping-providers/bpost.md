# bpost
To use bpost, your store location needs to be a Belgian address, and your Craft Commerce default currency needs to be Euros.

bpost doesn't offer rates through its API, and agrees prices with each business rather than publishing a list. Add your bpost prices to the provider's [price table](docs:feature-tour/price-tables), and Postie quotes rates from it. Without any prices, bpost isn't offered at checkout.

## Support
bpost supports the following APIs:
- Rates (from your own [price table](docs:feature-tour/price-tables))
- Tracking
- Labels
- Pickup points

:::warning
bpost has no test environment, so every label you create is a real order in bpost's Shipping Manager, even when **Use Production API** is off. Cancel any test orders in Shipping Manager.
:::

Labels are built and tested against the specification bpost publishes for Shipping Manager, and tracking and pickup points against bpost's integration manual. None of them have been tested with a bpost account yet, so check your first label before you send it.

## API Credentials
Rates don't need any credentials, so you can leave these fields blank if you only quote rates. Tracking, labels and pickup points each have their own credentials, along with the Account ID, so fill in the ones for the features you use.

1. Copy the six-digit **Account ID** of your bpost Shipping Manager account and paste in the **Account ID** field in Postie.
1. For labels, log in to Shipping Manager and open the **Admin** panel. Copy the API passphrase, or generate one if there isn't one yet, and paste in the **Passphrase** field in Postie.
1. For tracking, ask bpost's eSolutions team at <a href="mailto:esolutions@bpost.be">esolutions@bpost.be</a> for a Track & Trace API password, and paste in the **Tracking Password** field in Postie.
1. For pickup points, ask the same team for a GeoLocator API key, and paste in the **GeoLocator API Key** field in Postie.

## Services
Your Shipping Manager account only offers the products in your bpost contract, so only add prices for those.

| Service | Handle | Delivers to |
| --- | --- | --- |
| bpack 24h Pro | `BPACK_24H_PRO` | The customer's address, the next working day |
| bpack 24h business | `BPACK_24H_BUSINESS` | A business address, the next working day |
| bpack XL | `BPACK_XL` | The customer's address, for large parcels |
| bpack@bpost | `BPACK_AT_BPOST` | A post office, post point or parcel point the customer chooses |
| bpack 24/7 | `BPACK_247` | A bpost parcel locker the customer chooses |
| bpack Europe Business | `BPACK_EUROPE_BUSINESS` | An address in another European country |
| bpack World Business | `BPACK_WORLD_BUSINESS` | An address in another country |
| bpack World Express Pro | `BPACK_WORLD_EXPRESS_PRO` | An address in another country, by express |
| bpack@bpost international | `BPACK_AT_BPOST_INTERNATIONAL` | A pickup point the customer chooses in another country |

## Labels
Postie creates a Shipping Manager order for each shipment, with a label for each package. Labels are A6 PDF files unless you choose another **Label Format** or **Label Size**. Set a **Cost Center** to group the orders on your bpost invoice, such as by store or warehouse.

Your store location is printed as the sender.

For parcels outside Europe, bpost needs a customs list of what's in the parcel, which Postie doesn't send. Create these labels in Shipping Manager.

## Pickup Points
bpack@bpost, bpack 24/7 and bpack@bpost international deliver to a pickup point, so the customer has to choose one before they can pay. [Pickup Points](docs:feature-tour/pickup-points) explains how to add a picker to your checkout.

Each of these services delivers to different kinds of points, so pass the customer's shipping method as the `service` option. This lists parcel lockers for bpack 24/7, for example, and leaves them out for bpack@bpost. In the picker template, change the line that looks up the points.

```twig
{% set pickupPoints = craft.postie.getPickupPoints(provider.handle, {
    service: cart.shippingMethodHandle,
    limit: 10,
}) %}
```

bpost emails the customer when a bpack@bpost or bpack@bpost international parcel is ready to collect, and the code to open the locker for bpack 24/7. Choose the language of these messages with the **Language** setting.

bpost returns up to 20 points at a time. Their names and addresses are in French when the **Language** setting is French, and in Dutch otherwise. Pass `language: 'FR'` or `language: 'NL'` to choose one for each lookup, such as to match the language of your site.
