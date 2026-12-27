<?php
namespace verbb\postie\services;

use verbb\postie\Postie;
use verbb\postie\base\ProviderInterface;
use verbb\postie\events\ProviderEvent;
use verbb\postie\events\RegisterProviderTypesEvent;
use verbb\postie\providers as registeredproviders;
use verbb\postie\models\MissingProvider;
use verbb\postie\models\ShippingMethod;
use verbb\postie\records\Provider as ProviderRecord;

use Craft;
use craft\base\MemoizableArray;
use craft\db\Query;
use craft\errors\MissingComponentException;
use craft\events\ConfigEvent;
use craft\helpers\ArrayHelper;
use craft\helpers\Component as ComponentHelper;
use craft\helpers\Db;
use craft\helpers\Json;
use craft\helpers\ProjectConfig as ProjectConfigHelper;
use craft\helpers\StringHelper;

use craft\commerce\Plugin as Commerce;
use craft\commerce\records\ShippingRuleCategory;

use yii\base\Component;
use yii\base\UnknownPropertyException;

use Throwable;
use WeakMap;

class Providers extends Component
{
    // Constants
    // =========================================================================

    public const EVENT_REGISTER_PROVIDER_TYPES = 'registerProviderTypes';
    public const EVENT_BEFORE_SAVE_PROVIDER = 'beforeSaveProvider';
    public const EVENT_AFTER_SAVE_PROVIDER = 'afterSaveProvider';
    public const EVENT_BEFORE_DELETE_PROVIDER = 'beforeDeleteProvider';
    public const EVENT_BEFORE_APPLY_PROVIDER_DELETE = 'beforeApplyProviderDelete';
    public const EVENT_AFTER_DELETE_PROVIDER = 'afterDeleteProvider';
    public const CONFIG_PROVIDERS_KEY = 'postie.providers';

    private const OVERRIDABLE_CONFIG_KEYS = ['name', 'enabled', 'isProduction', 'markUpRate', 'markUpBase', 'restrictServices', 'services', 'packingMethod', 'boxSizes'];


    // Properties
    // =========================================================================

    private ?MemoizableArray $_providers = null;
    private ?array $_overrides = null;
    private ?WeakMap $_unsavedConfigs = null;


    // Public Methods
    // =========================================================================

    public function getRegisteredProviders(): array
    {
        $providerTypes = [
            registeredproviders\AmazonShipping::class,
            registeredproviders\Aramex::class,
            registeredproviders\AramexAustralia::class,
            registeredproviders\AramexNewZealand::class,
            registeredproviders\AustraliaPost::class,
            registeredproviders\Bpost::class,
            registeredproviders\Bring::class,
            registeredproviders\CanadaPost::class,
            registeredproviders\Chilexpress::class,
            registeredproviders\Chronopost::class,
            registeredproviders\Colissimo::class,
            registeredproviders\CouriersPlease::class,
            registeredproviders\DHLExpress::class,
            registeredproviders\DHLParcelBenelux::class,
            registeredproviders\DHLParcelGermany::class,
            registeredproviders\DPDBenelux::class,
            registeredproviders\DPDGermany::class,
            registeredproviders\Econt::class,
            registeredproviders\Fastway::class,
            registeredproviders\FedEx::class,
            registeredproviders\FedExFreight::class,
            registeredproviders\GLSCanada::class,
            registeredproviders\GLSGroup::class,
            registeredproviders\InPost::class,
            registeredproviders\Interparcel::class,
            registeredproviders\MondialRelay::class,
            registeredproviders\NewZealandPost::class,
            registeredproviders\NovaPost::class,
            registeredproviders\Packeta::class,
            registeredproviders\PostNL::class,
            registeredproviders\PostNord::class,
            registeredproviders\Purolator::class,
            registeredproviders\RoyalMail::class,
            registeredproviders\Sendle::class,
            registeredproviders\TNTAustralia::class,
            registeredproviders\UPS::class,
            registeredproviders\UPSFreight::class,
            registeredproviders\USPS::class,
        ];

        $event = new RegisterProviderTypesEvent([
            'providerTypes' => $providerTypes,
        ]);

        $this->trigger(self::EVENT_REGISTER_PROVIDER_TYPES, $event);

        return $event->providerTypes;
    }

