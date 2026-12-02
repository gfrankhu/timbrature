<?php
declare(strict_types=1);

namespace App\Auth;

use App\Db\Db;
use App\Repo\CodiciAttivazioneRepo;
use App\Repo\DipendentiRepo;
use App\Repo\DispositiviRepo;
use App\Tempo;

/** Abbinamento del telefono al dipendente e riconoscimento a ogni timbratura. */
final class Dispositivi
{
    public const VALIDITA_CODICE_ORE = 24;
    public const COOKIE = 'timbrature_dispositivo';

    private readonly DispositiviRepo $dispositivi;
    private readonly CodiciAttivazioneRepo $codici;
    private readonly DipendentiRepo $dipendenti;

    public function __construct(Db $db)
    {
        $this->dispositivi = new DispositiviRepo($db);
        $this->codici = new CodiciAttivazioneRepo($db);
        $this->dipendenti = new DipendentiRepo($db);
    }

    /** Nuovo codice di attivazione monouso (in chiaro, da mostrare una sola volta). */
    public function generaCodice(int $dipId): string
    {
        $codice = Token::nuovo(16);
        $scade = Tempo::adesso()->modify('+' . self::VALIDITA_CODICE_ORE . ' hours');
        $this->codici->crea($dipId, Token::hash($codice), Tempo::aUtc($scade));
        return $codice;
    }

    /** @return array{token:string, dipendente:array}|null */
    public function attiva(string $codice, string $ua): ?array
    {
        $dipId = $this->codici->consuma(Token::hash($codice), Tempo::aUtc(Tempo::adesso()));
        if ($dipId === null) {
            return null;
        }
        $dipendente = $this->dipendenti->trova($dipId);
        if ($dipendente === null || !(int) $dipendente['attivo']) {
            return null;
        }
        $token = Token::nuovo();
        $this->dispositivi->crea($dipId, Token::hash($token), $ua);
        return ['token' => $token, 'dipendente' => $dipendente];
    }

    /** @return array{dispositivo:array, dipendente:array}|null */
    public function riconosci(?string $token): ?array
    {
        if ($token === null || $token === '' || strlen($token) > 200) {
            return null;
        }
        $dispositivo = $this->dispositivi->attivoPerHash(Token::hash($token));
        if ($dispositivo === null) {
            return null;
        }
        $dipendente = $this->dipendenti->trova((int) $dispositivo['dipendente_id']);
        return $dipendente === null ? null : ['dispositivo' => $dispositivo, 'dipendente' => $dipendente];
    }
}
