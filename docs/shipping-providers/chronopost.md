# Chronopost
To use Chronopost, your store location needs to be an address in France, and your Craft Commerce default currency needs to be Euros.

## Support
Chronopost supports the following APIs:
- Rates (live rates from your contract, or your own [price table](docs:feature-tour/price-tables))
- Tracking
- Labels
- Pickup points

:::warning
Chronopost has no test environment, so every label you create is a real Chronopost label, even when **Use Production API** is off.
:::

Rates, tracking, labels and pickup points are built and tested against the specifications Chronopost publishes for its web services. None of them have been tested with a Chronopost account yet, so check your rates against your contract, and your first label before you send it.

## API Credentials
Rates, labels and pickup points need a Chronopost business contract. Tracking doesn't need any credentials.

1. Ask your Chronopost sales contact for web service access on your contract.
1. Copy the **Account Number**, which Chronopost also calls the contract number, and paste in the **Account Number** field in Postie.
1. Copy the web services password Chronopost gives you and paste in the **Password** field in Postie.
1. If your contract has sub-accounts, enter the one to bill labels to in the **Sub-Account** field in Postie.

## Rates
Rates are your contract's prices from QuickCost, Chronopost's pricing service. They include French VAT unless you turn off **Include VAT**.

QuickCost leaves out options and surcharges, such as the fuel surcharge and insurance, so Chronopost can bill you more than the rate. Use the provider's **Markup Rate** to allow for them.

To quote your own prices instead, add them to the provider's [price table](docs:feature-tour/price-tables). Postie then uses the table in place of QuickCost, and rates no longer need an account number and password.

## Services
Chronopost only quotes the services your contract includes.

| Service | Handle | Delivers to |
| --- | --- | --- |
| Chrono 10 | `chrono-10` | An address in France, before 10 am the next working day |
| Chrono 13 | `chrono-13` | An address in France, before 1 pm the next working day |
| Chrono 13 BAL | `chrono-13-bal` | A letterbox in France, before 1 pm the next working day |
| Chrono 18 | `chrono-18` | An address in France, before 6 pm the next working day |
| Chrono Relais | `chrono-relais` | A pickup point in France the customer chooses |
| Chrono Express | `chrono-express` | An address in another country, by express |
| Chrono Classic | `chrono-classic` | An address in another European country |

## Labels
Postie creates a 10 × 15 cm PDF label for each package, and the label's tracking number is Chronopost's skybill number.

Parcels that need a customs declaration, such as those leaving the European Union, need its details with the label, which Postie doesn't send. Create these labels in your Chronopost account.

## Tracking
Chronopost describes tracking events in French by default. Choose English with the **Tracking Language** setting. A parcel's status is either in transit or delivered, with the details of each event in its history.

## Pickup Points
Chrono Relais delivers to a pickup point, so the customer has to choose one before they can pay. [Pickup Points](docs:feature-tour/pickup-points) explains how to add a picker to your checkout.

Postie lists up to 10 points within 10 km of the customer's address. In your picker template, pass `limit` for more points, or `maxDistance` to search further away, in kilometres.

```twig
{% set pickupPoints = craft.postie.getPickupPoints(provider.handle, {
    limit: 20,
    maxDistance: 25,
}) %}
```

Chronopost tells the customer when their parcel reaches the pickup point. Postie sends their email address with the label, and their phone number if you've chosen the field you collect it in. See [phone numbers](docs:feature-tour/shipments#phone-numbers).
