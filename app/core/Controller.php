<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Base controller: shared rendering and JSON responses.
 */
abstract class Controller
{
    protected function render(string $view, array $data = []): void
    {
        (new View())->render($view, $data);
        clear_old();
    }

    protected function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($payload);
        exit;
    }
}
