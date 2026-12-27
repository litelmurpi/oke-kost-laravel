<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$appRoot = __DIR__.'/okekost-app';
if (! is_file($appRoot.'/environment.php')) {
    http_response_code(503);
    exit('OkeKost sedang disiapkan.');
}

$_ENV = require $appRoot.'/environment.php';

if (is_file($maintenance = $appRoot.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $appRoot.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once $appRoot.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);
$app->handleRequest(Request::capture());
