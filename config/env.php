<?php


/*
|--------------------------------------------------------------------------
| SecureCart Environment Loader
|--------------------------------------------------------------------------
| Loads local environment variables without external dependencies.
| Existing system environment variables take priority.
*/

function loadEnvironment(string $filePath): void
{
    if (!is_file($filePath) || !is_readable($filePath)) {
        throw new RuntimeException(
            'SecureCart environment file is missing or unreadable.'
        );
    }

    $lines = file(
        $filePath,
        FILE_IGNORE_NEW_LINES
    );

    if ($lines === false) {
        throw new RuntimeException(
            'Unable to read SecureCart environment file.'
        );
    }

    foreach ($lines as $lineNumber => $line) {
        $line = trim($line);

        // Ignore blank lines and comments.
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }

        if (!str_contains($line, '=')) {
            throw new RuntimeException(
                'Invalid environment entry on line ' . ($lineNumber + 1)
            );
        }

        [$name, $value] = explode('=', $line, 2);

        $name = trim($name);
        $value = trim($value);

        // Accept only standard environment variable names.
        if (!preg_match('/^[A-Z][A-Z0-9_]*$/', $name)) {
            throw new RuntimeException(
                'Invalid environment variable name on line ' .
                ($lineNumber + 1)
            );
        }

        // Preserve variables already provided by the server.
        if (getenv($name) !== false) {
            continue;
        }

        // Remove matching surrounding quotes.
        if (
            strlen($value) >= 2 &&
            (
                ($value[0] === '"' && str_ends_with($value, '"')) ||
                ($value[0] === "'" && str_ends_with($value, "'"))
            )
        ) {
            $value = substr($value, 1, -1);
        } else {
            // Remove unquoted inline comments.
            $value = preg_replace('/\s+#.*$/', '', $value);
        }

        // Make the variable available to the application.
        putenv($name . '=' . $value);

        $_ENV[$name] = $value;
        $_SERVER[$name] = $value;
    }
}
