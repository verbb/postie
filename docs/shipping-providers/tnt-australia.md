# TNT Australia
In order to use TNT Australia, you'll need to ensure you are using a valid Australian address as your store location. You'll also need to ensure your Craft Commerce default currency is set to AUD.

## Support
TNT Australia supports the following APIs:
- Rates

## API Credentials
In order to use TNT Australia, you'll need to connect to their API. 

1. Ask your TNT account manager or TNT sales to turn on TNT's Rated Transit Time service for your TNT business account. TNT doesn't offer API sign-up online.
1. Copy the **Account Number** from TNT Australia and paste in the **Account Number** field in Postie.
1. Copy the **Username** from TNT Australia and paste in the **Username** field in Postie.
1. Copy the **Password** from TNT Australia and paste in the **Password** field in Postie.

## Test Environment
With **Use Production API** off, Postie fetches rates from TNT's test environment, which returns test prices and needs separate test credentials from TNT. If you've entered your production credentials, turn **Use Production API** on.

TNT only quotes shipments within Australia, so international destinations don't return TNT rates.

## Package Weight
TNT's limit is 70kg for each package, so Postie splits heavier orders into several packages when it packs them into a single box. The limit isn't applied when you pack items individually or into your own boxes. If you use your own boxes, give each one a **Max Weight** of 70kg or less.
