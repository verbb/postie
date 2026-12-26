# Shipments
Postie can create shipments for Commerce orders that are lodged with the respective provider APIs. Once lodged, a tracking number and label are returned and stored alongside the order. With this information, your shop owners can print the label to start the shipment process and notify your customers of the order being shipped with the tracking number.

:::tip
Not all providers support shipments. Be sure to check each [Shipping Provider](docs:feature-tour/providers) for more details.
:::

:::warning
Be aware that most providers, if not all, charge your account each time a shipment is lodged. Be mindful when testing to set the "Is Production" value as appropriate.
:::

## Shipment Summary
The ability to add a shipment will be available in the "Shipments" tab of any Commerce order. If the chosen shipping method is a Postie-provided one, you'll be able to create a shipment with the provider the user has chosen, and for their selected service.

If you change the shipping method of a completed order that has no shipments yet, its next shipment uses the new method, as long as Postie can quote the new method when the order is saved. In the control panel, a completed order only lists the Postie service it already has, along with your other Commerce shipping methods, so moving it to a different Postie service needs your own code. That change gets a rate only when the [route check](docs:get-started/configuration) lets that request fetch rates, or when the rates Postie cached for the order are still current (an hour by default, set by `rateCacheDuration`). If Postie can't quote the new method, or you change it to a shipping method from outside Postie, such as local pickup, the order can't be shipped through Postie. An order that already has a shipment keeps the service its shipments were made with, whatever its shipping method is changed to.

Orders can have multiple shipments, and can also partially ship order contents if multiple shipments are required for certain items.

Once created, a list of shipments will be shown against the order with the tracking number, tracking URL and the ability to download labels to be printed.

![Shipments listed against a Commerce order](../../screenshots/shipments.png)

## Partial Shipments
When creating a shipment, you can select the number of line items and quantity you wish to ship. This will create a shipment via the provider API and record a postage label and tracking number.

Due to this, you're also able to partially ship items by selecting certain quantities or line items. 

Products with no weight or dimensions, such as gift cards, can't be shipped on their own, as there's no package to create a label for. Include them in a shipment with another item, or the order stays at **Partially Shipped**.

## Orders in Several Packages
When a carrier returns a label for each package, Postie saves each one as its own shipment, with its own tracking number. The first lists the items you shipped, and the others say they're another package for the same items.

If a carrier creates some labels and then refuses the rest, Postie keeps the ones it created and shows the carrier's error. Their items can still be shipped, so check those labels with the carrier before you try again.

## Phone Numbers
Many carriers use a phone number for delivery updates, and some won't create a label without one for both you and the customer. Craft's addresses don't have a phone number, so tell Postie where to find each in **Postie** → **Settings**:

- **Store Phone Number** is the number carriers can contact you on.
- **Customer Phone Number Field** is the custom field you collect the customer's number in. It can be on your addresses or your orders. If both have the field, the shipping address's number is used first.

UPS providers have their own **Phone Number Field**. Postie uses it for UPS labels when **Customer Phone Number Field** isn't set or the customer's number is blank.

If your store location's address has the same field filled in, that number is used in place of **Store Phone Number**.

## Order Statuses
Postie will create a **Shipped** and **Partially Shipped** order status (if they don't already exist) which will be used to change the order when creating shipments. When a shipment is created, if only partially fulfilled, the order will be marked as **Partially Shipped**. If all items in the order have been fulfilled, then the order status will change to **Shipped**. Items that Commerce doesn't ship, such as donations, aren't offered for a shipment and don't need one.

It might be a good idea to connect a Commerce email to this change in status to notify your customers that an item has been shipped.

## Showing Shipping Details in Customer Emails

A Commerce email template, such as one sent when an order moves to **Shipped**, can show which provider is delivering the order and the tracking details for each shipment. This example goes in the email's template, where Commerce provides the `order` variable:

```twig
{% set rate = craft.postie.getRateByOrder(order) %}

{% if rate and rate.provider %}
    <p>Your order is on its way with {{ rate.provider }} ({{ order.shippingMethodName }}).</p>
{% endif %}

{% for shipment in order.shipments | filter(shipment => not shipment.errors) %}
    <p>
        Tracking number: {{ shipment.trackingNumber }}

        {% if shipment.trackingUrl %}
            <a href="{{ shipment.trackingUrl }}">Track your parcel</a>
        {% endif %}
    </p>
{% endfor %}
```

`craft.postie.getRateByOrder(order)` takes a Commerce order and returns the rate Postie saved when the customer completed the order with a Postie shipping method, or when the order's shipping method was changed afterwards. The rate's `provider` is the shipping provider, which outputs its name, `providerHandle` is that provider's handle, `service` is the code of the order's service and `rate` is the price before the provider's **Markup Rate** is added. For what the customer paid for shipping, use `order.totalShippingCost`. It returns `null` for an order that hasn't been completed, one that uses a shipping method from outside Postie, and one whose shipping method was changed to a service Postie couldn't quote when the order was saved, which is why the example checks it first.

`order.shipments` returns the shipments created for the order, each with its `trackingNumber` and a `trackingUrl` for the provider's tracking page when the provider supports one. Shipments only exist once they've been created on the order's **Shipments** tab, so an email sent earlier in the order's life shows the provider line on its own. The `filter` leaves out labels that were created before a carrier refused the rest of a shipment.
