<?php
use yii\db\Migration;

class m260101_000001_create_building_tables extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%unit}}', ['id' => $this->primaryKey(), 'number' => $this->tinyInteger()->notNull()->unique(), 'resident_name' => $this->string(120)->notNull()]);
        $this->createTable('{{%users}}', ['id' => $this->primaryKey(), 'username' => $this->string(80)->notNull()->unique(), 'display_name' => $this->string(120)->null(), 'password_hash' => $this->string()->notNull(), 'auth_key' => $this->string(64)->notNull(), 'role' => "ENUM('admin','resident') NOT NULL DEFAULT 'resident'", 'unit_id' => $this->integer()->null(), 'active' => $this->boolean()->notNull()->defaultValue(1), 'must_change_password' => $this->boolean()->notNull()->defaultValue(0), 'created_at' => $this->dateTime()->notNull()]);
        $this->addForeignKey('fk_users_unit', '{{%users}}', 'unit_id', '{{%unit}}', 'id', 'SET NULL', 'CASCADE');
        $this->createTable('{{%settings}}', ['key' => $this->string(80)->notNull()->primaryKey(), 'value' => $this->string(255)->notNull()]);
        $this->createTable('{{%monthly_dues}}', ['id' => $this->primaryKey(), 'unit_id' => $this->integer()->notNull(), 'year' => $this->smallInteger()->notNull(), 'month' => $this->tinyInteger()->notNull(), 'amount' => $this->bigInteger()->notNull(), 'status' => "ENUM('unpaid','paid','unrecorded') NOT NULL DEFAULT 'unpaid'", 'paid_at' => $this->dateTime()->null(), 'source_note' => $this->string(255)->null()]);
        $this->createIndex('uq_due_period', '{{%monthly_dues}}', ['unit_id','year','month'], true);
        $this->addForeignKey('fk_due_unit', '{{%monthly_dues}}', 'unit_id', '{{%unit}}', 'id', 'CASCADE');
        $this->createTable('{{%payments}}', ['id' => $this->primaryKey(), 'unit_id' => $this->integer()->notNull(), 'year' => $this->smallInteger()->notNull(), 'month' => $this->tinyInteger()->notNull(), 'amount' => $this->bigInteger()->notNull(), 'receipt_path' => $this->string(160)->notNull(), 'status' => "ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending'", 'submitted_at' => $this->dateTime()->notNull(), 'reviewed_at' => $this->dateTime()->null(), 'reviewed_by' => $this->integer()->null()]);
        $this->addForeignKey('fk_payment_unit', '{{%payments}}', 'unit_id', '{{%unit}}', 'id', 'CASCADE');
        $this->createTable('{{%expenses}}', ['id' => $this->primaryKey(), 'title' => $this->string(180)->notNull(), 'amount' => $this->bigInteger()->notNull(), 'year' => $this->smallInteger()->notNull(), 'month' => $this->tinyInteger()->null(), 'funding_source' => $this->string(20)->notNull()->defaultValue('units'), 'description' => $this->text()->null(), 'source_note' => $this->string(255)->null(), 'created_by' => $this->integer()->null(), 'created_at' => $this->dateTime()->null()]);
        $this->createTable('{{%expense_shares}}', ['id' => $this->primaryKey(), 'expense_id' => $this->integer()->notNull(), 'unit_id' => $this->integer()->notNull(), 'amount' => $this->bigInteger()->notNull(), 'paid_amount' => $this->bigInteger()->notNull()->defaultValue(0)]);
        $this->addForeignKey('fk_share_expense', '{{%expense_shares}}', 'expense_id', '{{%expenses}}', 'id', 'CASCADE');
        $this->addForeignKey('fk_share_unit', '{{%expense_shares}}', 'unit_id', '{{%unit}}', 'id', 'CASCADE');
        $names = ['خانم مافی','آقای احسانی','خانم کریمیان','آقای اسلامی','آقای مظفری','آقای رجی','آقای سیری','آقای ماحوزی'];
        foreach ($names as $i => $name) $this->insert('{{%unit}}', ['number' => $i + 1, 'resident_name' => $name]);
        $this->insert('{{%settings}}', ['key' => 'monthly_charge', 'value' => '15000000']);
        $this->insert('{{%settings}}', ['key' => 'cash_balance', 'value' => '0']);
        $paidThrough=[1=>8,2=>9,3=>6,4=>10,5=>9,6=>9,7=>6,8=>9];
        $monthAmounts=[1=>15000000,2=>15000000,3=>10000000,4=>10000000,5=>20000000,6=>15000000,7=>15000000,8=>15000000,9=>15000000,10=>15000000,11=>15000000,12=>15000000];
        for ($m=1;$m<=12;$m++) foreach (range(1,8) as $unit) {
            $paid=$m<=2 || ($m>=3 && $m<=$paidThrough[$unit]);
            $note=null;
            if ($m===1) $note='پرداخت شارژ فروردین طبق اعلام مدیر ثبت شد.';
            elseif ($m===2) $note='پرداخت شارژ اردیبهشت طبق اعلام مدیر ثبت شد.';
            elseif ($m===3 && in_array($unit,[4,5,6,8],true)) $note='در جدول پیوست نوشته شده مبلغ خرداد به حساب صندوق قبلی واریز شده بود.';
            elseif ($paid) $note='ثبت‌شده طبق گزارش شارژ ساختمان سال ۱۴۰۵ پیوست.';
            $this->insert('{{%monthly_dues}}',['unit_id'=>$unit,'year'=>1405,'month'=>$m,'amount'=>$monthAmounts[$m],'status'=>$paid?'paid':'unpaid','source_note'=>$note]);
        }
        $this->insert('{{%expenses}}',['title'=>'هزینهٔ شیشهٔ راهرو','amount'=>64000000,'year'=>1405,'month'=>null,'description'=>'هزینهٔ شیشهٔ راهرو طبق ثبت تاریخی پیوست.','source_note'=>'هزینه به‌طور مساوی بین هر ۸ واحد تقسیم شد؛ سهم هر واحد ۸٬۰۰۰٬۰۰۰ ریال.','created_by'=>null,'created_at'=>null]);
        $expenseId=$this->db->getLastInsertID();
        foreach (range(1,8) as $unit) $this->insert('{{%expense_shares}}',['expense_id'=>$expenseId,'unit_id'=>$unit,'amount'=>8000000,'paid_amount'=>in_array($unit,[1,2,4,7,8],true)?8000000:0]);
    }
    public function safeDown() { $this->dropTable('{{%expense_shares}}'); $this->dropTable('{{%expenses}}'); $this->dropTable('{{%payments}}'); $this->dropTable('{{%monthly_dues}}'); $this->dropTable('{{%settings}}'); $this->dropTable('{{%users}}'); $this->dropTable('{{%unit}}'); }
}
