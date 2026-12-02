<?php

declare(strict_types=1);

/**
 * Application configuration and environment loading.
 *
 * Secrets (database, SMTP) live in a .env file that is NEVER committed.
 * See .env.example for the expected keys.
 */

/**
 * Load key=value pairs from a .env file into $_ENV (without overwriting
 * values that are already set by the real environment).
 */
function load_env_file(string $path): void
{
    if (!is_file($path)) {
        return;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim($value, " \t\"'");

        if ($key !== '' && !array_key_exists($key, $_ENV) && getenv($key) === false) {
            $_ENV[$key] = $value;
        }
    }
}

/**
 * Read an environment value, falling back to a default when missing.
 */
function env(string $key, mixed $default = null): mixed
{
    if (array_key_exists($key, $_ENV)) {
        return $_ENV[$key];
    }

    $value = getenv($key);

    return $value === false ? $default : $value;
}

/**
 * Central application configuration array, built from the environment.
 */
function app_config(): array
{
    static $config = null;

    if ($config === null) {
        load_env_file(dirname(__DIR__) . '/.env');

        // Delivery cutoffs and "today" must follow community time, not
        // the server's default (often UTC).
        date_default_timezone_set((string) env('APP_TIMEZONE', 'America/Jamaica'));

        $config = [
            'app' => [
                'name' => env('APP_NAME', 'GateMart'),
                'url'  => env('APP_URL', 'http://localhost:8080'),
                'env'  => env('APP_ENV', 'development'),
            ],
            'db' => [
                'host'     => env('DB_HOST', '127.0.0.1'),
                'port'     => env('DB_PORT', '3306'),
                'name'     => env('DB_NAME', 'gatemart'),
                'user'     => env('DB_USER', 'gatemart'),
                'password' => env('DB_PASSWORD', ''),
                'charset'  => 'utf8mb4',
            ],
            'smtp' => [
                'host'      => env('SMTP_HOST', 'localhost'),
                'port'      => (int) env('SMTP_PORT', '1025'),
                'user'      => env('SMTP_USER', ''),
                'password'  => env('SMTP_PASSWORD', ''),
                'from'      => env('SMTP_FROM', 'no-reply@gatemart.test'),
                'from_name' => env('SMTP_FROM_NAME', 'GateMart'),
                'secure'    => env('SMTP_SECURE', ''),
            ],
            'uploads' => [
                'dir'       => dirname(__DIR__) . '/public/uploads',
                'max_bytes' => 2 * 1024 * 1024,
                'mimes'     => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'],
            ],
        ];
    }

    return $config;
}
