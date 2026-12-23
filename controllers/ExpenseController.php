<?php
namespace app\controllers;

use Yii;
use yii\web\Controller;

class ExpenseController extends Controller
{
    public function actionCreate()
    {
        if (Yii::$app->user->isGuest || Yii::$app->user->identity->role !== 'admin') throw new \yii\web\ForbiddenHttpException();
        $post = Yii::$app->request->post();
        if (Yii::$app->request->isPost) {
            $units = array_values(array_unique(array_filter(array_map('intval', (array)($post['unit_ids'] ?? [])))));
            $amount = filter_var($post['amount'] ?? null, FILTER_VALIDATE_INT);
            $month = filter_var($post['month'] ?? null, FILTER_VALIDATE_INT);
            $year = (string)($post['year'] ?? ''); $title = trim((string)($post['title'] ?? ''));
            $validUnits=(new \yii\db\Query())->from('unit')->select('id')->where(['id'=>$units])->column();
            if ($amount > 0 && $month >= 1 && $month <= 12 && preg_match('/^14\d{2}$/', $year) && $title !== '' && $units && count($validUnits)===count($units)) {
                $tx = Yii::$app->db->beginTransaction();
                try {
                    Yii::$app->db->createCommand()->insert('expenses', ['title' => mb_substr($title, 0, 180), 'amount' => $amount, 'year' => (int)$year, 'month' => $month, 'description' => trim((string)($post['description'] ?? '')), 'created_by' => Yii::$app->user->id, 'created_at' => date('Y-m-d H:i:s')])->execute();
                    $id = Yii::$app->db->getLastInsertID(); $base = intdiv($amount, count($units)); $remainder = $amount % count($units);
                    foreach ($units as $i => $unitId) Yii::$app->db->createCommand()->insert('expense_shares', ['expense_id' => $id, 'unit_id' => $unitId, 'amount' => $base + ($i < $remainder ? 1 : 0)])->execute();
                    $tx->commit(); Yii::$app->session->setFlash('success', 'هزینه و سهم واحدهای انتخاب‌شده ثبت شد.');
                } catch (\Throwable $e) { $tx->rollBack(); throw $e; }
            } else Yii::$app->session->setFlash('error', 'عنوان، مبلغ، ماه و حداقل یک واحد را بررسی کنید.');
        }
        return $this->redirect(['site/index']);
    }
}