    public function getAllProviders(): array
    {
        return $this->_providers()->all();
    }

    public function getAllEnabledProviders(): array
    {
        return ArrayHelper::where($this->getAllProviders(), 'enabled', true);
    }

    public function getProviderById(int $providerId): ?ProviderInterface
    {
        return ArrayHelper::firstWhere($this->getAllProviders(), 'id', $providerId);
    }

    public function getProviderByUid(string $providerUid): ?ProviderInterface
    {
        return ArrayHelper::firstWhere($this->getAllProviders(), 'uid', $providerUid);
    }

    public function getProviderByHandle(string $handle): ?ProviderInterface
    {
        return ArrayHelper::firstWhere($this->getAllProviders(), 'handle', $handle, true);
    }

    public function createProviderConfig(ProviderInterface $provider, bool $includeOverrides = false): array
    {
        $settings = $provider->getSettings();
        $storedConfig = null;
        $overrides = [];

        // Runtime overrides are already merged into the provider, but must not be written back to project config.
        if (!$includeOverrides && $this->_hasProviderOverrides()) {
            $storedConfig = $provider->uid ? $this->_createProviderQuery()->andWhere(['uid' => $provider->uid])->one() : null;

            // A provider that's being renamed still has the overrides for its stored handle.
            foreach (array_filter([$provider->handle, $storedConfig['handle'] ?? null]) as $handle) {
                $overrides += $this->getProviderOverrides($handle);
            }

            // Another carrier's settings don't apply once the provider's carrier is changed
            $storedSettings = ($storedConfig['type'] ?? null) === get_class($provider) ? Json::decodeIfJson($storedConfig['settings']) : null;

            // Keep the stored values of overridden settings, as other environments may not override them
            foreach (array_keys(array_intersect_key($settings, $overrides)) as $key) {
                if (is_array($storedSettings) && array_key_exists($key, $storedSettings)) {
                    $settings[$key] = $storedSettings[$key];
                } else {
                    unset($settings[$key]);
                }
            }
        }

        $config = [
            'name' => $provider->name,
            'handle' => $provider->handle,
            'type' => get_class($provider),
            'enabled' => $provider->getEnabled(false),
            'sortOrder' => (int)$provider->sortOrder,
            'isProduction' => $provider->isProduction(false),
            'markUpRate' => $provider->markUpRate,
            'markUpBase' => $provider->markUpBase,
            'restrictServices' => $provider->restrictServices,
            'services' => $provider->services,
            'packingMethod' => $provider->packingMethod,
            'boxSizes' => $provider->boxSizes,
            'settings' => ProjectConfigHelper::packAssociativeArrays($settings),
        ];

        // The class of a missing provider can't be found, so write the type and settings it's stored with, not the stand-in's
        if ($provider instanceof MissingProvider && !$includeOverrides && $provider->uid) {
            $storedConfig ??= $this->_createProviderQuery()->andWhere(['uid' => $provider->uid])->one();

            if ($storedConfig) {
                $config['type'] = $storedConfig['type'];
                $config['settings'] = ProjectConfigHelper::packAssociativeArrays(Json::decodeIfJson($storedConfig['settings']) ?: []);
            }
        }

        // These can't be left out like the settings can, so keep the values from before they were overridden.
        if ($overriddenKeys = array_intersect(self::OVERRIDABLE_CONFIG_KEYS, array_keys($overrides))) {
            $originalConfig = $storedConfig ? $this->_createConfigWithoutOverrides($storedConfig) : $this->_getUnsavedConfig($provider, $config);
            $config = array_merge($config, array_intersect_key($originalConfig, array_flip($overriddenKeys)));
        }

        return $config;
    }

