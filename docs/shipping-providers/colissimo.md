# Colissimo
To use Colissimo, your store location needs to be an address in France, and your Craft Commerce default currency needs to be Euros.

Colissimo doesn't offer live rates through its API, so Postie quotes La Poste's public [Colissimo prices from 1 January 2027](https://www.laposte.fr/tarif-colissimo) for home delivery. To quote your own prices instead, such as your contract prices, add them to the provider's [price table](docs:feature-tour/price-tables).

## Support
Colissimo supports the following APIs:
- Rates
- Tracking
- Labels
- Pickup points

:::warning
Colissimo has no test environment, so every label you create is a real Colissimo label, even when **Use Production API** is off. Colissimo only charges for a label once the parcel is scanned in its network, so a label you don't use isn't billed.
:::

Labels and pickup points are built and tested against Colissimo's published API specifications, and tracking against the responses of La Poste's Suivi API. None of them have been tested with a Colissimo account yet, so check your first label before you send it.

## API Credentials
Rates don't need any credentials, so you can leave these fields blank if you only quote rates. Labels and pickup points need a Colissimo business contract.

1. Go to your Colissimo business customer area and generate an API key for the web services.
1. Copy the **API Key** from Colissimo and paste in the **API Key** field in Postie.

If you don't have an API key, you can use your Colissimo contract number and password in the **Contract Number** and **Password** fields instead. Colissimo is replacing these with API keys, so use a key where you can.

Tracking uses La Poste's Suivi API, which has a key of its own.

1. Go to the <a href="https://developer.laposte.fr/" target="_blank">La Poste developer portal</a> and create an account.
1. Subscribe to the **Suivi** API.
1. Copy its key and paste in the **Suivi API Key** field in Postie.

La Poste describes tracking events in French by default. Choose another language with the **Tracking Language** setting.

## Labels
Postie creates a 10 × 15 cm PDF label for each package. Home deliveries are made without a signature unless you turn on **Require Signature**. The setting only changes your labels, so if Colissimo charges you more for a signature, allow for it in your price table or the provider's **Markup Rate**.

Parcels that need a customs declaration, such as those leaving the European Union, need its details with the label, which Postie doesn't send. Create these labels in your Colissimo account, or add the declaration to the request with the [`beforeFetchLabels`](docs:developers/events) event.

Colissimo also needs the customer's mobile number for **Point Retrait** labels and for parcels to the United States. Choose the field you collect it in under Postie's settings. See [phone numbers](docs:feature-tour/shipments#phone-numbers).

## Pickup Points
The **Point Retrait** service delivers to a post office, partner shop or locker the customer chooses. Postie's Colissimo prices don't include it, so it's only offered once you add a price for `pickup-point` to the provider's price table. A price table replaces all of the public prices, so add rows for your other services too. You'll also need to add a picker to your checkout, which [Pickup Points](docs:feature-tour/pickup-points) explains.

Colissimo messages the customer when their parcel is ready to collect, and shows the name of your shop. This is the organization in your store location, unless you set another **Commercial Name**.
