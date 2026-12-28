<?php
namespace app\controllers;

use Yii;
use yii\web\UploadedFile;
use app\components\CashLedger;

class PaymentController extends BaseController
{
    public function beforeAction($action)
    {
        if (Yii::$app->user->isGuest) { Yii::$app->user->loginRequired(); return false; }
        return parent::beforeAction($action);
    }
    public function actionSubmit()
    {
        $user = Yii::$app->user->identity;
        if (!$user->unit_id) throw new \yii\web\ForbiddenHttpException();
        $file = UploadedFile::getInstanceByName('receipt');
        $year = Yii::$app->request->post('year'); $month = Yii::$app->request->post('month');
        $due = (new \yii\db\Query())->from('monthly_dues')->where(['unit_id'=>$user->unit_id,'year'=>(int)$year,'month'=>(int)$month])->one();
        if ($due && $due['status'] === 'paid') { Yii::$app->session->setFlash('error', 'شارژ این ماه قبلاً تأیید شده است.'); return $this->redirect(['site/index']); }
        $pending = (new \yii\db\Query())->from('payments')->where(['unit_id'=>$user->unit_id,'year'=>(int)$year,'month'=>(int)$month,'status'=>'pending'])->exists();
        if ($pending) { Yii::$app->session->setFlash('error', 'برای این ماه یک فیش در انتظار بررسی دارید.'); return $this->redirect(['site/index']); }
        $amount = $due && $due['status'] !== 'unrecorded' ? (int)$due['amount'] : (int)((new \yii\db\Query())->from('settings')->select('value')->where(['key' => 'monthly_charge'])->scalar() ?: 15000000);
        $image = $file && $file->tempName ? @getimagesize($file->tempName) : false;
        if (!$file || !$image || !in_array(strtolower($file->extension), ['jpg','jpeg','png','webp']) || $file->size > 5 * 1024 * 1024 || !preg_match('/^14\d{2}$/', (string)$year) || !ctype_digit((string)$month) || (int)$month < 1 || (int)$month > 12 || $amount <= 0) {
            Yii::$app->session->setFlash('error', 'تصویر معتبر (حداکثر ۵ مگابایت) و ماه پرداخت را انتخاب کنید.'); return $this->redirect(['site/index']);
        }
        $dir = Yii::getAlias('@runtime/payment-proofs'); if (!is_dir($dir)) mkdir($dir, 0750, true);
        $name = Yii::$app->security->generateRandomString(40) . '.' . strtolower($file->extension);
        if (!$file->saveAs($dir . DIRECTORY_SEPARATOR . $name)) throw new \yii\web\ServerErrorHttpException();
        Yii::$app->db->createCommand()->insert('payments', ['unit_id' => $user->unit_id, 'year' => (int)$year, 'month' => (int)$month, 'amount' => (int)$amount, 'receipt_path' => $name, 'status' => 'pending', 'submitted_at' => date('Y-m-d H:i:s')])->execute();
        Yii::$app->session->setFlash('success', 'فیش ثبت شد و پس از بررسی مدیر در گزارش نهایی می‌شود.'); return $this->redirect(['site/index']);
    }
    public function actionReview($id)
    {
        if (Yii::$app->user->identity->role !== 'admin') throw new \yii\web\ForbiddenHttpException();
        $status = Yii::$app->request->post('status');
        if (Yii::$app->request->isPost && in_array($status, ['approved','rejected'], true)) {
            $tx = Yii::$app->db->beginTransaction();
            try {
                $payment = Yii::$app->db->createCommand('SELECT * FROM `payments` WHERE `id` = :id FOR UPDATE')->bindValue(':id', (int)$id)->queryOne();
                if ($payment && $payment['status'] === 'pending') {
                    $due = Yii::$app->db->createCommand('SELECT * FROM `monthly_dues` WHERE `unit_id`=:unit AND `year`=:year AND `month`=:month FOR UPDATE')->bindValues([':unit'=>$payment['unit_id'],':year'=>$payment['year'],':month'=>$payment['month']])->queryOne();
                    Yii::$app->db->createCommand()->update('payments', ['status' => $status, 'reviewed_at' => date('Y-m-d H:i:s'), 'reviewed_by' => Yii::$app->user->id], ['id' => (int)$id, 'status' => 'pending'])->execute();
                    if ($status === 'approved' && $due && $due['status'] !== 'paid') {
                        Yii::$app->db->createCommand()->update('monthly_dues', ['status' => 'paid', 'amount' => $payment['amount'], 'paid_at' => date('Y-m-d H:i:s')], ['id' => $due['id']])->execute();
                        self::addToCash((int)$payment['amount'], 'monthly_charge', (int)$payment['id'], (int)$payment['unit_id'], 'دریافت شارژ واحد ' . (int)$payment['unit_id'] . ' · ' . (int)$payment['month'] . '/' . (int)$payment['year']);
                    }
                }
                $tx->commit();
            } catch (\Throwable $e) { $tx->rollBack(); throw $e; }
        }
        return $this->redirect(['site/index']);
    }

