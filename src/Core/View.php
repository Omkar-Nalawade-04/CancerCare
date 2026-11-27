<?php
declare(strict_types=1);

namespace App\Core;

use App\Config\AppConfig;

class View
{
    public static function render(string $view, array $data = [], ?string $layout = 'base'): void
    {
        $viewsDir = AppConfig::rootPath() . DIRECTORY_SEPARATOR . 'views';
        $viewFile = $viewsDir . DIRECTORY_SEPARATOR . str_replace(['/', '.'], DIRECTORY_SEPARATOR, $view) . '.php';

        if (!is_file($viewFile)) {
            throw new \RuntimeException("View not found: $view");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if ($layout !== null) {
            $layoutFile = $viewsDir . DIRECTORY_SEPARATOR . 'layouts' . DIRECTORY_SEPARATOR . $layout . '.php';
            if (!is_file($layoutFile)) {
                throw new \RuntimeException("Layout not found: $layout");
            }
            require $layoutFile;
        } else {
            echo $content;
        }
    }
}

