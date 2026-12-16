# Chilexpress
Chilexpress is Chile's largest courier, and delivers to the customer's address, or to a Chilexpress office or Pick Up shop. In order to use Chilexpress, you'll need to ensure you are using a valid Chilean address as your store location. You'll also need to ensure your Craft Commerce default currency is set to CLP. Chilexpress only ships within Chile, so no rates are returned for other countries.

## Support
Chilexpress supports the following APIs:
- Rates
- Tracking
- Labels
- [Pickup points](docs:feature-tour/pickup-points)

:::tip
Chilexpress has been tested on Chilexpress's test system, but not yet with live credentials. Try it with **Use Production API** off before you go live.
:::

## Services
| Handle | Service |
| --- | --- |
| `2` | Prioritario |
| `3` | Express |
| `4` | Extendido |
| `5` | Extremos |
| `8` | AM/PM |
| `41` | Encomiendas Grandes |
| `42` | Encomiendas Grandes Extendido |

Chilexpress also quotes its return services, which are for sending parcels back to you, so Postie leaves them out. Any other service Chilexpress quotes that isn't listed here is offered with Chilexpress's own name. Turn on **Restrict Shipping Methods** and enable the services you use, so customers are only offered those.

## API Credentials
In order to use Chilexpress, you'll need to connect to three of their APIs, which each have their own key.

1. Go to the <a href="https://developers.wschilexpress.com/" target="_blank">Chilexpress developer portal</a> and register for an account.
1. Subscribe to the **Coberturas** product. Copy its primary key and paste in the **Coverage API Key** field in Postie.
1. Subscribe to the **Cotizador** product. Copy its primary key and paste in the **Rates API Key** field in Postie.

To create labels and track shipments, you'll be required to supply a few more details.

1. Subscribe to the **Envíos** product. Copy its primary key and paste in the **Shipments API Key** field in Postie.
1. Enter your Chilexpress customer card number (TCC) in the **Customer Card Number** field in Postie. Labels are billed to it.
1. Enter your company's RUT in the **RUT** field in Postie, including the hyphen before its check digit, such as `96.756.430-3`. Tracking needs it.

## Test Environment
With **Use Production API** off, Postie uses Chilexpress's test system. Chilexpress publishes a test customer card number and RUT in its API reference, which you can use before you have your own. Turn **Use Production API** on to create real transport orders, which Chilexpress bills to your customer card.

The developer portal's keys are only for the test system. Before you go live, email <a href="mailto:soporteintegraciones@chilexpress.cl">soporteintegraciones@chilexpress.cl</a> to ask for your production credentials (“credenciales productivas”), and replace the keys in Postie with those. You'll need a TCC, and Chilexpress can open one for you as part of the same request.

## Addresses
Chilexpress prices and delivers between communes. Postie finds the commune from an address's city, so customers need to enter their commune there, such as `Providencia` or `Ñuñoa`. Letter case and accents don't matter. Ask for the region too, because without one every region is searched for the commune, which makes rates slower to load.

Postie finds the commune you send from in the same way, from your store location. To skip that lookup, enter your commune's Chilexpress coverage code in the **Origin Coverage Code** field, such as `STGO` for Santiago Centro.

## Rates
Rates are Chilexpress's list prices in Chilean pesos, including VAT. Turn on **Use Business Rates** to quote the business prices for your **Customer Card Number** instead.

Chilexpress prices each package separately, so an order packed into several boxes is the total of them all. A service is only returned when Chilexpress can deliver every package with it.

## Pickup Points
Chilexpress can deliver any of its services to an office or Pick Up shop, so choosing a pickup point is optional for your customers. In your [checkout template](docs:feature-tour/pickup-points), check `provider.supportsPickupPoints()` rather than `provider.isPickupPointService()`, which is always `false` for Chilexpress.

As well as `limit`, `craft.postie.getPickupPoints()` takes a `type` of `office` for Chilexpress's own offices or `shop` for Pick Up shops, and a `radius` in whole kilometres.

```twig
{% set pickupPoints = craft.postie.getPickupPoints('chilexpress', {
    limit: 10,
    type: 'office',
}) %}
```

## Labels and Tracking
Chilexpress creates a transport order for each package, with its own tracking number and label.

:::warning
Chilexpress requires a phone number for both you and the customer on every label. Add both in Postie's settings before you create labels. See [phone numbers](docs:feature-tour/shipments#phone-numbers).
:::

Chilexpress looks up a transport order by its number and the reference it was created with. Postie uses your Commerce order reference, and sends it again when you [track](docs:feature-tour/tracking-status) a shipment you created in Postie. Transport orders created outside Postie may not be found.
