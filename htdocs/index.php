<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Folder aplikasi Laravel berada di htdocs/laravel (bukan satu tingkat di atas public).
$base = __DIR__.'/laravel';

if (file_exists($maintenance = $base.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

require $base.'/vendor/autoload.php';

/** @var Application $app */
$app = require_once $base.'/bootstrap/app.php';

// Isi htdocs berperan sebagai folder "public" (untuk build/, uploads/, dll).
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());
