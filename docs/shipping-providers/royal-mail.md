# Royal Mail
In order to use Royal Mail, you'll need to ensure you are using a valid United Kingdom address as your store location. You'll also need to ensure your Craft Commerce default currency is set to Pounds Sterling.

Royal Mail do not offer live rates via their API. Prices are calculated from Royal Mail and Parcelforce Worldwide price tables built into Postie. To quote your own prices instead, such as your contract prices, add them to the provider's [price table](docs:feature-tour/price-tables).

## Support
Royal Mail supports the following APIs:
- Rates
- Tracking
- Labels (via [Click & Drop](https://www.royalmail.com/business/shipping/click-and-drop))

## Compensation
Each Royal Mail service covers a package up to a set value. With **Check Compensation** on, Postie only offers services that cover the value of what's in the package, so customers may see fewer services for a more expensive order. Where a service sells extra cover, its cost is added to the rate. Turn the setting off to offer Royal Mail's services whatever the package is worth. It's on for new providers.

Parcelforce rates always include the cost of the cover a package needs, and aren't offered for a package worth more than Parcelforce covers.

## API Credentials
In order to use Royal Mail tracking, you'll need to connect to their developer API.

1. Go to <a href="https://developer.royalmail.net/api" target="_blank">Royal Mail</a> and login to your account.
1. From the **My Apps** section, follow the prompts to create a new app.
1. Copy the **API Key** from Royal Mail and paste in the **Client ID** field in Postie.
1. Copy the **API Secret** from Royal Mail and paste in the **Client Secret** field in Postie.

## Click & Drop Labels
To create shipping labels via Click & Drop when lodging shipments from Commerce orders:

1. Set the provider **API** to **All**.
1. Enable **Use Click & Drop Labels**.
1. Log in to <a href="https://business.parcel.royalmail.com/" target="_blank">Royal Mail Click & Drop</a> and generate an API key.
1. Paste the key into the **Click & Drop API Key** field in Postie.
1. Leave **Client ID** and **Client Secret** blank if you don't use tracking.
1. Add your account's code for each service you create labels for to **Click & Drop Service Codes**.

Click & Drop only returns labels to Online Business Account (OBA) customers. Other accounts create the order without a label, which Postie reports as an error.

### Service Codes
Click & Drop's service codes depend on your account and contract, so Postie can't choose them for you. Your account's codes are listed in Click & Drop, such as `TPN24` for Tracked 24. Click & Drop can't create a label for a service without a code unless your account has a default service.

### Returns Labels
Click & Drop creates a returns label with each shipping label. Turn off **Include Returns Label** if you don't need one.

### Shipping Accounts
A Click & Drop account can hold more than one shipping account, such as a Royal Mail account and a Parcelforce Worldwide account. Click & Drop then needs to know which one each label is booked on. Enter your main account's name in **Shipping Account Name** and your Parcelforce account's name in **Parcelforce Shipping Account Name**, exactly as Click & Drop lists them. Leave both blank if you only have one shipping account.

:::tip
Postie calculates checkout rates locally and does not sync Craft orders into the Click & Drop multi-channel dashboard. Click & Drop support here is for generating labels from Postie shipments.
:::

## Parcelforce
Parcelforce Worldwide services, such as Express 24 and Global Priority, are listed on the provider's **Services** tab with Royal Mail's own. Their labels are created through Click & Drop, using the settings above.

1. Add your account's code for each Parcelforce service to **Click & Drop Service Codes**. Codes differ between account types, so use the ones Click & Drop lists for your account.
1. If Parcelforce has its own shipping account in Click & Drop, enter its name in **Parcelforce Shipping Account Name**.

Labels don't book extra cover for packages worth more than the £150 Parcelforce includes. Some accounts list extra cover and Saturday delivery as separate services, so use the code of the service you want.

Parcelforce packages are tracked on the <a href="https://www.parcelforce.com/track-trace" target="_blank">Parcelforce website</a>. Royal Mail's Tracking API may not return them.

Parcelforce labels are built and tested against Click & Drop's published API specification, and haven't been tested with a Parcelforce account yet. Check your first label before you send a parcel with it.
