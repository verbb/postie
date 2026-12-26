<?php
namespace verbb\postie\models;

use verbb\postie\base\Provider;
use verbb\postie\base\ProviderInterface;

use craft\commerce\models\ShippingRule as BaseShippingRule;

class ShippingRule extends BaseShippingRule
{
    // Properties
    // =========================================================================

    public ?ProviderInterface $provider = null;
    public mixed $shippingMethod = null;
    public array $options = [];


    // Public Methods
    // =========================================================================

    public function fields(): array
    {
        $fields = parent::fields();

        // Keep the runtime objects used for pricing out of public array and JSON representations.
        unset($fields['provider'], $fields['shippingMethod']);

        $fields['providerHandle'] = fn() => $this->provider?->handle;
        $fields['providerName'] = fn() => $this->provider?->name;

        return $fields;
    }

    public function getOptions(): array
    {
        return $this->options;
    }

    public function getBaseRate(): float
    {
        // Leave the property as it is, so the markup is only added once however many times this is called
        $baseRate = (float)$this->baseRate;

        if ($baseRate && $this->provider->getMarkUpRate() != '') {
            if ($this->provider->getMarkUpBase() == Provider::VALUE) {
                $baseRate += (float)$this->provider->getMarkUpRate();
            }

            if ($this->provider->getMarkUpBase() == Provider::PERCENTAGE) {
                $baseRate += $baseRate * (float)$this->provider->getMarkUpRate() / 100;
            }
        }

        return $baseRate;
    }

    public function getShippingRuleCategories(): array
    {
        return $this->shippingMethod->shippingMethodCategories ?? [];
    }
}
