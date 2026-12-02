<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

// Tests run on the host against the docker-compose MariaDB (published on
// port 3307). Real environment values still win when set.
$_ENV['DB_HOST'] ??= '127.0.0.1';
$_ENV['DB_PORT'] ??= '3307';
$_ENV['DB_NAME'] ??= 'gatemart';
$_ENV['DB_USER'] ??= 'gatemart';
$_ENV['DB_PASSWORD'] ??= 'gatemart_dev';

if (session_status() === PHP_SESSION_NONE) {
    $_SESSION = [];
}
