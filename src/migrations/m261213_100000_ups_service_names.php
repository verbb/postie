<?php
namespace verbb\postie\migrations;

use verbb\postie\providers\UPS;
use verbb\postie\services\Providers;

use Craft;
use craft\db\Migration;

class m261213_100000_ups_service_names extends Migration
{
    // Constants
    // =========================================================================

    /**
     * The names saved for each service when Postie renumbered UPS's service codes. Some are right for some countries.
     */
    private const RENUMBERED_NAMES = [
        '01' => 'UPS Next Day Air',
        '02' => 'UPS 2nd Day Air',
        '07' => 'UPS Worldwide Express',
        '08' => 'UPS Worldwide Expedited',
        '11' => 'UPS Express Early',
        '12' => 'UPS Worldwide Express Plus',
        '13' => 'UPS Express Saver',
        '14' => 'UPS Access Point Economy',
        '17' => 'UPS Worldwide Saver',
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

        $serviceList = null;

        // Customers see the saved names at checkout, and saving the provider again keeps them. Replace the ones that are
        // still exactly what Postie saved with UPS's name for the store's country. Names that were changed are left alone,
        // and so are the switches and shipping categories, as only the merchant knows which services they meant to offer.
        foreach ($projectConfig->get(Providers::CONFIG_PROVIDERS_KEY) ?? [] as $uid => $provider) {
            if (!is_a($provider['type'] ?? '', UPS::class, true)) {
                continue;
            }

            $services = $provider['services'] ?? [];
            $changed = false;

            foreach (self::RENUMBERED_NAMES as $code => $name) {
                if (!is_array($services[$code] ?? null) || ($services[$code]['name'] ?? null) !== $name) {
                    continue;
                }

                $serviceList ??= UPS::getServiceList();

                $newName = $serviceList[$code] ?? null;

                if ($newName === $name) {
                    continue;
                }

                if ($newName !== null) {
                    $services[$code]['name'] = $newName;
                } else {
                    // UPS can return `17`, but it isn't in the list. Without a saved name, checkout shows UPS's own.
                    unset($services[$code]['name']);
                }

                $changed = true;
            }

            if ($changed) {
                $projectConfig->set(Providers::CONFIG_PROVIDERS_KEY . ".$uid.services", $services, 'Correct the UPS service names for an existing provider');
            }
        }

        return true;
    }

    public function safeDown(): bool
    {
        echo "m261213_100000_ups_service_names cannot be reverted.\n";

        return false;
    }
}
