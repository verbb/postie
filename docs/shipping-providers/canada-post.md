# Canada Post
In order to use Canada Post, you'll need to ensure you are using a valid Canadian address as your store location. You'll also need to ensure your Craft Commerce default currency is set to CAD.

## Support
Canada Post supports the following APIs:
- Rates
- Tracking
- Labels

## API Credentials
In order to use Canada Post, you'll need to connect to their API. 

1. Go to <a href="https://www.canadapost.ca/cpo/mc/business/productsservices/developers/services/gettingstarted.jsf" target="_blank">Canada Post Developers Centre</a> and register for API access.
1. Copy the **Customer Number** from Canada Post and paste in the **Customer Number** field in Postie.
1. Copy the **Username** from Canada Post and paste in the **Username** field in Postie.
1. Copy the **Password** from Canada Post and paste in the **Password** field in Postie.

To create labels, or to get your contract prices for rates, you'll be required to supply a few more details.

1. Copy the **Contract ID** from Canada Post and paste in the **Contract ID** field in Postie.

## Rates
When **Contract ID** is set, rates are the contract prices your labels are billed at. Without it, rates are your customer number's commercial prices.

This applies to the Rates Only API too. If you only need your customer number's commercial prices, leave **Contract ID** blank.

## Labels
Each package is created as its own Canada Post shipment, with its own label. Shipments are added to a group, and Canada Post bills shipments that are never transmitted at full rates, so transmit each group from Canada Post. Alternatively, turn on **Transmit Shipments** to transmit each shipment as its label is created. A transmitted shipment is billed straight away and can't be voided.
