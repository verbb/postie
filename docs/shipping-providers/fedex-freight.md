# FedEx Freight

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

## Freight Class and Packaging
FedEx Freight prices each package by its freight class. Postie uses class 50, FedEx's lowest class, unless you choose another **Freight Class**, so rates for denser or more fragile freight will be too low until you set the class that matches your freight.

Each package is sent as a bag for rates and a pallet for labels, because FedEx Freight labels don't accept bags. Choose a **Packaging Type** to send another FedEx packaging type for both, such as **Pallet**, **Skid** or **Crate**.
