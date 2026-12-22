<?php

namespace Apogee\Website404Redirects\migrations;

use craft\db\Migration;

/**
 * Install migration. If the Laravel package's table already exists, it is left intact.
 */
class Install extends Migration
{
    public function safeUp(): bool
    {
        if ($this->db->tableExists('{{%website_404_redirects}}')) {
            return true;
        }

        $this->createTable('{{%website_404_redirects}}', [
            'id' => $this->primaryKey(),
            'path' => $this->string(512)->notNull(),
            'hitCount' => $this->integer()->notNull()->defaultValue(0),
            'firstSeenAt' => $this->dateTime(),
            'lastSeenAt' => $this->dateTime(),
            'redirectTo' => $this->string(2048),
            'redirectStatus' => $this->smallInteger()->notNull()->defaultValue(301),
            'isIgnored' => $this->boolean()->notNull()->defaultValue(false),
            'notes' => $this->text(),
            'lastReferer' => $this->string(2048),
            'createdBy' => $this->integer(),
            'updatedBy' => $this->integer(),
            'dateCreated' => $this->dateTime()->notNull(),
            'dateUpdated' => $this->dateTime()->notNull(),
            'uid' => $this->uid(),
        ]);

        $this->createIndex(null, '{{%website_404_redirects}}', ['path'], true);
        $this->createIndex(null, '{{%website_404_redirects}}', ['hitCount'], false);
        $this->createIndex(null, '{{%website_404_redirects}}', ['lastSeenAt'], false);

        return true;
    }

    public function safeDown(): bool
    {
        $this->dropTableIfExists('{{%website_404_redirects}}');

        return true;
    }
}
