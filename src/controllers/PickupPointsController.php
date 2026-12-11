<?php
namespace verbb\postie\controllers;

use verbb\postie\Postie;
use verbb\postie\helpers\PickupPointHelper;

use Craft;
use craft\web\Controller;

use yii\web\Response;

use craft\commerce\Plugin as Commerce;

class PickupPointsController extends Controller
{
    // Properties
    // =========================================================================

    protected array|bool|int $allowAnonymous = ['save' => self::ALLOW_ANONYMOUS_LIVE];


    // Public Methods
    // =========================================================================

    /**
     * Saves the customer's chosen pickup point for the current cart, or removes it when `pickupPointId` is blank.
     * Only points Postie has shown for the cart can be chosen, so their details come from the carrier.
     */
    public function actionSave(): ?Response
    {
        $this->requirePostRequest();
        $this->requireSiteRequest();

        $cart = Commerce::getInstance()->getCarts()->getCart();
        $providerHandle = (string)$this->request->getRequiredBodyParam('providerHandle');
        $pickupPointId = trim((string)$this->request->getBodyParam('pickupPointId', ''));
        $address = $this->request->getBodyParam('address');

        $pickupPointsService = Postie::$plugin->getPickupPoints();
        $provider = Postie::$plugin->getProviders()->getProviderByHandle($providerHandle);

        if (!$cart->id) {
            return $this->asFailure(Craft::t('postie', 'Add items to your cart before choosing a pickup point.'));
        }

        if (!$provider || !$provider->getEnabled() || !$provider::supportsPickupPoints()) {
            return $this->asFailure(Craft::t('postie', 'This shipping provider doesn’t deliver to pickup points.'));
        }

        if ($pickupPointId === '') {
            $pickupPointsService->savePickupPointForOrder($cart, $provider, null);

            return $this->asSuccess(Craft::t('postie', 'Pickup point removed.'));
        }

        $pickupPoint = $pickupPointsService->findPickupPointForOrder($cart, $provider, $pickupPointId, [
            'address' => is_array($address) ? $address : [],
        ]);

        if (!$pickupPoint) {
            return $this->asFailure(Craft::t('postie', 'That pickup point couldn’t be found. Search for pickup points again and choose one.'));
        }

        if (!$pickupPointsService->savePickupPointForOrder($cart, $provider, $pickupPoint)) {
            return $this->asFailure(Craft::t('postie', 'Couldn’t save the pickup point.'));
        }

        return $this->asSuccess(Craft::t('postie', 'Pickup point saved.'), [
            'pickupPoint' => PickupPointHelper::toArray($pickupPoint),
        ]);
    }
}
