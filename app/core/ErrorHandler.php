<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Global error handling.
 *
 * Development: full detail on screen to help debugging.
 * Production: detail goes to the log only; users see a safe, friendly
 * page with no stack traces, class names or credentials.
 */
class ErrorHandler
{
    /** Build the response body for an uncaught exception. */
    public static function body(\Throwable $e, bool $debug): string
    {
        if ($debug) {
            return '<h1>Unhandled ' . e(get_class($e)) . '</h1>'
                . '<p>' . e($e->getMessage()) . '</p>'
                . '<pre>' . e($e->getTraceAsString()) . '</pre>';
        }

        ob_start();
        $viewFile = dirname(__DIR__) . '/views/errors/500.php';
        if (is_file($viewFile)) {
            require $viewFile;
        } else {
            echo '<h1>Something went wrong</h1><p>Please try again later.</p>';
        }

        return (string) ob_get_clean();
    }

    /** Install as the global exception handler. */
    public static function register(): void
    {
        $debug = app_config()['app']['env'] !== 'production';

        ini_set('display_errors', $debug ? '1' : '0');
        error_reporting(E_ALL);

        set_exception_handler(static function (\Throwable $e) use ($debug): void {
            error_log('[GateMart] ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

            if (!headers_sent()) {
                http_response_code(500);
            }

            echo self::body($e, $debug);
        });
    }
}
