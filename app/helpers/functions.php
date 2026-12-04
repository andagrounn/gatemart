<?php

declare(strict_types=1);

/**
 * Small shared helpers used across controllers and views.
 */

/**
 * Escape untrusted output for safe display in HTML.
 * Every dynamic value printed in a view goes through this.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Build an application URL from a path. */
function url(string $path = ''): string
{
    $base = rtrim((string) app_config()['app']['url'], '/');

    return $base . '/' . ltrim($path, '/');
}

/** Redirect to a path and stop the request. */
function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Old form input flashed to the session, so forms can re-fill after a
 * failed validation instead of losing what the user typed.
 */
function old(string $key, string $default = ''): string
{
    $value = $_SESSION['_old'][$key] ?? $default;

    return (string) $value;
}

/** Store submitted values for the next request's old() calls. */
function flash_old(array $values): void
{
    unset($values['password'], $values['password_confirm'], $values['csrf_token']);
    $_SESSION['_old'] = $values;
}

/** Set a one-time status message (success / error banner). */
function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

/** Pull and clear all one-time status messages. */
function flash_messages(): array
{
    $messages = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);

    return $messages;
}

/** Clear old input after it has been rendered once. */
function clear_old(): void
{
    unset($_SESSION['_old']);
}

/** Human label for a lot: "Phase 1 Lot 9". */
function lot_label(int $phase, int $number): string
{
    return "Phase {$phase} Lot {$number}";
}

/**
 * Image URL for a product row: an admin-uploaded image wins, otherwise
 * the bundled demo illustration for seeded products, otherwise null
 * (views fall back to an icon placeholder).
 */
function product_image_url(array $product): ?string
{
    if (!empty($product['image_filename'])) {
        return url('uploads/' . $product['image_filename']);
    }

    $id = (int) ($product['id'] ?? 0);
    if ($id > 0 && is_file(dirname(__DIR__, 2) . "/public/assets/img/products/p{$id}.svg")) {
        return url("assets/img/products/p{$id}.svg");
    }

    return null;
}