    public function actionRecord()
    {
        if (Yii::$app->user->isGuest || Yii::$app->user->identity->role !== 'admin') throw new \yii\web\ForbiddenHttpException();
        if (!Yii::$app->request->isPost) return $this->redirect(['site/index']);
        $unitId = filter_var(Yii::$app->request->post('unit_id'), FILTER_VALIDATE_INT);
        $year = filter_var(Yii::$app->request->post('year'), FILTER_VALIDATE_INT);
        $month = filter_var(Yii::$app->request->post('month'), FILTER_VALIDATE_INT);
        if (!$unitId || !$year || !$month || $year < 1400 || $year > 1499 || $month < 1 || $month > 12) {
            Yii::$app->session->setFlash('error', 'سال، ماه یا واحد برای ثبت دریافت معتبر نیست.');
            return $this->redirect(['site/index']);
        }
        $tx = Yii::$app->db->beginTransaction();
        try {
            $due = Yii::$app->db->createCommand('SELECT * FROM `monthly_dues` WHERE `unit_id`=:unit AND `year`=:year AND `month`=:month FOR UPDATE')->bindValues([':unit'=>$unitId,':year'=>$year,':month'=>$month])->queryOne();
            if (!$due || $due['status'] === 'paid' || (new \yii\db\Query())->from('payments')->where(['unit_id'=>$unitId,'year'=>$year,'month'=>$month,'status'=>'pending'])->exists()) {
                $tx->rollBack();
                Yii::$app->session->setFlash('error', 'این شارژ قبلاً پرداخت شده یا فیشی برای آن در انتظار بررسی است.');
                return $this->redirect(['site/index']);
            }
            Yii::$app->db->createCommand()->update('monthly_dues', ['status'=>'paid','paid_at'=>date('Y-m-d H:i:s'),'source_note'=>'دریافت شارژ به‌صورت دستی توسط مدیر ثبت شد.'], ['id'=>$due['id']])->execute();
            self::addToCash((int)$due['amount'], 'monthly_charge', (int)$due['id'], (int)$unitId, 'دریافت شارژ واحد ' . (int)$unitId . ' · ' . (int)$month . '/' . (int)$year);
            $tx->commit();
            Yii::$app->session->setFlash('success', 'پرداخت شارژ ثبت شد و مبلغ به ماندهٔ صندوق افزوده شد.');
        } catch (\Throwable $e) { $tx->rollBack(); throw $e; }
        return $this->redirect(['site/index']);
    }

    public function actionCancelRecord()
    {
        if (Yii::$app->user->isGuest || Yii::$app->user->identity->role !== 'admin') throw new \yii\web\ForbiddenHttpException();
        if (!Yii::$app->request->isPost) return $this->redirect(['site/index']);
        $id = filter_var(Yii::$app->request->post('due_id'), FILTER_VALIDATE_INT);
        $tx = Yii::$app->db->beginTransaction();
        try {
            $due = $id ? Yii::$app->db->createCommand('SELECT * FROM `monthly_dues` WHERE `id`=:id FOR UPDATE')->bindValue(':id', (int)$id)->queryOne() : false;
            $manualNote = 'دریافت شارژ به‌صورت دستی توسط مدیر ثبت شد.';
            $paidAt = $due && !empty($due['paid_at']) ? strtotime($due['paid_at']) : false;
            if (!$due || $due['status'] !== 'paid' || $due['source_note'] !== $manualNote || !$paidAt || time() < $paidAt || time() - $paidAt > 86400) {
                $tx->rollBack(); Yii::$app->session->setFlash('error', 'مهلت لغو این ثبت گذشته است یا پرداخت قابل لغو نیست.'); return $this->redirect(['site/index']);
            }
            $balance = Yii::$app->db->createCommand('SELECT `value` FROM `settings` WHERE `key`=:key FOR UPDATE')->bindValue(':key', 'cash_balance')->queryScalar();
            if ($balance === false || (int)$balance < (int)$due['amount']) {
                $tx->rollBack(); Yii::$app->session->setFlash('error', 'موجودی صندوق برای برگشت کامل این پرداخت کافی نیست.'); return $this->redirect(['site/index']);
            }
            CashLedger::post(-(int)$due['amount'], 'expense', 'charge_cancellation', 'لغو دریافت شارژ واحد ' . (int)$due['unit_id'] . ' · ' . (int)$due['month'] . '/' . (int)$due['year'], (int)$due['id'], (int)$due['unit_id'], (int)Yii::$app->user->id);
            Yii::$app->db->createCommand()->update('monthly_dues', ['status'=>'unpaid', 'paid_at'=>null, 'source_note'=>null], ['id'=>(int)$due['id']])->execute();
            $tx->commit(); Yii::$app->session->setFlash('success', 'ثبت شارژ لغو شد و مبلغ آن از صندوق برگشت داده شد.');
        } catch (\Throwable $e) { $tx->rollBack(); throw $e; }
        return $this->redirect(['site/index']);
    }

    private static function addToCash(int $amount, string $sourceType, int $sourceId, int $unitId, string $description): void
    {
        CashLedger::post($amount, 'income', $sourceType, $description, $sourceId, $unitId, (int)Yii::$app->user->id);
    }
    public function actionProof($id)
    {
        if (Yii::$app->user->isGuest || Yii::$app->user->identity->role !== 'admin') throw new \yii\web\ForbiddenHttpException();
        $payment = (new \yii\db\Query())->from('payments')->where(['id' => (int)$id])->one();
        if (!$payment || !preg_match('/^[a-zA-Z0-9]+\.(jpg|jpeg|png|webp)$/', $payment['receipt_path'])) throw new \yii\web\NotFoundHttpException();
        return Yii::$app->response->sendFile(Yii::getAlias('@runtime/payment-proofs/' . $payment['receipt_path']));
    }
}
