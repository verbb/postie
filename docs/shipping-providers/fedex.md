# FedEx

## Support
FedEx supports the following APIs:
- Rates
- Tracking
- Labels

## API Credentials
In order to use FedEx, you'll need to connect to their API. 

1. Go to <a href="https://developer.fedex.com/api/en-us/home.html" target="_blank">FedEx</a> and login to your account.
1. Follow the <a href="https://developer.fedex.com/api/en-us/get-started.html" target="_blank">Get Started</a> guide to create a **Project**.
1. Copy the **API Key** from FedEx and paste in the **Client ID** field in Postie.
1. Copy the **Secret Key** from FedEx and paste in the **Client Secret** field in Postie.
1. Copy the **Shipping Account** from FedEx and paste in the **Account Number** field in Postie.

## Rates
FedEx rates are your FedEx account rates by default. To show FedEx's list rates instead, set **Rate Type** to **List rates**.

## Tracking
FedEx's Track API can be in a separate FedEx project from rates and labels. If yours is, copy that project's **API Key** and **Secret Key** into the **Tracking Client ID** and **Tracking Client Secret** fields in Postie. Leave them blank to track with the **Client ID** and **Client Secret**.
