<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Server-side input validation.
 *
 * Usage:
 *   $errors = Validator::check($_POST, [
 *       'email'    => ['required', 'email'],
 *       'password' => ['required', 'min:8'],
 *   ]);
 *
 * Returns an array of field => first error message. Empty array = valid.
 */
class Validator
{
    public static function check(array $data, array $rules): array
    {
        $errors = [];

        foreach ($rules as $field => $fieldRules) {
            $value = trim((string) ($data[$field] ?? ''));
            $label = ucfirst(str_replace('_', ' ', $field));

            foreach ($fieldRules as $rule) {
                [$name, $param] = array_pad(explode(':', $rule, 2), 2, null);

                $message = match ($name) {
                    'required' => $value === ''
                        ? "{$label} is required."
                        : null,
                    'email' => $value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false
                        ? "{$label} must be a valid email address."
                        : null,
                    'min' => $value !== '' && mb_strlen($value) < (int) $param
                        ? "{$label} must be at least {$param} characters."
                        : null,
                    'max' => mb_strlen($value) > (int) $param
                        ? "{$label} may not be longer than {$param} characters."
                        : null,
                    'matches' => $value !== trim((string) ($data[$param] ?? ''))
                        ? "{$label} does not match " . str_replace('_', ' ', (string) $param) . '.'
                        : null,
                    'numeric' => $value !== '' && !is_numeric($value)
                        ? "{$label} must be a number."
                        : null,
                    'int' => $value !== '' && filter_var($value, FILTER_VALIDATE_INT) === false
                        ? "{$label} must be a whole number."
                        : null,
                    default => null,
                };

                if ($message !== null) {
                    $errors[$field] = $message;
                    break; // first failing rule per field is enough
                }
            }
        }

        return $errors;
    }
}
