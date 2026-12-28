<?php
namespace app\controllers;

use Yii;
use yii\filters\AccessControl;
use yii\filters\VerbFilter;
use app\models\LoginForm;

class SiteController extends BaseController
{
    public function behaviors(): array
    {
        return [
            'access' => ['class' => AccessControl::class, 'only' => ['logout', 'settings', 'cash', 'change-password'], 'rules' => [
                ['actions' => ['logout'], 'allow' => true, 'roles' => ['@']],
                ['actions' => ['change-password'], 'allow' => true, 'roles' => ['@']],
                ['actions' => ['settings', 'cash'], 'allow' => true, 'roles' => ['@'], 'matchCallback' => fn() => Yii::$app->user->identity->role === 'admin'],
            ]],
            'verbs' => ['class' => VerbFilter::class, 'actions' => ['logout' => ['post']]],
        ];
    }

    public function actionIndex()
    {
        if (Yii::$app->user->isGuest) return $this->redirect(['login']);
        $year = (string)Yii::$app->request->get('year', '1405');
        if (!preg_match('/^14\d{2}$/', $year) || (int)$year > 1499) $year = '1405';
        $units = (new \yii\db\Query())->from('unit')->orderBy('number')->all();
        $namesByUnit = [];
        $residents = (new \yii\db\Query())->select(['unit_id', 'display_name'])->from('users')->where(['role' => 'resident', 'active' => 1])->andWhere(['not', ['unit_id' => null]])->orderBy(['id' => SORT_ASC])->all();
        foreach ($residents as $resident) if (!isset($namesByUnit[$resident['unit_id']]) && trim((string)$resident['display_name']) !== '') $namesByUnit[$resident['unit_id']] = $resident['display_name'];
        foreach ($units as &$unit) $unit['display_name'] = $namesByUnit[$unit['id']] ?? $unit['resident_name'];
        unset($unit);
        $registeredUnits = (new \yii\db\Query())->from('users')->select('unit_id')->where(['role' => 'resident', 'active' => 1])->andWhere(['not', ['unit_id' => null]])->column();
        $registeredUnits = array_fill_keys(array_map('intval', $registeredUnits), true);
        $dues = (new \yii\db\Query())->from('monthly_dues')->where(['year' => (int)$year])->all();
        if (!$dues) {
            $amount=(int)((new \yii\db\Query())->from('settings')->select('value')->where(['key'=>'monthly_charge'])->scalar() ?: 15000000);
            $tx=Yii::$app->db->beginTransaction();
            try { foreach ($units as $unit) for ($month=1;$month<=12;$month++) Yii::$app->db->createCommand()->insert('monthly_dues',['unit_id'=>$unit['id'],'year'=>(int)$year,'month'=>$month,'amount'=>$amount])->execute(); $tx->commit(); }
            catch (\Throwable $e) { $tx->rollBack(); throw $e; }
            $dues = (new \yii\db\Query())->from('monthly_dues')->where(['year' => (int)$year])->all();
        }
        $payments = (new \yii\db\Query())->from('payments')->where(['year' => (int)$year])->all();
        $expenses = (new \yii\db\Query())->from('expenses')->where(['year' => (int)$year])->orderBy(['month' => SORT_DESC])->all();
        $shares = (new \yii\db\Query())->from('expense_shares')->all();
        $cashTransactions = (new \yii\db\Query())->from('cash_transactions')->orderBy(['created_at'=>SORT_DESC,'id'=>SORT_DESC])->limit(100)->all();
        $cancelledSharePayments = array_fill_keys((new \yii\db\Query())->from('cash_transactions')->select('source_id')->where(['source_type'=>'expense_share_payment_cancel'])->column(), true);
        $paymentInfo = array_column((new \yii\db\Query())->from('settings')->where(['key' => ['account_holder', 'card_number', 'iban']])->all(), 'value', 'key');
        $communications = (new \yii\db\Query())->select(['c.*', 'author_name' => new \yii\db\Expression("COALESCE(NULLIF(u.display_name, ''), u.username)")])->from(['c'=>'communications'])->leftJoin(['u'=>'users'], 'u.id=c.author_id')->orderBy(['c.created_at'=>SORT_DESC, 'c.id'=>SORT_DESC])->limit(3)->all();
        $communicationIds = array_column($communications, 'id');
        $communicationVotes = $communicationIds ? (new \yii\db\Query())->select(['v.communication_id','v.vote','v.user_id','voter_name'=>new \yii\db\Expression("COALESCE(NULLIF(u.display_name, ''), u.username)")])->from(['v'=>'communication_votes'])->innerJoin(['u'=>'users'],'u.id=v.user_id')->where(['v.communication_id'=>$communicationIds])->orderBy(['v.id'=>SORT_ASC])->all() : [];
        $communicationVoteMap=[]; foreach ($communicationVotes as $vote) $communicationVoteMap[$vote['communication_id']][$vote['vote']][]=$vote;
        return $this->render('index', compact('units', 'registeredUnits', 'dues', 'payments', 'expenses', 'shares', 'paymentInfo', 'year', 'communications', 'communicationVoteMap', 'cashTransactions', 'cancelledSharePayments'));
    }

