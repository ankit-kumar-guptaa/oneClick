<?php
declare(strict_types=1);

/**
 * Single entry point for every new OneClick surface.
 *
 * Deliberately no framework and no build step: a 12-line autoloader costs nothing to
 * understand and nothing to deploy on shared hosting.
 */

define('ONECLICK_ROOT', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    $prefix = 'OneClick\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = ONECLICK_ROOT . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

use OneClick\Support\Env;

Env::load(ONECLICK_ROOT . '/.env');

// Errors are logged always, displayed never in production. A stack trace on a public page
// leaks paths, queries and sometimes credentials.
error_reporting(E_ALL);
ini_set('log_errors', '1');
ini_set('error_log', ONECLICK_ROOT . '/storage/logs/php-error.log');
ini_set('display_errors', Env::isProduction() ? '0' : (Env::bool('APP_DEBUG') ? '1' : '0'));

date_default_timezone_set('Asia/Kolkata');
