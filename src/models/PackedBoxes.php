<?php
namespace verbb\postie\models;

use craft\base\Model;

use PhpUnitsOfMeasure\PhysicalQuantity\Length;
use PhpUnitsOfMeasure\PhysicalQuantity\Mass;

use DVDoug\BoxPacker\PackedBox;

class PackedBoxes extends Model
{
    // Properties
    // =========================================================================

    private mixed $packedBoxList = null;
    private ?string $weightUnit = null;
    private ?string $dimensionUnit = null;


    // Public Methods
    // =========================================================================

    public function __construct($packedBoxList, $weightUnit, $dimensionUnit)
    {
        parent::__construct();

        $this->packedBoxList = $packedBoxList;
        $this->weightUnit = $weightUnit;
        $this->dimensionUnit = $dimensionUnit;
    }

    public function getPackedBoxList()
    {
        return $this->packedBoxList;
    }

    public function getWeightUnit(): ?string
    {
        return $this->weightUnit;
    }

    public function getDimensionUnit(): ?string
    {
        return $this->dimensionUnit;
    }

    public function getSerializedPackedBoxList(): array
    {
        $list = [];

        foreach ($this->packedBoxList as $packedBox) {
            // Convert the box values stored in g/mm to what we need them as
            $weight = (new Mass($this->_getWeight($packedBox), 'g'))->toUnit($this->weightUnit);
            $width = (new Length($packedBox->getBox()->getOuterWidth(), 'mm'))->toUnit($this->dimensionUnit);
            $length = (new Length($packedBox->getBox()->getOuterLength(), 'mm'))->toUnit($this->dimensionUnit);
            $height = (new Length($packedBox->getBox()->getOuterDepth(), 'mm'))->toUnit($this->dimensionUnit);

            // Pretty much all providers have restrictions on large numbers, round to 2 decimals
            $weight = round($weight, 2);
            $height = round($height, 2);
            $width = round($width, 2);
            $length = round($length, 2);

            // Just in case there's a 0 weight item, we want to set a min weight. This can happen due to how the
            // box-packer only handles integers. https://github.com/dvdoug/BoxPacker/discussions/241
            if ($weight == 0) {
                // Set minimum weight to 1g, but convert that to the provider units.
                $weight = (new Mass(1, 'g'))->toUnit($this->weightUnit);
            }

            $list[] = [
                'name' => $packedBox->getBox()->getReference(),
                'weight' => $weight,
                'width' => $width,
                'length' => $length,
                'height' => $height,
                'type' => $packedBox->getBox()->getType() ?? '',
                // Several packed boxes can share the one box, so their value comes from the items packed in each, unless
                // one has been set on the box, such as by an `afterPackOrder` event handler.
                'price' => $packedBox->getBox()->getPrice() ?? $this->_getItemsValue($packedBox),
            ];
        }

        return $list;
    }

    public function getTotalWeight(): float
    {
        $totalBoxWeight = 0;

        foreach ($this->packedBoxList as $packedBox) {
            $totalBoxWeight += $this->_getWeight($packedBox);
        }

        // Box weights are always in grams
        $totalBoxWeight = (new Mass($totalBoxWeight, 'g'))->toUnit($this->weightUnit);

        return round($totalBoxWeight, 2);
    }

    public function getTotalLength(): float
    {
        $totalBoxLength = 0;

        foreach ($this->packedBoxList as $packedBox) {
            $totalBoxLength += $packedBox->getBox()->getOuterLength();
        }

        // Box lengths are always in mm
        $totalBoxLength = (new Length($totalBoxLength, 'mm'))->toUnit($this->dimensionUnit);

        return round($totalBoxLength, 2);
    }

    public function getTotalHeight(): float
    {
        $totalBoxHeight = 0;

        foreach ($this->packedBoxList as $packedBox) {
            $totalBoxHeight += $packedBox->getBox()->getOuterDepth();
        }

        // Box heights are always in mm
        $totalBoxHeight = (new Length($totalBoxHeight, 'mm'))->toUnit($this->dimensionUnit);

        return round($totalBoxHeight, 2);
    }

    public function getTotalWidth(): float
    {
        $totalBoxWidth = 0;

        foreach ($this->packedBoxList as $packedBox) {
            $totalBoxWidth += $packedBox->getBox()->getOuterWidth();
        }

        // Box widths are always in mm
        $totalBoxWidth = (new Length($totalBoxWidth, 'mm'))->toUnit($this->dimensionUnit);

        return round($totalBoxWidth, 2);
    }

    public function getTotalPrice(): float|int
    {
        $totalPrice = 0;

        foreach ($this->packedBoxList as $packedBox) {
            $totalPrice += $this->_getItemsValue($packedBox);
        }

        return $totalPrice;
    }


    // Private Methods
    // =========================================================================

    private function _getWeight(PackedBox $packedBox): float
    {
        $weight = $packedBox->getBox()->getEmptyWeight();

        foreach ($packedBox->getItems() as $packedItem) {
            $item = $packedItem->getItem();

            // The packer only takes whole grams, which adds up to a lot over many light items, so use their exact weights
            $weight += $item instanceof Item ? $item->getExactWeight() : $item->getWeight();
        }

        // The packer fills a box to its limit in whole grams, so don't let the parts of a gram take it over, as carriers
        // refuse packages over their limit
        $maxWeight = $packedBox->getBox()->getMaxWeight();

        return $packedBox->getWeight() <= $maxWeight ? min($weight, $maxWeight) : $weight;
    }

    private function _getItemsValue(PackedBox $packedBox): float
    {
        $value = 0;

        foreach ($packedBox->getItems() as $packedItem) {
            $item = $packedItem->getItem();

            // A custom packer can pack its own items, which don't have a value
            if ($item instanceof Item) {
                $value += (float)$item->getItemValue();
            }
        }

        return round($value, 2);
    }
}