    public function actionLogin()
    {
        if (!Yii::$app->user->isGuest) return $this->goHome();
        $model = new LoginForm();
        if ($model->load(Yii::$app->request->post()) && $model->login()) return Yii::$app->user->identity->must_change_password ? $this->redirect(['change-password']) : $this->goBack();
        $model->password = '';
        return $this->render('login', compact('model'));
    }

    public function actionSetup()
    {
        if ((new \yii\db\Query())->from('users')->count() > 0) return $this->redirect(['login']);
        $form = ['username' => '', 'password' => '', 'password2' => '']; $errors = [];
        if (Yii::$app->request->isPost) {
            $form = Yii::$app->request->post('SetupForm', $form);
            if (!preg_match('/^[a-zA-Z0-9._-]{4,80}$/', $form['username']) || strlen($form['password']) < 12 || $form['password'] !== $form['password2']) $errors[] = 'نام کاربری باید ۴ حرف و رمز حداقل ۱۲ نویسه باشد؛ تکرار رمز هم باید یکسان باشد.';
            if (!$errors) {
                $u = new \app\models\User(); $u->username = $form['username']; $u->password_hash = password_hash($form['password'], PASSWORD_DEFAULT); $u->auth_key = Yii::$app->security->generateRandomString(48); $u->role = 'admin'; $u->active = 1; $u->must_change_password = 0; $u->created_at = date('Y-m-d H:i:s');
                if ($u->save()) { Yii::$app->session->setFlash('success', 'حساب مدیر ایجاد شد. اکنون وارد شوید.'); return $this->redirect(['login']); }
                $errors[] = 'ساخت حساب ناموفق بود. صفحه را تازه‌سازی کنید.';
            }
        }
        return $this->render('setup', compact('form', 'errors'));
    }

    public function actionLogout() { Yii::$app->user->logout(); return $this->goHome(); }
    public function actionChangePassword()
    {
        $error = null;
        if (Yii::$app->request->isPost) {
            $password = (string)Yii::$app->request->post('password');
            $confirm = (string)Yii::$app->request->post('password_confirm');
            if (strlen($password) < 3 || $password !== $confirm) $error = 'رمز جدید باید دست‌کم ۳ نویسه باشد و هر دو ورودی یکسان باشند.';
            else {
                $user = Yii::$app->user->identity;
                $user->password_hash = password_hash($password, PASSWORD_DEFAULT);
                $user->must_change_password = 0;
                if ($user->save(false, ['password_hash', 'must_change_password'])) {
                    Yii::$app->session->setFlash('success', 'رمز عبور تغییر کرد.');
                    return $this->redirect(['index']);
                }
                $error = 'ذخیرهٔ رمز انجام نشد؛ دوباره تلاش کنید.';
            }
        }
        return $this->render('change-password', compact('error'));
    }
    public function actionError() { $exception = Yii::$app->errorHandler->exception; return $this->render('error', compact('exception')); }

