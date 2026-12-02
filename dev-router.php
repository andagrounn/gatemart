<?php

/**
 * Router for PHP's built-in development server only.
 * Usage: php -S localhost:8080 -t public dev-router.php
 * (Apache uses public/.htaccess instead.)
 */

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . '/public' . $path;

if ($path !== '/' && is_file($file)) {
    return false; // let the built-in server serve the static file
}

$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/public/index.php';
