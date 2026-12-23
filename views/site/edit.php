<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'ویرایش رمز کاربر';
$resident = $user->unit_id ? (new \yii\db\Query())->from('unit')->where(['id' => $user->unit_id])->one() : null;
?>
<a class="back-link" href="<?= Url::to(['site/users']) ?>">→ بازگشت به کاربران</a>
<section class="panel narrow-card">
    <span class="eyebrow">مدیریت حساب</span>
    <h1>تغییر رمز کاربر</h1>
    <p class="muted">موبایل: <?= Html::encode($user->username) ?><?php if ($resident): ?> · واحد <?= (int)$resident['number'] ?><?php endif ?></p>
    <?php if ($error): ?><div class="alert alert-danger"><?= Html::encode($error) ?></div><?php endif ?>
    <form method="post">
        <input type="hidden" name="_csrf" value="<?= Html::encode(Yii::$app->request->csrfToken) ?>">
        <label class="form-label" for="password">رمز جدید</label>
        <input class="form-control mb-3" id="password" name="password" type="password" autocomplete="new-password" minlength="10" required>
        <label class="form-label" for="password_confirm">تکرار رمز جدید</label>
        <input class="form-control mb-3" id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" minlength="10" required>
        <p class="muted">کاربر در ورود بعدی باید رمز شخصی خودش را انتخاب کند.</p>
        <button class="btn btn-primary">ذخیرهٔ رمز جدید</button>
    </form>
</section>
