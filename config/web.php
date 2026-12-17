<?php

$params = require __DIR__ . '/params.php';
$db = require __DIR__ . '/db.php';
require_once(__DIR__.'/functions.php');
$params = require(__DIR__ . '/params.php');

$academicaHost = getenv('SQLSERVER_ACADEMICA_HOST') ?: '';
$academicaPort = getenv('SQLSERVER_ACADEMICA_PORT') ?: '1433';
$academicaDatabase = getenv('SQLSERVER_ACADEMICA_DATABASE') ?: 'Academica';
$sqlServerEncrypt = getenv('SQLSERVER_ENCRYPT');
$sqlServerTrustCertificate = getenv('SQLSERVER_TRUST_SERVER_CERTIFICATE');
$sessionSecret = getenv('SESSION_SECRET');
$cookieSecure = getenv('COOKIE_SECURE');
if ($cookieSecure === false || $cookieSecure === '') {
    $cookieSecure = YII_ENV === 'prod';
} else {
    $cookieSecure = filter_var($cookieSecure, FILTER_VALIDATE_BOOLEAN);
}

if ($sessionSecret === false || $sessionSecret === '') {
    if (defined('YII_ENV') && YII_ENV === 'prod') {
        throw new RuntimeException('Configura SESSION_SECRET para ejecutar Yii2 en producción.');
    }

    $sessionSecret = 'clave-local-de-desarrollo-no-usar-en-produccion';
}

$smtpHost = getenv('SMTP_HOST') ?: '';
$mailer = [
    'class' => 'yii\swiftmailer\Mailer',
    'useFileTransport' => $smtpHost === '',
];

if ($smtpHost !== '') {
    $mailer['transport'] = [
        'class' => 'Swift_SmtpTransport',
        'host' => $smtpHost,
        'username' => getenv('SMTP_USERNAME') ?: '',
        'password' => getenv('SMTP_PASSWORD') ?: '',
        'port' => getenv('SMTP_PORT') ?: '587',
        'encryption' => getenv('SMTP_ENCRYPTION') ?: 'tls',
    ];
}

$config = [
    'id' => 'basic',
    'name' => 'Seguimiento a Titulados',
    'language' => 'es-ES',
    'basePath' => dirname(__DIR__),
    'bootstrap' => ['log'],
    'aliases' => [
        '@bower' => '@vendor/bower-asset',
        '@npm'   => '@vendor/npm-asset',
    ],
    'on beforeRequest' => function ($event) {
        Yii::$app->layout = Yii::$app->user->isGuest ? 
            '@app/views/layouts/GuestUser.php' : (
            Yii::$app->user->identity->user_type === 'director' ?
            '@app/views/layouts/director.php' : (
                Yii::$app->user->identity->user_type === 'admin' ?
            '@app/views/layouts/admin.php' : (
                Yii::$app->user->identity->user_type === 'SuperAdmin' ?
            '@app/views/layouts/main.php' :
            '@app/views/layouts/titulado.php')));
    },
    'components' => [
        'formatter' => [
            'class' => 'yii\i18n\Formatter',
            'locale' => 'es_ES',
        ],
        'as passwordChangedFilter' => [
            'class' => 'app\filters\PasswordChangedFilter',
        ],        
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
        'as beforeAction' => [
            'class' => 'yii\filters\AccessControl',
            'only' => ['login', 'logout', 'signup', 'titulado'],
            'rules' => [
                [
                    'allow' => true,
                    'controllers' => ['titulado'],
                    'actions' => ['index'],
                    'roles' => ['?'],
                ],
                [
                    'allow' => false,
                    //'controllers' => ['*'],
                    'matchCallback' => function ($rule, $action) {
                        return Yii::$app->user->isGuest;
                    },
                    'denyCallback' => function ($rule, $action) {
                        return Yii::$app->getResponse()->redirect(['/site/index']);
                    },
                ],
            ],
        ], 
        'authManager' => [
            'class' => 'yii\rbac\PhpManager',
            'defaultRoles' => ['admin', 'titulado', 'director', 'SuperAdmin'],
        ],
        'countries' => [
            'class' => 'akavov\yii2-countries\components\CountriesBehavior',
        ],
        'request' => [
            // La clave de cookies se lee de SESSION_SECRET.
            'cookieValidationKey' => $sessionSecret,
            'csrfCookie' => [
                'httpOnly' => true,
                'secure' => $cookieSecure,
                'sameSite' => 'Lax',
            ],
        ],
        'cache' => [
            'class' => 'yii\caching\FileCache',
        ],
        'user' => [
            'identityClass' => 'app\models\User',
            'enableAutoLogin' => false,
            'authTimeout' => 1800,
            'enableSession' => true,
        ],
        'session' => [
            'class' => 'yii\web\Session',
            'cookieParams' => [
                'httponly' => true,
                'secure' => $cookieSecure,
                'samesite' => 'Lax',
            ],
        ],
        'errorHandler' => [
            'errorAction' => 'site/error',
        ],
        'mailer' => $mailer,
        'log' => [
            'traceLevel' => YII_DEBUG ? 3 : 0,
            'targets' => [
                [
                    'class' => 'yii\log\FileTarget',
                    'levels' => ['error', 'warning'],
                    'fileMode' => 0600,
                    'dirMode' => 0700,
                ],
            ],
        ],
        'db' => $db,
        /* Activar para debugear */
        'urlManager' => [
            'enablePrettyUrl' => true,
            'showScriptName' => false,
            'rules' => [
                'informe/generar-informe-pdf' => 'informe/generar-informe-pdf',
            ],
        ],
        'assetManager' => [
            'dirMode' => 0777,
            'fileMode' => 0666,
        ],
        
    ],
    'params' => $params,
];

if (YII_DEBUG) {
    // configuration adjustments for 'dev' environment
    $config['bootstrap'][] = 'debug';
    $config['modules']['debug'] = [
        'class' => 'yii\debug\Module',
        // uncomment the following to add your IP if you are not connecting from localhost.
        'allowedIPs' => ['127.0.0.1', '::1', '10.1.11.31', '0.0.0.0'],
    ];

    $config['bootstrap'][] = 'gii';
    $config['modules']['gii'] = [
        'class' => 'yii\gii\Module',
        'allowedIPs' => ['127.0.0.1', '10.1.11.31'],
        // uncomment the following to add your IP if you are not connecting from localhost.
        //'allowedIPs' => ['127.0.0.1', '::1'],
    ];
}

return $config;
