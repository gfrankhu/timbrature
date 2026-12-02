<?php
declare(strict_types=1);

namespace App\Http;

/** Risposta HTTP restituita dai controller. */
final class Risposta
{
    /** @param array<string,string> $header */
    public function __construct(
        public readonly string $corpo,
        public readonly int $stato = 200,
        public readonly array $header = [],
    ) {
    }

    public static function html(string $corpo, int $stato = 200): self
    {
        return new self($corpo, $stato, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public static function json(array $dati, int $stato = 200): self
    {
        return new self(
            (string) json_encode($dati, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            $stato,
            ['Content-Type' => 'application/json; charset=utf-8', 'Cache-Control' => 'no-store'],
        );
    }

    /** Redirect a un percorso interno (la base viene aggiunta). */
    public static function redirect(string $percorso): self
    {
        return new self('', 303, ['Location' => Richiesta::baseCorrente() . $percorso]);
    }

    public static function file(string $corpo, string $mime, string $nomeFile): self
    {
        return new self($corpo, 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => 'attachment; filename="' . $nomeFile . '"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function conHeader(string $nome, string $valore): self
    {
        return new self($this->corpo, $this->stato, [$nome => $valore] + $this->header);
    }

    public function invia(): void
    {
        http_response_code($this->stato);
        foreach ($this->header as $k => $v) {
            header("$k: $v");
        }
        echo $this->corpo;
    }
}
