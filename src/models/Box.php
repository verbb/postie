<?php
namespace verbb\postie\models;

use craft\base\Model;

class Box extends Model implements \DVDoug\BoxPacker\Box
{
    // Properties
    // =========================================================================

    private ?string $reference = null;
    private ?int $outerWidth = null;
    private ?int $outerLength = null;
    private ?int $outerDepth = null;
    private ?int $emptyWeight = null;
    private ?int $innerWidth = null;
    private ?int $innerLength = null;
    private ?int $innerDepth = null;
    private ?int $maxWeight = null;
    private ?string $type = null;
    private ?float $price = null;
    private ?float $maxItemValue = null;


    // Public Methods
    // =========================================================================

    public function setDimensions($reference, $width, $length, $depth, $weight): void
    {
        $this->reference = $reference;
        $this->outerWidth = $width;
        $this->outerLength = $length;
        $this->outerDepth = $depth;
        $this->emptyWeight = 0;
        $this->innerWidth = $width;
        $this->innerLength = $length;
        $this->innerDepth = $depth;
        $this->maxWeight = $weight;
    }

    public function getReference(): string
    {
        return (string)$this->reference;
    }

    public function setReference($value): void
    {
        $this->reference = $value;
    }

    public function getOuterWidth(): int
    {
        return (int)$this->outerWidth;
    }

    public function setOuterWidth($value): void
    {
        $this->outerWidth = $this->_getWholeNumber($value);
    }

    public function getOuterLength(): int
    {
        return (int)$this->outerLength;
    }

    public function setOuterLength($value): void
    {
        $this->outerLength = $this->_getWholeNumber($value);
    }

    public function getOuterDepth(): int
    {
        return (int)$this->outerDepth;
    }

    public function setOuterDepth($value): void
    {
        $this->outerDepth = $this->_getWholeNumber($value);
    }

    public function getEmptyWeight(): int
    {
        return (int)$this->emptyWeight;
    }

    public function setEmptyWeight($value): void
    {
        $this->emptyWeight = $this->_getWholeNumber($value);
    }

    public function getInnerWidth(): int
    {
        return (int)$this->innerWidth;
    }

    public function setInnerWidth($value): void
    {
        $this->innerWidth = $this->_getWholeNumber($value);
    }

    public function getInnerLength(): int
    {
        return (int)$this->innerLength;
    }

    public function setInnerLength($value): void
    {
        $this->innerLength = $this->_getWholeNumber($value);
    }

    public function getInnerDepth(): int
    {
        return (int)$this->innerDepth;
    }

    public function setInnerDepth($value): void
    {
        $this->innerDepth = $this->_getWholeNumber($value);
    }

    public function getMaxWeight(): int
    {
        return (int)$this->maxWeight;
    }

    public function setMaxWeight($value): void
    {
        $this->maxWeight = $this->_getWholeNumber($value);
    }

    public function getType(): string
    {
        return (string)$this->type;
    }

    public function setType($value): void
    {
        $this->type = $value;
    }

    public function getPrice(): ?float
    {
        return $this->price;
    }

    public function setPrice($value): void
    {
        $this->price = $value;
    }

    public function getMaxItemValue(): ?float
    {
        return $this->maxItemValue;
    }

    public function setMaxItemValue($value): void
    {
        $this->maxItemValue = $value;
    }


    // Private Methods
    // =========================================================================

    private function _getWholeNumber($value): ?int
    {
        // Large whole numbers, such as `PHP_INT_MAX` for no weight limit, can't be rounded
        if ($value === null || is_int($value)) {
            return $value;
        }

        // Converting units can leave a value just under a whole number, such as 50.999999999999 for 5.1 cm in mm, which
        // would make the box 1 mm too small for its items
        return (int)floor(round((float)$value, 4));
    }
}
