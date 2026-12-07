<?php

declare(strict_types=1);
use Codeception\Attribute\Env;

return [
    'bootstrap' => [
        \common\bootstrap\MailerBootstrap::class,
    ],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm' => '@vendor/npm-asset',
    ],
    'vendorPath' => dirname(dirname(__DIR__)) . '/vendor',
    'name' => env('APP_NAME') ?? 'Espen API',
    'components' => [
        'cache' => [
            'class' => \yii\caching\FileCache::class,
        ],
        'espen' => [
            'class' => \common\components\espen\EspenClient::class,
            'baseUrl' => env('ESPEN_API_BASE_URL') ?? 'https://espenjapapi.afro.who.int/api',
            'apiKey' => env('ESPEN_API_KEY') ?? null,
            'cacheTtl' => (int) (env('ESPEN_CACHE_TTL') ?? 21600),
            'verifySsl' => !YII_ENV_DEV,
        ],
    ],
];
