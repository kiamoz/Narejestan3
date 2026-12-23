<?php
namespace app\models;

use yii\db\ActiveRecord;
use yii\web\IdentityInterface;

class User extends ActiveRecord implements IdentityInterface
{
    public static function tableName() { return '{{%users}}'; }
    public function fields() { $fields = parent::fields(); unset($fields['password_hash'], $fields['auth_key']); return $fields; }
    public static function findIdentity($id) { return static::findOne(['id' => $id, 'active' => 1]); }
    public static function findIdentityByAccessToken($token, $type = null) { return null; }
    public static function findByUsername($username) { return static::findOne(['username' => $username, 'active' => 1]); }
    public function getId() { return $this->id; }
    public function getAuthKey() { return $this->auth_key; }
    public function validateAuthKey($authKey) { return hash_equals((string)$this->auth_key, (string)$authKey); }
    public function validatePassword($password) { return password_verify($password, $this->password_hash); }
}
