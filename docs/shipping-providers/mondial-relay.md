# Mondial Relay
Mondial Relay, which is part of InPost, delivers to its Point Relais pickup points, parcel lockers and customers' addresses in France, Belgium, Luxembourg, the Netherlands, Spain, Portugal and other European countries. Use this provider if your contract is with Mondial Relay. If it's with InPost, use [InPost](docs:shipping-providers/inpost) instead.

Mondial Relay doesn't offer rates through its API, and its business prices depend on your agreement. Add your prices to the provider's [price table](docs:feature-tour/price-tables), and Postie quotes rates from it. Mondial Relay won't return any rates until you do.

## Support
Mondial Relay supports the following APIs:
- Rates (from your own [price table](docs:feature-tour/price-tables))
- Tracking
- Labels
- [Pickup points](docs:feature-tour/pickup-points)

:::tip
Mondial Relay support is at Spec level. Its requests are checked against Mondial Relay's published API specifications, but they haven't yet been run against a Mondial Relay account. Test tracking, pickup points and labels with your own account before you rely on them.
:::

## API Credentials
Mondial Relay has two APIs, and each has its own credentials. Its web service, which Mondial Relay calls API1, finds pickup points and tracks parcels. Its Connect API, or API2, creates labels. The credentials for one don't work with the other, so enter the set for each feature you use.

| Feature | Fields in Postie |
| --- | --- |
| Rates | No credentials, only your price table. |
| Pickup points and tracking | **Merchant ID** and **Private Key** |
| Labels | **API Login**, **API Password** and **Customer ID** |

With only the **Merchant ID** and **Private Key**, customers can choose a pickup point and you can track parcels, but you'll need to create your labels outside Postie. With only the Connect API credentials, you can create home delivery labels, but not offer the Point Relais services, as customers can't choose the pickup point those services need. Leave Point Relais out of your price table in that case.

### Pickup Points and Tracking
1. Log in to <a href="https://connect.mondialrelay.com" target="_blank">Mondial Relay Connect</a> and go to your web service settings.
1. Copy the merchant code (called the **Enseigne**, such as `BDTEST13`) and paste in the **Merchant ID** field in Postie.
1. Copy the private key and paste in the **Private Key** field in Postie.

### Labels
1. In Mondial Relay Connect, go to **Administration** → **Gestion des Utilisateurs**, select your user and add the **Configuration des API** right.
1. Log out and back in, and open **Configuration des API**.
1. Select **API Version V2.0** and generate your credentials.
1. Copy the login, password and customer ID, and paste in the **API Login**, **API Password** and **Customer ID** fields in Postie.

### Test Environment
The **Use Production API** setting only affects labels. While it's off, labels are created in Mondial Relay's sandbox and can't be used to send a parcel. Pickup points and tracking have no test environment, so they always use Mondial Relay's live service.

## Services
Use these services in your price table. Their handles go in the `service` column when you import prices from a CSV file.

| Service | Handle | Delivers To |
| --- | --- | --- |
| Mondial Relay Point Relais | `point-relais` | The Point Relais or parcel locker the customer chooses, for parcels up to 25kg. |
| Mondial Relay Point Relais XL | `point-relais-xl` | The XL Point Relais the customer chooses, for larger parcels. |
| Mondial Relay Home Delivery | `home-delivery` | The customer's address. |

Only add prices for the services and destinations in your agreement with Mondial Relay.

## Pickup Points
Both Point Relais services only deliver to a pickup point, so customers who choose one need to choose a point before they can pay. Add a picker to your checkout as shown in [Pickup Points](docs:feature-tour/pickup-points). Postie sends the chosen point to Mondial Relay with the label.

Not every point takes larger parcels, so pass the customer's shipping method as the `service` option. This lists only XL points for Point Relais XL. In the picker template, change the line that looks up the points.

```twig
{% set pickupPoints = craft.postie.getPickupPoints(provider.handle, {
    service: cart.shippingMethodHandle,
    limit: 10,
}) %}
```

Mondial Relay returns the points nearest to the customer's postcode, all in the same country as their address. It doesn't say whether a point is a shop or a parcel locker, so each point's `type` is blank. You can pass these options to `craft.postie.getPickupPoints()`.

| Option | Description |
| --- | --- |
| `limit` | The most points to return, which is 10 by default and 30 at most. |
| `service` | `point-relais-xl` for XL points only. Any other service lists the points for `point-relais`. |
| `action` | Mondial Relay's own search type, such as `APM` for parcel lockers only. It's used in place of `service`. |
| `latitude`, `longitude` | Coordinates to search from in place of the postcode, such as the customer's geocoded address. |
| `maxDistance` | How far to search, in kilometres. Mondial Relay searches 50km by default, and 100km at most. |
| `weight` | The parcel's weight in kilograms, to leave out points that can't take it. |
| `delay` | The number of days until you send the parcel, to leave out points that will be closed. |

## Labels
Postie creates a Mondial Relay shipment for each package in the order, and returns a 10 x 15cm PDF label for it.

Mondial Relay collects your parcels or you drop them off at its hub, unless you change the **Collection Mode** setting. If you drop parcels off at a Point Relais, choose that option and enter the point's number in the **Drop-off Point** field, with its country code, such as `FR-020034`.

Labels are in French by default. To use another language, enter its code in the **Language** field, such as `nl-NL`. Tracking events use the same language.

:::warning
Mondial Relay requires the customer's phone number for Home Delivery labels, and for any label to Poland. Postie doesn't send phone numbers, so Mondial Relay will refuse these labels and you'll need to create them outside Postie. Other Point Relais labels don't need one.
:::

## Tracking
Mondial Relay limits tracking to between 4 and 6 queries a day for each parcel, and asks that you stop tracking a parcel once it's delivered or returned. Postie asks Mondial Relay each time you call `craft.postie.getTrackingStatus()`, so a customer reloading their order page can use up the limit.

Cache the result in your templates, and only look it up while the order is on its way. The example below checks a parcel at most once every 6 hours, for orders with a `shipped` order status.

```twig
{% if order.orderStatus.handle == 'shipped' %}
    {% for shipment in order.shipments %}
        {% cache globally using key "mondial-relay-#{shipment.trackingNumber}" for 6 hours %}
            {% for tracking in craft.postie.getTrackingStatus('mondialRelay', [shipment.trackingNumber]) %}
                {{ tracking.trackingNumber }}: {{ tracking.status }}
            {% endfor %}
        {% endcache %}
    {% endfor %}
{% endif %}
```

Change the order status to another one, such as `delivered`, when the parcel arrives, so its tracking is no longer checked.
