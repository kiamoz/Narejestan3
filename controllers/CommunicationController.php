<?php
namespace app\controllers;

use Yii;
use yii\db\Query;
use yii\web\BadRequestHttpException;

class CommunicationController extends BaseController
{
    public function beforeAction($action)
    {
        if (Yii::$app->user->isGuest) { Yii::$app->user->loginRequired(); return false; }
        return parent::beforeAction($action);
    }

    public function actionIndex()
    {
        $posts = (new Query())->select(['c.*', 'author_name' => new \yii\db\Expression("COALESCE(NULLIF(u.display_name, ''), u.username)")])->from(['c'=>'communications'])->leftJoin(['u'=>'users'], 'u.id=c.author_id')->orderBy(['c.created_at'=>SORT_DESC, 'c.id'=>SORT_DESC])->all();
        $votes = (new Query())->select(['v.communication_id','v.vote','v.user_id','voter_name'=>new \yii\db\Expression("COALESCE(NULLIF(u.display_name, ''), u.username)")])->from(['v'=>'communication_votes'])->innerJoin(['u'=>'users'],'u.id=v.user_id')->orderBy(['v.id'=>SORT_ASC])->all();
        $byPost=[]; foreach ($votes as $vote) $byPost[$vote['communication_id']][$vote['vote']][]=$vote;
        return $this->render('/site/communications', ['posts'=>$posts, 'votes'=>$byPost]);
    }

    public function actionCreate()
    {
        if (!Yii::$app->request->isPost) return $this->redirect(['communication/index']);
        $type = Yii::$app->request->post('type'); $role = Yii::$app->user->identity->role;
        if (($type === 'announcement' && $role !== 'admin') || ($type === 'feedback' && $role !== 'resident')) throw new \yii\web\ForbiddenHttpException();
        if (!in_array($type, ['announcement','feedback'], true)) throw new BadRequestHttpException();
        $title=trim((string)Yii::$app->request->post('title')); $body=trim((string)Yii::$app->request->post('body'));
        if ($title === '' || mb_strlen($title)>180 || $body === '' || mb_strlen($body)>5000) { Yii::$app->session->setFlash('error','عنوان و متن را وارد کنید (حداکثر ۵۰۰۰ نویسه برای متن).'); return $this->redirect(['communication/index']); }
        Yii::$app->db->createCommand()->insert('communications',['type'=>$type,'author_id'=>Yii::$app->user->id,'title'=>$title,'body'=>$body,'created_at'=>date('Y-m-d H:i:s')])->execute();
        Yii::$app->session->setFlash('success', $type==='announcement'?'اطلاعیه منتشر شد.':'انتقاد یا پیشنهاد شما ثبت شد.'); return $this->redirect(['communication/index']);
    }

    public function actionVote($id)
    {
        if (!Yii::$app->request->isPost) return $this->redirect(['communication/index']);
        $id=(int)$id; $vote=Yii::$app->request->post('vote');
        if (!in_array($vote,['like','dislike'],true) || !(new Query())->from('communications')->where(['id'=>$id])->exists()) throw new BadRequestHttpException();
        $now = date('Y-m-d H:i:s');
        Yii::$app->db->createCommand()->upsert('communication_votes',['communication_id'=>$id,'user_id'=>Yii::$app->user->id,'vote'=>$vote,'created_at'=>$now],['vote'=>$vote,'created_at'=>$now])->execute();
        return $this->redirect(['communication/index']);
    }

    public function actionUpdate($id)
    {
        if (Yii::$app->user->identity->role !== 'admin') throw new \yii\web\ForbiddenHttpException();
        if (!Yii::$app->request->isPost) return $this->redirect(['communication/index']);
        $post = (new Query())->from('communications')->where(['id'=>(int)$id])->one();
        if (!$post) throw new \yii\web\NotFoundHttpException();
        if ($post['type'] !== 'announcement') throw new \yii\web\ForbiddenHttpException('انتقادها و پیشنهادها قابل ویرایش نیستند.');
        $title=trim((string)Yii::$app->request->post('title')); $body=trim((string)Yii::$app->request->post('body'));
        if ($title === '' || mb_strlen($title)>180 || $body === '' || mb_strlen($body)>5000) { Yii::$app->session->setFlash('error','عنوان و متن اطلاعیه را بررسی کنید.'); return $this->redirect(['communication/index']); }
        Yii::$app->db->createCommand()->update('communications',['title'=>$title,'body'=>$body],['id'=>(int)$id,'type'=>'announcement'])->execute();
        Yii::$app->session->setFlash('success','اطلاعیه ویرایش شد.'); return $this->redirect(['communication/index']);
    }

    public function actionDelete($id)
    {
        if (Yii::$app->user->identity->role !== 'admin') throw new \yii\web\ForbiddenHttpException();
        if (!Yii::$app->request->isPost) return $this->redirect(['communication/index']);
        $deleted = Yii::$app->db->createCommand()->delete('communications',['id'=>(int)$id,'type'=>'announcement'])->execute();
        if (!$deleted) throw new \yii\web\NotFoundHttpException();
        Yii::$app->session->setFlash('success','اطلاعیه حذف شد.'); return $this->redirect(['communication/index']);
    }
}
