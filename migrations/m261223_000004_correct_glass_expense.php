<?php
use yii\db\Migration;

class m261223_000004_correct_glass_expense extends Migration
{
    public function safeUp()
    {
        $expenseId = (new \yii\db\Query())->select('id')->from('{{%expenses}}')->where(['year' => 1405, 'title' => 'هزینهٔ شیشهٔ راهرو'])->scalar();
        if (!$expenseId) return;
        $this->update('{{%expenses}}', [
            'amount' => 64000000,
            'description' => 'هزینهٔ شیشهٔ راهرو؛ سهم مساوی هر واحد ۸٬۰۰۰٬۰۰۰ ریال.',
            'source_note' => 'جمع هزینه ۶۴٬۰۰۰٬۰۰۰ ریال؛ پنج واحد ۱، ۲، ۴، ۷ و ۸ پرداخت کرده‌اند.',
        ], ['id' => $expenseId]);
        foreach (range(1, 8) as $unit) {
            $paid = in_array($unit, [1, 2, 4, 7, 8], true) ? 8000000 : 0;
            $this->update('{{%expense_shares}}', ['amount' => 8000000, 'paid_amount' => $paid], ['expense_id' => $expenseId, 'unit_id' => $unit]);
        }
    }

    public function safeDown()
    {
        throw new \yii\db\NotSupportedException('This correction is tied to the historical receipt and cannot be safely reversed.');
    }
}
