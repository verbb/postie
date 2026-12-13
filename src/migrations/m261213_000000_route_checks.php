<?php
namespace verbb\postie\migrations;

use Craft;
use craft\db\Migration;

class m261213_000000_route_checks extends Migration
{
    // Constants
    // =========================================================================

    /**
     * Every default `routesChecks` list Postie has shipped with, up to the current one.
     */
    private const DEFAULT_ROUTES = [
        [
            '/{cpTrigger}/commerce/orders/\d+',
            '/shop/checkout/shipping',
        ],
        [
            '/{cpTrigger}/commerce/orders/\d+',
            '/shop/shipping',
            '/shop/checkout/shipping',
        ],
        [
            '/{cpTrigger}/commerce/orders/\d+',
            '{actionTrigger}/commerce/orders/refresh',
            '/shop/shipping',
            '/shop/checkout/shipping',
        ],
        [
            '/{cpTrigger}/commerce/orders/\d+',
            '/{actionTrigger}/commerce/orders/refresh',
            '/shop/shipping',
            '/shop/checkout/shipping',
        ],
    ];


    // Public Methods
    // =========================================================================

    public function safeUp(): bool
    {
        // Don't make the same config changes twice
        $projectConfig = Craft::$app->getProjectConfig();
        $schemaVersion = $projectConfig->get('plugins.postie.schemaVersion', true);

        if (version_compare($schemaVersion, '3.0.1', '>=')) {
            return true;
        }

        // Saving the General settings used to store every setting, including the default routes at the time, so routes
        // added to the defaults later never applied. The control panel can't edit routes, so a stored list that matches
        // one of those defaults wasn't chosen by anyone. Any other list is left alone.
        $path = 'plugins.postie.settings.routesChecks';

        if (in_array($projectConfig->get($path), self::DEFAULT_ROUTES, true)) {
            $projectConfig->remove($path, 'Remove the stored default route checks, so the current defaults apply');
        }

        return true;
    }

    public function safeDown(): bool
    {
        echo "m261213_000000_route_checks cannot be reverted.\n";

        return false;
    }
}
