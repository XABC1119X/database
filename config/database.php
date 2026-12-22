<?php

$mode = getenv('DB_AUTH');
if ($mode === 'iam') {
    $host = trim((string) getenv('DB_HOST'));
    $user = trim((string) getenv('DB_USER'));
    $region = getenv('DB_REGION') ?: getenv('AWS_REGION') ?: getenv('AWS_DEFAULT_REGION');
    $ca = getenv('DB_SSL_CA');
    $port = filter_var(getenv('DB_PORT') === false ? 3306 : getenv('DB_PORT'),
        FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
    if (!filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
        || !$port || $user === '' || !$region || !$ca || !is_file($ca) || !is_readable($ca)) {
        throw new RuntimeException('請檢查 DB_HOST、DB_PORT、DB_USER、AWS_REGION 和 DB_SSL_CA。');
    }
    return [
        'auth' => 'iam', 'host' => $host, 'port' => $port,
        'dbname' => 'phptest_social', 'username' => $user, 'charset' => 'utf8mb4',
        'region' => $region, 'ca' => $ca,
    ];
}
if ($mode === 'password') {
    $host = trim((string) getenv('DB_HOST'));
    $user = trim((string) getenv('DB_USER'));
    $pass = getenv('DB_PASS');
    $ca = getenv('DB_SSL_CA');
    $port = filter_var(getenv('DB_PORT') === false ? 3306 : getenv('DB_PORT'),
        FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
    $dbname = trim((string) (getenv('DB_NAME') ?: 'phptest_social'));
    $validHost = filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
        || filter_var($host, FILTER_VALIDATE_IP);
    if (!$validHost || !$port || $user === '' || $pass === false || $pass === ''
        || $dbname === '' || !$ca || !is_file($ca) || !is_readable($ca)) {
        throw new RuntimeException('請檢查 DB_HOST、DB_PORT、DB_USER、DB_PASS 和 DB_SSL_CA。');
    }
    return [
        'auth' => 'password',
        'host' => $host,
        'port' => $port,
        'dbname' => $dbname,
        'username' => $user,
        'password' => $pass,
        'charset' => 'utf8mb4',
        'ca' => $ca,
    ];
}
if ($mode !== false && $mode !== 'local') {
    throw new RuntimeException('DB_AUTH 必須是 local、iam 或 password。');
}

/**
 * 本機預設設定
 * - host: 127.0.0.1
 * - port: 3306
 * - user: root
 * - password: 空
 */
return [
    'auth' => 'local',
    'host'     => '127.0.0.1',
    'port'     => 3306,
    'dbname'   => 'phptest_social',
    'username' => 'root',
    'password' => '',
    'charset'  => 'utf8mb4',
];
