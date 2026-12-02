<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Renders a view file inside the shared layout.
 * Views receive $data as extracted variables and must escape all
 * untrusted output with e().
 */
class View
{
    public function render(string $view, array $data = [], string $layout = 'main'): void
    {
        $viewFile = dirname(__DIR__) . '/views/' . $view . '.php';

        if (!is_file($viewFile)) {
            throw new \RuntimeException("View not found: {$view}");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        require dirname(__DIR__) . '/views/layouts/' . $layout . '.php';
    }
}
