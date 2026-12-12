# PostNord
PostNord delivers parcels in Sweden, Denmark, Finland and Norway, much of it to service points where customers collect their order. In order to use PostNord, you'll need to ensure you are using a valid address in one of those countries as your store location, as it decides which PostNord company your labels are booked with.

PostNord do not offer live rates via their API, and businesses ship at the prices in their PostNord agreement. Add your prices to the provider's [price table](docs:feature-tour/price-tables), and Postie quotes rates from it. PostNord won't return any rates until you do.

## Support
PostNord supports the following APIs:
- Rates (from your own [price table](docs:feature-tour/price-tables))
- Tracking
- Labels
- [Pickup points](docs:feature-tour/pickup-points)

:::tip
PostNord support is at Spec level. Its requests are checked against PostNord's published API guide, but they haven't yet been run against a PostNord account. Test tracking, pickup points and labels with your own account before you rely on them.
:::

## API Credentials
Rates don't need any credentials, so you can leave these fields blank if you only quote rates. Tracking, labels and pickup points need a connection to PostNord's API.

1. Go to the <a href="https://atdeveloper.postnord.com/" target="_blank">PostNord Developer Portal Sandbox</a> and sign up.
1. Copy the **API Key** from your sandbox account and paste in the **API Key** field in Postie.
1. When you're ready to go live, sign up for a Customer or Partner plan on the <a href="https://developer.postnord.com/" target="_blank">PostNord Developer Portal</a>. Replace the **API Key** in Postie with your production key, and turn on **Use Production API**.

Sandbox and production keys are separate, so change the key and the **Use Production API** setting together. While the setting is off, labels are booked in PostNord's sandbox and no parcels are sent.

To create labels, you'll be required to supply a few more details.

1. Enter your PostNord customer number in the **Customer Number** field in Postie. PostNord invoices your shipments to it.
1. Ask PostNord's API support for an application ID for your website, and paste it in the **Application ID** field in Postie.

## Services
Use these services in your price table. Their handles go in the `service` column when you import prices from a CSV file.

| Service | Handle | Delivers To |
| --- | --- | --- |
| MyPack Home | `17` | The customer's door. |
| Parcel | `18` | A business address. |
| MyPack Collect | `19` | A service point or parcel locker. |
| Varubrev | `86` | The customer's mailbox, in Sweden. |

## Pickup Points
MyPack Collect only delivers to a pickup point, so customers who choose it need to choose a service point or parcel locker before they can pay. If you offer MyPack Collect, add a picker to your checkout as shown in [Pickup Points](docs:feature-tour/pickup-points). Postie sends the chosen point to PostNord with the label.

PostNord returns the service points nearest to the customer's address. You can pass these options to `craft.postie.getPickupPoints()`.

| Option | Description |
| --- | --- |
| `limit` | The most points to return, which is 10 by default. |
| `agreementCountry` | The two-letter code of the country you send from, such as `SE`. Only points your PostNord agreement can deliver to are returned. |
| `typeId` | PostNord's service point type to limit the results to, such as `2` for parcel lockers. |

```twig
{% set pickupPoints = craft.postie.getPickupPoints('postNord', {
    limit: 5,
    agreementCountry: 'SE',
}) %}
```

## Labels
Postie books each shipment with PostNord and returns an A4 PDF label for each parcel. The customer's email is sent with the booking, so PostNord can tell them when their parcel is on its way or ready to collect.
