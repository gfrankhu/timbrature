<?php
declare(strict_types=1);

namespace App\Http;

final class Router
{
    /** @var list<array{metodo:string, regex:string, azione:callable}> */
    private array $rotte = [];

    public function aggiungi(string $metodo, string $schema, callable $azione): void
    {
        $regex = '#^' . preg_replace('#\\\\\{([a-z_]+)\\\\\}#', '(?P<$1>[^/]+)', preg_quote($schema, '#')) . '$#';
        $this->rotte[] = ['metodo' => strtoupper($metodo), 'regex' => $regex, 'azione' => $azione];
    }

    /** @return array{0:callable, 1:array<string,string>}|null */
    public function risolvi(string $metodo, string $percorso): ?array
    {
        foreach ($this->rotte as $r) {
            if ($r['metodo'] === strtoupper($metodo) && preg_match($r['regex'], $percorso, $m)) {
                return [$r['azione'], array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY)];
            }
        }
        return null;
    }

    /** Vero se il percorso esiste con un altro metodo (per rispondere 405). */
    public function esistePercorso(string $percorso): bool
    {
        foreach ($this->rotte as $r) {
            if (preg_match($r['regex'], $percorso)) {
                return true;
            }
        }
        return false;
    }
}
