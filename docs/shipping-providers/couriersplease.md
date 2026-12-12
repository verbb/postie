# CouriersPlease
To use CouriersPlease, your store location needs to be an Australian address, and your Craft Commerce default currency needs to be Australian Dollars.

## Support
CouriersPlease supports the following APIs:
- Rates

Rates are built and tested against CouriersPlease's published API documentation, and haven't been tested with a CouriersPlease account yet. Try them with your sandbox token before you go live.

## API Credentials
To use CouriersPlease, you'll need a CouriersPlease account with API access.

1. Contact CouriersPlease and request access to their API Developer Portal.
1. Copy your CouriersPlease **Account Number** and paste in the **Account Number** field in Postie.
1. Copy the **Sandbox** or **Production** token from the API Developer Portal and paste in the **API Key** field in Postie.

## Test Environment
With **Use Production API** off, Postie uses CouriersPlease's sandbox, which needs your sandbox token. Turn it on and swap in your production token to get your account's real rates.

## Rates
CouriersPlease quotes shipments within Australia, and returns a rate for each rate card on your account. Each rate is CouriersPlease's freight and fuel charges, plus 10% GST.

Rate cards differ between accounts, so the provider's **Services** tab has no services to choose from. Leave **Restrict Shipping Methods** off, as turning it on removes every CouriersPlease rate.
