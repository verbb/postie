# Changelog

## Unreleased

### Changed
- Updated Craft Commerce API usage to avoid deprecated calls.

### Fixed
- Fixed code that’s deprecated in PHP 8.4 and later.

### Removed
- Removed the unused `verbb\postie\providers\UPSLegacy` class, which gave a fatal error if it was loaded.

## 5.4.0 - 2026-12-28

> {note} If you’re updating from Postie 5.0.9 or earlier and your USPS provider has **Restrict Shipping Methods** on, check its **Services** tab. Postie 5.0.10 changed the USPS service codes, so services turned on before then aren’t offered until you turn them on again and save the provider.

### Added
- Added the ability to save your own origin and destination addresses on a provider’s Rates Testing tab, or set them with `testingOriginAddress` and `testingDestinationAddress` in `config/postie.php`. ([#159](https://github.com/verbb/postie/issues/159))
- Added a warning beside a provider’s **Carrier** setting when it has shipments, as changing the carrier changes their tracking links.
- Added a note to Australia Post’s letter services and **Envelope** box type that Postie doesn’t get letter rates yet.

### Changed
- Changed the types of `Provider::$markUpRate` (`string|float|null`) and `Provider::$restrictServices` (`bool|string|null`), and of the argument for `Provider::setEnabled()` and `Provider::setIsProduction()` (`bool|string|null`). Custom provider classes that redeclare any of these need to match, or they’ll cause a PHP error.
- Updated Plugin Kit to 2.6.2 and the frontend build toolchain to Vite 8.4.6.

### Fixed
- Fixed the selected shipping method being removed when a customer’s billing address is set to the same as their shipping address, or their address is saved again, away from the shipping page.
- Fixed carts losing their shipping method when the site’s language or a product’s title or SKU changed after the shipping step.
- Fixed carts losing their shipping method and cost when a discount removes shipping costs over a minimum total, and only the shipping cost takes the cart over it.
- Fixed carts losing their shipping method and cost when an item that isn’t shipped is added or removed, or a tax ID is entered, on routes that don’t fetch rates.
- Fixed carts losing their shipping method and cost at payment after an item is added to them in the control panel.
- Fixed carts losing their shipping method and cost at payment after an unsaved change to them in the control panel.
- Fixed carts losing their shipping method when saved in a control panel that has its own domain and no `cpTrigger`.
- Fixed an error on the order page after creating a shipment for a custom line item.
- Fixed an error when opening an order, creating a shipment or getting a tracking status for a provider whose class can’t be found.
- Fixed a provider’s rates staying unavailable for as long as rates are cached, when its carrier couldn’t be reached while other providers returned rates.
- Fixed slow checkouts when a discount removes shipping costs for matching items and has an order condition formula.
- Fixed carriers being asked for the same rates twice when a cart is saved with a new item, or with an address given as a first and last name.
- Fixed “Pack items individually” packing several small items together when an order also has a larger item. Carriers are now asked to price every item’s package, so rates for these orders can be higher.
- Fixed some box sizes and weights being read as 1 mm or 1 g too small, which could split an order into an extra package.
- Fixed single box packing splitting some orders into two packages when they fit in one.
- Fixed the weight of packages with many light items, where the parts of a gram were dropped from each item. Rates for these orders can be higher.
- Fixed USPS orders to Puerto Rico and other US territories being packed to the international weight limit.
- Fixed USPS providers set to Tracking Only still offering shipping methods at checkout.
- Fixed `markUpRate` and `restrictServices` being ignored when set to an environment variable in `config/postie.php`. ([#149](https://github.com/verbb/postie/issues/149))
- Fixed a provider’s markup rate losing its decimals when typed with a comma. Postie now asks for a number.
- Fixed custom line items with free shipping being included in rates.
- Fixed carts losing their shipping method and cost when the customer pays after their rates have expired. They’re now charged the price they were quoted, unless something it was based on has changed.
- Fixed carts losing their shipping method and cost at payment when `enableCaching` is off.
- Fixed the wrong rate being stored for an order when a `beforeRegisterShippingMethods` event handler replaces shipping methods with copies.
- Fixed an error when applying project config changes that give a provider the handle of a renamed or deleted provider.
- Fixed `project-config/rebuild` saving a provider as a missing provider, along with its settings from `config/postie.php`, when its class can’t be found.
- Fixed shipping methods for a previous address or cart still being offered in the same request.
- Fixed the order editor not offering Postie’s shipping methods for a cart without a current quote.
- Fixed items made non-shippable for an order with Commerce’s `purchasableShippable` event being included in rates.
- Fixed an error when a custom line item’s weight or dimensions aren’t numbers.
- Fixed shipments using the wrong store’s address and order statuses for orders in another store.
- Fixed duplicate Shipped and Partially Shipped order statuses when deploying Postie to another environment with project config.
- Fixed no message being shown when a shipment is created but the order’s status can’t be changed.
- Fixed shipments repeating the message from an order’s last status change.
- Fixed an order’s status changing back when a shipment was created while the order was being edited.
- Fixed shipments with several labels storing the carrier’s full response with every label.
- Fixed USPS labels being requested as machinable when the customer was quoted a nonstandard rate.
- Fixed `beforeFetchLabels` and `afterFetchLabels` event handlers being called again for earlier shipments in the same request.
- Fixed a pickup point being sent with a home delivery label after a completed order’s shipping method is changed.
- Fixed the rest of a partly shipped pickup order not being shippable after its shipping method is changed to the carrier’s other pickup service.
- Fixed a pickup point being shown for DHL Parcel Germany orders that are delivered to the customer’s address.
- Fixed `craft.postie.getPickupPoint()` returning the previous pickup point after a customer switches to home delivery.
- Fixed bpost labels missing the box number of the customer’s pickup point.
- Fixed an error on pages showing tracking when a carrier can’t be signed in to, or is missing a credential.
- Fixed saving a provider removing its stored settings that are overridden in `config/postie.php`.
- Fixed the names of Bring’s two mailbox services being swapped for providers created before Postie 5.2.0.
- Fixed an error when saving a provider with a long price table on MySQL.
- Fixed an error when opening a DHL Express provider with a Ship Time saved in some languages, such as Canadian French.
- Fixed an error when saving a provider without a name.
- Fixed Royal Mail requiring a Client ID and Client Secret when only creating Click & Drop labels.
- Fixed Amazon Shipping’s services being hidden when Restrict Shipping Methods is off.
- Fixed 404 errors for shipping method settings when a provider’s handle has a hyphen or space, or starts with a number.
- Fixed the markup being added again each time `ShippingRule::getBaseRate()` is called.
- Fixed price changes made in `beforeRegisterShippingMethods` being applied again to completed orders.
- Fixed an error when saving a provider or testing its rates on servers with PHP’s default `max_input_vars` limit.
- Fixed an undefined environment variable in one provider’s `enabled` or `isProduction` config, or its FedEx Freight addresses, stopping every provider’s rates.
- Fixed a price of 0 saving in a price table without an error, when the service is never offered at that price.
- Fixed no reason being given when a shipping method can’t be saved because of another problem with its provider’s settings.
- Fixed UPS labels having no phone number when only the UPS provider’s Phone Number Field is set.
- Fixed creating a shipment for only items without a weight or dimensions asking the carrier for a label with no packages.

## 5.3.0 - 2026-12-19

### Added
- Added price tables to Royal Mail, PostNL and Colissimo, for quoting rates from your own prices, such as contract prices, instead of the carrier’s list prices. Price tables can be imported and exported as CSV. See [Price Tables](https://verbb.io/craft-plugins/postie/docs/v5/feature-tour/price-tables).
- Added pickup points for providers whose carrier delivers to them. Customers can choose a pickup point at checkout through `craft.postie.getPickupPoints()` and the `postie/pickup-points/save` action, and orders using a service that only delivers to a pickup point can’t be paid for until one is chosen. Shipments send the chosen point to the carrier, and the order’s Shipments tab shows it. See [Pickup Points](https://verbb.io/craft-plugins/postie/docs/v5/feature-tour/pickup-points).
- Added the Amazon Shipping provider for the United States, the United Kingdom, France, Italy and Spain, with rates, tracking, labels and pickup points. See [Amazon Shipping](https://verbb.io/craft-plugins/postie/docs/v5/shipping-providers/amazon-shipping).
- Added the bpost provider, with rates from your own price table, tracking, labels and pickup points. **bpost has no test environment, so every label you create is a real order.** See [bpost](https://verbb.io/craft-plugins/postie/docs/v5/shipping-providers/bpost).
- Added the Chilexpress provider, with rates, tracking, labels and pickup points for shipments within Chile. See [Chilexpress](https://verbb.io/craft-plugins/postie/docs/v5/shipping-providers/chilexpress).
- Added the Chronopost provider, with live rates from your contract or your own price table, tracking, labels and pickup points. **Chronopost has no test environment, so every label you create is real.** See [Chronopost](https://verbb.io/craft-plugins/postie/docs/v5/shipping-providers/chronopost).
- Added the CouriersPlease provider, for rates within Australia. See [CouriersPlease](https://verbb.io/craft-plugins/postie/docs/v5/shipping-providers/couriersplease).
- Added the DHL Parcel Benelux provider, with rates from your own price table, tracking, labels and pickup points for parcels sent from the Netherlands, Belgium and Luxembourg. See [DHL Parcel Benelux](https://verbb.io/craft-plugins/postie/docs/v5/shipping-providers/dhl-parcel-benelux).
- Added the DHL Parcel Germany provider, with rates from your own price table, tracking, labels and pickup points. See [DHL Parcel Germany](https://verbb.io/craft-plugins/postie/docs/v5/shipping-providers/dhl-parcel-germany).
- Added the DPD Benelux provider for DPD accounts in the Netherlands, Belgium and Luxembourg, with rates from your own price table, tracking, labels and pickup points. See [DPD Benelux](https://verbb.io/craft-plugins/postie/docs/v5/shipping-providers/dpd-benelux).
- Added the DPD Germany provider, with rates from your own price table, tracking, labels and pickup points. See [DPD Germany](https://verbb.io/craft-plugins/postie/docs/v5/shipping-providers/dpd-germany).
- Added the Econt provider, with rates, tracking, labels and pickup points. See [Econt](https://verbb.io/craft-plugins/postie/docs/v5/shipping-providers/econt).
- Added the GLS Canada provider, with rates, tracking, and labels for shipments within Canada. See [GLS Canada](https://verbb.io/craft-plugins/postie/docs/v5/shipping-providers/gls-canada).
- Added the GLS Group provider, with rates from your own price table, tracking, labels and pickup points. See [GLS Group](https://verbb.io/craft-plugins/postie/docs/v5/shipping-providers/gls-group).
- Added the InPost provider, with rates from your own price table, tracking, labels and pickup points. See [InPost](https://verbb.io/craft-plugins/postie/docs/v5/shipping-providers/inpost).
- Added the Mondial Relay provider, with rates from your own price table, tracking, labels and pickup points. See [Mondial Relay](https://verbb.io/craft-plugins/postie/docs/v5/shipping-providers/mondial-relay).
- Added the Nova Post provider, with rates, tracking, labels and pickup points. See [Nova Post](https://verbb.io/craft-plugins/postie/docs/v5/shipping-providers/nova-post).
- Added the Packeta provider, with rates from your own price table, tracking, labels and pickup points, including Z-BOX parcel lockers. See [Packeta](https://verbb.io/craft-plugins/postie/docs/v5/shipping-providers/packeta).
- Added the PostNord provider, with rates from your own price table, tracking, labels and pickup points. See [PostNord](https://verbb.io/craft-plugins/postie/docs/v5/shipping-providers/postnord).
- Added the Purolator provider, with rates, tracking, and labels for shipments within Canada. See [Purolator](https://verbb.io/craft-plugins/postie/docs/v5/shipping-providers/purolator).
- Added labels, tracking and pickup points to PostNL, including the Pakket Pickup Point service, which is offered once you give it a price in the price table. Tracking needs an API Key, and labels and pickup points also need a Customer Number and Customer Code. Rates still need no credentials.
- Added labels, tracking and pickup points to Colissimo, including the Point Retrait service, which is offered once you give it a price in the price table. Labels and pickup points need an API Key, or a Contract Number and Password, and tracking needs a Suivi API Key. Rates still need no credentials. **Colissimo has no test environment, so every label you create is a real one, even when Use Production API is off.**
- Added StarTrack accounts to Australia Post’s Shipping and Tracking API, with settings for the packaging type and whether StarTrack can consolidate shipments.
- Added the Label Layout setting to Australia Post, with a layout for each of Australia Post’s print groups.
- Added the Click & Drop Service Codes, Include Returns Label, Shipping Account Name and Parcelforce Shipping Account Name settings to Royal Mail, for creating Royal Mail and Parcelforce labels through Click & Drop.
- Added the Store Phone Number and Customer Phone Number Field settings, for sending phone numbers to carriers. Some carriers won’t create a label without them. See [Phone Numbers](https://verbb.io/craft-plugins/postie/docs/v5/feature-tour/shipments#phone-numbers).

### Changed
- Packages are now sent to carriers with the value of the items in them, at their sale price before any discounts, instead of a value of 0. This changes what’s declared for customs and insurance, and can add insurance charges to rates for stores that turned insurance on.
- Royal Mail’s Check Compensation setting now takes effect, and is turned off for existing providers when you update, so they keep offering the same services. **Turn it on to only offer services that cover a package’s value, which leaves out First and Second Class over £20, and Tracked 24 and Tracked 48 over £75. If you’ve set `checkCompensation` to `true` in `config/postie.php`, it stays on, so check the services you offer.**
- Royal Mail’s Parcelforce rates now include the cost of extra cover for packages worth more than the cover they come with, such as £150 within the UK, and aren’t offered over £2,500, whether Check Compensation is on or off.
- Carriers now get the store’s email address for the sender, instead of the customer’s.
- Updated `verbb/shippy` to 1.6.0.
- USPS rates for orders with more than one package now add up the price of each package.

### Fixed
- Fixed providers offering no shipping methods when Restrict Shipping Methods was turned off.
- Fixed orders with a discount or added tax losing their shipping cost when recalculated away from the shipping route, which could complete the order without shipping after a payment error.
- Fixed the selected shipping method being removed from a cart when the order’s email or a custom field, such as order notes, changed away from the shipping page.
- Fixed UPS service codes being renumbered in the Shipping Methods list, which showed customers the wrong UPS service names, stopped restricted services such as UPS Standard and UPS Worldwide Saver returning rates and left some UPS services unlisted. **After updating, re-save each UPS provider and turn on any newly listed services you want to offer.** Saved names are corrected when you update, unless you’d changed them. Switches aren’t, so check which of services `11` to `14` are on, as they were listed under the wrong names.
- Fixed an error when fetching rates, testing rates or tracking with a DHL Express provider that has no Ship Time set and ships the next day, which also stopped other providers returning rates.
- Fixed box sizes accepting values that aren’t numbers, such as `0,5` or `20kg`, which caused an error when fetching rates at checkout.
- Fixed an error when fetching rates with an enabled provider whose class can’t be found, such as a removed custom provider, which stopped other providers returning rates.
- Fixed shipping rates not being fetched on checkout pages when Craft’s `addTrailingSlashesToUrls` setting is on.
- Fixed orders losing their shipping method, or sending UPS the wrong phone number, when recalculated outside the customer’s session with a UPS phone number field set.
- Fixed cached rates being kept when the customer’s phone number changes in a custom field on their address.
- Fixed UPS and FedEx default boxes using inch and pound sizes as centimetres and kilograms for stores outside the US.
- Fixed shipping estimates for domestic addresses using international package weight limits.
- Fixed carriers being asked for rates again on every shipping method lookup in the same request when they returned no rates or an error.
- Fixed the Pack items individually packing method being very slow for line items with large quantities.
- Fixed provider settings from `config/postie.php`, such as `enabled`, `isProduction` and `services`, being saved to project config when saving a provider or shipping method, or rebuilding project config.
- Fixed saving a provider removing the shipping category conditions set on its services.
- Fixed a provider using its production API when `isProduction` is set to an environment variable that isn’t defined.
- Fixed `enableRouteCheck` and `enableCaching` always being off when set to an environment variable. ([#149](https://github.com/verbb/postie/issues/149))
- Fixed the `services` config setting ignoring service names in the `'CODE' => 'Name'` form, and offering no services when combined with `restrictServices`.
- Fixed sites that saved Postie’s settings before updating keeping an old list of route checks, which stopped rates being fetched when recalculating an order in the control panel.
- Fixed recalculating an order in the control panel dropping its Postie shipping method when Craft’s action URLs include `index.php?p=`, as they do with the default `pathParam` setting.
- Fixed an error when saving a provider with a handle used by another provider, or by one that was deleted.
- Fixed FedEx Freight providers not saving unless both Street Address 2 fields were filled in.
- Fixed reordering a provider’s box sizes not being saved.
- Fixed Interparcel’s All carriers, service levels and pickup types showing nothing selected when the provider was reopened.
- Fixed provider test rates failing for Canada Post with no additional options, Interparcel with All selected, or an unsaved handle change.
- Fixed PostNL’s rate testing addresses being in Norway instead of the Netherlands.
- Fixed creating a shipment throwing an error when the Shipped or Partially Shipped order status setting is blank.
- Fixed shipments with several packages only keeping the last label and tracking number. Each label is now saved as its own shipment, including any created before a carrier returned an error.
- Fixed an error showing after a shipment was created, and the order’s Shipments tab not reloading to show it.
- Fixed being able to create a shipment twice by clicking Create Shipment again before it finished.
- Fixed carrier errors showing as code when creating a shipment.
- Fixed carriers receiving a shortened sender or recipient name, missing middle names, extra initials or parts of compound surnames, instead of the full name entered on the address.
- Fixed Address Line 3 not being sent to carriers, so rate and label requests were missing the third address line.
- Fixed orders over a provider’s package weight limit being sent as several packages with the whole order’s dimensions, when packing items into a single box.
- Fixed shipments for some of an order’s line items using the whole order’s box size with Single Box packing.
- Fixed orders staying at Partially Shipped when a donation or other item that isn’t shipped was left out of a shipment. These items are no longer offered when creating one.
- Fixed the Shipments tab erroring, or showing a blank provider, for orders whose provider was deleted.
- Fixed the Shipments tab on the order edit page running several database queries for every shipped line item.
- Fixed Store Setup only checking the first 50 variants, so it could report every product as ready while some were missing a weight or dimensions.
- Fixed the setup checklist marking products as ready when a variant had no weight.
- Fixed carrier errors for rates, labels and pickup points not being written to the Postie log.
- Fixed an error when a `beforePackOrder` event handler replaces the packer with a class that extends `DVDoug\BoxPacker\Packer`.
- Fixed `beforeFetchRates` and `afterFetchRates` event handlers being called again for earlier rate requests, with the wrong order.
- Fixed an error when using `craft.postie.getRateByOrder()` with a cart that hasn’t been saved yet.
- Fixed the Postie nav item and the Providers subnav showing a 403 error for non-admins with the “Access Postie” permission.
- Fixed rates using the first provider’s packing settings for every provider, when more than one provider is enabled. Each provider now packs the order with its own Packing Method, Box Sizes and weight limit, and the `beforePackOrder` and `afterPackOrder` events are triggered once for each provider.
- Fixed shipments using the original service after a completed order’s shipping method was changed, orders changed to a Postie shipping method after they were completed not getting shipments, and shipments still being offered after a change to a shipping method from outside Postie.

## 5.2.0 - 2026-12-11

### Added
- Added the Use Shipment Prices setting to Australia Post, which quotes Shipping and Tracking rates with the total Australia Post charges for the shipment, including surcharges such as fuel.
- Added the Include VAT and Use Net Prices settings to Bring. Net prices are the prices of your Bring customer agreement and need a Customer Number.
- Added the Transmit Shipments setting to Canada Post, which transmits each shipment as its label is created instead of adding it to a group.
- Added the Rate Type setting to FedEx, for showing FedEx’s list rates instead of your account rates.
- Added the Tracking Client ID and Tracking Client Secret settings to FedEx, for tracking with a separate FedEx Track API project.
- Added the Freight Class and Packaging Type settings to FedEx Freight. Freight class 50 is still the default.
- Added the Product Type and Domestic Product Type settings to Aramex.

### Changed
- Updated `verbb/shippy` to 1.5.0, which changes the rates customers see for several providers, as listed below. See [Shippy’s changelog](https://github.com/verbb/shippy/blob/1.5.0/CHANGELOG.md) for every change.
- Bring rates are now quoted for each package’s full weight. They were quoted for packages 1,000 times lighter. **Bring rates rise for most shipments, so check your markups.**
- USPS rates now include USPS’s own fees, such as those for long or large parcels. **Rates rise for those parcels, so check your markups.**
- New Zealand Post domestic rates now use your account’s prices instead of its list prices. **Check your markups.**
- Colissimo rates now use its January 2027 prices, and PostNL rates use its January 2027 or January 2026 prices, depending on the country. Both used 2018 prices before. **Check your markups.**
- Royal Mail rates for Jersey, Guernsey and the Isle of Man now use its UK services and prices.
- Australia Post, Canada Post and New Zealand Post rates for orders with more than one package now add up the price of each package.
- New Zealand Post labels now need a **Site Code** in the provider’s settings. Labels aren’t created without one.
- Canada Post labels to other countries now need the recipient’s phone number.
- USPS international labels now need a customs form, which can be added to the label request in the `beforeFetchLabels` event.
- Sendle and UPS Freight now return an error saying they’re unavailable, as both have closed their APIs. Fastway rates return one too, as Fastway is now Aramex Australia, so use that provider instead.
- USPS and TNT Australia now use their test environments when Use Production API is off. **If you’ve entered production credentials with Use Production API off, turn it on when you update, or you’ll get test rates and labels.**
- UPS Require Signature and Include Insurance now take effect, so UPS rates include their charges for stores that turned them on.
- Canada Post rates now use your contract prices when a Contract ID is set, for either API. The Contract ID field now shows for the Rates Only API too. **If you use the Rates Only API, check the Contract ID field when you update, as a Contract ID saved before you switched APIs will now change your rates. Clear it to keep your commercial prices.**
- TNT Australia packages are now limited to 70kg for every destination, as TNT only quotes shipments within Australia.
- Provider connection errors are no longer shown with a `500` status code, as the provider never responded.

### Fixed
- Fixed Interparcel rates and tracking, and TNT Australia rates, always failing since the carriers moved their APIs.
- Fixed Australia Post, Bring and FedEx Freight labels always failing, and FedEx labels failing for shipments with more than one package.
- Fixed the Use Production API setting’s info showing “test” instead of explaining the setting.
- Fixed Bring’s Customer Number field being labelled Username.
- Fixed Royal Mail’s `acceptTerms` provider setting having no effect.
- Fixed provider responses that couldn’t be read being treated as returning no rates. They’re now reported as errors.
- Fixed Restrict Services matching different service codes that PHP treats as equal, such as `01` and `1`.

## 5.1.3 - 2026-12-09

### Added
- Added Royal Mail rates for the October 2026 price changes.
- Added Royal Mail Tracked 24 with Signature and Tracked 48 with Signature services.
- Added Royal Mail online rates for Parcelforce express10, expressAM, express24, express48, express48large, Global Priority Europe, Global Priority Rest of World, globalexpress and irelandexpress. irelandexpress is only offered from Northern Ireland postcodes.
- Added Royal Mail Post Office rates for Parcelforce Global Priority Europe and Global Priority Rest of World up to 10kg, and International Tracked Heavier rates for medium parcels up to 20kg.

### Changed
- Updated `verbb/shippy` to 1.3.0.
- Royal Mail International Tracked and International Tracked & Signed rates are now offered to every destination. Online International Tracked rates now include medium parcels up to 20kg, and International Tracked & Signed only covers letters and large letters, matching Royal Mail’s current services.
- Royal Mail no longer returns rates for services it stopped selling in April 2026, which are International Signed and the Post Office rates for Parcelforce express9, globalexpress, irelandexpress, globaleconomy and globalvalue.
- Royal Mail Parcelforce UK express rates now add extra cover for packages worth more than the included £150, using the April 2026 bands, and aren’t offered for packages worth more than £2,500.
- With Check Compensation on, Royal Mail International Tracked rates now add £3.10 for cover up to £250 on packages worth more than the included £50, and International Tracked and International Tracked & Signed rates aren’t offered for packages worth more than their maximum cover.
- New Royal Mail providers list the Parcelforce Worldwide Euro Priority and Global Priority services as Global Priority Europe and Global Priority Rest of World, matching Parcelforce’s names. Existing providers keep their saved shipping method names, and service handles are unchanged.

### Fixed
- Fixed Royal Mail Signed For rates adding the Signed For fee twice since the October 2025 rates.
- Fixed incorrect April 2026 Royal Mail Post Office rates for 2nd Class, 2nd Class Signed For, Special Delivery, International Standard, International Economy and International Tracked & Signed.
- Fixed Royal Mail online International Tracked and International Tracked & Signed rates using the wrong zone’s prices. They now use Royal Mail’s country-specific prices where they apply.
- Fixed Royal Mail using the newest rate table before its prices took effect.
- Fixed Royal Mail Tracked 24, Tracked 48 and Signed For rates being offered for packages worth more than their included compensation when Check Compensation is on.
- Fixed Royal Mail Special Delivery rates always using the price for £750 cover, and being offered for packages worth more than £2,500, when Check Compensation is on.
- Fixed Royal Mail Tracked 24 and Tracked 48 rates including VAT, and Parcelforce international rates having VAT removed from their zero-rated prices, when Include VAT is off.
- Fixed Royal Mail Parcelforce express10 and expressAM Post Office rates not being returned since the October 2025 prices.
- Fixed Royal Mail Parcelforce zones for the Philippines, Fiji and American Samoa.
- Fixed Royal Mail Parcelforce international rates for shipments with several packages charging each package for the weight and value of the whole shipment.
- Fixed Royal Mail, Colissimo and PostNL rates being returned for shipments with several packages when one of them doesn’t fit the service.
- Fixed rates not being returned for packages without a price.
- Fixed Royal Mail tracking sending the wrong API credential headers.
- Fixed Royal Mail Click & Drop labels not reporting orders or labels that Click & Drop couldn’t create, and failing when an order was created without a label.

## 5.1.2 - 2026-12-05

### Fixed
- Fixed saving a completed order loading every stored Postie rate into memory, which could exceed the PHP memory limit on stores with many orders and stop the order completing after payment. ([#176](https://github.com/verbb/postie/issues/176))
- Fixed shipment lookups loading every stored shipment into memory.

## 5.1.1 - 2026-11-30

### Changed
- Mark 5.0.24 as a critical release in the changelog.

## 5.1.0 - 2026-11-24

### Added
- Added a setup checklist to the Providers page on new installs, which walks through the store location, a provider and product dimensions, and gives way to the providers list once the first provider is added.

### Changed
- The Shipments tab now shows a neutral empty state on orders that didn’t use a Postie shipping method, in place of an error.
- Store Setup’s Store Location link now opens the current store’s settings.

### Fixed
- Fixed Store Setup saying no products need updating on a store with no products.

## 5.0.30 - 2026-11-01

### Fixed
- Fixed domestic orders being treated as international, which applied international package weight limits for Australia Post, New Zealand Post, Sendle, TNT Australia and USPS.
- Fixed provider test rates ignoring unsaved provider settings from the edit form.

## 5.0.29 - 2026-10-22

### Changed
- Updated the frontend build toolchain to Vite 8.3.4.

## 5.0.28 - 2026-10-17

### Fixed
- Fixed missing event and plugin references in the legacy UPS provider.

## 5.0.27 - 2026-10-07

### Changed
- Require Verbb Base 3.0.20 or later so shared control-panel layouts use the current asset bundle namespace. ([verbb-base#3](https://github.com/verbb/verbb-base/issues/3))

## 5.0.26 - 2026-10-05

### Fixed
- Fixed a high-severity uncontrolled resource consumption vulnerability.
- Fixed a low-severity incomplete cleanup vulnerability.

## 5.0.25 - 2026-10-02

### Changed
- Updated the required version of `verbb/base` to 3.0.19.

### Fixed
- Fixed a medium-severity information disclosure vulnerability.
- Fixed a low-severity authorization vulnerability.

## 5.0.24 - 2026-09-30 [CRITICAL]

### Changed
- Route plugin settings through the plugin’s authorized settings controller.

### Fixed
- Fixed a conditional control-panel XSS vulnerability.
- Fixed a high-severity authorization vulnerability. ([GHSA-hh6p-vr52-93wx](https://github.com/verbb/postie/security/advisories/GHSA-hh6p-vr52-93wx))
- Fixed a critical-severity information disclosure vulnerability. ([GHSA-g4cw-ppx4-m9f6](https://github.com/verbb/postie/security/advisories/GHSA-g4cw-ppx4-m9f6))
- Fixed a high-severity shipment authorization vulnerability. ([GHSA-hh6p-vr52-93wx](https://github.com/verbb/postie/security/advisories/GHSA-hh6p-vr52-93wx))
- Fixed live carrier quotes being reused after inputs that affect the rate had changed.

## 5.0.23 - 2026-09-14

### Changed
- Updated documentation for clearer, more consistent guidance.

## 5.0.22 - 2026-09-13

### Changed
- Normalize plugin settings.

## 5.0.21 - 2026-08-20

### Changed
- Bump `verbb/shippy`.
- Add Royal Mail Click & Drop settings for generating shipping labels.
- Clarify Royal Mail Check Compensation setting instructions.

### Fixed
- Fix Royal Mail Client ID / Client Secret and Click & Drop options not being passed through to Shippy.
- Fix Royal Mail rates often returning empty when Check Compensation was enabled (fixed in Shippy).

## 5.0.20 - 2026-08-10

### Fixed
- Fix completed orders losing their shipping adjustment (and appearing overpaid) when Commerce recalculates.

## 5.0.19 - 2026-06-20

### Changed
- Bump `verbb/shippy`.

## 5.0.18 - 2026-05-10

### Changed
- Call parent beforeFetchRates method in UPS provider.

## 5.0.17 - 2026-04-29

### Added
- Add support for USPS setting a `priceType` to control Contract/Commercial/Retail rates.

### Changed
- Bump `verbb/shippy`.

## 5.0.16 - 2026-02-07

### Changed
- Bump `verbb/shippy`.

## 5.0.15 - 2025-11-29

### Changed
- Bump `verbb/shippy`.

## 5.0.14 - 2025-11-06

### Changed
- Bump `verbb/shippy`.

### Fixed
- Fix an error when updating orders via the CLI.

### Removed
- Removed variant count from `getCpNavItems()`.

## 5.0.13 - 2025-09-02

### Changed
- Bump `verbb/shippy`.

### Fixed
- Fix an error when updating orders via the CLI.

## 5.0.12 - 2025-08-13

### Changed
- Bump `verbb/shippy`.
- Update base class for Commerce `ShippingMethod`.

## 5.0.11 - 2025-07-18

### Added
- Add currency support for rates testing.

### Changed
- Update English translations.
- Bump `verbb/shippy`.

### Fixed
- Fix UPS and USPS available services for international and domestic.

## 5.0.10 - 2025-05-01

### Added
- Add the current order to carrier data.
- Add `carrier` to Label and Rates fetching events for the respective Shippy carrier.
- Add support for custom line items when defining dimensions and weight in line item options.

### Changed
- Update `Provider::beforeFetchRates` and `Provider::afterFetchRates` method signature to include an `Order` argument.

### Fixed
- Fix migration for shipments running when already applied.
- Fix an error when serializing order data to cache.
- Fix `commerce/orders/refresh` route check for control panel orders.

## 5.0.9 - 2025-03-04

### Added
- Add support for `enableRouteCheck` and `enableCaching` to use .env variables.
- Add support for `markUpRate`, `markUpBase`, `restrictServices`, and `packingMethod` provide settings to be .env variables.
- Add support for legacy USPS API.
- Add support for `{actionTrigger}/commerce/orders/refresh` route check.

### Changed
- DHL Express Account Number is now required for rates and shipments.

### Fixed
- Fix an error for DHL Express with Ship Time.
- Fix “Markup Base” setting not saving correctly.

## 5.0.8 - 2025-02-02

### Added
- Add the ability to set rates type for Royal Mail to Online or Post Office.
- Add support for estimated shipping address for Commerce.
- Add Online and Post Office rates for Royal Mail.
- Add missing FedEx service codes.
- Add support for estimated shipping address for Commerce.

### Changed
- Royal Mail rates now use Online pricing by default.
- Update Royal Mail International tracked options for some countries.
- Update `symfony/event-dispatcher` and `symfony/serializer` packages to support `^5.0`.

### Fixed
- Fix an error where providers “API Type” wasn’t being persisted.
- Fix disabled state on providers index.

## 5.0.7 - 2024-10-20

### Fixed
- Fix an error with DHL Express and Ship Time in some locales.
- Fix an error when creating custom line items.

## 5.0.6 - 2024-10-09

### Added
- Add preset boxes for USPS.

### Changed
- Change USPS behaviour to now only return the cheapest rate for the same service code to prevent unnecessary duplicate rates.

### Fixed
- Fix an error for single-page checkouts when an email isn’t set on the cart yet.
- Ensure packed boxes pass on reference value.
- Fix logic for determining custom boxes.
- Fix UPS Phone Number mapping not casting values as strings.
- Fix UPS Phone Number mapping, not being able to select “no field”.
- Fix USPS rates not using a minimum dimension/weight value for packages.

## 5.0.5 - 2024-09-07

### Added
- Add support for tax-inclusive rates for UPS, where applicable.

### Changed
- Update USPS service codes for new API.
- Improve USPS rates by not returning duplicate services (that have the same price, just different description).

### Fixed
- Fix an error when fetching rates while restricting services, but no services are enabled.
- Fix docs link for providers.
- Fix USPS API type not being visible.
- Fix multi-provider package duplication.
- Fix an error that could occur when enumerating invalid variants for Postie to report on.

## 5.0.4 - 2024-08-03

### Fixed
- Fix breadcrumbs when editing a shipping method.
- Fix an error with checking for free shipping on a line item that no longer has a purchasable.
- Fix rounding of parcel dimension and weights for Australia Post for more accurate rates,

## 5.0.3 - 2024-07-29

### Added
- Add `Add Declared Value` setting for UPS.

### Changed
- Update English translations.
- Testing rates now set a $15 price on packages for testing with providers.

### Fixed
- Fix rates testing not showing any feedback when no rates are returned.
- Fix FedEx Freight rates testing to reflect a valid package by default.
- Fix FedEx Freight not supply billing/shipping address info as configured.
- Fix `isProduction` for providers set via config file not updating the provider setting in the control panel.

## 5.0.2 - 2024-07-21

### Added
- Add Aramex, Aramex Australia and Aramex New Zealand providers.
- Add “Site Code” setting for New Zealand Post for creating labels.
- Add the ability to set a phone number field (from your order) for UPS International shipments, where this is required.

### Changed
- Change shipments and rates database table columns to `longText` to store large responses from providers.

### Fixed
- Fix rate testing requiring “State or Province”.
- Fix enable carrier production APIs. (thanks @johnnynotsolucky).
- Fix an error when getting carrier config.
- Fix an error when viewing shipments in the control panel.
- Fix an error when trying to edit shipping method services for some providers.
- Fix UPS migration from OAuth provider.
- Fix shipment and label lodgement not factoring in the chosen line items when fetching rates.
- Fix an error generating origin address for store, for some providers where name is required.
- Fix lack of error-handling when creating shipments.
- Fix missing before/after label creation events.
- Improve error feedback when testing rates from the control panel.
- Fix deprecation warning when testing rates from the control panel.
- Fix an error when viewing orders in the control panel.

## 5.0.1 - 2024-06-08

### Fixed
- Fix an error when testing rates.
- Fix case-insensitivity for provider templates.

## 5.0.0 - 2024-05-26

### Changed
- Now requires PHP `8.2.0+`.
- Now requires Craft `5.0.0+`.
- Now requires Craft Commerce `5.0.0+`.

## 4.0.20 - 2026-05-11

### Changed
- Call parent beforeFetchRates method in UPS provider.

## 4.0.19 - 2026-04-29

### Added
- Add support for USPS setting a `priceType` to control Contract/Commercial/Retail rates.

### Changed
- Bump `verbb/shippy`.

## 4.0.18 - 2026-02-07

### Changed
- Bump `verbb/shippy`.

## 4.0.17 - 2025-11-29

### Changed
- Bump `verbb/shippy`.

## 4.0.16 - 2025-11-06

### Changed
- Bump `verbb/shippy`.

### Fixed
- Fix an error when updating orders via the CLI.

## 4.0.15 - 2025-09-02

### Changed
- Bump `verbb/shippy`.

## 4.0.14 - 2025-08-12

### Changed
- Bump `verbb/shippy`.

## 4.0.13 - 2025-07-18

### Added
- Add currency support for rates testing.

### Changed
- Update English translations.
- Bump `verbb/shippy`.
- Allow `beforePackOrder` to override the order in packOrder method.

### Fixed
- Fix UPS and USPS available services for international and domestic.

## 4.0.12 - 2025-05-01

### Added
- Add the current order to carrier data.
- Add `carrier` to Label and Rates fetching events for the respective Shippy carrier.

### Changed
- Update `Provider::beforeFetchRates` and `Provider::afterFetchRates` method signature to include an `Order` argument.

### Fixed
- Fix migration for shipments running when already applied.
- Fix an error when serializing order data to cache.

## 4.0.11 - 2025-03-04

### Added
- Add support for `enableRouteCheck` and `enableCaching` to use .env variables.
- Add support for `markUpRate`, `markUpBase`, `restrictServices`, and `packingMethod` provide settings to be .env variables.
- Add support for legacy USPS API.

### Changed
- DHL Express Account Number is now required for rates and shipments.

### Fixed
- Fix an error for DHL Express with Ship Time.
- Fix “Markup Base” setting not saving correctly.

## 4.0.10 - 2025-02-02

### Added
- Add the ability to set rates type for Royal Mail to Online or Post Office.
- Add support for estimated shipping address for Commerce.
- Add Online and Post Office rates for Royal Mail.
- Add missing FedEx service codes.

### Changed
- Royal Mail rates now use Online pricing by default.
- Update Royal Mail International tracked options for some countries.
- Update `symfony/event-dispatcher` and `symfony/serializer` packages to support `^5.0`.

## 4.0.9 - 2024-10-20

### Fixed
- Fix an error with DHL Express and Ship Time in some locales.

## 4.0.8 - 2024-10-09

### Added
- Add preset boxes for USPS.

### Changed
- Change USPS behaviour to now only return the cheapest rate for the same service code to prevent unnecessary duplicate rates.

### Fixed
- Fix an error for single-page checkouts when an email isn’t set on the cart yet.
- Ensure packed boxes pass on reference value.
- Fix logic for determining custom boxes.
- Fix UPS Phone Number mapping not casting values as strings.
- Fix UPS Phone Number mapping, not being able to select “no field”.
- Fix USPS rates not using a minimum dimension/weight value for packages.

## 4.0.7 - 2024-09-07

### Added
- Add support for tax-inclusive rates for UPS, where applicable.

### Changed
- Update USPS service codes for new API.
- Improve USPS rates by not returning duplicate services (that have the same price, just different description).

### Fixed
- Fix an error when fetching rates while restricting services, but no services are enabled.
- Fix docs link for providers.
- Fix USPS API type not being visible.
- Fix multi-provider package duplication.

## 4.0.6 - 2024-08-03

### Fixed
- Fix breadcrumbs when editing a shipping method.
- Fix an error with checking for free shipping on a line item that no longer has a purchasable.
- Fix rounding of parcel dimension and weights for Australia Post for more accurate rates,

## 4.0.5 - 2024-07-29

### Added
- Add `Add Declared Value` setting for UPS.

### Changed
- Update English translations
- Testing rates now set a $15 price on packages for testing with providers.

### Fixed
- Fix rates testing not showing any feedback when no rates are returned.
- Fix FedEx Freight rates testing to reflect a valid package by default.
- Fix FedEx Freight not supply billing/shipping address info as configured.
- Fix `isProduction` for providers set via config file not updating the provider setting in the control panel.

## 4.0.4 - 2024-07-21

### Added
- Add Aramex, Aramex Australia and Aramex New Zealand providers.
- Add “Site Code” setting for New Zealand Post for creating labels.
- Add the ability to set a phone number field (from your order) for UPS International shipments, where this is required.

### Changed
- Change shipments and rates database table columns to `longText` to store large responses from providers.

### Fixed
- Fix rate testing requiring “State or Province”.
- Fix enable carrier production APIs. (thanks @johnnynotsolucky).
- Fix an error when getting carrier config.
- Fix an error when viewing shipments in the control panel.
- Fix an error when trying to edit shipping method services for some providers.
- Fix UPS migration from OAuth provider.

## 4.0.3 - 2024-06-26

### Fixed
- Fix shipment and label lodgement not factoring in the chosen line items when fetching rates.
- Fix an error generating origin address for store, for some providers where name is required.
- Fix lack of error-handling when creating shipments.
- Fix missing before/after label creation events.
- Improve error feedback when testing rates from the control panel.
- Fix deprecation warning when testing rates from the control panel.

## 4.0.2 - 2024-06-08

### Fixed
- Fix an error when testing rates.
- Fix case-insensitivity for provider templates.

## 4.0.1 - 2024-06-05

### Fixed
- Fix `restrictServices` migration error from Postie 3.
- Fix New Zealand Post migration error from Postie 3.
- Fix UPS migration error from Postie 3.
- Fix USPS migration error from Postie 3.

## 4.0.0 - 2024-05-26

> {note} This is a major update with some breaking changes. Review [what's changed](https://verbb.io/craft-plugins/postie/docs/get-started/upgrading-from-v3).

### Added
- Add shipments and labels functionality.
- Add support for multiple providers for a carrier.
- Add debug pane to the Yii debug toolbar for better debugging.
- Add rate test functionality to providers from the control panel.
- Add compulsory route checks for fetching rates.
- Add plugin settings for the `shipped` and `partiallyShipped` order statuses.

### Changed
- Refactor to use `verbb/shippy` for providers rates.

### Fixed
- Fix lack of boxSize validation.

### Removed
- Removed Plugin Name setting (no longer used).
- Removed Enabled CP Section setting (no longer used).
- Removed Apply Free Shipping setting (no longer used).
- Removed deprecated shipping provider libraries.

## 3.1.7 - 2024-04-10

### Added
- Add dimensions to packages for Bring.

### Changed
- Update Bring services to latest available (2023+).
- Change minimum packed box weight to 1 gram (converted to the providers weight unit).

### Fixed
- Fix an error with USPS international shipments.

## 3.1.6 - 2024-03-18

### Changed
- Update Bring API compatibility.
- Allow `Provider::EVENT_BEFORE_PACK_ORDER` to override the box packing provider.

### Fixed
- Fix an error with New Zealand post settings.

## 3.1.5 - 2024-03-04

### Changed
- The variants-shippable check now only queries 100 variants by default.

## 3.1.4 - 2023-10-25

### Changed
- Updated Royal Mail rates.

## 3.1.3 - 2023-09-25

### Added
- Add Declared Value Option to UPS. (thanks @bryanredeagle).
- Add support for packed boxes to have their price correctly depending on their packed items.

### Changed
- Updated Royal Mail rates.

### Fixed
- Fix an error when migrating from Craft 3.

## 3.1.2 - 2023-08-31

### Fixed
- Fix UPS and negotiated rates throwing an error.
- Fix an error for some providers and `boxSizes`.

## 3.1.1 - 2023-08-17

### Added
- Added “Pickup Type” for UPS, which was previously removed.

### Fixed
- Fix an error when migrating UPS to new provider.

### Removed
- Removed “Use Negotiated Rates” for UPS (applied by default).

## 3.1.0 - 2023-08-16

### Added
- Add support for new UPS API.
- Add support for products marked with “Free Shipping” to be excluded from rates calls.

### Changed
- Check discounts and free shipping when getting line items used in fetching rates. (thanks @zollf).

### Deprecated
- Deprecated existing UPS providers to UPS (Legacy).

## 3.0.3 - 2023-05-27

### Added
- Add support for UPS negotiated freight rates.
- Add “Use Test Endpoint” setting for UPS.

### Changed
- Only admins are now allowed to access plugin settings

### Fixed
- Fix type check for PHP 7.x.
- Fix a memory issue with UPS Freight services.
- Fix FedEx freight not correctly setting 150lb minimum weight.
- Fix an error with Royal Mail rates. (thanks @MadMikeyB).
- Fix an issue for FedEx freight rates in some cases.
- Fix an issue where shipping rates weren’t always available in checkout.
- Fix an error when fetching UPS Freight rates.

## 3.0.2 - 2022-12-15

### Changed
- Update TNT package dimensions to use `ceil()`.

### Fixed
- Fix `manualFetchRates` not working correctly for multiple providers.
- Fix TNT Australia rates not working correctly.
- Fix an error with USPS.
- Fix “Box Sizes” setting for providers not working correctly.
- Fix `ModifyRatesEvent` response typing.
- Fix an error with Fastway and FedEx with country code.
- Fix an error where some providers weren’t having their config values overridden via config files.

## 3.0.1 - 2022-10-24

### Added
- Add more USPS rates and fix First-Class rates.

### Changed
- Revamp USPS services to better match their codes and available services.
- Update some Royal Mail international rates.

### Fixed
- Fix `ModifyPayloadEvent` typing
- Fix an error when saving some providers and their `boxSizes` setting

## 3.0.0 - 2022-08-19

### Changed
- Now requires PHP `8.0.2+`.
- Now requires Craft `4.0.0+`.
- Now requires Craft Commerce `4.0.0+`.
- Now requires Postie `2.2.7` in order to update from Craft 3.
- `Provider::supportsDynamicServices()` is now a static function.
- `Provider::getServiceList()` is now a static function.

### Fixed
- Fix Commerce/Craft deprecations.
- More Commerce `^4.0.0` compatibility fixes.

## 2.4.22 - 2023-05-27

### Added
- Add support for UPS negotiated freight rates.
- Add “Use Test Endpoint” setting for UPS.

### Fixed
- Fix type check for PHP 7.x.
- Fix a memory issue with UPS Freight services.
- Fix FedEx freight not correctly setting 150lb minimum weight.
- Fix an issue for FedEx freight rates in some cases.
- Fix an issue where shipping rates weren’t always available in checkout.
- Fix an error when fetching UPS Freight rates.

## 2.4.21 - 2022-12-15

### Changed
- Update TNT package dimensions to use `ceil()`.

### Fixed
- Fix `manualFetchRates` not working correctly for multiple providers.
- Fix TNT Australia rates not working correctly.

## 2.4.20 - 2022-10-24

### Added
- Add more USPS rates and fix First-Class rates.

### Changed
- Revamp USPS services to better match their codes and available services.
- Update some Royal Mail international rates.

## 2.4.19 - 2022-05-24

### Fixed
- Fix an error when trying to determine cached shipping rates.

## 2.4.18 - 2022-04-09

### Fixed
- Fix an error with `SinglePackageProvider` and `EVENT_BEFORE_FETCH_RATES` incorrectly serializing packed boxes.

## 2.4.17 - 2022-04-07

### Fixed
- Remove deprecated `dimensions` in `FetchRatesEvent`.

## 2.4.16 - 2022-04-01

### Changed
- Update Royal Mail pricing to April 2022.
- Improve memoization implementation for rate-fetching, when `enableCaching` is disabled.
- Update `EVENT_BEFORE_FETCH_RATES` to use `packedBoxes` instead of `dimensions`. Refer to updated docs.

### Fixed
- Fix box-packing line items that have no dimensions or weight.
- Fix order totals used for insurance for multiple providers. Now only uses packed items for the insured total rather than the entire order total.
- Fix lack of international shipping handling for Canada Post.
- Fix an error for some providers when a country hasn't been set on the cart.

## 2.4.15 - 2021-12-31

### Added
- Add shipper address to UPS provider for negotiated rates.

### Changed
- Use query batching for product helper.
- Ensure products helper only shows variants with dimensions enabled for their product type.

### Fixed
- Fix UPS throwing an error in some cases due to lack of rounding for dimensions and weight.

## 2.4.14 - 2021-12-11

### Added
- Add UPS Freight support.

### Fixed
- Fix Australia Post international rates (from 2.4.13).

## 2.4.13 - 2021-12-08

### Added
- Add "Apply Free Shipping" plugin setting to apply free shipping on returned rates, if all items have free shipping set.
- Add "Include VAT" setting for Royal Mail.
- Add `itemValue` to boxes for packing constraints.

### Changed
- Update Royal Mail pricing for 2021.

### Fixed
- Fix Australia Post not returning international rates.
- Ensure markup rates are only applied if the shipping rate is greater than zero.
- Fix static providers not always returning the cheapest box available when box-packing.
- Fix Bring provider link.

## 2.4.12 - 2021-11-21

### Fixed
- Remove testing shipping rates from RoyalMail.

## 2.4.11 - 2021-10-28

### Changed
- Update handling of completed orders to return the correct rate at time of completion. This fixes incorrect costs when recalculating an order total.

### Fixed
- All available shipping rates are now returned when "Recalculate order" is clicked, when editing an order in the control panel.

## 2.4.10 - 2021-09-22

### Fixed
- Ensure packed boxes have a minimum weight, as 0 weighted boxes are issues for most providers.

## 2.4.9 - 2021-08-22

### Added
- Add support for estimated shipping addresses for guests.

### Changed
- Update `gabrielbull/ups-api` dependancy to `^1.0.0` for Guzzle 7 support.

### Fixed
- Fix Australia Post when testing connection using non kg/cm units.

## 2.4.8 - 2021-06-29

### Added
- Add `Service::EVENT_BEFORE_REGISTER_SHIPPING_METHODS` for modifying the master list of shipping methods before they get handed off to Commerce. (thanks @michaelrog).
- Add `Provider::EVENT_MODIFY_SHIPPING_METHODS`.

### Changed
- Change product summary to limit to 20 variants for performance.

### Fixed
- Fix `Provider::EVENT_MODIFY_PAYLOAD` not allowing `payload` to be overridden. (thanks @richrawlings).
- Fix removing box sizes for disabled providers when saving.
- Fix providers triggering validation when disabled.

## 2.4.7 - 2021-02-20

### Fixed
- Fix USPS rates not factoring in correct pricing for multiple boxes.
- Fix when updating services, shipping category conditions would be lost.

## 2.4.6 - 2021-01-28

### Changed
- All providers now round box dimensions and weights to 2 decimal places.
- Improve project config storage for settings. Postie will now no longer save (some) settings for disabled providers.

### Fixed
- Fix DHL Express throwing errors due to invalid weight/dimensions.
- Fix in-memory caching not working correctly for providers. This meant potentially multiple requests for a single page request were being performed.

## 2.4.5 - 2021-01-16

### Added
- Add support for FedEx Freight.
- Allow providers connection check to be run from cron, or similar means.

### Fixed
- Fix potential error with AusPost International.
- Fix USPS not logging error messages correctly for domestic shipments.
- Fix USPS rates not reporting back correctly when using potentially invalid postcodes.
- Fix testing connection only using saved values, not values as you change them.
- Fix UPS connection testing for some non-US based accounts.
- Ensure Postie isn’t shown in the CP sidebar menu when `allowAdminChanges = false`.

## 2.4.4 - 2021-01-05

### Fixed
- Fix error when calculating rates for Australia Post, New Zealand Post and Sendle.

## 2.4.3 - 2020-12-22

### Added
- Add weight and dimension unit settings for each provider. Some providers (UPS) rely on units being set for the appropriate account's region.

### Fixed
- Fix potential error with Australia Post.
- Fix an error with UPS when using negotiated rates.
- Ensure FedEx formats dimension and weight units correctly.

## 2.4.2 - 2020-12-04

### Fixed
- Fix error introduced in 2.4.1 when saving settings form the control panel.

## 2.4.1 - 2020-12-04

### Fixed
- Fix potential migration issue if no providers were configured.

## 2.4.0 - 2020-12-03

### Added
- Add Sendle shipping provider.
- Add Interparcel shipping provider.
- Add New Zealand Post shipping provider.
- Add Bring shipping provider.
- Add Royal Mail shipping provider.
- Add PostNL shipping provider.
- Add Colissimo shipping provider.
- Add new 4D bin-packing algorithm to more accurately pack your boxes.
- Add ability to define box dimensions and weights for each provider, so you can better split order items into boxes.
- Add "Packing Method" setting for all providers.
- Add "Pack items individually" packing method, allowing all line items and quantities to be boxes individually.
- Add "Pack items into boxes" packing method, allowing provider-supplied boxes, or user-created ones.
- Add "Pack items into a single box" packing method - a slightly improved version of the box-packing algorithm in pre 2.4.0. This ensures a non-breaking change to box-packing behaviour to date.
- Add `EVENT_BEFORE_PACK_ORDER` and `EVENT_AFTER_PACK_ORDER` events to all providers, allowing modification of the box-packing logic.
- Add "Restrict Shipping Methods" setting for all providers. This allows opt-out of restricting to certain shipping services, and always use whatever is returned by the provider. This is particularly beneficial for some providers where services can't always be determined.
- Add `weightUnit` and `dimensionUnit` to each provider for consistent use with boxes. These should always be provided in grams.
- Add `supportsDynamicServices()` to providers whose list of services isn’t statically defined.
- Add `getMaxPackageWeight()` to providers, to define what their maximum package weight is.
- Add `getIsInternational()` to providers, to return whether an order is considered domestic or international.
- Add provider setup instructions on connecting to the respective APIs.
- Add ability for providers to define their own default boxes of dimensions and types that cannot be deleted, but still toggled enabled/disabled.
- Add letter rates to Australia Post (domestic and international). Now fetches rates for letters, for applicable products, and as defined in the new box definitions.
- Add some additional missing satchel rates for Australia Post.
- Add “Residential Address” setting for UPS.
- Add “Include Insurance” setting for UPS.
- Add “Residential Address” setting for Fedex.
- Add “Include Insurance” setting for Fedex.
- Add “Fedex One Rate” setting for Fedex.
- Add “Additional Options” to Canada Post.
- Add `SinglePackageProvider` class for providers to extend from, if the API doesn't support sending multiple packages in one request. This class will fetch the first box, and add each subsequent (cached) response for all other boxes that are identical.
- Add support for all providers to use env variables in their settings.
- Add API connection testing for all providers, allowing you to troubleshoot API credentials before getting to shipping.
- Add `supportsConnection()`, `checkConnection()` and `getIsConnected()` methods to providers.
- Add testing classes for addresses and packages. Can be freely used to fetch a range of different values for testing responses.

### Changed
- Postie now requires PHP 7.1+.
- Multiple packages are now possible for Australia Post, DHL Express and TNT Australia. This not only improves a "too large to ship" response, but should provide more accurate pricing overall. Previously, Postie bundled all items in a single package, which would often go over maximum dimensions/weights.
- Existing providers now use the "Pack items into a single box" box packing algorithm. This is essentially the same as previous versions to prevent a breaking change.
- Tidied up the shipping methods table for providers.
- Some internal cleanup with providers (may affect custom providers). Refer to the [updated docs](https://verbb.io/craft-plugins/postie/docs/developers/provider).
- Provide field instructions for a number of provider settings.
- Visually highlight provider API instructions.

### Fixed
- Fix settings sidebar overflow in some cases.

### Removed
- Removed `Provider::getPackageDimensions()`.
- Removed `Provider::getDimensions()`.
- Removed `Provider::getSplitBoxWeights()`.

## 2.3.6 - 2020-12-02

### Added
- Add some additional Fedex rates for international distribution.

### Changed
- Update `jeremy-dunn/php-fedex-api-wrapper` to 4.0.

### Fixed
- Fix UPS using Canadian origin address not working correctly.
- Fix package dimensions not calculating correctly in some instances.

## 2.3.5 - 2020-10-30

### Added
- Add `shipDate` and `shipTime` for DHL Express.
- Add `modifyPayload` event to allow modifying the payload before it’s sent to providers to fetch rates.

## 2.3.4 - 2020-10-24

### Added
- Add missing Fedex UK Domestic services.
- Add Pickup Type option for UPS. You may want to change this to “Customer Counter” for more accurate UPS results, but do test this for your own needs. The default is left as-is (“Daily Pickup”) so as not to be a breaking change.

## 2.3.3 - 2020-10-16

### Added
- Add option to UPS to configure whether signatures are required.

### Fixed
- Fix defining provider settings in both the control panel and config files.

## 2.3.2 - 2020-10-02

### Changed
- Change Fedex package units to imperial (lb/in) to ensure proper rates are fetched.

### Fixed
- Fix Fedex/UPS/USPS maximum package weights calculating incorrectly.

## 2.3.1 - 2020-09-24

### Added
- Add DHL Express.
- Add handling for Fedex/UPS/USPS for maximum package weights, splitting into multiple packages.
- Add `displayFlashErrors` config setting. Allows errors from the provider APIs to be shown in checkout templates.
- Allow orders created in the control panel to bypass the `manualFetchRates` config setting, so they can pick a shipping method.
- Add `EVENT_MODIFY_VARIANT_QUERY` to modify the variants used to check weight and dimensions for in Postie's settings.

### Fixed
- Fixed an error when viewing an order in the control panel, that used Postie-provided shipping method. (thanks @keyurshah).

## 2.3.0 - 2020-08-09

### Changed
- Now requires Commerce 3.2+ and Craft 3.5+.

### Fixed
- Fixed error with Commerce 3.2.

## 2.2.9 - 2020-08-04

### Changed
- Ensure the lowest amount is always used for Fedex amounts.

## 2.2.8 - 2020-07-26

### Fixed
- Fix USPS error when a postcode isn’t set on the shipping address.

## 2.2.7 - 2020-07-14

### Fixed
- Fix UPS error for carts that have no shipping country selected.

## 2.2.6 - 2020-07-10

### Fixed
- Fix UPS throwing an error when the recipient address is from non-US countries.

## 2.2.5 - 2020-06-17

#### Fixed
- Fix error in UPS provider related to SurePost.

## 2.2.4 - 2020-06-16

#### Fixed
- Fix UPS SurePost exception preventing additional rates from being fetched. (thanks @Mosnar).

## 2.2.3 - 2020-05-26

### Fixed
- Add special-case for completed orders, and fetching non-live-rate shipping methods. This allows the correct use of `order.shippingMethod.name`. Please note that calling this for completed orders will report all Postie-provided shipping method costs as 0. As such, use the shipping costs recorded on the order (`order.totalShippingCost()`).
- Fix errors for console or queue requests.

## 2.2.2 - 2020-05-15

### Added
- Provide local cache for Australia Post countries API call (when the resource is offline).

## 2.2.1 - 2020-05-10

### Fixed
- Ensure we check for cached rates when manualFetchRates is turned on. Otherwise, the shipping method won't save on cart, or persist on page load.
- Remove duplicate cakephp/utility composer package. (thanks @codebycliff).
- Fix saving shipping method settings not working.

## 2.2.0 - 2020-05-03

### Added
- Added `manualFetchRates` config option, to allow you to manage manually fetching rates on-demand.

### Changed
- Greatly improve caching mechanism for initial requests to providers. This should result in faster rates-fetching.
- Provider function `getSignature` is now public.

## 2.1.4 - 2020-04-16

### Fixed
- Fix logging error `Call to undefined method setFileLogging()`.

## 2.1.3 - 2020-04-15

### Added
- Add support for UPS “Sure Post”.

### Changed
- File logging now checks if the overall Craft app uses file logging.
- Log files now only include `GET` and `POST` additional variables.

## 2.1.2 - 2020-03-17

### Fixed
- Canada Post - Fix incorrect URL for live requests.
- Fix styling issues for provider markup settings.

## 2.1.1 - 2020-01-18

### Added
- Add `ShippingMethod::EVENT_MODIFY_SHIPPING_RULE`. See [docs](https://verbb.io/craft-plugins/postie/docs/developers/events).

## 2.1.0 - 2020-01-09

### Added
- Add TNT Australia provider.
- Add 2- and 3-day Priority options to USPS. (thanks @AugustMiller).
- Add `Order` object to `ModifyRatesEvent`. (thanks @AugustMiller).
- Add `beforeFetchRates` event.

### Changed
- Update FedEx for Ground Transit Time. FedEx handles the delivery date for Ground different than Express. For Ground, they use `TransitTime`. (thanks @keyurshah).

### Fixed
- Fix provider icon error for custom provider.
- Fix USPS/UPS handles, incorrectly being set as `uSPS` and `uPS`.
- Fix incorrect caching of rates for multiple providers.
- Fix zero-based rates not being shown to pick during checkout.
- Fix AusPost and Canada post error handling.

## 2.0.8 - 2019-08-17

### Fixed
- Remove provider settings from shipping method requests, particularly for XHR.
- Fix debug statements occurring for non-site requests.

## 2.0.7 - 2019-08-16

### Added
- Add support for Commerce 3.
- Add more UPS services, and change the way UPS services match.

## 2.0.6 - 2019-07-16

### Fixed
- Fix provider settings not being populated on shipping methods and rules. Meant markup rates weren't working correctly.

## 2.0.5 - 2019-07-13

### Added
- Add `modifyRates` providing access to the raw response from a provider and the extracted shipping rates. See [docs](https://verbb.io/craft-plugins/postie/docs/developers/events#the-modifyRates-event).
- All shipping rates now have additional options available on the shipping rule. See [docs](docs/feature-tour/displaying-rates).
- Add negotiated rate support for UPS.

### Fixed
- Fix error with store location state for UPS.

## 2.0.4 - 2019-06-01

### Added
- Add `delayFetchRates`, `manualFetchRates` and `fetchRatesPostValue`.

### Changed
- Improve in-memory caching.

### Fixed
- Fix memory issues in certain cases when fetching rates.
- Tweak state handling for Fedex.

## 2.0.3.1 - 2019-04-10

### Fixed
- Remove leftover debugging.

## 2.0.3 - 2019-04-10

### Fixed
- Fix return type incompatibility causing errors.
- Fix dimensions API issue with Canada Post.
- Improve response error handling for Canada Post.
- Fix lack of formatting handling for Canada Post zip codes.

## 2.0.2 - 2019-04-07

### Fixed
- Swap XML parser for Canada Post.
- Fix missing shipping description.

## 2.0.1 - 2019-03-27

### Fixed
- Fix some error messages themselves throwing errors.

## 2.0.0 - 2019-03-26

### Added
- Craft 3/Commerce 2 support.
- Add Canada Post provider.
- Add Fastway provider.
- Add initial TNT provider. Please contact us with API account details to finalise!
- Add `displayDebug` config setting.
- Add `displayErrors` config setting.
- Add `enableCaching` config setting.
- Add `enabled` config setting for each provider.
- Add provider icons, and CP UI improvements.

### Changed
- Updated provider functions for easier/clearer extendability. See docs.
- Updated cache mechanism for better performance.
- Australia Post now fetches shipping rates in a single API call. 
- Removed `originAddress` config setting in favour of Commerce's `Store Location`.
- Provider handles in config file are now required to be provided in camel case.

## 1.0.2 - 2018-08-01

### Added
- Add config setting to disable cache.
- Add UPS Provider.

### Fixed
- Fedex - Add config setting `disableCache` for test endpoint (not default when using DevMode).
- Fedex - fix services from pre1.0.1 causing issues.

## 1.0.1 - 2018-01-22

### Added
- Add management of shipping category conditions for shipping methods.

## 1.0.0 - 2017-12-11

- Initial release.
