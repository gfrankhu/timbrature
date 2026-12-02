<?php
declare(strict_types=1);

namespace App\Http;

/** Informazioni sulla richiesta corrente. Il percorso base non è mai cablato. */
final class Richiesta
{
    private static string $base = '';

    public static function base(string $scriptName): string
    {
        $dir = str_replace('\\', '/', dirname($scriptName));
        return $dir === '/' || $dir === '.' ? '' : rtrim($dir, '/');
    }

    public static function percorso(string $requestUri, string $base): string
    {
        $p = rawurldecode((string) parse_url($requestUri, PHP_URL_PATH));
        if ($base !== '' && str_starts_with($p, $base)) {
            $p = substr($p, strlen($base));
        }
        $p = '/' . trim($p, '/');
        return $p;
    }

    public static function impostaBase(string $base): void
    {
        self::$base = $base;
    }

    public static function baseCorrente(): string
    {
        return self::$base;
    }

    public static function metodo(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
    }

    public static function https(): bool
    {
        return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    }

    /** URL assoluto dell'installazione, es. https://dominio.it/presenze */
    public static function urlAssoluto(string $percorso = ''): string
    {
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        return (self::https() ? 'https' : 'http') . '://' . $host . self::$base . $percorso;
    }

    public static function userAgent(): string
    {
        return (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
    }

    public static function bearer(): ?string
    {
        $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        if ($h === '' && function_exists('getallheaders')) {
            foreach (getallheaders() as $k => $v) {
                if (strcasecmp($k, 'Authorization') === 0) {
                    $h = $v;
                }
            }
        }
        return preg_match('/^Bearer\s+(\S+)$/i', trim((string) $h), $m) ? $m[1] : null;
    }

    public static function post(string $chiave, string $default = ''): string
    {
        return self::testo($_POST[$chiave] ?? $default, $default);
    }

    public static function get(string $chiave, string $default = ''): string
    {
        return self::testo($_GET[$chiave] ?? $default, $default);
    }

    /** Stringa ripulita: niente array, UTF-8 valido (i byte non validi sono letti come Windows-1252). */
    private static function testo(mixed $v, string $default): string
    {
        if (!is_string($v)) {
            return $default;
        }
        if (!mb_check_encoding($v, 'UTF-8')) {
            $v = mb_convert_encoding($v, 'UTF-8', 'Windows-1252');
        }
        return trim($v);
    }
}
