<?php
namespace verbb\postie\controllers;

use verbb\postie\Postie;
use verbb\postie\base\ProviderInterface;
use verbb\postie\helpers\TestingHelper;
use verbb\postie\models\MissingProvider;

use Craft;
use craft\helpers\ArrayHelper;
use craft\helpers\Json;
use craft\helpers\Typecast;
use craft\web\Controller;

use craft\commerce\Plugin as Commerce;

use yii\web\BadRequestHttpException;
use yii\web\NotFoundHttpException;
use yii\web\Response;

use InvalidArgumentException;
use Throwable;

use verbb\shippy\models\PriceTable;
use verbb\shippy\models\PriceTableRow;

class ProvidersController extends Controller
{
    // Public Methods
    // =========================================================================

    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        $this->requireCpRequest();

        // The plugin's landing page (`postie`) is the providers list, which is admin-only. Users with "Access Postie"
        // reach it from bookmarks and breadcrumbs, so send them to Store Setup, the page that permission opens.
        // Page requests only: returning `false` on an action request (`actions/...` or an `action` param on any URL)
        // makes Craft route the URL path next, without its check for access to the plugin that path belongs to.
        $user = Craft::$app->getUser();

        if ($action->id === 'index' && !$this->request->getIsActionRequest() && !$user->getIsAdmin() && $user->checkPermission('accessPlugin-postie')) {
            $this->redirect('postie/store-setup');

            return false;
        }

        // Only established read-only actions remain available in read-only environments.
        $this->requireAdmin(!in_array($action->id, ['index', 'edit', 'test-rates', 'export-price-table'], true));

