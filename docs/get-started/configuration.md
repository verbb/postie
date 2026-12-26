# Configuration

You can customise Postie’s settings using a PHP configuration file. This is optional: each setting has a default, so you only need to include the values you want to change.

To override a setting, create `postie.php` in your Craft project’s `/config` directory and return an array of setting names and values. For example, the following will change the name displayed in the control panel:

```php
<?php

return [
    'pluginName' => 'Postie Tools',
];
```

All other settings keep their defaults. Add any further settings you want to change to the same array. The options below explain the available settings and their defaults. You can also manage many of these settings in the control panel under **Postie → Settings**.

## Configuration Options

::: reference
### `pluginName`

**Type:** `string` · **Default:** `'Postie'`

If you wish to customise the plugin name.
:::


::: reference
### `enableCaching`

**Type:** `bool` · **Default:** `true`

Whether to enable intelligent caching when fetching rates.

When this is off, Postie asks your carriers for rates every time it needs them on a route that can fetch them, such as your shipping page. On every other route, such as your payment page, the shipping method the customer already chose keeps its quoted price, as described in [`rateCacheDuration`](#ratecacheduration).
:::


::: reference
### `rateCacheDuration`

**Type:** `int` · **Default:** `3600`

How long, in seconds, a live carrier quote may be reused when the order and every input that affects the quote remain unchanged. The minimum value is `60`. Postie keeps a cached quote for each version of an order, and a changed address, line item, currency, store, provider configuration or other fingerprinted input causes Postie to fetch a fresh quote on an allowed route.

Once a quote expires, the shipping method the customer already chose keeps its quoted price on every other route, such as your payment page, as long as those inputs are unchanged. The price is kept for up to 90 days, or until Craft's data caches are cleared. Opening the shipping page again fetches current rates.
:::


::: reference
### `maxPackingQuantity`

**Type:** `int` · **Default:** `1000`

The maximum number of shippable units Postie will pack when calculating live rates. The limit applies to each line item and to the combined quantity across all shippable line items. An order that exceeds the limit receives no Postie rates, preventing unusually large quantities from consuming excessive server resources during packing.

Products marked as free shipping, custom items with **Has Free Shipping** turned on, items made free by a matching discount, non-shippable products and custom items without complete weight and dimensions do not count towards this limit. The minimum value is `1`. Increase it in `config/postie.php` only when your store legitimately ships more than 1000 units in one order.
:::


::: reference
### `enableRouteCheck`

**Type:** `bool` · **Default:** `true`

Whether to enable route-checking to protect fetching live rates unnecessarily.
:::


::: reference
### `shippedOrderStatus`

**Type:** `string|null` · **Default:** `'shipped'`

The Order Status handle to be used to mark an order as shipped for Postie to update when lodging a shipment when printing labels.
:::


::: reference
### `partiallyShippedOrderStatus`

**Type:** `string|null` · **Default:** `'partiallyShipped'`

The Order Status handle to be used to mark an order as partially shipped for Postie to update when lodging a shipment when printing labels.
:::


::: reference
### `storePhone`

**Type:** `string|null` · **Default:** `null`

The phone number carriers can contact the store on. Supports environment variables. See [phone numbers](docs:feature-tour/shipments#phone-numbers).
:::


::: reference
### `phoneField`

**Type:** `string|null` · **Default:** `null`

The handle of the custom field on addresses or orders that has the customer's phone number. See [phone numbers](docs:feature-tour/shipments#phone-numbers).
:::


::: reference
### `routesChecks`

**Type:** `array` · **Default:** `[ '/{cpTrigger}/commerce/orders/\d+', '/{actionTrigger}/commerce/orders/refresh', '/{actionTrigger}/commerce/orders/get-shipping-method-options', '/shop/shipping', '/shop/checkout/shipping', ]`

With `enableRouteCheck` enabled, only these routes will trigger fetching rates. Supports Regex, and `{cpTrigger}` and `{actionTrigger}`, which stand for Craft's `cpTrigger` and `actionTrigger` config settings.
:::

- `providers` - A collection of options for each provider.

### Providers
Supply your client configurations as per the below. Must be keyed with the handle for the provider.

Read API keys, passwords and other credentials from environment variables with `craft\helpers\App::env()`, so they stay out of your repository. Credentials typed into a provider's settings in the control panel are saved to project config, so enter an environment variable such as `$AUSPOST_API_KEY` there too.

```php
'providers' => [
    'australiaPost' => [
        'name' => 'AusPost',
        'enabled' => true,
        'isProduction' => false,
        'apiKey' => App::env('AUSPOST_API_KEY'),

        // Markup
        'markUpRate' => '10',
        'markUpBase' => 'value',

        // Packing method
        'packingMethod' => 'boxPacking',

        // Only offer the services listed below
        'restrictServices' => true,

        // List of provided services
        'services' => [
            'AUS_PARCEL_EXPRESS' => 'Express Post',
            'AUS_PARCEL_REGULAR' => 'Parcel Post',
        ],
    ],
]
```

- `name` - What you wish to call this provider.
- `enabled` - Whether this provider is enabled.
- `isProduction` - Whether this provider should make calls to the Production API (some providers have testing and production APIs, but not all).
- `markUpRate` - If specifying a markup amount, provide it here.
- `markUpBase` - What the markup rate should be. Either `percentage` or `value`.
- `packingMethod` - The packing method for box-packing calculation. Either `perItem`, `boxPacking` or `singleBox`.
- `restrictServices` - Whether to offer only the services listed in `services`. When `false`, every service the provider returns is offered.
- `services` - A list of all enabled services, keyed by their service handle, and value of what you'd like to call it. Consult each providers `getServiceList()` function for options.
- `priceTable` - Your own prices, for providers with a [price table](docs:feature-tour/price-tables).
- `testingOriginAddress` - The origin address to start with when [testing rates](docs:feature-tour/providers#testing-rates).
- `testingDestinationAddress` - The destination address to start with when [testing rates](docs:feature-tour/providers#testing-rates).

#### Testing Addresses
The addresses on a provider's **Rates Testing** tab can use the following keys. Setting either address here replaces the one saved in the control panel. Include every part of the address, as anything you leave out will be blank on the tab.

```php
'providers' => [
    'usps' => [
        'testingOriginAddress' => [
            'addressLine1' => '350 5th Ave',
            'locality' => 'New York',
            'administrativeArea' => 'NY',
            'postalCode' => '10118',
            'countryCode' => 'US',
        ],
    ],
],
```

#### Services
If your configuration file has a section for each environment, list a provider's `services` in full in each environment's section, and leave them out of the `'*'` section. Craft renumbers whole-number keys when it merges the sections, so a change to UPS service `12` for one environment could be added as `13`, a different service.

You can also expand the `services` setting to include additional information.

```php
'services' => [
    'AUS_PARCEL_EXPRESS' => [
        'enabled' => true,
        'name' => 'Express Post (1-2 Days)',
        'shippingCategories' => [
            4 => [
                'condition' => 'disallow',
            ],
        ],
    ],
],
```

Note that the array index `4` in this case refers to your Shipping Category ID, not just the array index.

Shipping category conditions are saved against each category's ID. That includes the conditions you set in the control panel, by clicking a service on a provider's **Services** tab, which are saved to project config with the provider. Commerce shipping categories aren't part of project config, so the same category can have a different ID in each environment, such as your local site and production. When the IDs differ, applying project config attaches each condition to whichever category has that ID in the other environment, or to none.

If your category IDs differ between environments, set the conditions in `config/postie.php` with each environment's own IDs, such as by reading them from environment variables. The `services` setting there replaces the services saved in the control panel, so include every service you want to offer.

```php
'services' => [
    'AUS_PARCEL_EXPRESS' => [
        'enabled' => true,
        'name' => 'Express Post (1-2 Days)',
        'shippingCategories' => [
            (int)App::env('FRAGILE_CATEGORY_ID') => [
                'condition' => 'disallow',
            ],
        ],
    ],
],
```

Define the variable in every environment. Without the `(int)`, a missing variable gives the condition an empty key, and fetching rates for that service fails with an error. With it, a missing variable becomes `0`, which matches no category, so the service is offered without the condition.
