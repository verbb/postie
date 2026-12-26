# Price Tables
Some carriers don't return live rates through their API, and charge each business its own contract prices. Others, such as [Royal Mail](docs:shipping-providers/royal-mail), [PostNL](docs:shipping-providers/postnl) and [Colissimo](docs:shipping-providers/colissimo), have public list prices that Postie quotes from, which won't match the prices you've negotiated. For these providers, you can enter your own prices in a price table, and Postie quotes rates from it instead.

Providers that support a price table show it on their **Carrier** tab, below the provider's other settings. Each provider's page also says whether it has one.

## How Prices Are Worked Out
Each row in a price table prices one service to a set of destination countries, up to a maximum weight. A row can also have a price per extra kilogram, which is added for each started kilogram above the maximum weight.

| Service | Countries | Max Weight | Price | Price per Extra kg |
| --- | --- | --- | --- | --- |
| Pakket | `domestic` | 2 | 5.00 | |
| Pakket | `domestic` | 10 | 9.00 | 1.50 |
| Pakket | `BE, DE` | 5 | 14.00 | |

Countries are two-letter country codes, separated by spaces or commas. The `domestic` shortcut matches any shipment to your store's own country, so a store in the Netherlands doesn't need to repeat `NL` for its domestic rows. Weights are always in kilograms.

Postie prices each package in an order separately, at the cheapest row for the service that covers the package's destination and weight, and adds the packages up. With the table above, a domestic 1.5kg package costs 5.00, and a domestic 12.2kg package costs 9.00 plus three started kilograms at 1.50, so 13.50. An order packed into both of those packages is quoted at 18.50. How your order is packed into packages follows the provider's [box packing](docs:feature-tour/box-packing) settings.

When the table has any prices, it replaces the provider's own prices completely. A service with no rows isn't offered, and neither is a service with a package the table doesn't cover, such as a 6kg package to Germany in the table above, as it can't carry the whole order. A provider with an empty table goes back to its own prices.

Enter prices in your store's currency, as Postie adds them to the order as they are. A row can't have a price of 0, unless it has a price per extra kilogram. Even then, the service isn't offered when the total is 0, such as for one package within that row's **Max Weight**. To offer free shipping, add a shipping method in Commerce instead. The provider's **Markup Rate** still applies on top of prices from the table.

## Importing and Exporting CSV
Rate cards often arrive as spreadsheets, so you can import a price table from a CSV file and export it again. Click **Import CSV** below the table and choose your file. The imported prices replace the table's rows, and they're saved when you save the provider. Click **Export CSV** to download the table as it's currently entered, including any changes you haven't saved.

The first line of the file names the columns, which are `service`, `countries`, `maxWeight`, `price` and the optional `extraWeightPrice`. Columns can be in any order, headers such as `Max Weight` work too, and other columns are ignored.

```csv
service,countries,maxWeight,price,extraWeightPrice
pakket,domestic,10,6.25,
pakket,domestic,23,12.95,
pakket,"BE DE",23,11.40,0.5
```

The `service` column holds the provider's service handle, which you'll find on the provider's **Services** tab. Spreadsheets saved with semicolons or tabs between columns, or with decimal commas such as `12,50`, can be imported as well. When a row can't be read, Postie names it and imports nothing, so you can fix the file and try again.

## Configuration Files
Like a provider's other settings, the price table can be set in your [configuration file](docs:get-started/configuration), with a row for each price.

```php
'providers' => [
    'postnl' => [
        'priceTable' => [
            ['service' => 'pakket', 'countries' => 'domestic', 'maxWeight' => 10, 'price' => 6.25],
            ['service' => 'pakket', 'countries' => 'BE DE', 'maxWeight' => 23, 'price' => 11.40, 'extraWeightPrice' => 0.5],
        ],
    ],
],
```
