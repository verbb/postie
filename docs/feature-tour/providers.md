# Providers
A **Provider** is a shipping provider used for shipping your packages. Depending on your shipping needs will determine which service you'd like to use, and currently, Postie supports the following providers:

- [Amazon Shipping →](docs:shipping-providers/amazon-shipping)
- [Aramex →](docs:shipping-providers/aramex)
- [Aramex Australia →](docs:shipping-providers/aramex-australia)
- [Australia Post →](docs:shipping-providers/australia-post)
- [bpost →](docs:shipping-providers/bpost)
- [Bring →](docs:shipping-providers/bring)
- [Canada Post →](docs:shipping-providers/canada-post)
- [Chilexpress →](docs:shipping-providers/chilexpress)
- [Chronopost →](docs:shipping-providers/chronopost)
- [Colissimo →](docs:shipping-providers/colissimo)
- [CouriersPlease →](docs:shipping-providers/couriersplease)
- [DHL Express →](docs:shipping-providers/dhl-express)
- [DHL Parcel Benelux →](docs:shipping-providers/dhl-parcel-benelux)
- [DHL Parcel Germany →](docs:shipping-providers/dhl-parcel-germany)
- [DPD Benelux →](docs:shipping-providers/dpd-benelux)
- [DPD Germany →](docs:shipping-providers/dpd-germany)
- [Econt →](docs:shipping-providers/econt)
- [Fastway →](docs:shipping-providers/fastway)
- [FedEx →](docs:shipping-providers/fedex)
- [FedEx Freight →](docs:shipping-providers/fedex-freight)
- [GLS Canada →](docs:shipping-providers/gls-canada)
- [GLS Group →](docs:shipping-providers/gls-group)
- [InPost →](docs:shipping-providers/inpost)
- [Interparcel →](docs:shipping-providers/interparcel)
- [Mondial Relay →](docs:shipping-providers/mondial-relay)
- [New Zealand Post →](docs:shipping-providers/new-zealand-post)
- [Nova Post →](docs:shipping-providers/nova-post)
- [Packeta →](docs:shipping-providers/packeta)
- [PostNL →](docs:shipping-providers/postnl)
- [PostNord →](docs:shipping-providers/postnord)
- [Purolator →](docs:shipping-providers/purolator)
- [Royal Mail →](docs:shipping-providers/royal-mail)
- [Sendle →](docs:shipping-providers/sendle)
- [TNT Australia →](docs:shipping-providers/tnt-australia)
- [UPS →](docs:shipping-providers/ups)
- [UPS Freight →](docs:shipping-providers/ups-freight)
- [USPS →](docs:shipping-providers/usps)

:::tip
Is your provider not in the list above? [Contact us](https://verbb.io/contact), and we'd love to add your provider to Postie.
:::

Each provider has the following settings available to configure.

Administrators can review provider and shipping-method configuration in the control panel. Saving changes requires administrative changes to be allowed for the environment.

## API Settings
Every provider will require different API settings, so this section will change depending on the individual provider. See each [Shipping Provider](docs:feature-tour/providers) for more details.

## Markup
You can set up a markup for every provider, which is useful to cover packing costs or other incidental costs. You can select this value to be either a **Percentage** or **Value**.

- **Percentage** — Add a markup based on the total order price. Add a markup rate between 1 and 100 to calculate a percentage.
- **Value** — Add just a pure value on top of the total order price. For example, "5" for $5.

## Testing Rates
Once you've saved a provider, its **Rates Testing** tab lets you ask the carrier for rates without building a cart first. Fill in an origin, a destination and a package, then click **Test Rates** to see the services and prices the carrier returns. Carrier-supplied service names and errors are shown as plain text.

Each provider starts with example addresses that suit its carrier, such as two Australian addresses for Australia Post. Your own addresses give you more realistic rates. A store in New York could set the origin to its warehouse and the destination to a regular customer's city, then save the provider. Those addresses will be there the next time you open the tab. They're only used for testing, so your checkout rates still come from your store's location and the customer's address.

Running a test doesn't save anything, so you can try a different address for one test and leave the page without saving the provider. To go back to an example address, clear all of its fields and save the provider.

Saved addresses belong to one provider, and are stored in project config with its other settings. You can also set them in your [configuration file](docs:get-started/configuration#testing-addresses).

## Check a Quote Through Fulfilment

Choose a provider and follow its account and credential instructions before building the rate display. Use its test environment when available. Enter the shipping origin and make sure your test purchasable has the weight and dimensions your provider needs; box packing and address information affect the quote.

With a working Commerce checkout, add that item to a cart and enter a destination the provider serves. Follow [Displaying Rates](docs:feature-tour/displaying-rates) to select a returned service and complete a test order. Check that its shipping method and amount match the selected quote.

If the provider supports [shipments](docs:feature-tour/shipments), open the order's Shipments tab and create a shipment for the intended quantities. Check its label, tracking number and order status. A quoted rate does not itself lodge a shipment. Inspect errors before retrying, and check the provider account when a lodging request's result is uncertain so you do not create a second shipment accidentally.
