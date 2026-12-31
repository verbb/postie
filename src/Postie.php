<?php
namespace verbb\postie;

use verbb\postie\base\PluginTrait;
use verbb\postie\behaviors\OrderShipmentsBehavior;
use verbb\postie\debug\PostiePanel;
use verbb\postie\events\ModifyShippableVariantsEvent;
use verbb\postie\helpers\ProjectConfigHelper;
use verbb\postie\helpers\TestingHelper;
use verbb\postie\models\Settings;
use verbb\postie\services\Providers;
use verbb\postie\variables\PostieVariable;

use Craft;
use craft\base\Model;
use craft\base\Plugin;
use craft\elements\Address;
use craft\elements\db\ElementQueryInterface;
use craft\events\DefineBehaviorsEvent;
use craft\events\RebuildConfigEvent;
use craft\events\RegisterUrlRulesEvent;
use craft\events\RegisterUserPermissionsEvent;
use craft\events\TemplateEvent;
use craft\helpers\Db;
use craft\helpers\UrlHelper;
use craft\services\ProjectConfig;
use craft\services\UserPermissions;
use craft\web\Application;
use craft\web\UrlManager;
use craft\web\View;
use craft\web\twig\variables\CraftVariable;

use craft\commerce\Plugin as Commerce;
use craft\commerce\services\ShippingMethods;
use craft\commerce\elements\Order;
use craft\commerce\elements\Variant;

use yii\base\Event;

use Throwable;

class Postie extends Plugin
{
    // Constants
    // =========================================================================

    public const EVENT_MODIFY_VARIANT_QUERY = 'modifyVariantQuery';


    // Static Methods
    // =========================================================================

    public static function setOrderShippingAddress(Order $order): void
    {
        // $order->shippingAddress = TestingHelper::getTestAddress('AU', ['administrativeArea' => 'TAS'], $order);
    }

    public static function getStoreShippingAddress(?Order $order = null): Address
    {
        $storeLocation = Postie::$plugin->getService()->getPrimaryStoreLocation($order);
        // $storeLocation = TestingHelper::getTestAddress('AU', ['administrativeArea' => 'VIC']);

        return $storeLocation;
    }


    // Properties
    // =========================================================================

    public bool $hasCpSection = true;
    public bool $hasCpSettings = true;
    public string $schemaVersion = '3.0.2';
    public string $minVersionRequired = '4.0.0';


    // Traits
    // =========================================================================

    use PluginTrait;


    // Public Methods
    // =========================================================================

    public function init(): void
    {
        parent::init();

        self::$plugin = $this;

        $this->_registerVariables();
        $this->_registerEventHandlers();
        $this->_registerProjectConfigEventListeners();
        $this->_registerPermissions();
        $this->_registerDebugPanels();

        if (Craft::$app->getRequest()->getIsCpRequest()) {
            $this->_registerCpRoutes();
        }
    }

    public function getPluginName(): string
    {
        return Craft::t('postie', $this->getSettings()->pluginName);
    }

    public function getSettingsResponse(): mixed
    {
        return Craft::$app->getResponse()->redirect(UrlHelper::cpUrl('postie/settings'));
    }

    public function getCpNavItem(): ?array
    {
        $nav = parent::getCpNavItem();

        $nav['label'] = $this->getPluginName();

        // Providers are admin-only. For anyone else, the main item redirects to Store Setup.
        if (Craft::$app->getUser()->getIsAdmin()) {
            $nav['subnav']['providers'] = [
                'label' => Craft::t('postie', 'Providers'),
                'url' => 'postie/providers',
            ];
        }

        $nav['subnav']['store-setup'] = [
            'label' => Craft::t('postie', 'Store Setup'),
            'url' => 'postie/store-setup',
        ];

        if (Craft::$app->getUser()->getIsAdmin() && Craft::$app->getConfig()->getGeneral()->allowAdminChanges) {
            $nav['subnav']['settings'] = [
                'label' => Craft::t('postie', 'Settings'),
                'url' => 'postie/settings',
            ];
        }

        return $nav;
    }

