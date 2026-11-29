<?php
namespace verbb\postie\controllers;

use verbb\postie\Postie;

use Craft;
use craft\web\Controller;

use Exception;

class ProvidersController extends Controller
{
    // Properties
    // =========================================================================

    protected $allowAnonymous = ['check-connection'];


    // Public Methods
    // =========================================================================

    public function actionCheckConnection()
    {
        $this->requirePostRequest();

        $request = Craft::$app->getRequest();
        $providerHandle = $request->getParam('providerHandle');

        // This action stays anonymous so the check can run from cron. Provider settings are resolved as environment
        // variables and carrier errors can include request URLs, so only admins can test unsaved settings or see the
        // error detail. Everyone else tests the saved settings and gets a generic error.
        $isAdmin = Craft::$app->getUser()->getIsAdmin();

        if (!$providerHandle) {
            return $this->asErrorJson(Craft::t('postie', 'Unknown provider: “{handle}”', ['handle' => $providerHandle]));
        }

        $provider = Postie::$plugin->getProviders()->getProviderByHandle($providerHandle);

        if (!$provider) {
            return $this->asErrorJson(Craft::t('postie', 'Unknown provider: “{handle}”', ['handle' => $providerHandle]));
        }

        if (!$provider->supportsConnection()) {
            return $this->asErrorJson(Craft::t('postie', '“{handle}” does not support connection.', ['handle' => $providerHandle]));
        }

        // Populate the provider with the unsaved settings from the CP form
        if ($isAdmin) {
            $provider->setAttributes($request->getParam('settings'), false);
        }

        try {
            // Check to see if it's valid. Exceptions help to provide errors nicely
            return $this->asJson([
                'success' => $provider->checkConnection(false),
            ]);
        } catch (Exception $e) {
            if ($isAdmin) {
                return $this->asErrorJson($e->getMessage());
            }

            Postie::error($e->getMessage());

            return $this->asErrorJson(Craft::t('postie', 'Unable to connect to the provider.'));
        }
    }
}
