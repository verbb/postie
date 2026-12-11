# New Zealand Post
In order to use New Zealand Post, you'll need to ensure you are using a valid New Zealand address as your store location. You'll also need to ensure your Craft Commerce default currency is set to NZD.

## Support
New Zealand Post supports the following APIs:
- Rates
- Tracking
- Labels

## API Credentials
In order to use New Zealand Post, you'll need to connect to their API. 

1. Go to <a href="https://www.nzpost.co.nz/" target="_blank">New Zealand Post</a> and login to your account. Complete the <a href="https://www.nzpost.co.nz/user/developer-centre/register/commercial/shipping" target="_blank">commercial access form</a>.
1. Request API access for an <a href="https://www.nzpost.co.nz/business/developer-centre" target="_blank">application</a>.
1. Once access have been granted, click “add a new application”.
1. Include OAuth 2.0 grant type "Client Credentials Grant".
1. Navigate to <a href="https://anypoint.mulesoft.com/exchange/portals/nz-post-group/applications/
" target="_blank">your application</a>.
1. Copy the **Client ID** from New Zealand Post and paste in the **Client ID** field in Postie.
1. Copy the **Client Secret** from New Zealand Post and paste in the **Client Secret** field in Postie.
1. Copy your New Zealand Post **Account Number** and paste in the **Account Number** field in Postie.

To create labels, you'll be required to supply a few more details.

1. Ask New Zealand Post for the **Site Code** of the site your parcels are sent from, and paste it in the **Site Code** field in Postie.
