<?php
namespace app\controllers;

use Yii;

class ExpenseController extends BaseController
{
    public function actionSharePayment()
    {
        if (Yii::$app->user->isGuest || Yii::$app->user->identity->role !== 'admin') throw new \yii\web\ForbiddenHttpException();
        if (!Yii::$app->request->isPost) return $this->redirect(['site/index']);
        $shareId = filter_var(Yii::$app->request->post('share_id'), FILTER_VALIDATE_INT);
        $amount = filter_var(Yii::$app->request->post('amount'), FILTER_VALIDATE_INT);
        if (!$shareId || !$amount || $amount < 1) {
            Yii::$app->session->setFlash('error', 'مبلغ پرداخت سهم معتبر نیست.');
            return $this->redirect(['site/index']);
        }
        $tx = Yii::$app->db->beginTransaction();
        try {
            $share = Yii::$app->db->createCommand('SELECT * FROM `expense_shares` WHERE `id`=:id FOR UPDATE')->bindValue(':id', (int)$shareId)->queryOne();
            if (!$share || $amount > max(0, (int)$share['amount'] - (int)$share['paid_amount'])) {
                $tx->rollBack();
                Yii::$app->session->setFlash('error', 'مبلغ از ماندهٔ سهم این واحد بیشتر است یا سهم پیدا نشد.');
                return $this->redirect(['site/index']);
            }
            $balance = Yii::$app->db->createCommand('SELECT `value` FROM `settings` WHERE `key`=:key FOR UPDATE')->bindValue(':key', 'cash_balance')->queryScalar();
            $newBalance = (int)$balance + (int)$amount;
            if ($balance === false) Yii::$app->db->createCommand()->insert('settings', ['key'=>'cash_balance','value'=>(string)$newBalance])->execute();
            else Yii::$app->db->createCommand()->update('settings', ['value'=>(string)$newBalance], ['key'=>'cash_balance'])->execute();
            Yii::$app->db->createCommand()->update('expense_shares', ['paid_amount'=>(int)$share['paid_amount']+(int)$amount], ['id'=>(int)$shareId])->execute();
            $tx->commit();
            Yii::$app->session->setFlash('success', 'پرداخت سهم واحد ثبت شد و مبلغ به صندوق افزوده شد.');
        } catch (\Throwable $e) { $tx->rollBack(); throw $e; }
        return $this->redirect(['site/index']);
    }

    public function actionCreate()
    {
        if (Yii::$app->user->isGuest || Yii::$app->user->identity->role !== 'admin') throw new \yii\web\ForbiddenHttpException();
        $post = Yii::$app->request->post();
        if (Yii::$app->request->isPost) {
            $units = array_values(array_unique(array_filter(array_map('intval', (array)($post['unit_ids'] ?? [])))));
            $amount = filter_var($post['amount'] ?? null, FILTER_VALIDATE_INT);
            $month = filter_var($post['month'] ?? null, FILTER_VALIDATE_INT);
            $year = (string)($post['year'] ?? ''); $title = trim((string)($post['title'] ?? ''));
            $fundingSource = (string)($post['funding_source'] ?? 'units');
            $validUnits=(new \yii\db\Query())->from('unit')->select('id')->where(['id'=>$units])->column();
            if ($amount > 0 && $month >= 1 && $month <= 12 && preg_match('/^14\d{2}$/', $year) && $title !== '' && in_array($fundingSource, ['cash', 'units'], true) && ($fundingSource === 'cash' || ($units && count($validUnits)===count($units)))) {
                $tx = Yii::$app->db->beginTransaction();
                try {
                    if ($fundingSource === 'cash') {
                        $balance = Yii::$app->db->createCommand('SELECT `value` FROM `settings` WHERE `key` = :key FOR UPDATE')->bindValue(':key', 'cash_balance')->queryScalar();
                        $balance = max(0, (int)$balance);
                        if ($amount > $balance) {
                            $tx->rollBack();
                            Yii::$app->session->setFlash('error', 'موجودی صندوق برای این هزینه کافی نیست. ماندهٔ فعلی: ' . number_format($balance) . ' ریال.');
                            return $this->redirect(['site/index']);
                        }
                        Yii::$app->db->createCommand()->update('settings', ['value' => (string)($balance - $amount)], ['key' => 'cash_balance'])->execute();
                    }
                    Yii::$app->db->createCommand()->insert('expenses', ['title' => mb_substr($title, 0, 180), 'amount' => $amount, 'year' => (int)$year, 'month' => $month, 'funding_source' => $fundingSource, 'description' => trim((string)($post['description'] ?? '')), 'created_by' => Yii::$app->user->id, 'created_at' => date('Y-m-d H:i:s')])->execute();
                    if ($fundingSource === 'units') {
                        $id = Yii::$app->db->getLastInsertID(); $base = intdiv($amount, count($units)); $remainder = $amount % count($units);
                        foreach ($units as $i => $unitId) Yii::$app->db->createCommand()->insert('expense_shares', ['expense_id' => $id, 'unit_id' => $unitId, 'amount' => $base + ($i < $remainder ? 1 : 0)])->execute();
                    }
                    $tx->commit(); Yii::$app->session->setFlash('success', $fundingSource === 'cash' ? 'هزینه ثبت شد و مبلغ از صندوق کسر شد.' : 'هزینه و سهم واحدهای انتخاب‌شده ثبت شد.');
                } catch (\Throwable $e) { $tx->rollBack(); throw $e; }
            } else Yii::$app->session->setFlash('error', $fundingSource === 'cash' ? 'عنوان، مبلغ و ماه هزینه را بررسی کنید.' : 'عنوان، مبلغ، ماه و حداقل یک واحد را بررسی کنید.');
        }
        return $this->redirect(['site/index']);
    }
}
