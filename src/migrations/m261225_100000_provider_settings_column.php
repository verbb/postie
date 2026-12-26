<?php
namespace verbb\postie\migrations;

use craft\db\Migration;

class m261225_100000_provider_settings_column extends Migration
{
    // Public Methods
    // =========================================================================

    public function safeUp(): bool
    {
        // A long price table doesn't fit in MySQL's `text`, which holds 64 KB
        $this->alterColumn('{{%postie_providers}}', 'settings', $this->longText());

        return true;
    }

    public function safeDown(): bool
    {
        echo "m261225_100000_provider_settings_column cannot be reverted.\n";

        return false;
    }
}
