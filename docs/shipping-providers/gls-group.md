# GLS Group
GLS Group is for stores with a GLS contract in Germany, or another European country where GLS uses its ShipIT shipping system. Your store location needs to be an address in that country. GLS Canada is a separate carrier with its own API, so use the GLS Canada provider for parcels from Canada.

GLS doesn't offer rates through its API, and agrees prices with each business rather than publishing a list. Add your GLS prices to the provider's [price table](docs:feature-tour/price-tables), in your store's currency, and Postie quotes rates from it. Without any prices, GLS isn't offered at checkout.

## Support
GLS Group supports the following APIs:
- Rates (from your own [price table](docs:feature-tour/price-tables))
- Tracking
- Labels
- Pickup points

Tracking, labels and pickup points are built and tested against GLS's published ShipIT documentation and API specification, and haven't been tested with a GLS account yet. Try them in GLS's sandbox before you go live.

## API Credentials
Rates don't need any credentials, so you can leave these fields blank if you only quote rates. Tracking, labels and pickup points need a GLS contract. There are two ways to connect, and GLS tells you which one your account uses.

### GLS Developer Portal
Most accounts connect with an app from the GLS developer portal.

1. Register at the <a href="https://dev-portal.gls-group.net/" target="_blank">GLS developer portal</a>.
1. Create an app with the **Authentication API v2** and **ShipIT-Farm** APIs.
1. Ask your GLS contact to activate ShipIT-Farm for the app against your Contact ID.
1. Copy the app's **Client ID** and paste in the **Client ID** field in Postie.
1. Copy the app's **Client Secret** and paste in the **Client Secret** field in Postie.
1. To create labels, enter the Contact ID from your GLS contract in the **Contact ID** field in Postie.

### ShipIT Web Backend
Some accounts are given the address of a ShipIT web backend, with a username and password.

1. Enter the address from GLS in the **Web Backend URL** field in Postie, such as `https://shipit-wbm-de01.gls-group.eu:8443`.
1. Enter the **Username** and **Password** for the web backend in the matching fields in Postie.
1. To create labels, enter the Contact ID from your GLS contract in the **Contact ID** field in Postie.

When **Web Backend URL** is set, Postie uses it instead of the Client ID and Client Secret.

## Test Environment
With **Use Production API** off, Postie uses GLS's sandbox, which doesn't send your shipments on to GLS. Turn the setting on to create real labels.

:::warning
A web backend has no sandbox in Postie. When **Web Backend URL** is set, every label is created there, even when **Use Production API** is off, so ask GLS for a test address if you need one.
:::

## Services
Which services you can book depends on your contract and the countries you send between, so check with your GLS contact and only add prices for those. GLS picks the exact product, such as BusinessParcel or EuroBusinessParcel, from the destination and the parcel's weight.

| Service | Handle | Delivers to |
| --- | --- | --- |
| GLS Parcel | `PARCEL` | The customer's address |
| GLS ShopDelivery | `SHOP_DELIVERY` | A GLS ParcelShop or locker the customer chooses |
| GLS Express | `EXPRESS` | The customer's address, by the end of the next working day |
| GLS Express 08:00 to 13:00 | `EXPRESS_0800`, `EXPRESS_0900`, `EXPRESS_1000`, `EXPRESS_1200` and `EXPRESS_1300` | The customer's address, by that time the next working day |
| GLS Express Saturday 09:00 to 12:00 | `EXPRESS_SATURDAY_0900`, `EXPRESS_SATURDAY_1000` and `EXPRESS_SATURDAY_1200` | The customer's address, by that time on Saturday |

## Labels
Postie creates one GLS shipment with a PDF label for each package.

GLS prints the sender address it has stored for your Contact ID. In countries where GLS gives customers a shared Contact ID, such as the Netherlands and Hungary, turn on **Send Shipper Address** to use your store location instead.

Parcels to countries outside the European Union's customs area, such as Switzerland, need an Incoterm, which Postie doesn't send. Create these labels with GLS directly.

## Tracking
GLS only tracks parcels created with the same GLS account, so Postie can't look up tracking numbers from another account.

## Pickup Points
GLS ShopDelivery delivers to a GLS ParcelShop or locker, so the customer has to choose one before they can pay. [Pickup Points](docs:feature-tour/pickup-points) explains how to add a picker to your checkout.

Postie lists up to 10 points, unless you pass a higher `limit`, up to 100. In your picker template, you can also pass a `radius` to search in metres, up to 50 km, or a `type` to only list `SHOP` or `LOCKER` points. The point has to be in the same country as the customer's address.

```twig
{% set pickupPoints = craft.postie.getPickupPoints(provider.handle, {
    limit: 20,
    radius: 5000,
    type: 'LOCKER',
}) %}
```
