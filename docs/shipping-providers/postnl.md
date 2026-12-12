# PostNL
To use PostNL, your store location needs to be a Netherlands address, and your Craft Commerce default currency needs to be Euros.

PostNL doesn't offer live rates through its API, so Postie quotes PostNL's public consumer prices for online franking. Domestic services, and parcels to Belgium, Germany, France, Spain, Italy, the United Kingdom and the United States, use PostNL's [prices from 1 January 2027](https://www.postnl.nl/api/assets/blt43aa441bfc1e29f2/bltbbf1c4a1222d298d/tarievenboekje-januari-2027.pdf). Parcels to other countries use its [January 2026 prices per country](https://www.postnl.nl/api/assets/blt43aa441bfc1e29f2/bltc1e6e2122987d099/landentarieven-consument-2026v2.pdf), as PostNL hasn't published newer ones. To quote your own prices instead, such as your contract prices, add them to the provider's [price table](docs:feature-tour/price-tables).

## Support
PostNL supports the following APIs:
- Rates
- Tracking
- Labels
- Pickup points

Tracking, labels and pickup points are built and tested against PostNL's published API specifications, and haven't been tested with a PostNL account yet. Try them with a sandbox key before you go live.

## API Credentials
Rates don't need any credentials, so you can leave these fields blank if you only quote rates. For tracking, labels and pickup points, you'll need a PostNL business account in the Netherlands or Belgium.

1. Go to <a href="https://mijn.postnl.nl/" target="_blank">Mijn PostNL Zakelijk</a>, log in to your account and open the API management module.
1. Create an API key for PostNL's sandbox, and another for production when you're ready to go live.
1. Copy the **API Key** from PostNL and paste in the **API Key** field in Postie.

Tracking only needs the API key. To create labels or list pickup points, you'll be required to supply a few more details.

1. Copy your **Customer Number** from PostNL, such as `11223344`, and paste in the **Customer Number** field in Postie.
1. Copy your **Customer Code** from PostNL, which is four letters such as `DEVC`, and paste in the **Customer Code** field in Postie.

Labels and pickup points use version 4 of PostNL's APIs, which PostNL gives access to on request. If your key isn't accepted, ask for access through PostNL's <a href="https://developer.postnl.nl/support/" target="_blank">developer support form</a>.

Postie uses PostNL's sandbox until you turn on **Use Production API**. Each has its own API key, so swap the key when you turn the setting on.

## Pickup Points
The **Pakket Pickup Point** service delivers to a PostNL point or parcel locker the customer chooses. PostNL's public prices don't include it, so Postie only offers it once you add a price for `pakket-pickup-point` to the provider's price table. A price table replaces all of PostNL's public prices, so add rows for your other services too. You'll also need to add a picker to your checkout, which [Pickup Points](docs:feature-tour/pickup-points) explains.

## Labels
Postie creates a PDF label for each package and announces the parcel to PostNL at the same time. PostNL doesn't create labels for the **Brief** and **Betaalservice** services, as letters are sent with stamps and PostNL no longer offers cash on delivery at its consumer prices.

**Verzekerservice** labels within the Netherlands and Belgium insure the value of the package's items, up to €5,000.

Parcels to countries outside the European Union need customs details, which Postie doesn't send. Create these labels in your PostNL account, or add the details to the request with the [`beforeFetchLabels`](docs:developers/events) event.
