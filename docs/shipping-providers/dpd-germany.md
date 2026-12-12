# DPD Germany
In order to use DPD Germany, you'll need to ensure you are using a valid German address as your store location, and have a DPD business account. For an account with DPD in the Netherlands, Belgium or Luxembourg, use [DPD Benelux](docs:shipping-providers/dpd-benelux) instead.

DPD do not offer live rates via their API, and agree prices with each business. To quote rates, add your DPD prices to the provider's [price table](docs:feature-tour/price-tables). No rates are returned until you do.

## Support
DPD Germany supports the following APIs:
- Rates (from your [price table](docs:feature-tour/price-tables))
- Tracking
- Labels
- [Pickup points](docs:feature-tour/pickup-points)

:::warning
Tracking, labels and pickup points are checked against DPD's published API documentation, but haven't been run against a DPD account yet. Test them with DPD's sandbox before you send real parcels.
:::

## API Credentials
You can quote rates from your price table without any credentials. For tracking, labels and pickup points, you'll need to connect to the DPD Cloud Service, which uses two sets of credentials. The partner credentials identify the software connecting to DPD, and the user credentials identify your DPD account.

1. Go to <a href="https://esolutions.dpd.com/entwickler/registrieren.aspx" target="_blank">DPD Entwickler</a> and register for a developer account.
1. In the developer portal, find your sandbox credentials under **Sandbox Zugangsdaten**.
1. Copy the partner name and token from DPD and paste them in the **Partner Name** and **Partner Token** fields in Postie.
1. Copy the Cloud user ID and token from DPD and paste them in the **Cloud User ID** and **User Token** fields in Postie.

Sandbox credentials only work with **Use Production API** off. To send real parcels, ask DPD eSolutions to activate the Cloud Service for your DPD customer account, at <a href="mailto:cit@dpd.de">cit@dpd.de</a>. DPD will give you new credentials for the live system. Replace the sandbox credentials with them, and turn **Use Production API** on.

## Services
Some services have conditions to keep in mind when you add them to your price table.

- DPD Predict tells the customer a one-hour delivery window. Postie sends DPD the order's email address for this.
- DPD Shop Delivery delivers to a pickup point the customer chooses.
- DPD Express services are for deliveries within Germany, except for DPD Express International. DPD can't receive customs data through this API, so only offer DPD Express International to countries that don't need it.

DPD parcels can weigh up to 31.5kg.

## Labels
DPD returns one PDF with a label for every package in a shipment. Labels are A6 by default. Set **Label Size** to A4 to print four labels on each page, and use **Label Start Position** to start on a partly used sheet. The order's number is printed on each label as its reference. When a shipment has several packages, its tracking number is the first package's.

The sender printed on the label is the address stored with your DPD Cloud account, not your store location. DPD requires a house number for addresses in Germany, which can be at the end of the first address line or on the second line.

## Pickup Points
Customers can choose a DPD Pickup parcel shop or locker at checkout for DPD Shop Delivery. You'll need to add the choice to your checkout before you offer the service, as orders can't be paid for without one. See [Pickup Points](docs:feature-tour/pickup-points) for how to set it up. Looking up pickup points needs your DPD credentials.

As well as `limit`, you can pass these options to `craft.postie.getPickupPoints()`.

| Option | Description |
| --- | --- |
| `latitude`, `longitude` | Search around these coordinates instead of the shipping address. |
| `service` | The service parcel shops must offer. Defaults to `ConsigneePickup`, for parcels the customer collects. |

## Tracking
DPD only shares a parcel's full history with its recipient's postcode, which Postie doesn't send. Tracking shows the parcel's status and a shorter history.
