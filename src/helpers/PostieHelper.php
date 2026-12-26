<?php
namespace verbb\postie\helpers;

use Craft;
use craft\elements\Address;
use craft\helpers\ArrayHelper;

use craft\commerce\Plugin as Commerce;
use craft\commerce\elements\Order;
use craft\commerce\enums\LineItemType;
use craft\commerce\models\LineItem;

class PostieHelper
{
    // Static Methods
    // =========================================================================

    public static function getSignature(Order $order, string $prefix = ''): string
    {
        $totalLength = 0;
        $totalWidth = 0;
        $totalHeight = 0;

        foreach (self::getOrderLineItems($order) as $lineItem) {
            $totalLength += ($lineItem->qty * $lineItem->length);
            $totalWidth += ($lineItem->qty * $lineItem->width);
            $totalHeight += ($lineItem->qty * $lineItem->height);
        }

        $signature = implode('.', [
            $prefix,
            $order->getTotalQty(),
            $order->getTotalWeight(),
            $totalWidth,
            $totalHeight,
            $totalLength,
            implode('.', self::getAddressLines($order->shippingAddress)),
        ]);

        return md5($signature);
    }

    public static function getLineItemFingerprintData(LineItem $lineItem): array
    {
        // Don't include the line item total. It comes from adjustments, which change during a recalculation.
        return [
            'id' => $lineItem->id,
            'uid' => $lineItem->uid,
            'type' => $lineItem->type->value,
            'purchasableId' => $lineItem->purchasableId,
            'sku' => $lineItem->getSku(),
            'description' => $lineItem->getDescription(),
            'qty' => $lineItem->qty,
            'price' => $lineItem->getPrice(),
            'promotionalPrice' => $lineItem->getPromotionalPrice(),
            'salePrice' => $lineItem->getSalePrice(),
            'subtotal' => $lineItem->getSubtotal(),
            'weight' => $lineItem->weight,
            'length' => $lineItem->length,
            'width' => $lineItem->width,
            'height' => $lineItem->height,
            'shippingCategoryId' => $lineItem->shippingCategoryId,
            'hasFreeShipping' => $lineItem->getHasFreeShipping(),
            'options' => $lineItem->getOptions(),
        ];
    }

    public static function getAddressLines(Address $address = null): array
    {
        if (!$address) {
            return [];
        }

        $addressLines = [
            'countryCode' => $address->countryCode,
            'administrativeArea' => $address->administrativeArea,
            'locality' => $address->locality,
            'dependentLocality' => $address->dependentLocality,
            'postalCode' => $address->postalCode,
            'sortingCode' => $address->sortingCode,
            'addressLine1' => $address->addressLine1,
            'addressLine2' => $address->addressLine2,
            'addressLine3' => $address->addressLine3,
            'organization' => $address->organization,
            'organizationTaxId' => $address->organizationTaxId,
            'latitude' => $address->latitude,
            'longitude' => $address->longitude,
            'title' => $address->title,
            'fullName' => $address->fullName,
            'status' => $address->status,
        ];

        // Remove blank lines
        $addressLines = array_filter($addressLines);

        array_walk($addressLines, function(&$value) {
            $value = Craft::$app->getFormatter()->asText($value);
        });

        return $addressLines;
    }

    /**
     * Returns the weight or a dimension of a custom line item, from its options if it's there. Options are free text, so
     * anything that isn't a number counts as not given.
     */
    public static function getCustomItemValue(LineItem $item, string $property): float
    {
        $value = $item->getOptions()[$property] ?? $item->$property;

        return is_numeric($value) ? (float)$value : 0;
    }

    public static function getOrderLineItems(Order $order): array
    {
        $items = [];
        $discounts = Commerce::getInstance()->getDiscounts()->getAllActiveDiscounts($order);
        $hasLineItemLevelShippingRelatedDiscounts = (bool)ArrayHelper::firstWhere($discounts, 'hasFreeShippingForMatchingItems', true, false);

        foreach ($order->getLineItems() as $item) {
            $hasFreeShippingFromDiscount = false;

            if ($hasLineItemLevelShippingRelatedDiscounts) {
                foreach ($discounts as $discount) {
                    $matchedLineItem = Commerce::getInstance()->getDiscounts()->matchLineItem($item, $discount, true);

                    if ($discount->hasFreeShippingForMatchingItems && $matchedLineItem) {
                        $hasFreeShippingFromDiscount = true;

                        break;
                    }

                    if ($matchedLineItem && $discount->stopProcessing) {
                        break;
                    }
                }
            }

            // For custom line items, they must contain weight and dimension options
            if ($item->type === LineItemType::Custom) {
                foreach (['weight', 'length', 'height', 'width'] as $prop) {
                    $item->$prop = self::getCustomItemValue($item, $prop);
                }

                if ($item->weight && $item->length && $item->height && $item->width) {
                    $items[] = $item;
                }
            } else {
                if ($purchasable = $item->getPurchasable()) {
                    $freeShippingFlagOnProduct = $purchasable->hasFreeShipping();

                    // Commerce's own check, which gives the order to `purchasableShippable` event handlers
                    if (!$freeShippingFlagOnProduct && !$hasFreeShippingFromDiscount && $item->getIsShippable()) {
                        $items[] = $item;
                    }
                }
            }
        }

        return $items;
    }
}
