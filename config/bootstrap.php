<?php


/*
|--------------------------------------------------------------------------
| SecureCart Application Bootstrap
|--------------------------------------------------------------------------
| Initializes environment settings, application configuration,
| security headers and protected sessions.
*/

// Load environment variables first.
require_once __DIR__ . '/env.php';

loadEnvironment(dirname(__DIR__) . '/.env');

// Load application configuration.
$appConfig = require __DIR__ . '/app.php';

// Apply environment overrides.
$appConfig['environment'] =
    getenv('APP_ENV') ?: $appConfig['environment'];

$appConfig['debug'] = filter_var(
    getenv('APP_DEBUG') ?: (string) $appConfig['debug'],
    FILTER_VALIDATE_BOOLEAN
);

// Configure timezone.
date_default_timezone_set($appConfig['timezone']);

// Configure error reporting.
error_reporting(E_ALL);

ini_set(
    'display_errors',
    $appConfig['debug'] ? '1' : '0'
);

ini_set('log_errors', '1');

// Send security headers before any output.
$securityHeaders = require __DIR__ . '/security.php';

foreach ($securityHeaders as $name => $value) {
    header($name . ': ' . $value);
}

// Load session configuration.
require_once __DIR__ . '/session.php';

// Start the session.
if (session_status() === PHP_SESSION_NONE) {
    if (!session_start()) {
        throw new RuntimeException(
            'Unable to initialize SecureCart session.'
        );
    }
}

// Prevent sensitive pages from being cached.
header('Cache-Control: no-store, private');
header('Pragma: no-cache');
