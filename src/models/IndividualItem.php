<?php
namespace verbb\postie\models;

use DVDoug\BoxPacker\Box as PackerBox;
use DVDoug\BoxPacker\ConstrainedPlacementItem;
use DVDoug\BoxPacker\PackedItemList;

/**
 * An item that's always packed in a box of its own.
 */
class IndividualItem extends Item implements ConstrainedPlacementItem
{
    // Public Methods
    // =========================================================================

    public function canBePacked(PackerBox $box, PackedItemList $alreadyPackedItems, int $proposedX, int $proposedY, int $proposedZ, int $width, int $length, int $depth): bool
    {
        return $alreadyPackedItems->count() === 0;
    }
}
