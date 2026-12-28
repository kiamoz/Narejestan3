<?php
namespace app\components;

use Yii;

class CashLedger
{
    /** Call inside an active database transaction. Amount is positive for income and negative for expenses. */
    public static function post(int $amount, string $kind, string $sourceType, string $description, ?int $sourceId = null, ?int $unitId = null, ?int $createdBy = null): int
    {
        if (!in_array($kind, ['income', 'expense', 'adjustment'], true)) throw new \InvalidArgumentException('Invalid cash transaction kind.');
        $balance = Yii::$app->db->createCommand('SELECT `value` FROM `settings` WHERE `key`=:key FOR UPDATE')->bindValue(':key', 'cash_balance')->queryScalar();
        $current = $balance === false ? 0 : (int)$balance;
        $newBalance = $current + $amount;
        if ($newBalance < 0) throw new \DomainException('Cash balance cannot be negative.');
        if ($balance === false) Yii::$app->db->createCommand()->insert('settings', ['key'=>'cash_balance', 'value'=>(string)$newBalance])->execute();
        else Yii::$app->db->createCommand()->update('settings', ['value'=>(string)$newBalance], ['key'=>'cash_balance'])->execute();
        Yii::$app->db->createCommand()->insert('cash_transactions', [
            'kind'=>$kind, 'source_type'=>$sourceType, 'source_id'=>$sourceId, 'unit_id'=>$unitId,
            'amount'=>$amount, 'balance_after'=>$newBalance, 'description'=>$description,
            'created_by'=>$createdBy, 'created_at'=>date('Y-m-d H:i:s'),
        ])->execute();
        return $newBalance;
    }
}
