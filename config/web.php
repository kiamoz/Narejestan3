<?php
$params = require __DIR__ . '/params.php';
return [
    'id' => 'narejestan3-building',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'language' => 'fa-IR',
    'aliases' => ['@bower' => '@vendor/yidas/yii2-bower-asset/bower'],
    'components' => [
        'request' => ['cookieValidationKey' => require __DIR__ . '/secret.php'],
        'cache' => ['class' => yii\caching\FileCache::class],
        'user' => ['identityClass' => app\models\User::class, 'enableAutoLogin' => true],
        'errorHandler' => ['errorAction' => 'site/error'],
        'mailer' => ['class' => yii\symfonymailer\Mailer::class, 'useFileTransport' => true],
        'log' => ['traceLevel' => YII_DEBUG ? 3 : 0, 'targets' => [['class' => yii\log\FileTarget::class, 'levels' => ['error', 'warning']]]],
        'db' => require __DIR__ . '/db.php',
        'urlManager' => ['enablePrettyUrl' => true, 'showScriptName' => false, 'rules' => [
            '' => 'site/index', 'login' => 'site/login', 'setup' => 'site/setup', 'logout' => 'site/logout', 'change-password' => 'site/change-password',
            'payment/submit' => 'payment/submit', 'payment/record' => 'payment/record', 'payment/cancel-record' => 'payment/cancel-record', 'payment/<id:\\d+>/review' => 'payment/review', 'payment/<id:\\d+>/proof' => 'payment/proof', 'users/<id:\\d+>/edit' => 'user/edit',
            'communications' => 'communication/index', 'communication/create' => 'communication/create', 'communication/<id:\\d+>/update' => 'communication/update', 'communication/<id:\\d+>/delete' => 'communication/delete', 'communication/<id:\\d+>/vote' => 'communication/vote',
            'expense/create' => 'expense/create', 'expense/share-payment' => 'expense/share-payment', 'user/create' => 'user/create', 'users' => 'site/users', 'settings' => 'site/settings', 'cash' => 'site/cash',
        ]],
    ],
    'params' => $params,
];
