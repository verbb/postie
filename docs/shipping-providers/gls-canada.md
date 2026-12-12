# GLS Canada
In order to use GLS Canada, you'll need to ensure you are using a valid Canadian address as your store location. You'll also need to ensure your Craft Commerce default currency is set to CAD.

GLS Canada is a separate company from GLS in Europe, with its own accounts and services.

:::tip
Postie's support for GLS Canada is built and checked against GLS Canada's API specification, but it hasn't been run with a GLS Canada account yet. Test your rates and labels with **Use Production API** off before you go live.
:::

## Support
GLS Canada supports the following APIs:
- Rates
- Tracking
- Labels (for shipments within Canada)

## API Credentials
In order to use GLS Canada, you'll need to connect to their API, which uses the same username and password as your GLS Canada login.

1. Go to <a href="https://ship.gls-canada.com/" target="_blank">GLS Canada</a> and login to your account, or create one.
1. Copy your **Username** and paste in the **Username** field in Postie.
1. Copy your **Password** and paste in the **Password** field in Postie.

To create labels, or to get your negotiated prices for rates, you'll be required to supply your billing account.

1. Link your parcel billing account to your GLS Canada login. GLS Canada asks for proof that you hold the account, or are authorised to use it.
1. Copy the six-digit account number and paste in the **Billing Account** field in Postie.

When **Use Production API** is off, Postie uses GLS Canada's sandbox.

## Rates
GLS Canada has two services, Ground and Air. Rates are in Canadian dollars and include the fuel surcharge and sales taxes. Without a **Billing Account**, they're GLS Canada's general prices. With one, they're your account's negotiated prices, as long as your login has permission to view the account's rates.

GLS Canada only quotes addresses in Canada and the United States.

GLS Canada charges extra to deliver to a home, and treats an address as a business unless it's told otherwise. Postie doesn't tell GLS Canada which addresses are homes, so rates may not include this surcharge. If most of your customers are at home, you can allow for it with the provider's markup.

## Labels
Postie creates one GLS Canada shipment for all of an order's packages, with one tracking number. The label is a PDF with a page for each package, in the size you choose for **Label Size**.

Labels are only available for shipments within Canada. GLS Canada needs customs details for shipments to the United States, which Postie doesn't send.

Creating a shipment doesn't book a pickup. Arrange one with GLS Canada.
