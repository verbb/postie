<?php
namespace verbb\postie\migrations;

use verbb\postie\providers\Bring;
use verbb\postie\services\Providers;

use Craft;
use craft\db\Migration;

class m261225_000000_bring_service_names extends Migration
{
    // Constants
    // =========================================================================

    /**
     * The names saved for each service before Postie 5.2.0, which were the wrong way around, and the right ones.
     */
    private const SWAPPED_NAMES = [
        '3570' => ['Pakke i postkassen', 'Pakke i postkassen (sporbar)'],
        '3584' => ['Pakke i postkassen (sporbar)', 'Pakke i postkassen'],
    ];


    // Public Methods
    // =========================================================================

    public function safeUp(): bool
    {
        // Don't make the same config changes twice
        $projectConfig = Craft::$app->getProjectConfig();
        $schemaVersion = $projectConfig->get('plugins.postie.schemaVersion', true);

        if (version_compare($schemaVersion, '3.0.2', '>=')) {
            return true;
        }

        // Customers see the saved names at checkout, and saving the provider again keeps them. Only replace the ones that
        // are still exactly what Postie saved, so names that were changed are left alone.
        foreach ($projectConfig->get(Providers::CONFIG_PROVIDERS_KEY) ?? [] as $uid => $provider) {
            if (!is_a($provider['type'] ?? '', Bring::class, true)) {
                continue;
            }

            $services = $provider['services'] ?? [];
            $changed = false;

            foreach (self::SWAPPED_NAMES as $code => [$oldName, $newName]) {
                if (($services[$code]['name'] ?? null) === $oldName) {
                    $services[$code]['name'] = $newName;
                    $changed = true;
                }
            }

            // Set the services together, as Craft only applies the first change to a provider in a request
            if ($changed) {
                $projectConfig->set(Providers::CONFIG_PROVIDERS_KEY . ".$uid.services", $services, 'Correct the Bring service names for an existing provider');
            }
        }

        return true;
    }

    public function safeDown(): bool
    {
        echo "m261225_000000_bring_service_names cannot be reverted.\n";

        return false;
    }
}
