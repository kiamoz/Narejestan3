<?php
namespace app\controllers;

use Yii;
use app\components\CashLedger;

class ExpenseController extends BaseController
{
    public function actionSharePayment()
    {
        if (Yii::$app->user->isGuest || Yii::$app->user->identity->role !== 'admin') throw new \yii\web\ForbiddenHttpException();
        if (!Yii::$app->request->isPost) return $this->redirect(['site/index']);
        $shareId = filter_var(Yii::$app->request->post('share_id'), FILTER_VALIDATE_INT);
        if (!$shareId) {
            Yii::$app->session->setFlash('error', 'سهم پرداخت معتبر نیست.');
            return $this->redirect(['site/index']);
        }
        $tx = Yii::$app->db->beginTransaction();
        try {
            $share = Yii::$app->db->createCommand('SELECT * FROM `expense_shares` WHERE `id`=:id FOR UPDATE')->bindValue(':id', (int)$shareId)->queryOne();
            $amount = $share ? max(0, (int)$share['amount'] - (int)$share['paid_amount']) : 0;
            if (!$share || $amount < 1) {
                $tx->rollBack();
                Yii::$app->session->setFlash('error', 'مانده‌ای برای این سهم وجود ندارد یا سهم پیدا نشد.');
                return $this->redirect(['site/index']);
            }
            $details = (new \yii\db\Query())->from(['e'=>'expenses'])->innerJoin(['u'=>'unit'], 'u.id=:unit', [':unit'=>(int)$share['unit_id']])->select(['e.title','u.number'])->where(['e.id'=>(int)$share['expense_id']])->one();
            $unitNumber = $details ? (int)$details['number'] : (int)$share['unit_id'];
            $expenseTitle = $details ? $details['title'] : 'هزینه ساختمان';
            CashLedger::post((int)$amount, 'income', 'expense_share_payment', 'دریافت سهم «' . $expenseTitle . '» از واحد ' . $unitNumber, (int)$shareId, (int)$share['unit_id'], (int)Yii::$app->user->id);
            Yii::$app->db->createCommand()->update('expense_shares', ['paid_amount'=>(int)$share['paid_amount']+(int)$amount], ['id'=>(int)$shareId])->execute();
            $tx->commit();
            Yii::$app->session->setFlash('success', 'کل ماندهٔ سهم این واحد پرداخت‌شده ثبت شد و مبلغ به صندوق افزوده شد.');
        } catch (\Throwable $e) { $tx->rollBack(); throw $e; }
        return $this->redirect(['site/index']);
    }

    public function actionCancelSharePayment()
    {
        if (Yii::$app->user->isGuest || Yii::$app->user->identity->role !== 'admin') throw new \yii\web\ForbiddenHttpException();
        if (!Yii::$app->request->isPost) return $this->redirect(['site/index']);
        $transactionId = filter_var(Yii::$app->request->post('transaction_id'), FILTER_VALIDATE_INT);
        if (!$transactionId) {
            Yii::$app->session->setFlash('error', 'تراکنش پرداخت معتبر نیست.');
            return $this->redirect(['site/index']);
        }
        $tx = Yii::$app->db->beginTransaction();
        try {
            $movement = Yii::$app->db->createCommand('SELECT * FROM `cash_transactions` WHERE `id`=:id FOR UPDATE')->bindValue(':id', (int)$transactionId)->queryOne();
            if (!$movement || $movement['source_type'] !== 'expense_share_payment' || $movement['kind'] !== 'income' || time() - strtotime($movement['created_at']) > 86400 || time() < strtotime($movement['created_at'])) {
                $tx->rollBack();
                Yii::$app->session->setFlash('error', 'این پرداخت پیدا نشد یا مهلت لغو ۲۴ ساعتهٔ آن تمام شده است.');
                return $this->redirect(['site/index']);
            }
            $alreadyCancelled = (new \yii\db\Query())->from('cash_transactions')->where(['source_type'=>'expense_share_payment_cancel','source_id'=>(int)$transactionId])->exists();
            if ($alreadyCancelled) {
                $tx->rollBack();
                Yii::$app->session->setFlash('error', 'این پرداخت قبلاً لغو شده است.');
                return $this->redirect(['site/index']);
            }
            $share = Yii::$app->db->createCommand('SELECT * FROM `expense_shares` WHERE `id`=:id FOR UPDATE')->bindValue(':id', (int)$movement['source_id'])->queryOne();
            $amount = (int)$movement['amount'];
            if (!$share || $amount < 1 || (int)$share['paid_amount'] < $amount) {
                $tx->rollBack();
                Yii::$app->session->setFlash('error', 'مبلغ ثبت‌شده با ماندهٔ پرداخت این سهم سازگار نیست و لغو نشد.');
                return $this->redirect(['site/index']);
            }
            $details = (new \yii\db\Query())->from(['e'=>'expenses'])->innerJoin(['u'=>'unit'], 'u.id=:unit', [':unit'=>(int)$share['unit_id']])->select(['e.title','u.number'])->where(['e.id'=>(int)$share['expense_id']])->one();
            $unitNumber = $details ? (int)$details['number'] : (int)$share['unit_id'];
            $expenseTitle = $details ? $details['title'] : 'هزینه ساختمان';
            CashLedger::post(-$amount, 'expense', 'expense_share_payment_cancel', 'لغو دریافت سهم «' . $expenseTitle . '» از واحد ' . $unitNumber, (int)$transactionId, (int)$share['unit_id'], (int)Yii::$app->user->id);
            Yii::$app->db->createCommand()->update('expense_shares', ['paid_amount'=>(int)$share['paid_amount']-$amount], ['id'=>(int)$share['id']])->execute();
            $tx->commit();
            Yii::$app->session->setFlash('success', 'پرداخت سهم لغو شد؛ مبلغ از صندوق کسر و ماندهٔ سهم بازگردانده شد.');
        } catch (\DomainException $e) {
            $tx->rollBack();
            Yii::$app->session->setFlash('error', 'ماندهٔ صندوق برای برگشت این مبلغ کافی نیست؛ ابتدا مانده را بررسی کنید.');
        } catch (\Throwable $e) { $tx->rollBack(); throw $e; }
        return $this->redirect(['site/index']);
    }

