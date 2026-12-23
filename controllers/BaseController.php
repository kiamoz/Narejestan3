<?php
namespace app\controllers;

use Yii;
use yii\web\Controller;

class BaseController extends Controller
{
    public function beforeAction($action)
    {
        if (!Yii::$app->user->isGuest && Yii::$app->user->identity->must_change_password) {
            if ($this->id === 'site' && in_array($action->id, ['change-password', 'logout'], true)) return parent::beforeAction($action);
            return $this->redirect(['/site/change-password']);
        }
        return parent::beforeAction($action);
    }
}
