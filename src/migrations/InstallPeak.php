<?php

namespace QD\commerce\peakwms\migrations;

use Craft;
use craft\db\Migration;
use QD\peakwms\plugin\Table;

class InstallPeak extends Migration
{
    public function safeUp()
    {
        $this->createTables();
        $this->createIndexes();

        return true;
    }

    public function safeDown()
    {
        $this->dropTables();
        $this->dropProjectConfig();

        return true;
    }

    protected function createTables()
    {
        $this->createTable(Table::INFO, [
            'id' => $this->primaryKey(),
            'key' => $this->string()->notNull(),
            'value' => $this->string()->notNull(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
        ]);
    }

    /**
     * Drop the tables
     *
     * @return void
     */
    protected function dropTables()
    {
        $this->dropTableIfExists(Table::INFO);

        return null;
    }

    /**
     * Deletes the project config entry.
     */
    protected function dropProjectConfig()
    {
        Craft::$app->projectConfig->remove('commerce-peakwms');
    }
}
