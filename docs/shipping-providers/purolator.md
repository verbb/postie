# Purolator
In order to use Purolator, you'll need to ensure you are using a valid Canadian address as your store location. You'll also need to ensure your Craft Commerce default currency is set to CAD.

:::tip
Postie's support for Purolator is built and checked against Purolator's API specification, but it hasn't been run with a Purolator account yet. Test your rates and labels with **Use Production API** off before you go live.
:::

## Support
Purolator supports the following APIs:
- Rates
- Tracking
- Labels (for shipments within Canada)

## API Credentials
In order to use Purolator, you'll need a Purolator account, and to connect to their API.

1. Go to the <a href="https://ship.purolator.com/developer" target="_blank">Purolator API portal</a> and login to your account.
1. Create an application. Purolator gives you sandbox credentials first, and production credentials once your application is approved.
1. Copy the **Client ID** from Purolator and paste in the **Client ID** field in Postie.
1. Copy the **Client Secret** from Purolator and paste in the **Client Secret** field in Postie.
1. Copy the **API Key** from Purolator and paste in the **API Key** field in Postie.
1. Copy your Purolator account number and paste in the **Account Number** field in Postie.

When **Use Production API** is off, Postie uses Purolator's sandbox, which needs your sandbox credentials and the test account number Purolator gives you. It doesn't recognise real account numbers.

## Rates
Rates are your account's prices in Canadian dollars, including the fuel surcharge and sales taxes. Purolator returns every courier service it offers between the two addresses, in Canada, to the United States and to its international destinations. To only offer some of them, turn on **Restrict Shipping Methods**. Freight services aren't supported.

Purolator bills weights and dimensions rounded up to the next whole pound and inch, so Postie rounds them up too. Packages can weigh up to 68kg (150lb), and heavier orders are split into more than one package where possible.

## Labels
Postie creates one Purolator shipment for all of an order's packages, with one tracking number. The label is a PDF with a label for each package. **Label Size** sets whether they're made for letter paper, or for a 4 × 6 inch thermal printer.

Labels are only available for shipments within Canada. Purolator needs customs details for shipments that leave Canada, which Postie doesn't send.

Creating a shipment doesn't book a pickup. Drop it off at a Purolator location, or book a pickup with Purolator.

## Tracking
Purolator's sandbox returns the same sample shipment for every tracking number, so test tracking with real tracking numbers and **Use Production API** on.