    public function actionSettings()
    {
        $amount = Yii::$app->request->post('monthly_amount');
        $paymentInfo = [
            'account_holder' => trim((string)Yii::$app->request->post('account_holder', '')),
            'card_number' => trim((string)Yii::$app->request->post('card_number', '')),
            'iban' => strtoupper(trim((string)Yii::$app->request->post('iban', ''))),
        ];
        if (Yii::$app->request->isPost) {
            if (!ctype_digit((string)$amount) || (int)$amount <= 0) {
                Yii::$app->session->setFlash('error', 'مبلغ شارژ باید عددی بیشتر از صفر باشد.');
            } else {
                Yii::$app->db->createCommand()->upsert('settings', ['key' => 'monthly_charge', 'value' => (int)$amount])->execute();
                foreach ($paymentInfo as $key => $value) Yii::$app->db->createCommand()->upsert('settings', ['key' => $key, 'value' => mb_substr($value, 0, 255)])->execute();
                Yii::$app->session->setFlash('success', 'تنظیمات شارژ و اطلاعات واریز ذخیره شد.');
                return $this->refresh();
            }
        }
        $setting = (new \yii\db\Query())->from('settings')->where(['key' => 'monthly_charge'])->one();
        $paymentInfo = array_merge(['account_holder' => '', 'card_number' => '', 'iban' => ''], array_column((new \yii\db\Query())->from('settings')->where(['key' => ['account_holder', 'card_number', 'iban']])->all(), 'value', 'key'));
        return $this->render('settings', ['amount' => $setting['value'] ?? 15000000, 'paymentInfo' => $paymentInfo]);
    }

    public function actionCash()
    {
        $balance = Yii::$app->request->post('cash_balance');
        if (Yii::$app->request->isPost) {
            if (!ctype_digit((string)$balance)) Yii::$app->session->setFlash('error', 'ماندهٔ صندوق باید عددی صفر یا بیشتر باشد.');
            else {
                $tx = Yii::$app->db->beginTransaction();
                try {
                    $current = Yii::$app->db->createCommand('SELECT `value` FROM `settings` WHERE `key`=:key FOR UPDATE')->bindValue(':key','cash_balance')->queryScalar();
                    $delta = (int)$balance - ($current === false ? 0 : (int)$current);
                    if ($delta !== 0 || $current === false) \app\components\CashLedger::post($delta, 'adjustment', 'manual_adjustment', 'اصلاح دستی ماندهٔ صندوق', null, null, (int)Yii::$app->user->id);
                    $tx->commit();
                } catch (\Throwable $e) { $tx->rollBack(); throw $e; }
                Yii::$app->session->setFlash('success', 'ماندهٔ صندوق ذخیره شد.');
                return $this->refresh();
            }
        }
        $balance = (new \yii\db\Query())->from('settings')->select('value')->where(['key' => 'cash_balance'])->scalar();
        return $this->render('cash', ['cashBalance' => $balance === false ? 0 : $balance]);
    }

    public function actionUsers()
    {
        if (Yii::$app->user->isGuest || Yii::$app->user->identity->role !== 'admin') throw new \yii\web\ForbiddenHttpException();
        $users=(new \yii\db\Query())->from(['u' => 'users'])->leftJoin(['n' => 'unit'],'n.id=u.unit_id')->select(['u.id','u.username','u.display_name','u.role','u.active','n.number','n.resident_name'])->orderBy(['u.role'=>SORT_ASC,'n.number'=>SORT_ASC])->all();
        foreach ($users as &$user) $user['resident_name'] = $user['display_name'] ?: $user['resident_name'];
        unset($user);
        $units=(new \yii\db\Query())->from('unit')->orderBy('number')->all();
        return $this->render('users',compact('users','units'));
    }
}
