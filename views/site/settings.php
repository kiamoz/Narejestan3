<?php use yii\helpers\Html; use yii\helpers\Url; $this->title='تنظیمات مالی'; ?>
<a class="back-link" href="<?= Url::to(['site/index']) ?>">→ بازگشت به گزارش</a>
<section class="panel narrow-card"><span class="eyebrow">تنظیمات ساختمان</span><h1>ویرایش شارژ ماهانه</h1><p class="muted">مبلغ شارژ هر واحد به ریال ذخیره می‌شود.</p><?= Html::beginForm() ?>
<label class="form-label" for="monthly_amount">شارژ ماهانهٔ هر واحد (ریال)</label><?= Html::input('number','monthly_amount',$amount,['id'=>'monthly_amount','min'=>1,'step'=>1,'class'=>'form-control mb-3','required'=>true]) ?>
<hr><h2>اطلاعات واریز شارژ</h2><p class="muted">این اطلاعات بالای صفحهٔ گزارش برای ساکنان نمایش داده می‌شود.</p>
<label class="form-label" for="account_holder">نام صاحب حساب</label><?= Html::input('text','account_holder',$paymentInfo['account_holder'],['id'=>'account_holder','maxlength'=>120,'class'=>'form-control mb-3','autocomplete'=>'name']) ?>
<label class="form-label" for="card_number">شماره کارت</label><?= Html::input('text','card_number',$paymentInfo['card_number'],['id'=>'card_number','maxlength'=>40,'class'=>'form-control mb-3','inputmode'=>'numeric','placeholder'=>'شماره کارت']) ?>
<label class="form-label" for="iban">شماره شبا</label><?= Html::input('text','iban',$paymentInfo['iban'],['id'=>'iban','maxlength'=>40,'class'=>'form-control mb-3','dir'=>'ltr','placeholder'=>'IR…']) ?>
<?= Html::submitButton('ذخیره تنظیمات',['class'=>'btn btn-primary']) ?><?= Html::endForm() ?></section>
