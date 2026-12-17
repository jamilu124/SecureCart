<?php

/*
|--------------------------------------------------------------------------
| SecureCart Session Security
|--------------------------------------------------------------------------
| Configures secure PHP sessions before they are started.
*/

if (session_status() !== PHP_SESSION_NONE) {
    throw new RuntimeException(
        'Session configuration must be loaded before starting a session.'
    );
}

// Configure the session cookie name.
session_name('SECURECARTSESSID');

// Determine whether the current request uses HTTPS.
$isHttps = (
    isset($_SERVER['HTTPS']) &&
    $_SERVER['HTTPS'] !== '' &&
    strtolower((string) $_SERVER['HTTPS']) !== 'off'
);

// Configure PHP session protections.
$sessionSettings = [
    'session.use_strict_mode' => '1',
    'session.use_only_cookies' => '1',
    'session.use_trans_sid' => '0',
    'session.cookie_httponly' => '1',
    'session.cookie_secure' => $isHttps ? '1' : '0',
    'session.cookie_samesite' => 'Lax',
];

foreach ($sessionSettings as $setting => $value) {
    if (ini_set($setting, $value) === false) {
        throw new RuntimeException(
            'Unable to apply a required session security setting.'
        );
    }
}

// Restrict the session cookie to SecureCart's public application.
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/securecart/public/',
    'domain' => '',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
