<?php
namespace verbb\postie\migrations;

use verbb\postie\providers\RoyalMail;
use verbb\postie\services\Providers;

use Craft;
use craft\db\Migration;

class m261212_100000_royal_mail_compensation extends Migration
{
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

        // Check Compensation is on by default, but had no effect while every package was sent with a value of 0. Now that
        // packages have a value, turn it off for existing providers, so they don't stop offering services at checkout.
        foreach ($projectConfig->get(Providers::CONFIG_PROVIDERS_KEY) ?? [] as $uid => $provider) {
            if (!is_a($provider['type'] ?? '', RoyalMail::class, true)) {
                continue;
            }

            $projectConfig->set(Providers::CONFIG_PROVIDERS_KEY . ".$uid.settings.checkCompensation", false, 'Turn off Check Compensation for an existing Royal Mail provider');
        }

        return true;
    }

    public function safeDown(): bool
    {
        echo "m261212_100000_royal_mail_compensation cannot be reverted.\n";

        return false;
    }
}
