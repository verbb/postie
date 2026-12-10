# Australia Post
In order to use Australia Post, you'll need to ensure you are using a valid Australian address as your store location. You'll also need to ensure your Craft Commerce default currency is set to AUD.

## Support
Australia Post supports the following APIs:
- Rates
- Tracking
- Labels

## API Credentials
In order to use Australia Post, you'll need to connect to their API. There are two different API's to pick from, depending on your requirements.

### Postage Assessment Calculator (Rates Only)
If you want to just fetch rates for shipments, you can use the Postage Assessment Calculator (PAC) API.

1. Go to <a href="https://developers.auspost.com.au/apis/pacpcs-registration" target="_blank">Australia Post Developers website</a> and register for an API Key.
1. Use the **API Key** from Australia Post and paste in the **API Key** field in Postie.

### Shipping and Tracking (All)
A more involved API that handles all features. You will be required to have an Australia Post account.

1. Go to <a href="https://developers.auspost.com.au/apis/st-registration" target="_blank">Australia Post Developers website</a> and register for an API Key.
1. Provide your Australia Post (eParcel) account number and complete the registration process.
1. Use the **API Key** from Australia Post and paste in the **API Key** field in Postie.
1. Use the **Password** from Australia Post and paste in the **Password** field in Postie.
1. Use the **Account Number** from Australia Post and paste in the **Account Number** field in Postie.

## Shipment Prices
With the Shipping and Tracking API, rates are priced for each item by default, without surcharges such as fuel. Turn on **Use Shipment Prices** to quote the total Australia Post charges for the shipment, including those surcharges. Rates are named by their Australia Post product ID when it's on.
