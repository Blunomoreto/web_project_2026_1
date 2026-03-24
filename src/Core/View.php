<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

final class View
{
    public static function render(string $view, array $data = [], string $layout = 'layout'): string
    {
        $viewsPath = dirname(__DIR__) . '/Views/';
        $viewFile = $viewsPath . str_replace('.', '/', $view) . '.php';

        if (!is_file($viewFile)) {
            throw new RuntimeException(sprintf('View "%s" nao encontrada.', $view));
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        if ($layout === '') {
            return $content;
        }

        $layoutFile = $viewsPath . $layout . '.php';

        if (!is_file($layoutFile)) {
            throw new RuntimeException(sprintf('Layout "%s" nao encontrado.', $layout));
        }

        ob_start();
        require $layoutFile;

        return (string) ob_get_clean();
    }
}
