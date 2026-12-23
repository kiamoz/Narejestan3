<?php
namespace app\controllers;
use Yii;
class UserController extends BaseController
{
    public function actionCreate()
    {
        if (Yii::$app->user->isGuest || Yii::$app->user->identity->role !== 'admin') throw new \yii\web\ForbiddenHttpException();
        $p=Yii::$app->request->post(); $name=trim((string)($p['username']??'')); $role=($p['role']??'resident')==='admin'?'admin':'resident'; $unit=$p['unit_id']??null;
        if (Yii::$app->request->isPost && preg_match('/^09\d{9}$/',$name) && ($role==='admin' || (ctype_digit((string)$unit) && (int)$unit>=1 && (int)$unit<=8))) {
            $user=new \app\models\User(); $user->username=$name; $user->password_hash=password_hash('654321',PASSWORD_DEFAULT); $user->must_change_password=1; $user->auth_key=Yii::$app->security->generateRandomString(48); $user->role=$role; $user->unit_id=$role==='admin'?null:(int)$unit; $user->active=1; $user->created_at=date('Y-m-d H:i:s');
            if ($user->save()) Yii::$app->session->setFlash('success','حساب کاربر ساخته شد.'); else Yii::$app->session->setFlash('error','نام کاربری تکراری است یا اطلاعات معتبر نیست.');
        } else Yii::$app->session->setFlash('error','شمارهٔ همراه را با قالب ۰۹۱۲۳۴۵۶۷۸۹ وارد کنید و واحد را انتخاب کنید.');
        return $this->redirect(['site/index']);
    }
}
