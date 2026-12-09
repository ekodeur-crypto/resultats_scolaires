<?php
declare(strict_types=1);

namespace App\Helpers;

/** Affiche une vue (views/<nom>.php) à l'intérieur d'un gabarit (views/layouts/<nom>.php). */
final class View
{
    public static function render(string $view, array $data = [], string $layout = 'layouts/admin'): void
    {
        $content = self::capture($view, $data);
        echo self::capture($layout, $data + ['content' => $content]);
    }

    private static function capture(string $name, array $data): string
    {
        $file = BASE_DIR . '/views/' . $name . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('Vue introuvable : ' . $name);
        }
        extract($data, EXTR_SKIP);   // chaque clé du tableau devient une variable dans la vue
        ob_start();
        try {
            require $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
