<?php
namespace verbb\postie\models;

use verbb\postie\base\ProviderInterface;
use verbb\postie\events\ModifyShippingRuleEvent;

use craft\helpers\UrlHelper;

use yii\base\Arrayable;

use craft\commerce\base\ShippingMethod as BaseShippingMethod;

class ShippingMethod extends BaseShippingMethod
{
    // Static Methods
    // =========================================================================

    public static function getPublicProviderArray(?ProviderInterface $provider): ?array
    {
        if (!$provider instanceof Arrayable) {
            return null;
        }

        // Only the shared provider fields are public. Each provider type declares its own API credentials, which must never be included.
        return $provider->toArray(self::PUBLIC_PROVIDER_FIELDS);
    }


    // Constants
    // =========================================================================

    public const EVENT_MODIFY_SHIPPING_RULE = 'modifyShippingRule';

    private const PUBLIC_PROVIDER_FIELDS = [
        'id',
        'name',
        'handle',
        'sortOrder',
        'uid',
        'markUpRate',
        'markUpBase',
        'restrictServices',
        'services',
        'packingMethod',
        'boxSizes',
        'apiType',
        'dateCreated',
        'dateUpdated',
    ];


    // Properties
    // =========================================================================

    public ?ProviderInterface $provider = null;
    public ?float $rate = null;
    public ?array $rateOptions = null;
    public mixed $shippingMethodCategories = null;


    // Public Methods
    // =========================================================================

    public function fields(): array
    {
        $fields = parent::fields();

        // The provider carries API credentials at runtime, so only its public fields are serialized.
        $fields['provider'] = fn() => self::getPublicProviderArray($this->provider);
        $fields['providerHandle'] = fn() => $this->provider?->handle;
        $fields['providerName'] = fn() => $this->provider?->name;

        return $fields;
    }

    public function getType(): string
    {
        return $this->provider->name;
    }

    public function getId(): ?int
    {
        return null;
    }

    public function getName(): string
    {
        return (string)$this->name;
    }

    public function getHandle(): string
    {
        return (string)$this->handle;
    }

    public function getShippingRules(): array
    {
        $shippingRule = new ShippingRule();
        $shippingRule->description = $this->name;
        $shippingRule->baseRate = $this->rate;
        $shippingRule->provider = $this->provider;
        $shippingRule->shippingMethod = $this;
        $shippingRule->options = $this->rateOptions;

        // Allow plugins to modify the rule
        $modifyRuleEvent = new ModifyShippingRuleEvent([
            'provider' => $this->provider,
            'shippingMethod' => $this,
            'shippingRule' => $shippingRule,
        ]);

        if ($this->hasEventHandlers(self::EVENT_MODIFY_SHIPPING_RULE)) {
            $this->trigger(self::EVENT_MODIFY_SHIPPING_RULE, $modifyRuleEvent);
        }

        return [$modifyRuleEvent->shippingRule];
    }

    public function getIsEnabled(): bool
    {
        return $this->enabled && isset($this->rate);
    }

    public function getCpEditUrl(): string
    {
        return UrlHelper::cpUrl('postie/settings/shipping-methods/' . $this->provider->handle . '/' . $this->getHandle());
    }
}
