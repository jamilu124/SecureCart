<?php


/*
|--------------------------------------------------------------------------
| SecureCart Database Configuration
|--------------------------------------------------------------------------
| Database credentials are loaded from environment variables.
| Never hardcode passwords or commit credentials to GitHub.
*/

return [
    'driver' => 'mysql',

    'host' => getenv('DB_HOST') ?: '127.0.0.1',

    'port' => (int) (getenv('DB_PORT') ?: 3306),

    'database' => getenv('DB_DATABASE') ?: 'securecart_db',

    'username' => getenv('DB_USERNAME') ?: '',

    'password' => getenv('DB_PASSWORD') ?: '',

    'charset' => 'utf8mb4',

    'collation' => 'utf8mb4_unicode_ci',

    'options' => [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

        // Use native prepared statements.
        PDO::ATTR_EMULATE_PREPARES => false,

        // Keep returned values in their native database types.
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ],
];
