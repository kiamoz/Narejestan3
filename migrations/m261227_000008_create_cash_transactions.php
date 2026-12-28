<?php
use yii\db\Migration;

class m261227_000008_create_cash_transactions extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%cash_transactions}}', [
            'id'=>$this->primaryKey(),
            'kind'=>$this->string(20)->notNull(),
            'source_type'=>$this->string(40)->notNull(),
            'source_id'=>$this->integer()->null(),
            'unit_id'=>$this->integer()->null(),
            'amount'=>$this->bigInteger()->notNull(),
            'balance_after'=>$this->bigInteger()->notNull(),
            'description'=>$this->string(255)->notNull(),
            'created_by'=>$this->integer()->null(),
            'created_at'=>$this->dateTime()->notNull(),
        ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        $this->createIndex('idx_cash_transactions_created', '{{%cash_transactions}}', ['created_at','id']);
        $this->createIndex('idx_cash_transactions_source', '{{%cash_transactions}}', ['source_type','source_id']);
    }

    public function safeDown()
    {
        $this->dropTable('{{%cash_transactions}}');
    }
}
