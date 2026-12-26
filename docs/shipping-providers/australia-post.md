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

## Services with the Shipping and Tracking API
Apart from the StarTrack services, the services on the provider's **Services** tab, such as Parcel Post (`AUS_PARCEL_REGULAR`), are the Postage Assessment Calculator's services. With an Australia Post account, the Shipping and Tracking API returns a rate for each product on your contract instead, coded by its product ID, such as `7E55`. Those rates don't match the services on the **Services** tab, so leave **Restrict Shipping Methods** off, or no Australia Post rates will be offered. Names and shipping category conditions you set for the listed services don't apply to these rates either. Each rate is named by Australia Post, or by its product ID with **Use Shipment Prices** on. StarTrack accounts work differently, as described under [StarTrack](#startrack).

## Letters
Postie doesn't get letter rates from Australia Post yet. The letter services on the **Services** tab aren't offered at checkout, and anything packed in an **Envelope** box is quoted as a parcel.

## Shipment Prices
With the Shipping and Tracking API, rates are priced for each item by default, without surcharges such as fuel. Turn on **Use Shipment Prices** to quote the total Australia Post charges for the shipment, including those surcharges. Rates are named by their Australia Post product ID when it's on.

## StarTrack
StarTrack contracts use the same Shipping and Tracking API, with a StarTrack account number in place of an Australia Post one.

1. Follow the [Shipping and Tracking (All)](#shipping-and-tracking-all) steps with your StarTrack contract's details.
1. Paste your 8-digit StarTrack account number in the **Account Number** field in Postie.
1. Turn on **StarTrack Account**.
1. Set **StarTrack Packaging Type** to the type most of your packages are sent as, such as `CTN` for a carton or `SAT` for a satchel.

An account number is for either Australia Post or StarTrack. To offer both, create a provider for each.

StarTrack rates are the total StarTrack charges for the shipment, so **Use Shipment Prices** makes no difference to them. You'll get a rate for every product on your contract. Road Express (`EXP`), Premium (`PRM`) and Fixed Price Premium (`FPP`) are listed on the provider's **Services** tab. Your contract's other products are named by their product ID and aren't listed there, so leave **Restrict Shipping Methods** off if you want to offer them.

If you pack items into boxes, save the provider with **StarTrack Account** on, and each box's **Type** can be one of StarTrack's own packaging types, such as a pallet. Boxes with any other type use the **StarTrack Packaging Type**. Postie doesn't apply Australia Post's parcel weight limits to StarTrack accounts.

Each label books its own StarTrack shipment. Turn on **Consolidate Shipments** to let StarTrack add a new shipment to a matching one that hasn't been despatched yet.

StarTrack rates and labels are built and tested against Australia Post's published API documentation, and haven't been tested with a StarTrack account yet. Try them with your test credentials before you go live.

## Label Layouts
Labels are PDFs with one label per A4 page by default. Choose another layout with the **Label Layout** setting.

Australia Post prints each product's labels with the settings for its print group, and each group only supports some layouts. When a group doesn't support the layout you've chosen, its labels use an A6 layout if you chose A6, or one label per A4 page. To choose a different layout for a group, such as Express Post or StarTrack, use the settings under **Layouts by Print Group**.

| Print Group | Layouts |
| --- | --- |
| Parcel Post, Express Post | A4 with one, three or four labels, A6, A6 thermal |
| International | A4 with one or four labels, A6 thermal |
| Commercial | A4 with one or four labels, A6, A6 thermal |
| StarTrack | A4 with one, two or four labels, A4 landscape with one or two labels, A6, A6 thermal |
| StarTrack Courier, On Demand | A4 with one or four labels, A6, A6 thermal |