    public function saveProvider(ProviderInterface $provider, bool $runValidation = true): bool
    {
        $isNewProvider = $provider->getIsNew();

        // Fire a 'beforeSaveProvider' event
        if ($this->hasEventHandlers(self::EVENT_BEFORE_SAVE_PROVIDER)) {
            $this->trigger(self::EVENT_BEFORE_SAVE_PROVIDER, new ProviderEvent([
                'provider' => $provider,
                'isNew' => $isNewProvider,
            ]));
        }

        if (!$provider->beforeSave($isNewProvider)) {
            return false;
        }

        if ($runValidation && !$provider->validate()) {
            Postie::info('Provider not saved due to validation error.');

            return false;
        }

        if ($isNewProvider) {
            $provider->uid = StringHelper::UUID();

            $provider->sortOrder = (new Query())
                    ->from(['{{%postie_providers}}'])
                    ->max('[[sortOrder]]') + 1;
        } elseif (!$provider->uid) {
            $provider->uid = Db::uidById('{{%postie_providers}}', $provider->id);
        }

        $configPath = self::CONFIG_PROVIDERS_KEY . '.' . $provider->uid;
        $configData = $this->createProviderConfig($provider);
        Craft::$app->getProjectConfig()->set($configPath, $configData, "Save the “{$provider->handle}” provider");

        if ($isNewProvider) {
            $provider->id = Db::idByUid('{{%postie_providers}}', $provider->uid);
        }

        return true;
    }

    public function handleChangedProvider(ConfigEvent $event): void
    {
        $providerUid = $event->tokenMatches[0];
        $data = $event->newValue;

        $transaction = Craft::$app->getDb()->beginTransaction();

        try {
            $providerRecord = $this->_getProviderRecord($providerUid, true);
            $isNewProvider = $providerRecord->getIsNewRecord();

            // Deleting a provider only soft-deletes its row, which keeps its handle so its shipments and rates (keyed
            // on the handle) survive. A new provider with that handle takes over the row rather than failing the
            // unique index, which also reconnects those shipments and rates.
            if ($isNewProvider) {
                $trashedRecord = ProviderRecord::findTrashed()->andWhere(['handle' => $data['handle']])->one();

                if ($trashedRecord) {
                    $providerRecord = $trashedRecord;
                }
            }

            $this->_releaseHandle($data['handle'], $providerRecord);

            $settings = $data['settings'] ?? [];

            $providerRecord->name = $data['name'];
            $providerRecord->handle = $data['handle'];
            $providerRecord->type = $data['type'];
            $providerRecord->enabled = $data['enabled'];
            $providerRecord->sortOrder = $data['sortOrder'];
            $providerRecord->isProduction = $data['isProduction'];
            $providerRecord->markUpRate = $data['markUpRate'];
            $providerRecord->markUpBase = $data['markUpBase'];
            $providerRecord->restrictServices = $data['restrictServices'];
            $providerRecord->services = $data['services'] ?? [];
            $providerRecord->packingMethod = $data['packingMethod'];
            $providerRecord->boxSizes = $data['boxSizes'] ?? [];
            $providerRecord->settings = ProjectConfigHelper::unpackAssociativeArrays($settings);
            $providerRecord->uid = $providerUid;

            // Save the provider
            if ($wasTrashed = (bool)$providerRecord->dateDeleted) {
                $providerRecord->restore();
            } else {
                $providerRecord->save(false);
            }

            $transaction->commit();
        } catch (Throwable $e) {
            $transaction->rollBack();

            throw $e;
        }

        // Clear caches
        $this->_providers = null;

        $provider = $this->getProviderById($providerRecord->id);
        $provider->afterSave($isNewProvider);

        // Fire an 'afterSaveProvider' event
        if ($this->hasEventHandlers(self::EVENT_AFTER_SAVE_PROVIDER)) {
            $this->trigger(self::EVENT_AFTER_SAVE_PROVIDER, new ProviderEvent([
                'provider' => $this->getProviderById($providerRecord->id),
                'isNew' => $isNewProvider,
            ]));
        }
    }

