<?php
use yii\helpers\Html; use yii\helpers\Url;
$this->title='اطلاع‌رسانی و انتقاد/پیشنهاد';
?>
<section class="panel communication-page">
  <div class="section-heading"><div><span class="eyebrow">گفت‌وگوی ساختمان</span><h1>اطلاع‌رسانی و انتقاد/پیشنهاد</h1></div></div>
  <?php if (Yii::$app->user->identity->role==='admin'): ?>
    <form action="<?= Url::to(['communication/create']) ?>" method="post" class="communication-form">
      <input type="hidden" name="_csrf" value="<?= Html::encode(Yii::$app->request->csrfToken) ?>"><input type="hidden" name="type" value="announcement">
      <h2>انتشار اطلاعیه</h2><label>عنوان<input class="form-control" name="title" maxlength="180" required></label><label>متن اطلاعیه<textarea class="form-control" name="body" rows="3" maxlength="5000" required></textarea></label><button class="btn btn-primary">انتشار</button>
    </form>
  <?php elseif (Yii::$app->user->identity->role==='resident'): ?>
    <form action="<?= Url::to(['communication/create']) ?>" method="post" class="communication-form">
      <input type="hidden" name="_csrf" value="<?= Html::encode(Yii::$app->request->csrfToken) ?>"><input type="hidden" name="type" value="feedback">
      <h2>ثبت انتقاد یا پیشنهاد</h2><label>عنوان<input class="form-control" name="title" maxlength="180" required></label><label>متن<textarea class="form-control" name="body" rows="3" maxlength="5000" required></textarea></label><button class="btn btn-primary">ثبت برای ساکنین</button>
    </form>
  <?php endif ?>
</section>
<section class="communication-list">
<?php if (!$posts): ?><article class="panel muted">هنوز موردی ثبت نشده است.</article><?php endif ?>
<?php foreach ($posts as $post): $likes=$votes[$post['id']]['like']??[]; $dislikes=$votes[$post['id']]['dislike']??[]; ?>
  <article class="panel communication-card">
    <div class="communication-meta"><span class="communication-type <?= $post['type']==='announcement'?'announcement':'feedback' ?>"><?= $post['type']==='announcement'?'اطلاعیه':'انتقاد / پیشنهاد' ?></span><span><?= Html::encode($post['author_name']) ?> · <?= Html::encode($post['created_at']) ?></span></div>
    <h2><?= Html::encode($post['title']) ?></h2><p><?= nl2br(Html::encode($post['body'])) ?></p>
    <div class="vote-actions"><?php foreach (['like'=>'لایک','dislike'=>'دیس‌لایک'] as $value=>$label): ?><form action="<?= Url::to(['communication/vote','id'=>$post['id']]) ?>" method="post"><input type="hidden" name="_csrf" value="<?= Html::encode(Yii::$app->request->csrfToken) ?>"><input type="hidden" name="vote" value="<?= $value ?>"><button class="btn btn-sm <?= Yii::$app->user->id && in_array(Yii::$app->user->id,array_column($value==='like'?$likes:$dislikes,'user_id'))?'btn-primary':'btn-outline-secondary' ?>"><?= $label ?> (<?= count($value==='like'?$likes:$dislikes) ?>)</button></form><?php endforeach ?></div>
    <div class="voter-names"><div><b>לייקים:</b> <?= $likes ? Html::encode(implode('، ',array_column($likes,'voter_name'))) : '—' ?></div><div><b>דיסלייקים:</b> <?= $dislikes ? Html::encode(implode('، ',array_column($dislikes,'voter_name'))) : '—' ?></div></div>
  </article>
<?php endforeach ?>
</section>
