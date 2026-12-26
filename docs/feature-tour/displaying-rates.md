# Displaying Rates
Postie hooks into Commerce's `ShippingMethods::EVENT_REGISTER_AVAILABLE_SHIPPING_METHODS` event, ensuring that the rates fetched from providers become Shipping Methods in Commerce that you might be familiar with.

This means you can loop through all available shipping methods for an order with the default Commerce template. Here's an example that outputs `label` elements for your Commerce shipping methods. This will include any Commerce-defined ones and any Postie-provided ones.

```twig
{% for handle, method in cart.availableShippingMethodOptions %}
    <div class="shipping-select">
        <label>
            <input type="radio" name="shippingMethodHandle" value="{{ handle }}" {% if handle == cart.shippingMethodHandle %}checked{% endif %} />
            <strong>{{ method.name }}</strong>

            {{ method.getPrice() | commerceCurrency(cart.currency) }}
        </label>
    </div>
{% endfor %}
```

## Route Check
One caveat for this approach is that as soon as your cart has a valid address, Commerce will try to provide shipping methods and rules for the customer to choose from. What this means for Postie is that this will trigger a request to fetch rates from a provider. This can be from **any** page on your site — which is certainly not ideal!

This can happen if the user is logged in (their address is associated with the current cart), or the user aborts checkout once they have entered a valid address (they may want to explore your shop more). In either scenario, Commerce will tell Postie to fetch live rates.

Instead, we only trigger requests to fetch rates based on the current route. Paired with intelligent caching, we save a lot of requests to providers for fetching rates.

Postie only reuses a cached live quote when the same order still has the inputs that produced it, including its destination, shippable line items, prices, currency, store origin and provider settings. The cached value contains rate data rather than provider objects or credentials and expires after one hour by default. A matching cached quote can still be displayed from another route; the route check applies when Postie would otherwise need to contact a carrier. Changing the order's email, the name on the shipping address or a custom field, such as order notes, from one of those routes keeps the cached quote, unless it's your phone number field.

If the quote expires before the customer pays, or you've turned off `enableCaching`, they're charged the price they were quoted for the shipping method they chose, as long as none of those inputs have changed. Your providers' other shipping methods aren't offered until they go back to your shipping page, which fetches current rates.

By default, Postie will only fetch rates when on the following routes:
- `/{cpTrigger}/commerce/orders/\d+`
- `/{actionTrigger}/commerce/orders/refresh`
- `/{actionTrigger}/commerce/orders/get-shipping-method-options`
- `/shop/shipping`
- `/shop/checkout/shipping`

For this reason, if you have a different URL for your shipping page in your checkout, you'll want to adjust the [configuration](docs:get-started/configuration) settings to include your shipping page. Otherwise, rates won't appear!

## Items with Free Shipping
Postie leaves items that ship free out of the rates it fetches. That covers variants with **Free Shipping** turned on, custom line items with **Has Free Shipping** turned on, and items matched by a discount with **Remove shipping costs for matching items only** turned on. In a cart with some paid items, providers quote only the paid ones.

When every item in the cart ships free, there's nothing for providers to quote, so Postie offers no shipping methods. If your checkout asks customers to choose a shipping method, or your store has **Require Shipping Method Selection At Checkout** turned on, these carts need a free Commerce shipping method. Commerce offers that method to every cart its shipping rules match, including carts Postie quotes, so set its rules to match only the carts you want it for. Orders from these carts have no Postie rate, so you can't create a Postie shipment or label for them from the order's **Shipments** tab.

A discount with **Remove all shipping costs from the order** turned on works differently. Postie still fetches rates for the order's items and offers its services at their usual prices, then Commerce removes the shipping cost from the order. A shipping step that shows each method's price, like the example on this page, still shows the carrier's price, but customers aren't charged it.