    public function reorderProviders(array $providerIds): bool
    {
        $projectConfig = Craft::$app->getProjectConfig();

        $uidsByIds = Db::uidsByIds('{{%postie_providers}}', $providerIds);

        foreach ($providerIds as $providerOrder => $providerId) {
            if (!empty($uidsByIds[$providerId])) {
                $providerUid = $uidsByIds[$providerId];
                $projectConfig->set(self::CONFIG_PROVIDERS_KEY . '.' . $providerUid . '.sortOrder', $providerOrder + 1, "Reorder provider");
            }
        }

        return true;
    }

    public function createProvider(mixed $config): ProviderInterface
    {
        if (is_string($config)) {
            $config = ['type' => $config];
        }

        if (isset($config['settings']) && is_string($config['settings'])) {
            $config['settings'] = Json::decode($config['settings']);
        }

        $handle = $config['handle'] ?? null;
        $settings = $config['settings'] ?? [];
        $configBeforeOverrides = $config;

        // Allow config settings to override provider settings
        if ($handle) {
            if ($configOverrides = $this->getProviderOverrides($handle)) {
                // The config file can list services as `'CODE' => 'Name'`. Expand those to the array the provider
                // form saves, so the name applies and the service counts as enabled when restricting services.
                if (isset($configOverrides['services']) && is_array($configOverrides['services'])) {
                    foreach ($configOverrides['services'] as $serviceHandle => $service) {
                        if (is_string($service)) {
                            $configOverrides['services'][$serviceHandle] = ['name' => $service, 'enabled' => true];
                        }
                    }
                }

                $config['settings'] = array_merge($settings, $configOverrides);
            }
        }

        // Backward compatibility for pre Postie 4 where settings could be set in config files
        // Without this, we'd be unable to migrate properly.
        if (isset($config['settings']['settings'])) {
            unset($config['settings']['settings']);
        }

        try {
            $provider = ComponentHelper::createComponent($config, ProviderInterface::class);
        } catch (UnknownPropertyException $e) {
            throw $e;
        } catch (MissingComponentException $e) {
            $config['errorMessage'] = $e->getMessage();
            $config['expectedType'] = $config['type'];
            unset($config['type']);

            $provider = new MissingProvider($config);
        }

        // Saving a provider that isn't stored yet needs the values it was given, not the overrides.
        if ($handle && empty($config['uid']) && $this->getProviderOverrides($handle)) {
            $this->_unsavedConfigs ??= new WeakMap();
            $this->_unsavedConfigs[$provider] = [
                'before' => $configBeforeOverrides,
                'after' => $this->createProviderConfig($provider, includeOverrides: true),
            ];
        }

        return $provider;
    }

    public function deleteProviderById(int $providerId): bool
    {
        $provider = $this->getProviderById($providerId);

        if (!$provider) {
            return false;
        }

        return $this->deleteProvider($provider);
    }

    public function deleteProvider(ProviderInterface $provider): bool
    {
        // Fire a 'beforeDeleteProvider' event
        if ($this->hasEventHandlers(self::EVENT_BEFORE_DELETE_PROVIDER)) {
            $this->trigger(self::EVENT_BEFORE_DELETE_PROVIDER, new ProviderEvent([
                'provider' => $provider,
            ]));
        }

        if (!$provider->beforeDelete()) {
            return false;
        }

        Craft::$app->getProjectConfig()->remove(self::CONFIG_PROVIDERS_KEY . '.' . $provider->uid, "Delete the “{$provider->handle}” provider");

        return true;
    }

