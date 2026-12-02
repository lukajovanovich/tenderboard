<?php

declare(strict_types=1);

/**
 * Loads key=value pairs from the .env file and returns the app configuration.
 *
 * We parse .env by hand instead of pulling in a library: the format is simple
 * and this keeps the whole project explainable line by line.
 */

$envFile = dirname(__DIR__) . '/.env';

if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);

        // Skip comments and lines without "="
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = array_map('trim', explode('=', $line, 2));
        $_ENV[$key] = $value;
    }
}

if (!function_exists('env')) {
    /** Reads a value from the loaded environment, falling back to a default. */
    function env(string $key, ?string $default = null): ?string
    {
        return $_ENV[$key] ?? $default;
    }
}

return [
    'app' => [
        'env'   => env('APP_ENV', 'production'),
        'debug' => env('APP_DEBUG', 'false') === 'true',
        'url'   => env('APP_URL', 'http://localhost:8000'),
    ],
    'db' => [
        'host' => env('DB_HOST', '127.0.0.1'),
        'port' => (int) env('DB_PORT', '3306'),
        'name' => env('DB_NAME', 'tenderboard'),
        'user' => env('DB_USER', 'root'),
        'pass' => env('DB_PASS', ''),
    ],
];
