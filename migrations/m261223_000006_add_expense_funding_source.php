<?php
use yii\db\Migration;

class m261223_000006_add_expense_funding_source extends Migration
{
    public function safeUp()
    {
        $columns = $this->db->schema->getTableSchema('{{%expenses}}', true)->columns;
        if (!isset($columns['funding_source'])) $this->addColumn('{{%expenses}}', 'funding_source', $this->string(20)->notNull()->defaultValue('units'));
    }

    public function safeDown()
    {
        $columns = $this->db->schema->getTableSchema('{{%expenses}}', true)->columns;
        if (isset($columns['funding_source'])) $this->dropColumn('{{%expenses}}', 'funding_source');
    }
}
