<?php
return [
    'id' => 'narejestan3-building-console',
    'basePath' => dirname(__DIR__),
    'controllerNamespace' => 'app\\commands',
    'components' => ['db' => require __DIR__ . '/db.php'],
    'runtimePath' => dirname(__DIR__) . '/runtime',
];
