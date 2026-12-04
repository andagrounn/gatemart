<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\User;

/**
 * Authentication and authorization helpers.
 *
 * The session stores a small user snapshot (id, name, role) after a
 * successful login. Authorization is ALWAYS re-checked server-side on
 * every protected request - hiding a button is not authorization.
 */
class Auth
{
    public static function attempt(string $email, string $password): bool
    {
        $user = User::findByEmail($email);

        if ($user === null || !password_verify($password, $user['password_hash'])) {
            return false;
        }

        // Prevent session fixation: new session id on privilege change.
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $_SESSION['user'] = [
            'id'         => (int) $user['id'],
            'name'       => $user['name'],
            'email'      => $user['email'],
            'role'       => $user['role'],
            'lot_id'     => $user['lot_id'] !== null ? (int) $user['lot_id'] : null,
            'lot_phase'  => $user['lot_phase'] !== null ? (int) $user['lot_phase'] : null,
            'lot_number' => $user['lot_number'] !== null ? (int) $user['lot_number'] : null,
        ];

        return true;
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return isset($_SESSION['user']);
    }

    public static function id(): int
    {
        return (int) ($_SESSION['user']['id'] ?? 0);
    }

    public static function isAdmin(): bool
    {
        return ($_SESSION['user']['role'] ?? '') === 'admin';
    }

    /** Server-side gate: guests are sent to the login page. */
    public static function requireLogin(): void
    {
        if (!self::check()) {
            flash('warning', 'Please log in to continue.');
            redirect('/login');
        }
    }

    /** Server-side gate: non-admins get a 403, never the admin page. */
    public static function requireAdmin(): void
    {
        self::requireLogin();

        if (!self::isAdmin()) {
            http_response_code(403);
            (new View())->render('errors/403', ['title' => 'Not allowed']);
            exit;
        }
    }

    public static function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies') && PHP_SAPI !== 'cli') {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
