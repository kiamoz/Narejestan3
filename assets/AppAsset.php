<?php
namespace app\assets;
use yii\web\AssetBundle;
class AppAsset extends AssetBundle
{
    public $basePath='@webroot'; public $baseUrl='@web'; public $css=['css/site.css?v=20261223-12'];
    public $depends=[\yii\web\YiiAsset::class, \yii\bootstrap5\BootstrapAsset::class];
}
