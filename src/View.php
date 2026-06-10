<?php

namespace App;

class View
{
    private static string $base;

    public static function setBase(string $dir): void
    {
        self::$base = rtrim($dir, '/');
    }

    public static function render(string $template, array $data = [], ?string $layout = 'layout'): void
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require self::$base . '/' . $template . '.php';
        $content = ob_get_clean();

        if ($layout === null) {
            echo $content;
            return;
        }

        $user = Auth::user();
        $flash = flash();
        require self::$base . '/' . $layout . '.php';
    }

    public static function partial(string $template, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require self::$base . '/' . $template . '.php';
    }
}
