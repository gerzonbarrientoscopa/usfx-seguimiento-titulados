<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';
$academicaHost = getenv('SQLSERVER_ACADEMICA_HOST') ?: '';
$academicaPort = getenv('SQLSERVER_ACADEMICA_PORT') ?: '1433';
$academicaDatabase = getenv('SQLSERVER_ACADEMICA_DATABASE') ?: 'Academica';
$sqlServerEncrypt = getenv('SQLSERVER_ENCRYPT');
$sqlServerTrustCertificate = getenv('SQLSERVER_TRUST_SERVER_CERTIFICATE');

$config = [
    'id' => 'basic-console',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'controllerNamespace' => 'app\commands',
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
        '@tests' => '@app/tests',
    ],
    'components' => [
        'dbAcademica' => [
            'class' => 'yii\db\Connection',
            'driverName' => 'sqlsrv',
            'dsn' => sprintf(
                'sqlsrv:Server=tcp:%s,%s;Database=%s;Encrypt=%s;TrustServerCertificate=%s',
                $academicaHost,
                $academicaPort,
                $academicaDatabase,
                $sqlServerEncrypt !== false && $sqlServerEncrypt !== '' ? $sqlServerEncrypt : 'yes',
                $sqlServerTrustCertificate !== false && $sqlServerTrustCertificate !== '' ? $sqlServerTrustCertificate : 'no'
            ),
            'username' => getenv('SQLSERVER_ACADEMICA_USER') ?: '',
            'password' => getenv('SQLSERVER_ACADEMICA_PASSWORD') ?: '',
            'charset' => 'utf8',
            'on afterOpen' => function($event){$event->sender->createCommand("SET DATEFORMAT DMY; SET LANGUAGE spanish")->execute();},
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],
        'log' => [
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                ],
            ],
        ],
        'db' => $db,
    ],
    'params' => $params,
    /*
    'controllerMap' => [
        'fixture' => [ // Fixture generation command line.
            'class' => 'yii\faker\FixtureController',
        ],
    ],
    */
];

if (YII_ENV_DEV) {
    // configuration adjustments for 'dev' environment
    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => 'yii\gii\Module',
    ];
}

return $config;
