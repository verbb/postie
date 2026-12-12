# Nova Post
Nova Post delivers across Europe and to Ukraine, to the customer's address or to a Nova Post branch, parcel locker or partner point. In order to use Nova Post, you'll need to ensure your store location is a valid address in Poland, or another European country you can send from with Nova Post. You'll also need to ensure your Craft Commerce default currency is the one Nova Post quotes in, which is the currency of the country you send from, such as PLN for Poland.

Postie connects to Nova Post's European API. It doesn't support Nova Poshta's separate API for shipments within Ukraine.

## Support
Nova Post supports the following APIs:
- Rates
- Tracking
- Labels
- [Pickup points](docs:feature-tour/pickup-points)

:::tip
Nova Post is checked against the specification for its European API, but hasn't been tested with a Nova Post account yet. Try it with **Use Production API** off before you go live.
:::

## Services
Nova Post prices a parcel by where it's delivered, so its services are the places it delivers to.

| Handle | Service |
| --- | --- |
| `division` | Delivery to a Nova Post branch, parcel locker or partner point the customer chooses. |
| `address` | Delivery to the customer's address. |

## API Credentials
In order to use Nova Post, you'll need to connect to their API.

1. Register in Nova Post's <a href="https://my.novapost.com/" target="_blank">client portal</a> with your phone number.
1. Ask your Nova Post manager for an API key.
1. Copy the **API Key** from Nova Post and paste in the **API Key** field in Postie.

To create labels, Nova Post also needs a phone number for you and your customer. Craft addresses don't have one, so you'll be required to supply a few more details.

1. Enter your own phone number in the **Sender Phone Number** field in Postie, in international form, such as `+48 512 345 678`.
1. Add a custom field for the customer's phone number to your Commerce order fields, and ask for it at checkout. Deliveries to another country need a mobile number from that country for partner points and addresses.
1. Select that field as the **Phone Number Field** in Postie.

## Test Environment
With **Use Production API** off, Postie uses Nova Post's test environment, which needs its own API key. Nova Post's <a href="https://api-portal.novapost.com/en/api-nova-post/start/api-keys" target="_blank">API key guide</a> explains how to request one for the phone number you registered with. Change the key when you turn **Use Production API** on.

## Billing
Nova Post bills you for delivery by default. Change **Delivery Payer** to have the recipient or a third person pay instead, and enter a **Payer Contract Number** to bill delivery to a contract. A contract number is required when a third person pays. When the recipient pays, remember that rates are still added to the Commerce order, so your customer could pay for delivery twice.

If you send as a company, enter its tax number in the **Company Tax Number** field, such as its NIP in Poland. Nova Post then bills shipments to your company, and applies your company's discount to rates. Your store location also needs an organization name.

## Rates
For `division`, Nova Post prices delivery to a branch or locker near the customer's address that takes the order's parcels. The one the customer chooses may cost you a little more or less. If there isn't one nearby, the service isn't returned.

Parcels are sent from your store location by default. If you hand them in at a Nova Post branch or locker, enter its ID or number in the **Sender Branch** field, such as `32521/1`.

## Pickup Points
`division` only delivers to a pickup point, so customers need to choose one at [checkout](docs:feature-tour/pickup-points) before they can pay. `craft.postie.getPickupPoints()` lists the open branches, lockers and partner points for the customer's city, or their postcode when the city finds nothing.

As well as `limit`, which can be up to 100, you can pass these options.

| Option | Description |
| --- | --- |
| `categories` | Only these kinds of pickup point: `Postomat` for parcel lockers, `PostBranch` for branches, `CargoBranch` for cargo branches and `PUDO` for partner points. |
| `search` | Text to search for instead of the city, such as a street. |
| `latitude`, `longitude` | Search near these coordinates instead of the address. |
| `language` | The language for names, such as `en`, `pl` or `uk`. Nova Post uses `cz` for Czech. |

```twig
{% set pickupPoints = craft.postie.getPickupPoints('novaPost', {
    limit: 10,
    categories: ['Postomat'],
    language: 'pl',
}) %}
```

## Labels
Each Postie shipment becomes one Nova Post shipment, with a single tracking number for all its packages and a 100 × 100 mm PDF label. Each package is insured for the value of its contents. Postie sends your Commerce order reference as Nova Post's order number.

Nova Post needs customs details for shipments to Ukraine and other countries outside the EU, which Postie doesn't send. You can quote rates for these destinations, but create their labels with Nova Post directly, or add its `invoice` details to the request with the `beforeFetchLabels` [event](docs:developers/events).
