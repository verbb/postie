<?php
namespace verbb\postie\migrations;

use craft\db\Migration;

class m261212_000000_rate_pickup_points extends Migration
{
    // Public Methods
    // =========================================================================

    public function safeUp(): bool
    {
        // The pickup point a customer chose at checkout, with its ID, name and address
        if (!$this->db->columnExists('{{%postie_rates}}', 'pickupPoint')) {
            $this->addColumn('{{%postie_rates}}', 'pickupPoint', $this->text()->after('errors'));
        }

        return true;
    }

    public function safeDown(): bool
    {
        echo "m261212_000000_rate_pickup_points cannot be reverted.\n";

        return false;
    }
}
