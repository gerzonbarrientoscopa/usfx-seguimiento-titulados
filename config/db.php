<?php

$host = getenv('SQLSERVER_APP_HOST') ?: '';
$port = getenv('SQLSERVER_APP_PORT') ?: '1433';
$database = getenv('SQLSERVER_APP_DATABASE') ?: 'SeguimientoTitulados';
$encrypt = getenv('SQLSERVER_ENCRYPT');
$trustServerCertificate = getenv('SQLSERVER_TRUST_SERVER_CERTIFICATE');

return [
    'class' => 'yii\db\Connection',
    'driverName' => 'sqlsrv',
    'dsn' => sprintf(
        'sqlsrv:Server=tcp:%s,%s;Database=%s;Encrypt=%s;TrustServerCertificate=%s',
        $host,
        $port,
        $database,
        $encrypt !== false && $encrypt !== '' ? $encrypt : 'yes',
        $trustServerCertificate !== false && $trustServerCertificate !== '' ? $trustServerCertificate : 'no'
    ),
    'username' => getenv('SQLSERVER_APP_USER') ?: '',
    'password' => getenv('SQLSERVER_APP_PASSWORD') ?: '',
    'charset' => 'utf8',
    'on afterOpen' => function($event){$event->sender->createCommand("SET DATEFORMAT DMY; SET LANGUAGE spanish")->execute();},

    // Schema cache options (for production environment)
    'enableSchemaCache' => true,
    'schemaCacheDuration' => 60,
    'schemaCache' => 'cache',
];
