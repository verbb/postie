<?php
namespace verbb\postie\controllers;

use verbb\postie\Postie;

use Craft;
use craft\web\Controller;

use craft\commerce\records\ShippingRuleCategory;

use yii\web\Response;

class ShippingMethodsController extends Controller
{
    // Public Methods
    // =========================================================================

    public function beforeAction($action): bool
    {
        if (!parent::beforeAction($action)) {
            return false;
        }

        $this->requireCpRequest();

        // Only the established read-only action remains available in read-only environments.
        $this->requireAdmin($action->id !== 'edit');

        return true;
    }

    public function actionEdit(string $providerHandle, string $serviceHandle): Response
    {
        $provider = Postie::$plugin->getProviders()->getProviderByHandle($providerHandle);

        $shippingMethod = Postie::$plugin->getProviders()->getShippingMethodForService($provider, $serviceHandle);

        $categoryShippingOptions = [
            ['label' => Craft::t('commerce', 'Allow'), 'value' => ShippingRuleCategory::CONDITION_ALLOW],
            ['label' => Craft::t('commerce', 'Disallow'), 'value' => ShippingRuleCategory::CONDITION_DISALLOW],
            ['label' => Craft::t('commerce', 'Require'), 'value' => ShippingRuleCategory::CONDITION_REQUIRE],
        ];

        return $this->renderTemplate('postie/shipping-methods/_edit', [
            'provider' => $provider,
            'serviceHandle' => $serviceHandle,
            'shippingMethod' => $shippingMethod,
            'categoryShippingOptions' => $categoryShippingOptions,
        ]);
    }

    public function actionSave(): ?Response
    {
        $this->requirePostRequest();

        $providerHandle = $this->request->getRequiredParam('providerHandle');
        $provider = Postie::$plugin->getProviders()->getProviderByHandle($providerHandle);

        $name = $this->request->getParam('name');
        $handle = $this->request->getParam('handle');
        $enabled = $this->request->getBodyParam('enabled');
        $shippingCategories = $this->request->getParam('shippingCategories');

        $serviceSettings = $provider->services[$handle] ?? [];

        $provider->services[$handle] = array_merge($serviceSettings, [
            'name' => $name,
            'handle' => $handle,
            'enabled' => $enabled,
            'shippingCategories' => $shippingCategories,
        ]);

        if (!Postie::$plugin->getProviders()->saveProvider($provider)) {
            // The whole provider is validated, so the problem may be on another page, such as its price table
            $errors = $provider->getFirstErrors();

            $this->setFailFlash(implode(' ', array_filter([Craft::t('postie', 'Couldn’t save shipping method.'), reset($errors)])));

            return null;
        }

        return $this->redirectToPostedUrl();
    }
}