    public function handleDeletedProvider(ConfigEvent $event): void
    {
        $uid = $event->tokenMatches[0];
        $providerRecord = $this->_getProviderRecord($uid);

        if ($providerRecord->getIsNewRecord()) {
            return;
        }

        $provider = $this->getProviderById($providerRecord->id);

        // Fire a 'beforeApplyProviderDelete' event
        if ($this->hasEventHandlers(self::EVENT_BEFORE_APPLY_PROVIDER_DELETE)) {
            $this->trigger(self::EVENT_BEFORE_APPLY_PROVIDER_DELETE, new ProviderEvent([
                'provider' => $provider,
            ]));
        }

        $db = Craft::$app->getDb();
        $transaction = $db->beginTransaction();

        try {
            $provider->beforeApplyDelete();

            // Delete the provider
            $db->createCommand()
                ->softDelete('{{%postie_providers}}', ['id' => $providerRecord->id])
                ->execute();

            $provider->afterDelete();

            $transaction->commit();
        } catch (Throwable $e) {
            $transaction->rollBack();

            throw $e;
        }

        // Clear caches
        $this->_providers = null;

        // Fire an 'afterDeleteProvider' event
        if ($this->hasEventHandlers(self::EVENT_AFTER_DELETE_PROVIDER)) {
            $this->trigger(self::EVENT_AFTER_DELETE_PROVIDER, new ProviderEvent([
                'provider' => $provider,
            ]));
        }
    }

    public function getProviderOverrides(string $handle): array
    {
        if ($this->_overrides === null) {
            $this->_overrides = Craft::$app->getConfig()->getConfigFromFile('postie');
        }

        return $this->_overrides['providers'][$handle] ?? [];
    }

    public function getShippingMethodForService(ProviderInterface $provider, string $handle): ShippingMethod
    {
        $overrides = $provider->services[$handle] ?? [];

        $shippingMethod = new ShippingMethod();
        $shippingMethod->storeId = Commerce::getInstance()->getStores()->getPrimaryStore()->id ?? null;
        $shippingMethod->handle = $handle;
        $shippingMethod->provider = $provider;
        $shippingMethod->name = $overrides['name'] ?? '';

        // Per-service switches only apply when restricting services. Otherwise every service the carrier returns is
        // offered, even though the provider form still saves each service as disabled.
        $shippingMethod->enabled = !$provider->getRestrictServices() || ($overrides['enabled'] ?? true);

        // Also sort out saved shipping categories
        if (isset($overrides['shippingCategories'])) {
            $ruleCategories = [];

            foreach ($overrides['shippingCategories'] as $key => $ruleCategory) {
                $ruleCategories[$key] = new ShippingRuleCategory($ruleCategory);
                $ruleCategories[$key]->shippingCategoryId = $key;
            }

            $shippingMethod->shippingMethodCategories = $ruleCategories;
        }

        return $shippingMethod;
    }

    public function getTrackingStatus(string $handle, array $trackingNumbers): array
    {
        $trackingStatus = [];

        $provider = $this->getProviderByHandle($handle);

        // A provider whose class can't be found, such as a removed custom provider, has no carrier to ask
        if ($provider && !($provider instanceof MissingProvider)) {
            // Carriers throw when a setting they need is missing, or when signing in to their API fails, which mustn't
            // break the page that shows the tracking
            try {
                $trackingResponse = $provider->getCarrier()->getTrackingStatus($trackingNumbers);
            } catch (Throwable $e) {
                Postie::error($provider->name . ': Unable to fetch tracking: ' . $e->getMessage());

                return [];
            }

            if ($trackingResponse->errors) {
                Postie::error($provider->name . ': Unable to fetch tracking: ' . Json::encode($trackingResponse->errors));
            }

            $trackingStatus = $trackingResponse->tracking;
        }

        return $trackingStatus;
    }


    // Private Methods
    // =========================================================================