    public function actionCreate()
    {
        if (Yii::$app->user->isGuest || Yii::$app->user->identity->role !== 'admin') throw new \yii\web\ForbiddenHttpException();
        $post = Yii::$app->request->post();
        if (Yii::$app->request->isPost) {
            $units = array_values(array_unique(array_filter(array_map('intval', (array)($post['unit_ids'] ?? [])))));
            $amountRaw = strtr((string)($post['amount'] ?? ''), ['۰'=>'0','۱'=>'1','۲'=>'2','۳'=>'3','۴'=>'4','۵'=>'5','۶'=>'6','۷'=>'7','۸'=>'8','۹'=>'9','٠'=>'0','١'=>'1','٢'=>'2','٣'=>'3','٤'=>'4','٥'=>'5','٦'=>'6','٧'=>'7','٨'=>'8','٩'=>'9']);
            $amountRaw = str_replace([',','٬',' '], '', $amountRaw);
            $amount = ctype_digit($amountRaw) ? (int)$amountRaw : false;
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
                    }
                    Yii::$app->db->createCommand()->insert('expenses', ['title' => mb_substr($title, 0, 180), 'amount' => $amount, 'year' => (int)$year, 'month' => $month, 'funding_source' => $fundingSource, 'description' => trim((string)($post['description'] ?? '')), 'created_by' => Yii::$app->user->id, 'created_at' => date('Y-m-d H:i:s')])->execute();
                    $id = (int)Yii::$app->db->getLastInsertID();
                    if ($fundingSource === 'cash') CashLedger::post(-(int)$amount, 'expense', 'expense', 'پرداخت هزینه «' . mb_substr($title, 0, 180) . '» از صندوق', $id, null, (int)Yii::$app->user->id);
                    if ($fundingSource === 'units') {
                        $base = intdiv($amount, count($units)); $remainder = $amount % count($units);
                        foreach ($units as $i => $unitId) Yii::$app->db->createCommand()->insert('expense_shares', ['expense_id' => $id, 'unit_id' => $unitId, 'amount' => $base + ($i < $remainder ? 1 : 0)])->execute();
                    }
                    $tx->commit(); Yii::$app->session->setFlash('success', $fundingSource === 'cash' ? 'هزینه ثبت شد و مبلغ از صندوق کسر شد.' : 'هزینه و سهم واحدهای انتخاب‌شده ثبت شد.');
                } catch (\Throwable $e) { $tx->rollBack(); throw $e; }
            } else Yii::$app->session->setFlash('error', $fundingSource === 'cash' ? 'عنوان، مبلغ و ماه هزینه را بررسی کنید.' : 'عنوان، مبلغ، ماه و حداقل یک واحد را بررسی کنید.');
        }
        return $this->redirect(['site/index']);
    }
}
