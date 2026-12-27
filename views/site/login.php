<?php
use yii\helpers\Html; use yii\widgets\ActiveForm;
$this->title = 'ورود';
?>
<section class="auth-shell"><div class="auth-aside"><span class="eyebrow">پنل ساکنان و مدیر</span><h1>حساب ساختمان،<br>روشن و مرتب.</h1><p>پرداخت شارژ، گزارش سالانه و هزینه‌های ساختمان در یک‌جا.</p><div class="auth-decoration">ن</div></div><div class="auth-card"><span class="eyebrow">خوش آمدید</span><h2>ورود به پنل</h2><p class="muted">نام کاربری و رمز عبور خود را وارد کنید.</p><?php $form = ActiveForm::begin(['id'=>'login-form']); ?><?= $form->field($model, 'username')->textInput(['autofocus'=>true,'autocomplete'=>'username','placeholder'=>'نام کاربری'])->label('نام کاربری') ?><?= $form->field($model, 'password')->passwordInput(['autocomplete'=>'current-password','placeholder'=>'رمز عبور'])->label('رمز عبور') ?><?= Html::submitButton('ورود به حساب', ['class'=>'btn btn-primary w-100 btn-lg']) ?><?php ActiveForm::end(); ?></div></section>
