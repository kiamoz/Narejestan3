<?php
namespace app\controllers;

use Yii;
use yii\web\Controller;
use yii\web\UploadedFile;

class PaymentController extends Controller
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
            $payment = (new \yii\db\Query())->from('payments')->where(['id' => (int)$id, 'status' => 'pending'])->one();
            if ($payment) {
                $tx = Yii::$app->db->beginTransaction();
                try {
                    Yii::$app->db->createCommand()->update('payments', ['status' => $status, 'reviewed_at' => date('Y-m-d H:i:s'), 'reviewed_by' => Yii::$app->user->id], ['id' => (int)$id, 'status' => 'pending'])->execute();
                    if ($status === 'approved') Yii::$app->db->createCommand()->update('monthly_dues', ['status' => 'paid', 'amount' => $payment['amount'], 'paid_at' => date('Y-m-d H:i:s')], ['unit_id' => $payment['unit_id'], 'year' => $payment['year'], 'month' => $payment['month']])->execute();
                    $tx->commit();
                } catch (\Throwable $e) { $tx->rollBack(); throw $e; }
            }
        }
        return $this->redirect(['site/index']);
    }
    public function actionProof($id)
    {
        if (Yii::$app->user->isGuest || Yii::$app->user->identity->role !== 'admin') throw new \yii\web\ForbiddenHttpException();
        $payment = (new \yii\db\Query())->from('payments')->where(['id' => (int)$id])->one();
        if (!$payment || !preg_match('/^[a-zA-Z0-9]+\.(jpg|jpeg|png|webp)$/', $payment['receipt_path'])) throw new \yii\web\NotFoundHttpException();
        return Yii::$app->response->sendFile(Yii::getAlias('@runtime/payment-proofs/' . $payment['receipt_path']));
    }
}