    /**
     * The variants Postie should be able to ship, after plugins have modified the query. The limit is set before the
     * event, so a handler can still change it.
     */
    public function getShippableVariantQuery(?int $limit = null): ElementQueryInterface
    {
        $event = new ModifyShippableVariantsEvent([
            'query' => Variant::find()->limit($limit),
        ]);

        if ($this->hasEventHandlers(self::EVENT_MODIFY_VARIANT_QUERY)) {
            $this->trigger(self::EVENT_MODIFY_VARIANT_QUERY, $event);
        }

        return $event->query;
    }

    public function getInvalidVariants(?int $limit = 50): array
    {
        $variants = [];

        try {
            $query = $this->getShippableVariantQuery($limit);

            // Only fetch variants missing a value, so the limit caps how many are listed rather than how many are
            // checked. Querying by weight also limits the query to product types with dimensions.
            $query
                ->weight(['or', ':empty:', '>= 0'])
                ->andWhere([
                    'or',
                    ['commerce_purchasables.width' => [null, 0]],
                    ['commerce_purchasables.height' => [null, 0]],
                    ['commerce_purchasables.length' => [null, 0]],
                    ['commerce_purchasables.weight' => [null, 0]],
                ]);

            foreach (Db::each($query) as $variant) {
                if (!$variant->getOwner()->type->hasDimensions) {
                    continue;
                }

                if ($variant->width == 0 || $variant->height == 0 || $variant->length == 0 || $variant->weight == 0) {
                    $variants[] = $variant;
                }
            }
        } catch (Throwable $e) {

        }

        return $variants;
    }


    // Protected Methods
    // =========================================================================

    protected function createSettingsModel(): Settings
    {
        return new Settings();
    }


    // Private Methods
    // =========================================================================

    private function _registerCpRoutes(): void
    {
        Event::on(UrlManager::class, UrlManager::EVENT_REGISTER_CP_URL_RULES, function(RegisterUrlRulesEvent $event) {
            $event->rules['postie'] = 'postie/providers';
            $event->rules['postie/providers'] = 'postie/providers';
            $event->rules['postie/providers/new'] = 'postie/providers/edit';
            $event->rules['postie/providers/edit/<providerId:\d+>'] = 'postie/providers/edit';
            $event->rules['postie/store-setup'] = 'postie/store-setup';
            $event->rules['postie/settings'] = 'postie/settings';
            $event->rules['postie/settings/general'] = 'postie/settings';
            $event->rules['postie/settings/shipping-methods/<providerHandle:[^\/]+>/<serviceHandle:(?:[^\/]*)?>'] = 'postie/shipping-methods/edit';
        });
    }

    private function _registerVariables(): void
    {
        Event::on(CraftVariable::class, CraftVariable::EVENT_INIT, function(Event $event) {
            $event->sender->set('postie', PostieVariable::class);
        });
    }

