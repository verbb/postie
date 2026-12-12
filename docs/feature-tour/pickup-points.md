# Pickup Points
Many carriers deliver to pickup points, such as parcel lockers, partner shops and post offices, where the customer collects their order. Postie can list the pickup points near a customer's shipping address, save the one they choose, and send it to the carrier when you create the order's shipment.

Postie doesn't add a pickup point picker to your checkout, in the same way it doesn't add shipping method options. You build the picker in your own checkout templates, using the Twig variables and controller action on this page, so it fits the rest of your checkout. Pickup points are available for providers whose carrier supports them, and each provider's page says whether it does.

## How Pickup Points Work at Checkout
Some services only deliver to a pickup point, such as PostNL's Pakket Pickup Point. When a customer chooses one of these as their shipping method, they need to choose a pickup point too, and Postie won't let them pay until they have. Other carriers, such as DHL Parcel Germany, can deliver their usual services to a pickup point, so choosing one is optional.

The customer's shipping address stays as it is, because carriers use it to contact the customer about their parcel. Postie keeps the chosen point with the order, shows it on the order's **Shipments** tab in the control panel, and sends it to the carrier when you create a shipment.

## Listing Pickup Points
Once the customer has chosen a shipping method, use `craft.postie.getProviderForOrder()` to find the Postie provider for it, and `craft.postie.getPickupPoints()` to list the provider's pickup points near the cart's shipping address. The example below belongs on a checkout step after the shipping method, such as `shop/checkout/pickup-point`, and posts the customer's choice to Postie's `postie/pickup-points/save` action.

```twig
{% set cart = craft.commerce.carts.cart %}
{% set provider = craft.postie.getProviderForOrder(cart) %}

{% if provider and provider.isPickupPointService(cart.shippingMethodHandle) %}
    {% set pickupPoints = craft.postie.getPickupPoints(provider.handle, { limit: 10 }) %}
    {% set chosenPoint = craft.postie.getPickupPoint(provider.handle) %}

    <form method="post">
        {{ csrfInput() }}
        {{ actionInput('postie/pickup-points/save') }}
        {{ hiddenInput('providerHandle', provider.handle) }}
        {{ redirectInput('shop/checkout/payment') }}

        <p>Your shipping method delivers to a pickup point. Choose where you’d like to collect your order.</p>

        {% for pickupPoint in pickupPoints %}
            <label>
                <input type="radio" name="pickupPointId" value="{{ pickupPoint.id }}" {{ chosenPoint and chosenPoint.id == pickupPoint.id ? 'checked' }}>
                <strong>{{ pickupPoint.name }}</strong>
                {{ pickupPoint.address.street1 }}, {{ pickupPoint.address.postalCode }} {{ pickupPoint.address.city }}

                {% if pickupPoint.distance %}
                    ({{ (pickupPoint.distance / 1000) | number_format(1) }} km away)
                {% endif %}
            </label>
        {% else %}
            <p>There are no pickup points near your address.</p>
        {% endfor %}

        <button type="submit">Continue to payment</button>
    </form>
{% endif %}
```

`getPickupPoints()` takes the provider's handle, and options for the lookup. The `limit` option is the most points to return, which carriers apply where they can, and other options are passed to the carrier. Each pickup point has an `id`, `name`, `type` (such as `locker`, `shop` or `postOffice`), `address`, `latitude`, `longitude`, `distance` in metres and `openingHours`, where the carrier gives them. Opening hours are a list of periods, each with a `day` from `1` for Monday to `7` for Sunday, and `open` and `close` times such as `09:00`.

When caching is enabled, pickup points are cached for Craft's [cacheDuration](https://craftcms.com/docs/4.x/config/general.html#cacheduration), so reloading the page doesn't look them up again. When the carrier can't be reached, or its credentials are missing, the list is empty and the error is written to Postie's log.

For a carrier that can deliver any service to a pickup point, check `provider.supportsPickupPoints()` instead of `provider.isPickupPointService()`, and let the customer leave the choice blank to have their order delivered to their address. When a carrier has services just for pickup points, Postie only keeps a point with those services, so a point chosen before the customer switches to home delivery isn't sent with the label. Some carriers have more than one of these services, such as bpost's lockers and post offices, and customers who switch between them need to choose a point again.

## Searching Near Another Address
Customers often want to collect their order near work rather than home. Pass an `address` option to search near a postcode or address they enter, and post the same address with their choice.

```twig
{% set postcode = craft.app.request.getParam('postcode') %}
{% set pickupPoints = craft.postie.getPickupPoints(provider.handle, {
    limit: 10,
    address: postcode ? { postalCode: postcode } : {},
}) %}

<form method="get">
    <input type="text" name="postcode" value="{{ postcode }}" placeholder="Postcode">
    <button type="submit">Search</button>
</form>
```

The address can have `addressLine1`, `addressLine2`, `locality`, `postalCode`, `administrativeArea` and `countryCode`. Without a `countryCode`, the shipping address's country is used. In the form that saves the choice, add `{{ hiddenInput('address[postalCode]', postcode) }}` too.

## Saving the Chosen Point
The `postie/pickup-points/save` action saves the chosen point for the current cart. It needs the `providerHandle` and the `pickupPointId`, and a blank `pickupPointId` removes the customer's choice. A customer can only choose a point that Postie has listed for their cart, so the point's name and address always come from the carrier.

The action follows Craft's usual conventions. Without JavaScript, it redirects to the `redirect` input, or shows an error message on the same page. Sent as an Ajax request that accepts JSON, it returns a `message`, and the saved `pickupPoint` on success.

```js
const response = await fetch('/actions/postie/pickup-points/save', {
    method: 'POST',
    headers: {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'X-CSRF-Token': csrfToken,
    },
    body: JSON.stringify({
        providerHandle: 'postNL',
        pickupPointId: '204563',
    }),
});
```

`craft.postie.getPickupPoint()` returns the point the customer has chosen for a provider, or `null`, which suits showing it again on the payment step.

## Paying Without a Pickup Point
When a customer tries to pay for an order whose shipping method only delivers to a pickup point, and they haven't chosen one, the payment fails with Commerce's error for an invalid order. The cart's `shippingMethodHandle` error explains that they need to choose a pickup point, so you can show it with the payment form's other errors, using `cart.getFirstError('shippingMethodHandle')`. Commerce 4 doesn't include the cart's errors in a JSON response to the payment request. The same applies to orders completed without payment.
