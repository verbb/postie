# Amazon Shipping
Amazon Shipping is Amazon's own delivery service, which also delivers parcels for businesses that don't sell on Amazon. You can use it to ship from the United States, the United Kingdom, France, Italy and Spain.

In order to use Amazon Shipping, you'll need to ensure your store location is in the country your Amazon Shipping account belongs to. You'll also need to ensure your Craft Commerce default currency is set to that country's currency, which is USD for the United States, GBP for the United Kingdom, and EUR for France, Italy and Spain.

:::tip
Postie's support for Amazon Shipping is built and checked against Amazon's API specification, but it hasn't been run with an Amazon Shipping account yet. Test your rates and labels with **Use Production API** off before you go live.
:::

## Support
Amazon Shipping supports the following APIs:
- Rates
- Tracking
- Labels
- Pickup points (in the United Kingdom, Italy and Spain)

## API Credentials
In order to use Amazon Shipping, you'll need to connect to their API. Amazon only opens it to registered developers, and checks your identity before approving you, which takes about five business days.

1. Go to the <a href="https://solutionproviderportal.amazon.com/" target="_blank">Amazon Solution Provider Portal</a> and register as a developer with the **Amazon Logistics** role. Complete the identity verification.
1. Once you're approved, create a private app in the portal.
1. In the **Shipping Business** field in Postie, select the country your Amazon Shipping account belongs to.
1. Copy the **Client Identifier** from the app's Login with Amazon credentials and paste in the **Client ID** field in Postie.
1. Copy the **Client Secret** from the same credentials and paste in the **Client Secret** field in Postie.
1. Authorise the app for your own account in the portal. Copy the **Refresh Token** it gives you and paste in the **Refresh Token** field in Postie.

The same credentials work with **Use Production API** off, when Postie uses Amazon's sandbox. The sandbox can return different services from your live account, so turn off **Restrict Shipping Methods** if you don't see any rates while testing.

## Rates
Amazon has its own services and prices in each country. Postie lists the services for every country, so if you turn on **Restrict Shipping Methods**, enable the ones for your **Shipping Business**. Their handles include the country, such as `SWA-UK-PREM` for the United Kingdom.

Amazon quotes one package at a time. When an order is packed into several packages, Postie only shows the services Amazon offers for all of them, priced at the total for every package.

## Labels
Amazon's prices expire ten minutes after it quotes them, so Postie asks for a new price when you create a shipment and buys the label at that price. It can be different from the shipping cost the customer paid.

Each package is bought as its own Amazon shipment, with its own tracking number. Postie doesn't cancel shipments with Amazon, so cancel any you don't need from your Amazon Shipping account.

## Pickup Points
Amazon can deliver to Amazon Hub Counters, which are shops where the customer collects their order, in the United Kingdom, Italy and Spain. Any Amazon Shipping service can deliver to a counter, so choosing one is optional for the customer. Amazon emails the customer when their order is ready to collect, using the email address on the order. See [Pickup Points](docs:feature-tour/pickup-points) for how to add them to your checkout.
