<?php
use yii\db\Migration;

class m261223_000002_add_first_login_password_change extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%users}}', 'must_change_password', $this->boolean()->notNull()->defaultValue(0));
    }

    public function safeDown()
    {
        $this->dropColumn('{{%users}}', 'must_change_password');
    }
}
