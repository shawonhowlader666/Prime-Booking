<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

$baseDir = __DIR__;

// A fresh checkout next to the live app may reuse that app's real .env. Never fall back
// to a template (.env.example): it would start the site with APP_DEBUG=true and no
// APP_KEY, which prints secrets on every error page. No real .env → refuse to boot.
if (!file_exists($baseDir . '/.env')) {
    $liveEnv = dirname($baseDir) . '/prime-booking/.env';
    if (!is_file($liveEnv) || !@copy($liveEnv, $baseDir . '/.env')) {
        http_response_code(503);
        header('Retry-After: 300');
        exit('Service temporarily unavailable.');
    }
}

// Auto-ensure framework storage directories exist
$storageDirs = [
    $baseDir . '/storage/framework/sessions',
    $baseDir . '/storage/framework/views',
    $baseDir . '/storage/framework/cache/data',
    $baseDir . '/storage/logs',
    $baseDir . '/bootstrap/cache',
];
foreach ($storageDirs as $sDir) {
    if (!is_dir($sDir)) {
        @mkdir($sDir, 0775, true);
    }
}

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $baseDir . '/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
if (file_exists($baseDir . '/vendor/autoload.php')) {
    require $baseDir . '/vendor/autoload.php';
} elseif (file_exists(dirname($baseDir) . '/prime-booking/vendor/autoload.php')) {
    require dirname($baseDir) . '/prime-booking/vendor/autoload.php';
}

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once $baseDir . '/bootstrap/app.php';

$app->handleRequest(Request::capture());