        return true;
    }

    public function actionIndex(): Response
    {
        // On new installs, the setup checklist takes the place of the providers list until the first provider exists.
        if ($setup = Postie::$plugin->getService()->getSetupSteps()) {
            return $this->renderTemplate('postie/providers/_setup', compact('setup'));
        }

        $providers = Postie::$plugin->getProviders()->getAllProviders();

        return $this->renderTemplate('postie/providers', compact('providers'));
    }

    public function actionEdit(?int $providerId = null, ?ProviderInterface $provider = null): Response
    {
        $providersService = Postie::$plugin->getProviders();

        $registeredProviders = $providersService->getRegisteredProviders();

        $missingProviderPlaceholder = null;

        if ($provider === null) {
            $firstProviderType = ArrayHelper::firstValue($registeredProviders);

            if ($providerId !== null) {
                $provider = $providersService->getProviderById($providerId);

                if ($provider === null) {
                    throw new NotFoundHttpException('Provider not found');
                }

                if ($provider instanceof MissingProvider) {
                    $missingProviderPlaceholder = $provider->getPlaceholderHtml();
                    $provider = $provider->createFallback($firstProviderType);
                }
            } else {
                $provider = $providersService->createProvider($firstProviderType);
            }
        }

        // Make sure the selected provider class is in there
        if (!in_array(get_class($provider), $registeredProviders, true)) {
            $registeredProviders[] = get_class($provider);
        }

        $providerInstances = [];
        $providerTypeOptions = [];

        foreach ($registeredProviders as $class) {
            $providerInstances[$class] = $providersService->createProvider($class);

            $providerTypeOptions[] = [
                'value' => $class,
                'label' => $class::displayName(),
            ];
        }

        // Sort them by name
        ArrayHelper::multisort($providerTypeOptions, 'label', SORT_ASC, SORT_NATURAL | SORT_FLAG_CASE);

        $isNewProvider = !$provider->id;

        if ($isNewProvider) {
            $title = Craft::t('postie', 'Create a new provider');
        } else {
            $title = trim($provider->name) ?: Craft::t('postie', 'Edit provider');
        }

        // A provider that failed to save may have a new handle, so check the saved one
        $savedProvider = $provider->id ? $providersService->getProviderById($provider->id) : null;
        $hasShipments = $savedProvider && Postie::$plugin->getShipments()->hasShipmentsForProvider($savedProvider->handle);

        $baseUrl = 'postie/providers';
        $continueEditingUrl = 'postie/providers/edit/{id}';
        $storeLocation = Postie::$plugin->getService()->getPrimaryStoreLocation();

        return $this->renderTemplate('postie/providers/_edit', [
            'provider' => $provider,
            'isNewProvider' => $isNewProvider,
            'providerTypes' => $registeredProviders,
            'providerTypeOptions' => $providerTypeOptions,
            'missingProviderPlaceholder' => $missingProviderPlaceholder,
            'providerInstances' => $providerInstances,
            'baseUrl' => $baseUrl,
            'continueEditingUrl' => $continueEditingUrl,
            'title' => $title,
            'storeLocation' => $storeLocation,
            'hasShipments' => $hasShipments,
        ]);
    }

    public function actionSave(): ?Response
    {
        $savedProvider = null;
        $this->requirePostRequest();

        $providersService = Postie::$plugin->getProviders();
        $type = $this->request->getParam('type');
        $providerId = (int)$this->request->getParam('id');

        $settings = $this->request->getParam('types.' . $type, []);

        if ($providerId) {
            $savedProvider = $providersService->getProviderById($providerId);

            if (!$savedProvider) {
                throw new BadRequestHttpException("Invalid provider ID: $providerId");
            }

            // Be sure to merge with any existing settings, but make sure we also check if it's the same
            // type. If we're changing the type of provider, that would bleed incorrect settings
            // Have we changed type? Wipe the settings
            if ($type === get_class($savedProvider)) {
                // Be sure to merge with any existing settings
                $settings = array_merge($savedProvider->settings, $settings);
            }
        }

        $providerData = $this->_getProviderFromPost();

        // The Services tab only posts each service's name and enabled state, so keep anything else saved against a
        // service, such as the shipping category conditions from its shipping method page.
        if ($savedProvider && $type === get_class($savedProvider)) {
            foreach ($providerData['services'] as $serviceHandle => $service) {
                $savedService = $savedProvider->services[$serviceHandle] ?? null;

                if (is_array($service) && is_array($savedService)) {
                    $providerData['services'][$serviceHandle] = array_merge($savedService, $service);
                }
            }
        }

        $providerData['sortOrder'] = $savedProvider->sortOrder ?? null;
        $providerData['uid'] = $savedProvider->uid ?? null;

        $provider = $providersService->createProvider($providerData);

        // New providers have no Rates Testing form yet
        if ($savedProvider) {
            $this->_populateTestingAddresses($provider, $savedProvider);
        }

        if (!$providersService->saveProvider($provider)) {
            $this->setFailFlash(Craft::t('postie', 'Couldn’t save provider.'));

            // Send the provider back to the template
            Craft::$app->getUrlManager()->setRouteParams([
                'provider' => $provider,
            ]);

            return null;
        }

        $this->setSuccessFlash(Craft::t('postie', 'Provider saved.'));

        return $this->redirectToPostedUrl($provider);
    }

    public function actionReorder(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $providersIds = Json::decode($this->request->getRequiredParam('ids'));
        Postie::$plugin->getProviders()->reorderProviders($providersIds);

        return $this->asJson(['success' => true]);
    }

    public function actionDelete(): Response
    {
        $this->requirePostRequest();

        $request = Craft::$app->getRequest();
        $providersId = $request->getRequiredParam('id');

        Postie::$plugin->getProviders()->deleteProviderById($providersId);

        if ($request->getAcceptsJson()) {
            return $this->asJson([
                'success' => true,
            ]);
        }

        $this->setSuccessFlash(Craft::t('postie', 'Provider deleted.'));

        return $this->redirectToPostedUrl();
    }

    public function actionTestRates(): Response
    {
        $this->requirePostRequest();

        $request = Craft::$app->getRequest();
        $handle = $request->getRequiredParam('handle');
        $payload = $request->getRequiredParam('rateTest');

        // Test payload validation
        if (!$this->_validateTestPayload($payload)) {
            return $this->asFailure('Please provide all required values.');
        }

        $providersService = Postie::$plugin->getProviders();
        $providerId = (int)$request->getParam('id');

        // Look the provider up by its ID where we have it, as the Handle field may have been edited but not saved.
        $provider = $providerId ? $providersService->getProviderById($providerId) : $providersService->getProviderByHandle($handle);

        if (!$provider) {
            return $this->asFailure(Craft::t('postie', 'Save this provider before testing for rates.'));
        }

        // Populate the provider with the updated settings from POST
        $providerData = $this->_getProviderFromPost();

        ArrayHelper::remove($providerData, 'type');
        $settings = ArrayHelper::remove($providerData, 'settings') ?? [];
        $config = array_merge($providerData, $settings);

        try {
            // Typecast the posted values as saving does, as checkbox fields post strings like `''` or `*` for array settings
            Typecast::properties(get_class($provider), $config);
            Craft::configure($provider, $config);

            // Check to see if it's valid. Exceptions help to provide errors nicely
            $rates = $provider->getTestRates($payload);

            // Format any errors better, as these are assumed to be for multi-carriers
            if ($rates->getErrors()) {
                foreach ($rates->getErrors() as $error) {
                    $rates->setErrors($error);
                }
            }

            return $this->asJson($rates);
        } catch (Throwable $e) {
            $error = Craft::t('postie', 'Unable to fetch test rates: {message}', [
                'message' => $e->getMessage(),
            ]);

            return $this->asFailure($error);
        }
    }


    /**
     * Reads a CSV rate card into a provider's price table, returning the table's field for the settings page to show.
     * Nothing is saved until the provider is.
     */
    public function actionImportPriceTable(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $type = (string)$this->request->getRequiredBodyParam('type');
        $provider = $this->_createPriceTableProvider($type);

        try {
            $priceTable = PriceTable::fromCsv((string)$this->request->getRequiredBodyParam('csv'));

            // Also checks each row's service against the provider's
            $provider->createPriceTable(array_map(fn(PriceTableRow $row) => [
                'service' => $row->getService(),
                'countries' => $row->getCountries(),
                'maxWeight' => $row->getMaxWeight(),
                'price' => $row->getPrice(),
                'extraWeightPrice' => $row->getExtraWeightPrice(),
            ], $priceTable->getRows()));
        } catch (InvalidArgumentException $e) {
            return $this->asFailure(Craft::t('postie', 'Couldn’t import the price table. {message}', [
                'message' => $e->getMessage(),
            ]));
        }

        $rows = [];

        foreach ($priceTable->getRows() as $row) {
            $rows[] = [
                'service' => $row->getService(),
                'countries' => implode(' ', $row->getCountries()),
                'maxWeight' => (string)$row->getMaxWeight(),
                'price' => (string)$row->getPrice(),
                'extraWeightPrice' => $row->getExtraWeightPrice() === null ? '' : (string)$row->getExtraWeightPrice(),
            ];
        }

        $provider->priceTable = $rows;

        $view = $this->getView();

        // Rendered in the same namespace as the provider's other settings, so the imported rows save with them
        $html = $view->namespaceInputs(function() use ($view, $provider) {
            return $view->renderTemplate('postie/providers/_price-table', [
                'provider' => $provider,
            ]);
        }, 'types[' . $type . ']');

        return $this->asSuccess(Craft::t('postie', 'Imported {count, plural, =1{one price} other{# prices}}. Save the provider to keep them.', [
            'count' => count($rows),
        ]), [
            'html' => $html,
            'headHtml' => $view->getHeadHtml(),
            'bodyHtml' => $view->getBodyHtml(),
        ]);
    }

    /**
     * Writes a provider's price table, as currently entered on its settings page, as CSV.
     */
    public function actionExportPriceTable(): Response
    {
        $this->requirePostRequest();
        $this->requireAcceptsJson();

        $type = (string)$this->request->getRequiredBodyParam('type');
        $provider = $this->_createPriceTableProvider($type);
        $rows = $this->request->getBodyParam('types.' . $type . '.priceTable');
        $provider->priceTable = is_array($rows) ? $rows : [];

        try {
            $csv = $provider->createPriceTable($provider->getPriceTableRows())->toCsv();
        } catch (InvalidArgumentException $e) {
            return $this->asFailure(Craft::t('postie', 'Couldn’t export the price table. {message}', [
                'message' => $e->getMessage(),
            ]));
        }

        return $this->asJson([
            'csv' => $csv,
            'filename' => trim(strtolower(preg_replace('/[^A-Za-z0-9]+/', '-', $provider::displayName())), '-') . '-price-table.csv',
        ]);
    }


    // Private Methods
    // =========================================================================

    private function _createPriceTableProvider(string $type): ProviderInterface
    {
        if (!in_array($type, Postie::$plugin->getProviders()->getRegisteredProviders(), true) || !$type::supportsPriceTable()) {
            throw new BadRequestHttpException("Invalid provider type: $type");
        }

        return Postie::$plugin->getProviders()->createProvider($type);
    }

    private function _getProviderFromPost(): array
    {
        $providerId = (int)$this->request->getParam('id');
        $type = $this->request->getParam('type');
        $settings = $this->request->getParam('types.' . $type, []);
        $services = ArrayHelper::remove($settings, 'services') ?? [];
        $boxSizes = ArrayHelper::remove($settings, 'boxSizes') ?? [];

        // Normalize the settings a bit more
        $services = $services === '' ? [] : $services;
        $boxSizes = $boxSizes === '' ? [] : $boxSizes;

        // Reordered box rows post with their original keys, and project config sorts by key, so re-key them in the
        // posted order to keep it.
        if (is_array($boxSizes)) {
            $boxSizes = array_values($boxSizes);
        }

        if (($settings['priceTable'] ?? null) === '') {
            $settings['priceTable'] = [];
        }

        return [
            'id' => $providerId ?: null,
            'name' => $this->request->getParam('name'),
            'handle' => $this->request->getParam('handle'),
            'type' => $type,
            'enabled' => (bool)$this->request->getParam('enabled'),
            'isProduction' => (bool)$this->request->getParam('isProduction'),
            'markUpRate' => $this->request->getParam('markUpRate') ?: 0,
            'markUpBase' => $this->request->getParam('markUpBase'),
            'restrictServices' => $this->request->getParam('restrictServices'),
            'services' => $services,
            'packingMethod' => $this->request->getParam('packingMethod'),
            'boxSizes' => $boxSizes,
            'settings' => $settings,
        ];
    }

    /**
     * Sets the testing addresses to save from the Rates Testing form. The form always posts both addresses, so only
     * keep ones that were changed. Otherwise, saving any provider would save its built-in addresses too.
     */
    private function _populateTestingAddresses(ProviderInterface $provider, ProviderInterface $savedProvider): void
    {
        $isSameType = get_class($provider) === get_class($savedProvider);
        $shownAddresses = $savedProvider->getTestingAddresses();

        // These can depend on other settings, such as Amazon Shipping's business, which may be changing in this save
        $builtInAddresses = [
            'from' => $provider->getTestingOriginAddress(),
            'to' => $provider->getTestingDestinationAddress(),
        ];

        foreach (['from' => 'testingOriginAddress', 'to' => 'testingDestinationAddress'] as $key => $property) {
            $postedAddress = $this->request->getParam("rateTest.$key");
            $values = is_array($postedAddress) ? TestingHelper::getAddressValues($postedAddress) : null;

            if ($values === null || $values === TestingHelper::getAddressValues($shownAddresses[$key])) {
                // Unchanged, so keep what's saved. A different carrier starts again from its own built-in addresses.
                $provider->$property = $isSameType ? $savedProvider->$property : [];
            } elseif (implode('', $values) === '' || $values === TestingHelper::getAddressValues($builtInAddresses[$key])) {
                $provider->$property = [];
            } else {
                $provider->$property = $values;
            }
        }
    }

    private function _validateTestPayload(array $payload): bool
    {
        $attributes = [
            'from.addressLine1',
            'from.locality',
            'from.postalCode',
            'from.countryCode',

            'to.addressLine1',
            'to.locality',
            'to.postalCode',
            'to.countryCode',

            'width',
            'length',
            'height',
            'weight',
        ];

        foreach ($attributes as $attribute) {
            if (!ArrayHelper::getValue($payload, $attribute)) {
                return false;
            }
        }

        return true;
    }
}
