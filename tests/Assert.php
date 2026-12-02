<?php
declare(strict_types=1);

namespace Tests;

final class Fallimento extends \Exception {}
final class Skip extends \Exception {}

final class Assert
{
    public static function uguale(mixed $atteso, mixed $reale, string $msg = ''): void
    {
        if ($atteso !== $reale) {
            throw new Fallimento(($msg !== '' ? $msg . ': ' : '') . 'atteso ' . var_export($atteso, true) . ', ottenuto ' . var_export($reale, true));
        }
    }

    public static function vero(bool $c, string $msg = ''): void
    {
        if (!$c) {
            throw new Fallimento($msg !== '' ? $msg : 'condizione falsa');
        }
    }

    public static function eccezione(string $classe, callable $f): void
    {
        try {
            $f();
        } catch (\Throwable $e) {
            if ($e instanceof $classe) {
                return;
            }
            throw new Fallimento("attesa eccezione $classe, ottenuta " . get_class($e) . ': ' . $e->getMessage());
        }
        throw new Fallimento("attesa eccezione $classe, nessuna lanciata");
    }
}
