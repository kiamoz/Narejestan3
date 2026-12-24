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
    <?php if ($post['type']==='announcement' && Yii::$app->user->identity->role==='admin'): ?><details class="announcement-edit"><summary>ویرایش اطلاعیه</summary><form action="<?= Url::to(['communication/update','id'=>$post['id']]) ?>" method="post"><input type="hidden" name="_csrf" value="<?= Html::encode(Yii::$app->request->csrfToken) ?>"><label>عنوان<input class="form-control" name="title" maxlength="180" required value="<?= Html::encode($post['title']) ?>"></label><label>متن اطلاعیه<textarea class="form-control" name="body" rows="3" maxlength="5000" required><?= Html::encode($post['body']) ?></textarea></label><div class="announcement-actions"><button class="btn btn-primary btn-sm">ذخیرهٔ ویرایش</button></div></form><form action="<?= Url::to(['communication/delete','id'=>$post['id']]) ?>" method="post" onsubmit="return confirm('این اطلاعیه حذف شود؟')"><input type="hidden" name="_csrf" value="<?= Html::encode(Yii::$app->request->csrfToken) ?>"><button class="btn btn-outline-danger btn-sm">حذف اطلاعیه</button></form></details><?php endif ?>
    <h2><?= Html::encode($post['title']) ?></h2><p><?= nl2br(Html::encode($post['body'])) ?></p>
    <div class="vote-actions"><?php foreach (['like'=>['count'=>$likes,'icon'=>'up','name'=>'پسند'],'dislike'=>['count'=>$dislikes,'icon'=>'down','name'=>'نپسند']] as $value=>$reaction): ?><form action="<?= Url::to(['communication/vote','id'=>$post['id']]) ?>" method="post"><input type="hidden" name="_csrf" value="<?= Html::encode(Yii::$app->request->csrfToken) ?>"><input type="hidden" name="vote" value="<?= $value ?>"><button aria-label="<?= $reaction['name'] ?> (<?= count($reaction['count']) ?>)" title="<?= $reaction['name'] ?>" class="btn btn-sm vote-icon-btn <?= Yii::$app->user->id && in_array(Yii::$app->user->id,array_column($reaction['count'],'user_id'))?'btn-primary':'btn-outline-secondary' ?>"><svg aria-hidden="true" viewBox="0 0 24 24" focusable="false"><path d="<?= $reaction['icon']==='up'?'M7 10v11H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3Zm3 11V10l4-8a3 3 0 0 1 2 3v4h4a2 2 0 0 1 2 2l-2 8a2 2 0 0 1-2 2h-8Z':'M7 14V3H4a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h3Zm3-11v11l4 8a3 3 0 0 0 2-3v-4h4a2 2 0 0 0 2-2l-2-8a2 2 0 0 0-2-2h-8Z' ?>"/></svg><span><?= count($reaction['count']) ?></span></button></form><?php endforeach ?></div>
    <div class="voter-names"><div><b class="voter-icon" aria-label="پسندیدند" title="پسندیدند"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M7 10v11H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3Zm3 11V10l4-8a3 3 0 0 1 2 3v4h4a2 2 0 0 1 2 2l-2 8a2 2 0 0 1-2 2h-8Z"/></svg></b> <?= $likes ? Html::encode(implode('، ',array_column($likes,'voter_name'))) : '—' ?></div><div><b class="voter-icon" aria-label="نپسندیدند" title="نپسندیدند"><svg aria-hidden="true" viewBox="0 0 24 24"><path d="M7 14V3H4a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2h3Zm3-11v11l4 8a3 3 0 0 0 2-3v-4h4a2 2 0 0 0 2-2l-2-8a2 2 0 0 0-2-2h-8Z"/></svg></b> <?= $dislikes ? Html::encode(implode('، ',array_column($dislikes,'voter_name'))) : '—' ?></div></div>
  </article>
<?php endforeach ?>
</section>