    private function _registerEventHandlers(): void
    {
        // Register shipping methods with Commerce
        Event::on(ShippingMethods::class, ShippingMethods::EVENT_REGISTER_AVAILABLE_SHIPPING_METHODS, [$this->getService(), 'registerShippingMethods']);

        // Store the chosen rate when the order is complete, so we have more information. We also need to cache any chosen
        // rate picked during checkout, so we can pick up once completed
        Event::on(Order::class, Order::EVENT_AFTER_COMPLETE_ORDER, [$this->getRates(), 'handleCompletedOrder']);
        Event::on(Order::class, Order::EVENT_AFTER_SAVE, [$this->getRates(), 'handleOrderSave']);

        // The stored rate follows a shipping method an admin changes on a completed order, so shipments use it
        Event::on(Order::class, Order::EVENT_BEFORE_SAVE, [$this->getRates(), 'handleBeforeOrderSave']);

        // Orders whose shipping method only delivers to a pickup point need one chosen before checkout
        Event::on(Order::class, Model::EVENT_AFTER_VALIDATE, [$this->getPickupPoints(), 'handleOrderValidate']);
        Event::on(Order::class, Order::EVENT_BEFORE_COMPLETE_ORDER, [$this->getPickupPoints(), 'handleBeforeCompleteOrder']);

        // Add shipments tab to order edit page.
        Event::on(View::class, View::EVENT_BEFORE_RENDER_PAGE_TEMPLATE, function(TemplateEvent $event) {
            $userService = Craft::$app->getUser();

            if ($userService->checkPermission('postie-viewShipments') || $userService->checkPermission('postie-createShipments')) {
                if ($event->template === 'commerce/orders/_edit') {
                    $event->variables['tabs']['order-shipments'] = [
                        'label' => 'Shipments',
                        'url' => '#shipmentsTab',
                        'class' => null,
                    ];
                }
            }
        });

        // Uses order edit template hook to inject order shipments.
        Craft::$app->getView()->hook('cp.commerce.order.content', function(&$context) {
            $userService = Craft::$app->getUser();

            if (!$userService->checkPermission('postie-viewShipments') && !$userService->checkPermission('postie-createShipments')) {
                return '';
            }

            return Craft::$app->getView()->renderTemplate('postie/shipments', $context);
        });

        // Add shipments behavior to access shipments like $order->shipments.
        Event::on(Order::class, Model::EVENT_DEFINE_BEHAVIORS, function(DefineBehaviorsEvent $event) {
            $event->behaviors[] = OrderShipmentsBehavior::class;
        });
    }

    private function _registerPermissions(): void
    {
        Event::on(UserPermissions::class, UserPermissions::EVENT_REGISTER_PERMISSIONS, function(RegisterUserPermissionsEvent $event) {
            $event->permissions[] = [
                'heading' => Craft::t('postie', $this->getSettings()->pluginName),
                'permissions' => [
                    'postie-viewShipments' => ['label' => Craft::t('postie', 'View order shipments')],
                    'postie-createShipments' => ['label' => Craft::t('postie', 'Create order shipments')],
                    // 'postie-deleteShipments' => ['label' => Craft::t('postie', 'Delete order shipments')],
                ],
            ];
        });
    }

    private function _registerProjectConfigEventListeners(): void
    {
        $projectConfigService = Craft::$app->getProjectConfig();

        $providersService = $this->getProviders();
        $projectConfigService
            ->onAdd(Providers::CONFIG_PROVIDERS_KEY . '.{uid}', [$providersService, 'handleChangedProvider'])
            ->onUpdate(Providers::CONFIG_PROVIDERS_KEY . '.{uid}', [$providersService, 'handleChangedProvider'])
            ->onRemove(Providers::CONFIG_PROVIDERS_KEY . '.{uid}', [$providersService, 'handleDeletedProvider']);

        Event::on(ProjectConfig::class, ProjectConfig::EVENT_REBUILD, function(RebuildConfigEvent $event) {
            $event->config['postie'] = ProjectConfigHelper::rebuildProjectConfig();
        });
    }

    private function _registerDebugPanels(): void
    {
        Event::on(Application::class, Application::EVENT_BEFORE_REQUEST, static function() {
            $module = Craft::$app->getModule('debug');
            $user = Craft::$app->getUser()->getIdentity();

            if (!$module || !$user || !Craft::$app->getConfig()->getGeneral()->devMode) {
                return;
            }

            $pref = Craft::$app->getRequest()->getIsCpRequest() ? 'enableDebugToolbarForCp' : 'enableDebugToolbarForSite';

            if (!$user->getPreference($pref)) {
                return;
            }

            $module->panels['postie'] = new PostiePanel([
                'id' => 'postie',
                'module' => $module,
            ]);
        });
    }
}
