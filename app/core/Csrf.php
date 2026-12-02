<?php

declare(strict_types=1);

namespace App\Core;

/**
 * CSRF protection: a per-session random token that every state-changing
 * form (and Fetch POST) must send back. Verified with hash_equals to
 * avoid timing attacks.
 */
class Csrf
{
    public static function token(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf_token'];
    }

    public static function verify(?string $token): bool
    {
        if ($token === null || $token === '' || empty($_SESSION['_csrf_token'])) {
            return false;
        }

        return hash_equals($_SESSION['_csrf_token'], $token);
    }

    /**
     * Guard a state-changing request: reads the token from the POST body
     * or the X-CSRF-Token header and rejects the request when invalid.
     */
    public static function requireValid(): void
    {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

        if (!self::verify(is_string($token) ? $token : null)) {
            http_response_code(419);
            echo 'Your session has expired or the form token is invalid. Please go back and try again.';
            exit;
        }
    }
}
