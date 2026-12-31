<?php
namespace verbb\postie\helpers;

use Craft;
use craft\elements\Address;
use craft\helpers\ArrayHelper;

use craft\commerce\Plugin as Commerce;
use craft\commerce\adjusters\Shipping;
use craft\commerce\elements\Order;
use craft\commerce\enums\LineItemType;
use craft\commerce\models\Discount;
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

    public static function getAddressLines(?Address $address = null): array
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
        $adjustmentsBeforeShipping = $hasLineItemLevelShippingRelatedDiscounts ? self::_getAdjustmentsBeforeShipping($order) : [];

        // Matching a discount to the whole order can be slow, so do it once and not again for every item. Only these
        // discounts can change which items ship free.
        if ($hasLineItemLevelShippingRelatedDiscounts) {
            $discounts = array_filter($discounts, fn($discount) => ($discount->hasFreeShippingForMatchingItems || $discount->stopProcessing) && self::_matchDiscount($order, $discount, $adjustmentsBeforeShipping));
        }

        foreach ($order->getLineItems() as $item) {
            $hasFreeShippingFromDiscount = false;

            if ($hasLineItemLevelShippingRelatedDiscounts) {
                foreach ($discounts as $discount) {
                    $matchedLineItem = self::_matchDiscount($order, $discount, $adjustmentsBeforeShipping, $item);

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

                $hasFreeShipping = $item->getHasFreeShipping() || $hasFreeShippingFromDiscount;

                if (!$hasFreeShipping && $item->weight && $item->length && $item->height && $item->width) {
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


    // Private Methods
    // =========================================================================

    /**
     * Returns the adjustments an order has when Commerce works out its shipping. That's none by default, as Commerce runs its
     * Shipping adjuster first, but sites can change the order.
     */
    private static function _getAdjustmentsBeforeShipping(Order $order): array
    {
        $types = [];

        foreach (Commerce::getInstance()->getOrderAdjustments()->getAdjusters() as $adjuster) {
            if (is_a($adjuster, Shipping::class, true)) {
                break;
            }

            $constant = (is_object($adjuster) ? $adjuster::class : $adjuster) . '::ADJUSTMENT_TYPE';

            if (defined($constant)) {
                $types[] = constant($constant);
            }
        }

        return array_filter($order->getAdjustments(), fn($adjustment) => in_array($adjustment->type, $types, true));
    }

    /**
     * Matches a discount against an order, or one of its line items, with only the given adjustments on the order. Otherwise, the shipping cost could
     * take the order over a discount's minimum total and change which items ship free.
     */
    private static function _matchDiscount(Order $order, Discount $discount, array $adjustments, ?LineItem $lineItem = null): bool
    {
        $orderAdjustments = $order->getAdjustments();

        try {
            $order->setAdjustments($adjustments);

            $discountsService = Commerce::getInstance()->getDiscounts();

            return $lineItem ? $discountsService->matchLineItem($lineItem, $discount) : $discountsService->matchOrder($order, $discount);
        } finally {
            $order->setAdjustments($orderAdjustments);
        }
    }
}
