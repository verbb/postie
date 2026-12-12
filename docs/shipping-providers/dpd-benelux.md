# DPD Benelux
In order to use DPD Benelux, you'll need to ensure you are using a valid address in the Netherlands, Belgium or Luxembourg as your store location, and have a DPD business account there. For an account with DPD in Germany, use [DPD Germany](docs:shipping-providers/dpd-germany) instead.

DPD do not offer live rates via their API, and agree prices with each business. To quote rates, add your DPD prices to the provider's [price table](docs:feature-tour/price-tables). No rates are returned until you do.

## Support
DPD Benelux supports the following APIs:
- Rates (from your [price table](docs:feature-tour/price-tables))
- Tracking
- Labels
- [Pickup points](docs:feature-tour/pickup-points)

:::warning
Tracking, labels and pickup points are checked against DPD's published API documentation, but haven't been run against a DPD account yet. Test them with DPD's test environment before you send real parcels.
:::

## API Credentials
You can quote rates from your price table without any credentials. For tracking, labels and pickup points, you'll need to connect to the DPD Shipper Webservice.

1. Ask your DPD account manager, or DPD's IT integration team, for access to the Shipper Webservice.
1. Set **Business Unit** in Postie to **DPD Netherlands**, or to **DPD Belgium & Luxembourg** if your account is with DPD in either of those countries.
1. Copy the **DelisID** from DPD and paste in the **DelisID** field in Postie.
1. Copy the **Password** from DPD and paste in the **Password** field in Postie.

DPD gives you credentials for its test environment first, which only work with **Use Production API** off. DPD checks a set of your test labels before giving you live credentials. Once you have them, replace the test credentials and turn **Use Production API** on.

Leave **Depot** blank unless DPD asks you to send parcels from a different depot to your account's.

### Login Limit
DPD can block an account that logs in more than 10 times a day. Each login lasts for a day, so Postie keeps it in Craft's data cache and uses it again. Clearing Craft's data caches means Postie needs to log in again, so avoid doing that repeatedly in one day. Sites that don't share a cache, such as local and staging copies, each log in separately.

## Services
Some services have conditions to keep in mind when you add them to your price table.

- DPD Shop delivers to a pickup point the customer chooses.
- DPD Home tells the customer when to expect their parcel, at the order's email address.
- DPD Express 8:30 and DPD ParcelLetter are only offered by DPD Netherlands. Labels for them fail with a DPD Belgium & Luxembourg account.
- Saturday services need Saturday delivery enabled on your DPD account.

DPD parcels can weigh up to 31.5kg.

## Labels
DPD returns one PDF with a label for every package in a shipment. Labels are A6 by default. Set **Label Size** to A4 to print four labels on each page, and use **Label Start Position** to start on a partly used sheet. The order's number is printed on each label as its reference. When a shipment has several packages, its tracking number is the first package's.

DPD takes the house number separately from the street, so make sure customers enter it at the start or end of the first address line.

## Pickup Points
Customers can choose a DPD Pickup parcel shop or locker at checkout for DPD Shop. You'll need to add the choice to your checkout before you offer the service, as orders can't be paid for without one. See [Pickup Points](docs:feature-tour/pickup-points) for how to set it up. Looking up pickup points needs your DPD credentials. DPD emails the customer at the order's email address when their parcel arrives.

As well as `limit`, you can pass these options to `craft.postie.getPickupPoints()`. DPD Belgium & Luxembourg returns at most 10 pickup points.

| Option | Description |
| --- | --- |
| `latitude`, `longitude` | Search around these coordinates instead of the shipping address. |
| `hideClosed` | Set to `true` to leave out parcel shops that are closed now. |
| `type` | Set to `Parcelshop` or `Locker` to only list that type. This only works when searching by address. |

## Tracking
Tracking uses DPD's 14-digit parcel numbers. DPD Belgium & Luxembourg only offers tracking on its live system, so it returns an error with **Use Production API** off.
