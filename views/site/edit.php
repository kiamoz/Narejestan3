<?php
use yii\helpers\Html;
use yii\helpers\Url;
$this->title = 'ویرایش کاربر';
?>
<a class="back-link" href="<?= Url::to(['site/users']) ?>">→ بازگشت به کاربران</a>
<section class="panel narrow-card">
    <span class="eyebrow">مدیریت حساب</span>
    <h1>ویرایش اطلاعات کاربر</h1>
    <?php if ($profileError): ?><div class="alert alert-danger"><?= Html::encode($profileError) ?></div><?php endif ?>
    <form method="post">
        <input type="hidden" name="_csrf" value="<?= Html::encode(Yii::$app->request->csrfToken) ?>">
        <input type="hidden" name="form" value="profile">
        <label class="form-label" for="display_name">نام و نام خانوادگی</label>
        <input class="form-control mb-3" id="display_name" name="display_name" value="<?= Html::encode($user->display_name ?? '') ?>" maxlength="120" required>
        <label class="form-label" for="username">شمارهٔ موبایل</label>
        <input class="form-control mb-3" id="username" name="username" type="tel" inputmode="numeric" autocomplete="tel" pattern="09[0-9]{9}" minlength="11" maxlength="11" value="<?= Html::encode($user->username) ?>" required>
        <?php if ($user->role === 'resident'): ?>
            <label class="form-label" for="unit_id">واحد</label>
            <select class="form-select mb-3" id="unit_id" name="unit_id" required>
                <?php foreach ($units as $unit): ?><option value="<?= (int)$unit['id'] ?>" <?= (int)$user->unit_id === (int)$unit['id'] ? 'selected' : '' ?>>واحد <?= (int)$unit['number'] ?></option><?php endforeach ?>
            </select>
        <?php endif ?>
        <button class="btn btn-primary">ذخیرهٔ اطلاعات</button>
    </form>
</section>
<section class="panel narrow-card">
    <span class="eyebrow">امنیت حساب</span>
    <h2>تغییر رمز</h2>
    <?php if ($error): ?><div class="alert alert-danger"><?= Html::encode($error) ?></div><?php endif ?>
    <form method="post">
        <input type="hidden" name="_csrf" value="<?= Html::encode(Yii::$app->request->csrfToken) ?>">
        <input type="hidden" name="form" value="password">
        <label class="form-label" for="password">رمز جدید</label>
        <input class="form-control mb-3" id="password" name="password" type="password" autocomplete="new-password" minlength="10" required>
        <label class="form-label" for="password_confirm">تکرار رمز جدید</label>
        <input class="form-control mb-3" id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" minlength="10" required>
        <p class="muted">کاربر در ورود بعدی باید رمز شخصی خودش را انتخاب کند.</p>
        <button class="btn btn-primary">ذخیرهٔ رمز جدید</button>
    </form>
</section>
