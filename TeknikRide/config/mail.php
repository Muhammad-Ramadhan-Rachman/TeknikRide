<?php
declare(strict_types=1);

$config = require __DIR__ . '/mail.example.php';
$localConfig = __DIR__ . '/mail.local.php';
if (is_file($localConfig)) {
    $local = require $localConfig;
    if (is_array($local)) {
        $config = array_merge($config, $local);
    }
}

foreach ([
    'host' => 'TEKNIKRIDE_MAIL_HOST',
    'port' => 'TEKNIKRIDE_MAIL_PORT',
    'username' => 'TEKNIKRIDE_MAIL_USERNAME',
    'app_password' => 'TEKNIKRIDE_MAIL_APP_PASSWORD',
    'from_email' => 'TEKNIKRIDE_MAIL_FROM',
    'from_name' => 'TEKNIKRIDE_MAIL_FROM_NAME',
] as $key => $environmentVariable) {
    $value = getenv($environmentVariable);
    if ($value !== false && $value !== '') {
        $config[$key] = $key === 'port' ? (int)$value : $value;
    }
}

if ($config['from_email'] === '') {
    $config['from_email'] = $config['username'];
}
$config['app_password'] = preg_replace('/\s+/', '', (string)$config['app_password']);

return $config;
