<?php
declare(strict_types=1);

namespace Tests;

use App\Http\Csrf;
use App\Http\Richiesta;
use App\Http\Router;

final class HttpTest
{
    public function testBase(): void
    {
        Assert::uguale('/presenze', Richiesta::base('/presenze/index.php'));
        Assert::uguale('', Richiesta::base('/index.php'));
        Assert::uguale('/a/b', Richiesta::base('/a/b/index.php'));
    }

    public function testPercorso(): void
    {
        Assert::uguale('/timbra', Richiesta::percorso('/presenze/timbra?x=1', '/presenze'));
        Assert::uguale('/', Richiesta::percorso('/presenze', '/presenze'));
        Assert::uguale('/', Richiesta::percorso('/presenze/', '/presenze'));
        Assert::uguale('/admin/dipendenti', Richiesta::percorso('/admin/dipendenti/', ''));
        Assert::uguale('/attiva/ab cd', Richiesta::percorso('/presenze/attiva/ab%20cd', '/presenze'));
    }

    public function testRouterParametri(): void
    {
        $r = new Router();
        $r->aggiungi('GET', '/admin/dipendenti/{id}', fn () => 'ok');
        [$azione, $param] = $r->risolvi('GET', '/admin/dipendenti/12');
        Assert::uguale(['id' => '12'], $param);
        Assert::uguale('ok', $azione());
        Assert::uguale(null, $r->risolvi('POST', '/admin/dipendenti/12'));
        Assert::uguale(null, $r->risolvi('GET', '/admin/dipendenti/12/altro'));
        Assert::vero($r->esistePercorso('/admin/dipendenti/12'));
    }

    public function testCsrf(): void
    {
        $_SESSION = [];
        $t = Csrf::token();
        Assert::uguale(64, strlen($t));
        Assert::uguale($t, Csrf::token());
        Assert::vero(Csrf::verifica($t));
        Assert::vero(!Csrf::verifica('x'));
        Assert::vero(!Csrf::verifica(null));
        Assert::vero(str_contains(Csrf::campo(), $t));
    }

    public function testPostConUtf8NonValido(): void
    {
        $_POST = ['nome' => 'Niccol' . chr(0xF2), 'ok' => 'Niccolò', 'arr' => ['x']];
        Assert::uguale('Niccolò', Richiesta::post('nome'));
        Assert::uguale('Niccolò', Richiesta::post('ok'));
        Assert::uguale('', Richiesta::post('arr'));
        $_POST = [];
    }
}
