<?php

$username = getenv('FTP_USERNAME');
$password = getenv('FTP_PASSWORD');
$key = getenv('APP_KEY');
$url = getenv('APP_URL');
$host = getenv('DB_HOST');

if (
    ! preg_match('/^if0_\d+$/D', $username)
    || $password === false || $password === ''
    || ! preg_match('/^base64:[A-Za-z0-9+\/]{43}=$/D', $key)
    || ! preg_match('~^https://[a-z0-9.-]+/?$~D', $url)
    || ! preg_match('/^[a-z0-9.-]+$/D', $host)
) {
    fwrite(STDERR, "Invalid InfinityFree deployment configuration. Check the repository variables and secrets.\n");
    exit(1);
}

$settings = [
    'APP_NAME' => 'OkeKost',
    'APP_ENV' => 'production',
    'APP_DEBUG' => 'false',
    'APP_KEY' => $key,
    'APP_URL' => rtrim($url, '/'),
    'DB_CONNECTION' => 'mysql',
    'DB_HOST' => $host,
    'DB_PORT' => '3306',
    'DB_DATABASE' => $username.'_okekost',
    'DB_USERNAME' => $username,
    'DB_PASSWORD' => $password,
    'SESSION_DRIVER' => 'file',
    'SESSION_SECURE_COOKIE' => 'true',
    'CACHE_STORE' => 'file',
    'QUEUE_CONNECTION' => 'sync',
    'MAIL_MAILER' => 'log',
    'OKEKOST_DEMO' => 'false',
];

echo "<?php\n\nreturn ".var_export($settings, true).";\n";
