<?php
namespace app\controllers;
use Yii;
class UserController extends BaseController
{
    public function actionEdit($id)
    {
        if (Yii::$app->user->isGuest || Yii::$app->user->identity->role !== 'admin') throw new \yii\web\ForbiddenHttpException();
        $user = \app\models\User::findOne((int)$id);
        if (!$user) throw new \yii\web\NotFoundHttpException('کاربر پیدا نشد.');
        $units = (new \yii\db\Query())->from('unit')->orderBy(['number' => SORT_ASC])->all();
        $profileError = null;
        $error = null;
        if (Yii::$app->request->isPost) {
            if (Yii::$app->request->post('form') === 'profile') {
                $name = trim((string)Yii::$app->request->post('display_name', ''));
                $mobile = trim((string)Yii::$app->request->post('username', ''));
                $unitId = Yii::$app->request->post('unit_id', '');
                if ($name === '' || mb_strlen($name) > 120) $profileError = 'نام را وارد کنید (حداکثر ۱۲۰ نویسه).';
                elseif (!preg_match('/^09\d{9}$/', $mobile)) $profileError = 'شمارهٔ همراه را با قالب ۰۹۱۲۳۴۵۶۷۸۹ وارد کنید.';
                elseif ($user->role === 'resident' && (!ctype_digit((string)$unitId) || !in_array((int)$unitId, array_map('intval', array_column($units, 'id')), true))) $profileError = 'واحد انتخاب‌شده معتبر نیست.';
                else {
                    $duplicate = \app\models\User::find()->where(['username' => $mobile])->andWhere(['<>', 'id', $user->id])->exists();
                    if ($duplicate) $profileError = 'این شمارهٔ موبایل برای حساب دیگری ثبت شده است.';
                    else {
                        $user->display_name = $name;
                        $user->username = $mobile;
                        $user->unit_id = $user->role === 'resident' ? (int)$unitId : null;
                        if ($user->save(false, ['display_name', 'username', 'unit_id'])) {
                            Yii::$app->session->setFlash('success', 'اطلاعات کاربر ذخیره شد.');
                            return $this->redirect(['site/users']);
                        }
                        $profileError = 'ذخیرهٔ اطلاعات انجام نشد؛ دوباره تلاش کنید.';
                    }
                }
            } elseif (Yii::$app->request->post('form') === 'password') {
                $password = (string)Yii::$app->request->post('password', '');
                $confirm = (string)Yii::$app->request->post('password_confirm', '');
                if (strlen($password) < 10) $error = 'رمز جدید باید دست‌کم ۱۰ نویسه باشد.';
                elseif ($password !== $confirm) $error = 'تکرار رمز با رمز جدید یکسان نیست.';
                else {
                    $user->password_hash = password_hash($password, PASSWORD_DEFAULT);
                    $user->must_change_password = 1;
                    if ($user->save(false, ['password_hash', 'must_change_password'])) {
                        Yii::$app->session->setFlash('success', 'رمز کاربر تغییر کرد؛ در ورود بعدی از او خواسته می‌شود رمز شخصی‌اش را تنظیم کند.');
                        return $this->redirect(['site/users']);
                    }
                    $error = 'ذخیرهٔ رمز انجام نشد؛ دوباره تلاش کنید.';
                }
            }
        }
        return $this->render('/site/edit', compact('user', 'units', 'error', 'profileError'));
    }

    public function actionCreate()
    {
        if (Yii::$app->user->isGuest || Yii::$app->user->identity->role !== 'admin') throw new \yii\web\ForbiddenHttpException();
        $p=Yii::$app->request->post(); $name=trim((string)($p['username']??'')); $displayName=trim((string)($p['display_name']??'')); $role=($p['role']??'resident')==='admin'?'admin':'resident'; $unit=$p['unit_id']??null;
        if (Yii::$app->request->isPost && preg_match('/^09\d{9}$/',$name) && $displayName!=='' && mb_strlen($displayName)<=120 && ($role==='admin' || (ctype_digit((string)$unit) && (int)$unit>=1 && (int)$unit<=8))) {
            $user=new \app\models\User(); $user->username=$name; $user->display_name=$displayName; $user->password_hash=password_hash('654321',PASSWORD_DEFAULT); $user->must_change_password=1; $user->auth_key=Yii::$app->security->generateRandomString(48); $user->role=$role; $user->unit_id=$role==='admin'?null:(int)$unit; $user->active=1; $user->created_at=date('Y-m-d H:i:s');
            if ($user->save()) Yii::$app->session->setFlash('success','حساب کاربر ساخته شد.'); else Yii::$app->session->setFlash('error','نام کاربری تکراری است یا اطلاعات معتبر نیست.');
        } else Yii::$app->session->setFlash('error','نام، شمارهٔ همراه معتبر و واحد را وارد کنید.');
        return $this->redirect(['site/index']);
    }
}
