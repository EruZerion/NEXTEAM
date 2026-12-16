<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

/*
| PHP 8.5 deprecation notice (framework config)
| Laravel 11.57's framework config (vendor/.../config/database.php) still uses the
| legacy PDO::MYSQL_ATTR_SSL_CA constant. PHP 8.5 emits a *compile-time* deprecation
| for that constant which no user error handler can intercept. The project does not
| use that MySQL option at all (SQLite in development, and the project config uses
| the PHP 8.5 constant when MySQL is enabled). We therefore exclude ONLY E_DEPRECATED
| from the web entry point so the notice never reaches the rendered page. Everything
| else (warnings, errors, exceptions) keeps reporting normally.
*/
error_reporting(E_ALL & ~E_DEPRECATED);

// Bootstrap Laravel and handle the request...
(require_once __DIR__.'/../bootstrap/app.php')
    ->handleRequest(Request::capture());
