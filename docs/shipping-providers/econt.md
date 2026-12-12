# Econt
Econt is Bulgaria's largest courier. It delivers to the customer's address, to an Econt office or to an Econtomat parcel machine. In order to use Econt, you'll need to ensure you are using a valid Bulgarian address as your store location. You'll also need to ensure your Craft Commerce default currency is set to Euros, which Econt has quoted Bulgarian shipments in since Bulgaria adopted the euro.

## Support
Econt supports the following APIs:
- Rates
- Tracking
- Labels
- [Pickup points](docs:feature-tour/pickup-points)

:::tip
Rates, tracking, labels and pickup points have been tested on Econt's demo system, but not yet with a live Econt account.
:::

## Services
Econt prices a shipment by where it's delivered, so its services are the places it delivers to.

| Handle | Service |
| --- | --- |
| `door` | Delivery to the customer's address. |
| `office` | Delivery to an Econt office the customer chooses. |
| `aps` | Delivery to an Econtomat parcel machine the customer chooses. |

## API Credentials
In order to use Econt, you'll need the login of an e-Econt account.

1. Register at <a href="https://ee.econt.com/load_direct.php?target=Register" target="_blank">e-Econt</a>, or ask your Econt representative for an account linked to your contract.
1. Enter the account's username and password in the **Username** and **Password** fields in Postie.

To create labels, Econt also needs a phone number for you and your customer. Craft addresses don't have one, so you'll be required to supply a few more details.

1. Enter your own phone number in the **Sender Phone Number** field in Postie.
1. Add a custom field for the customer's phone number to your Commerce order fields, and ask for it at checkout.
1. Select that field as the **Phone Number Field** in Postie.

## Test Environment
With **Use Production API** off, Postie uses Econt's demo system, which is separate from the live one and doesn't accept your own login. Econt publishes a demo username and password on its <a href="https://ee.econt.com/services/" target="_blank">services page</a>. Labels created there are test shipments. Turn **Use Production API** on when you switch to your own login.

## Rates
Econt calculates prices for the account you connect with. It needs the town and postcode of an address to match, and addresses outside Bulgaria also need a street.

Prices for `office` and `aps` are to the office and Econtomat nearest the customer's address. If there isn't one nearby, that service isn't returned. An Econtomat only takes a single parcel of up to 61 × 44 × 37 cm, so `aps` is only returned for an order packed into one box that fits.

Econt collects shipments from your store location by default. If you hand parcels in at an Econt office, which often costs less, enter the office's code in the **Sender Office Code** field.

## Pickup Points
`office` and `aps` only deliver to a pickup point, so customers need to choose one at [checkout](docs:feature-tour/pickup-points) before they can pay. `craft.postie.getPickupPoints()` lists the offices and Econtomats in the customer's town, nearest first. Pass a `type` to only list the kind that suits the customer's shipping method.

```twig
{% set pickupPoints = craft.postie.getPickupPoints('econt', {
    limit: 10,
    type: cart.shippingMethodHandle == 'aps' ? 'aps' : 'office',
}) %}
```

As well as `limit` and `type`, you can pass `language` as `en` for English names instead of Bulgarian. If Econt can't find a town, pass its Econt city ID as `cityId`.

## Labels
Each Postie shipment becomes one Econt shipment, with a single tracking number and PDF label for all its packages. Postie sends your Commerce order reference as Econt's order number.
