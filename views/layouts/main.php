<?php
use yii\helpers\Html;
use yii\helpers\Url;
use yii\bootstrap5\Nav;
use yii\bootstrap5\NavBar;
/** @var \yii\web\View $this */
$this->registerCsrfMetaTags(); $this->registerMetaTag(['name' => 'viewport', 'content' => 'width=device-width, initial-scale=1']);
$this->title = $this->title ? $this->title . ' | نارنجستان سوم' : 'مدیریت ساختمان نارنجستان سوم';
app\assets\AppAsset::register($this);
?>
<?php $this->beginPage() ?><!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><title><?= Html::encode($this->title) ?></title><?php $this->head() ?></head><body><?php $this->beginBody() ?>
<header class="topbar"><div class="container topbar-inner"><a class="brand" href="<?= Url::to(['site/index']) ?>"><span class="brand-mark">ن</span><span><b>نارنجستان سوم</b><small>ساختمان ۴ · مدیریت ساختمان</small></span></a><?php if (!Yii::$app->user->isGuest): ?><button class="menu-toggle" type="button" aria-label="باز کردن منو" aria-expanded="false" aria-controls="accountMenu"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg></button><div class="account" id="accountMenu"><a href="<?= Url::to(['communication/index']) ?>">اطلاع‌رسانی و پیشنهادات</a><a href="<?= Url::to(['site/change-password']) ?>">تغییر رمز</a><?php if (Yii::$app->user->identity->role==='admin'): ?><a href="<?= Url::to(['site/users']) ?>">کاربران</a><?php endif ?><span><?= Html::encode(Yii::$app->user->identity->username) ?><small><?= Yii::$app->user->identity->role === 'admin' ? 'مدیر' : 'ساکن' ?></small></span><?= Html::beginForm(['site/logout'], 'post') ?><?= Html::submitButton('خروج', ['class' => 'btn btn-outline-secondary btn-sm']) ?><?= Html::endForm() ?></div><?php endif ?></div></header>
<main class="container main-wrap"><?php foreach (Yii::$app->session->getAllFlashes() as $type => $message): ?><div class="alert alert-<?= $type === 'error' ? 'danger' : 'success' ?>" role="alert"><?= Html::encode($message) ?></div><?php endforeach ?><?= $content ?></main>
<footer class="container footer">پنل شفاف شارژ و هزینه‌های ساختمان <span>·</span> <?= date('Y') ?></footer><?php $this->endBody() ?></body></html><?php $this->endPage() ?>
