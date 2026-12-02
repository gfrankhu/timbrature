<?php
declare(strict_types=1);

namespace App\Http;

/** Rendering dei template PHP in views/. */
final class Vista
{
    public static function render(string $template, array $dati = [], ?string $layout = 'layout'): string
    {
        $contenuto = self::includi($template, $dati);
        if ($layout === null) {
            return $contenuto;
        }
        return self::includi($layout, $dati + ['contenuto' => $contenuto]);
    }

    private static function includi(string $template, array $dati): string
    {
        $file = APP_ROOT . '/views/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("Template mancante: $template");
        }
        extract($dati, EXTR_SKIP);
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
