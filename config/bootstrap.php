<?php

$projectRoot = dirname(__DIR__);
$envFile = $projectRoot . '/.env';

if (is_file($envFile)) {
    $variables = parse_ini_file($envFile, false, INI_SCANNER_RAW);

    if ($variables === false) {
        throw new RuntimeException('No se pudo leer el archivo .env.');
    }

    foreach ($variables as $name => $value) {
        if (!preg_match('/^[A-Z_][A-Z0-9_]*$/D', $name)) {
            throw new RuntimeException('El archivo .env contiene un nombre de variable no válido.');
        }

        if (getenv($name) === false) {
            $value = is_scalar($value) ? (string) $value : '';
            putenv($name . '=' . $value);
        }

        $currentValue = getenv($name);
        if ($currentValue !== false) {
            $_ENV[$name] = $currentValue;
            $_SERVER[$name] = $currentValue;
        }
    }
}

$timezone = getenv('APP_TIMEZONE');
if ($timezone !== false && $timezone !== '' && !@date_default_timezone_set($timezone)) {
    throw new RuntimeException('APP_TIMEZONE no contiene una zona horaria válida.');
}

$environment = getenv('YII_ENV');
if ($environment === false || $environment === '') {
    $environment = getenv('APP_ENV');
}
if ($environment === false || $environment === '') {
    $environment = 'dev';
}

$environment = strtolower(trim($environment));
if ($environment === 'production') {
    $environment = 'prod';
} elseif ($environment === 'development' || $environment === 'local') {
    $environment = 'dev';
} elseif ($environment === 'testing') {
    $environment = 'test';
}

defined('YII_ENV') or define('YII_ENV', $environment);

$debug = getenv('YII_DEBUG');
if ($debug === false || $debug === '') {
    $debug = YII_ENV === 'prod' ? '0' : '1';
}
defined('YII_DEBUG') or define('YII_DEBUG', filter_var($debug, FILTER_VALIDATE_BOOLEAN));

$traceLevel = getenv('YII_TRACE_LEVEL');
if ($traceLevel === false || $traceLevel === '') {
    $traceLevel = YII_DEBUG ? 3 : 0;
}
defined('YII_TRACE_LEVEL') or define('YII_TRACE_LEVEL', (int) $traceLevel);
