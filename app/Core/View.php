<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function render(string $view, array $data = [], ?string $layout = 'layouts/main'): string
    {
        $viewFile = BASE_PATH . '/resources/views/' . ltrim($view, '/') . '.php';
        if (!is_file($viewFile)) {
            throw new \RuntimeException("View not found: {$view}");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        if ($layout === null) {
            return $content;
        }

        $layoutFile = BASE_PATH . '/resources/views/' . ltrim($layout, '/') . '.php';
        if (!is_file($layoutFile)) {
            throw new \RuntimeException("Layout not found: {$layout}");
        }

        ob_start();
        require $layoutFile;
        return (string) ob_get_clean();
    }

    public static function partial(string $partial, array $data = []): string
    {
        return self::render($partial, $data, null);
    }
}