    private function _providers(): MemoizableArray
    {
        if (!isset($this->_providers)) {
            $providers = [];

            foreach ($this->_createProviderQuery()->all() as $result) {
                $providers[] = $this->createProvider($result);
            }

            $this->_providers = new MemoizableArray($providers);
        }

        return $this->_providers;
    }

    private function _hasProviderOverrides(): bool
    {
        // Looking up any handle loads the config file
        $this->getProviderOverrides('');

        return !empty($this->_overrides['providers']);
    }

    private function _createConfigWithoutOverrides(array $config): array
    {
        // Overrides are looked up by handle, so none are applied without one.
        unset($config['handle']);

        return $this->createProviderConfig($this->createProvider($config), includeOverrides: true);
    }

    /**
     * Returns the values that a provider with nothing stored was created with, without any that have been changed since.
     */
    private function _getUnsavedConfig(ProviderInterface $provider, array $config): array
    {
        $unsavedConfig = $this->_unsavedConfigs[$provider] ?? null;

        if (!$unsavedConfig) {
            return [];
        }

        $originalConfig = array_filter(
            $this->_createConfigWithoutOverrides($unsavedConfig['before']),
            fn($key) => $config[$key] === $unsavedConfig['after'][$key],
            ARRAY_FILTER_USE_KEY,
        );

        // A name is required, so keep the override's if the provider wasn't given one.
        if (!isset($originalConfig['name'])) {
            unset($originalConfig['name']);
        }

        return $originalConfig;
    }

    /**
     * Frees a handle for a provider that project config gives it to, as the database keeps handles unique. The provider
     * that has it may be deleted, or be about to get its own new handle from the same project config changes. Its
     * shipments and rates follow its handle.
     */
    private function _releaseHandle(string $handle, ProviderRecord $providerRecord): void
    {
        /** @var ProviderRecord|null $otherRecord */
        $otherRecord = ProviderRecord::findWithTrashed()->andWhere(['handle' => $handle])->one();

        if (!$otherRecord || $otherRecord->id === $providerRecord->id) {
            return;
        }

        $newHandle = null;

        if (!$otherRecord->dateDeleted) {
            $projectConfig = Craft::$app->getProjectConfig();
            $newHandle = $projectConfig->get(self::CONFIG_PROVIDERS_KEY . '.' . $otherRecord->uid . '.handle', $projectConfig->getIsApplyingExternalChanges());

            // Project config has the same handle for both, so leave it to fail rather than pick one
            if ($newHandle === $otherRecord->handle) {
                return;
            }
        }

        // Use its own handle from project config if that's free. A temporary one is only replaced when its config has
        // changed too, so a provider whose row was out of step with its config would keep it.
        if (!$newHandle || ProviderRecord::findWithTrashed()->andWhere(['handle' => $newHandle])->exists()) {
            $newHandle = mb_substr($otherRecord->handle, 0, 50) . '_' . substr($otherRecord->uid, 0, 8);
        }

        $otherRecord->handle = $newHandle;
        $otherRecord->save(false);
    }

    private function _createProviderQuery(): Query
    {
        return (new Query())
            ->select([
                'id',
                'name',
                'handle',
                'type',
                'enabled',
                'sortOrder',
                'isProduction',
                'markUpRate',
                'markUpBase',
                'restrictServices',
                'services',
                'packingMethod',
                'boxSizes',
                'settings',
                'dateCreated',
                'dateUpdated',
                'uid',
            ])
            ->from(['{{%postie_providers}}'])
            ->where(['dateDeleted' => null])
            ->orderBy(['sortOrder' => SORT_ASC]);
    }

    private function _getProviderRecord(string $uid, bool $withTrashed = false): ProviderRecord
    {
        $query = $withTrashed ? ProviderRecord::findWithTrashed() : ProviderRecord::find();
        $query->andWhere(['uid' => $uid]);

        return $query->one() ?? new ProviderRecord();
    }
}
