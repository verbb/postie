# InPost
InPost delivers to its parcel lockers, partner points and customers' addresses in Poland, the United Kingdom and Italy, and on international routes across Europe. Which routes you can use depends on your InPost contract. In France, Belgium, the Netherlands and Luxembourg, InPost delivers to Mondial Relay's pickup points. If your contract is with Mondial Relay itself, use [Mondial Relay](docs:shipping-providers/mondial-relay) instead.

InPost doesn't offer rates through its API, and its business prices are set by your contract. Add your prices to the provider's [price table](docs:feature-tour/price-tables), and Postie quotes rates from it. InPost won't return any rates until you do.

## Support
InPost supports the following APIs:
- Rates (from your own [price table](docs:feature-tour/price-tables))
- Tracking
- Labels
- [Pickup points](docs:feature-tour/pickup-points)

:::tip
InPost support is at Spec level. Its requests are checked against InPost's published API specifications, but they haven't yet been run against an InPost account. Test tracking, pickup points and labels with your own account before you rely on them.
:::

## API Credentials
Rates don't need any credentials, so you can leave these fields blank if you only quote rates. Tracking, labels and pickup points do, and InPost only gives API credentials to businesses with an InPost contract.

1. Ask the InPost integration team for your market to set up API access. They'll send you an invitation to InPost's Merchant Portal.
1. In the Merchant Portal, generate credentials with access to shipments, tracking and points.
1. Copy the **Client ID** from InPost and paste in the **Client ID** field in Postie.
1. Copy the **Client Secret** from InPost and paste in the **Client Secret** field in Postie.
1. Copy the **Organization ID** from InPost and paste in the **Organization ID** field in Postie. It's only needed for labels.

In markets where InPost works with brands, such as Poland, enter the brand ID from your onboarding as the **Organization ID**. InPost refuses to create shipments with the plain organisation ID there.

InPost has a test environment, called Stage, with its own credentials. Postie uses it until you turn on **Use Production API**, so change the credentials and that setting together.

## Services
Use these services in your price table. Their handles go in the `service` column when you import prices from a CSV file.

| Service | Handle | Delivers To |
| --- | --- | --- |
| InPost Pickup Point | `pickup-point` | The parcel locker or partner point the customer chooses. |
| InPost Courier | `courier` | The customer's address. |
| InPost Courier Express | `courier-express` | The customer's address by express, within Poland only. |
| InPost Courier Saturday Delivery | `courier-saturday` | The customer's address on a Saturday, within Poland only. |

Only add prices for the routes in your contract. InPost refuses to create a label for any other route, which you'd only find out after the customer has paid.

## Sending Method
The **Sending Method** setting tells InPost whether you drop parcels off at a locker, partner point or hub, or a courier collects them from your store address. Postie doesn't book the courier, so arrange collections with InPost.

If you drop parcels off in the United Kingdom, choose your **Sender Region** too, as InPost requires it there.

## Pickup Points
InPost Pickup Point only delivers to a pickup point, so customers who choose it need to choose a locker or partner point before they can pay. If you offer it, add a picker to your checkout as shown in [Pickup Points](docs:feature-tour/pickup-points). Postie sends the chosen point to InPost with the label.

InPost returns the points nearest to the customer's postcode. You can pass these options to `craft.postie.getPickupPoints()`.

| Option | Description |
| --- | --- |
| `limit` | The most points to return, which is 10 by default. |
| `type` | `APM` for parcel lockers only, or `PUDO` for partner points only. Both are returned by default. |
| `maxDistance` | How far to search, in metres. InPost searches 10km by default, and 50km at most. |
| `latitude`, `longitude` | Coordinates to search from in place of the postcode, such as the customer's geocoded address. |
| `language` | The language for point descriptions, such as `en-GB`. |

```twig
{% set pickupPoints = craft.postie.getPickupPoints('inPost', {
    limit: 5,
    type: 'APM',
}) %}
```

## Labels
Postie creates an InPost shipment for each package in the order, and returns an A6 PDF label for it.

InPost needs a first name, last name and email address for both you and the customer. Enter a first and last name on your store location's address, as well as your business name. Postie sends the order's email address for the customer, and your store's own for you.

:::warning
InPost also requires a phone number for both you and the customer on every label, for all of its services. Add both in Postie's settings before you create labels. See [phone numbers](docs:feature-tour/shipments#phone-numbers).
:::

InPost also needs customs details for parcels that cross a customs border, such as from Great Britain to Northern Ireland or Ireland. Postie doesn't send these, so create those labels outside Postie.
