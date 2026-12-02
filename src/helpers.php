<?php
declare(strict_types=1);

use App\Http\Richiesta;

/** Escape HTML. */
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL interno con la base dell'installazione. */
function url(string $percorso): string
{
    return Richiesta::baseCorrente() . $percorso;
}

/** Messaggio da mostrare alla prossima pagina. */
function flash(?string $messaggio = null, string $tipo = 'ok'): ?array
{
    if ($messaggio !== null) {
        $_SESSION['flash'] = ['testo' => $messaggio, 'tipo' => $tipo];
        return null;
    }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}
