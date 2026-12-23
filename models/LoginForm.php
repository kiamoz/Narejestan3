<?php
namespace app\models;

use Yii;
use yii\base\Model;

class LoginForm extends Model
{
    public $username; public $password; public $rememberMe = true; private $_user;
    public function rules(): array { return [[['username', 'password'], 'required'], ['rememberMe', 'boolean'], ['password', 'validatePassword']]; }
    public function validatePassword($attribute) { if (!$this->hasErrors() && (!$this->getUser() || !$this->getUser()->validatePassword($this->password))) $this->addError($attribute, 'نام کاربری یا رمز عبور درست نیست.'); }
    public function login() { if (!$this->validate()) return false; return Yii::$app->user->login($this->getUser(), $this->rememberMe ? 30 * 86400 : 0); }
    protected function getUser() { if ($this->_user === null) $this->_user = User::findByUsername($this->username); return $this->_user; }
}
