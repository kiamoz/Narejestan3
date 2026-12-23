<?php
use yii\db\Migration;

class m261223_000003_add_expense_share_paid_amount extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%expense_shares}}', 'paid_amount', $this->bigInteger()->notNull()->defaultValue(0));
    }

    public function safeDown()
    {
        $this->dropColumn('{{%expense_shares}}', 'paid_amount');
    }
}
