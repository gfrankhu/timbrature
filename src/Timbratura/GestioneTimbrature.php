<?php
declare(strict_types=1);

namespace App\Timbratura;

use App\Calcolo\ReportMese;
use App\Db\Db;
use App\Repo\AssenzeRepo;
use App\Repo\ChiusureRepo;
use App\Repo\OrariRepo;
use App\Repo\RegistroModificheRepo;
use App\Repo\TimbratureRepo;
use App\Tempo;

/** Correzioni dell'amministratore: ogni intervento richiede una nota e finisce nel registro. */
final class GestioneTimbrature
{
    public const TIPI_ASSENZA = ReportMese::TIPI_ASSENZA;

    private readonly TimbratureRepo $timbrature;
    private readonly AssenzeRepo $assenze;
    private readonly RegistroModificheRepo $registro;

    public function __construct(private readonly Db $db)
    {
        $this->timbrature = new TimbratureRepo($db);
        $this->assenze = new AssenzeRepo($db);
        $this->registro = new RegistroModificheRepo($db);
    }

    public function aggiungi(int $dipId, string $data, string $ora, string $nota, ?int $adminId): int
    {
        $nota = self::nota($nota);
        $istante = Tempo::aUtc(self::istante($data, $ora));
        return $this->db->transazione(function () use ($dipId, $istante, $nota, $adminId) {
            $id = $this->timbrature->inserisci($dipId, $istante, 'manuale', null, $adminId, $nota);
            $this->registro->scrivi($adminId, 'timbratura', $id, null, $this->timbrature->trova($id), $nota);
            return $id;
        });
    }

    public function modifica(int $id, string $ora, string $nota, ?int $adminId): void
    {
        $nota = self::nota($nota);
        $prima = $this->timbrature->trova($id) ?? throw new \InvalidArgumentException('Timbratura inesistente.');
        $data = Tempo::daUtc($prima['istante'])->format('Y-m-d');
        $istante = Tempo::aUtc(self::istante($data, $ora));
        $this->db->transazione(function () use ($id, $istante, $prima, $nota, $adminId) {
            $this->timbrature->aggiornaIstante($id, $istante);
            $this->registro->scrivi($adminId, 'timbratura', $id, $prima, $this->timbrature->trova($id), $nota);
        });
    }

    public function annulla(int $id, string $nota, ?int $adminId): void
    {
        $nota = self::nota($nota);
        $prima = $this->timbrature->trova($id) ?? throw new \InvalidArgumentException('Timbratura inesistente.');
        $this->db->transazione(function () use ($id, $prima, $nota, $adminId) {
            $this->timbrature->annulla($id);
            $this->registro->scrivi($adminId, 'timbratura', $id, $prima, $this->timbrature->trova($id), $nota);
        });
    }

    public function salvaAssenza(int $dipId, string $data, ?int $minuti, bool $intera, string $tipo, string $nota, ?int $adminId): void
    {
        $nota = self::nota($nota);
        self::data($data);
        self::tipo($tipo);
        if (!$intera && ($minuti === null || $minuti <= 0 || $minuti > 24 * 60)) {
            throw new \InvalidArgumentException('Indica le ore di assenza oppure seleziona «giornata intera».');
        }
        $this->db->transazione(function () use ($dipId, $data, $minuti, $intera, $tipo, $nota, $adminId) {
            $this->salvaSeCambiata($dipId, $data, (int) $minuti, $intera, $tipo, $nota, $adminId);
        });
    }

    /** Salva l'assenza e la registra, ma solo se è diversa da quella già presente. */
    private function salvaSeCambiata(int $dipId, string $data, int $minuti, bool $intera, string $tipo, string $nota, ?int $adminId): void
    {
        $prima = $this->assenze->trova($dipId, $data);
        if ($prima !== null
            && (bool) $prima['giornata_intera'] === $intera
            && (int) $prima['minuti'] === ($intera ? 0 : max(0, $minuti))
            && $prima['tipo'] === $tipo) {
            return;
        }
        $this->assenze->salva($dipId, $data, $minuti, $intera, $tipo);
        $this->registro->scrivi($adminId, 'assenza', $dipId, $prima, $this->assenze->trova($dipId, $data), $nota);
    }

    public function eliminaAssenza(int $dipId, string $data, string $nota, ?int $adminId): void
    {
        $nota = self::nota($nota);
        $this->db->transazione(function () use ($dipId, $data, $nota, $adminId) {
            $prima = $this->assenze->trova($dipId, $data);
            if ($prima === null) {
                return;
            }
            $this->assenze->elimina($dipId, $data);
            $this->registro->scrivi($adminId, 'assenza', $dipId, $prima, null, $nota);
        });
    }

    /**
     * Segna a giornata intera ogni giorno lavorativo (ore previste > 0) tra $dal e $al inclusi.
     * Un'assenza già presente in quei giorni viene sostituita. I giorni con timbrature valide
     * (il dipendente ha lavorato) non vengono toccati.
     * @return array{segnati:int, saltati:int, con_timbrature:int, senza_orario:bool}
     *         saltati = giorni non lavorativi; senza_orario = nessun orario valido entro la fine del periodo
     */
    public function segnaPeriodo(int $dipId, string $dal, string $al, string $tipo, string $nota, ?int $adminId): array
    {
        $nota = self::nota($nota);
        self::tipo($tipo);
        $giorni = self::giorniDelPeriodo($dal, $al);
        $orari = (new OrariRepo($this->db))->perDipendente($dipId);
        $chiusure = (new ChiusureRepo($this->db))->date();
        $lavorativi = array_values(array_filter(
            $giorni,
            static fn (string $d) => ReportMese::minutiPrevisti($d, $orari, $chiusure) > 0,
        ));
        $daSegnare = array_values(array_filter(
            $lavorativi,
            fn (string $d) => $this->timbrature->delGiorno($dipId, $d) === [],
        ));
        $senzaOrario = array_filter($orari, static fn (array $o) => $o['dal'] <= $al) === [];
        $this->db->transazione(function () use ($dipId, $daSegnare, $tipo, $nota, $adminId) {
            foreach ($daSegnare as $data) {
                $this->salvaSeCambiata($dipId, $data, 0, true, $tipo, $nota, $adminId);
            }
        });
        return [
            'segnati' => count($daSegnare),
            'saltati' => count($giorni) - count($lavorativi),
            'con_timbrature' => count($lavorativi) - count($daSegnare),
            'senza_orario' => $senzaOrario,
        ];
    }

    /** Toglie le assenze (di qualunque tipo) tra $dal e $al inclusi. Restituisce quante ne ha tolte. */
    public function togliPeriodo(int $dipId, string $dal, string $al, string $nota, ?int $adminId): int
    {
        $nota = self::nota($nota);
        $giorni = self::giorniDelPeriodo($dal, $al);
        return $this->db->transazione(function () use ($dipId, $giorni, $nota, $adminId) {
            $tolte = 0;
            foreach ($giorni as $data) {
                $prima = $this->assenze->trova($dipId, $data);
                if ($prima !== null) {
                    $this->assenze->elimina($dipId, $data);
                    $this->registro->scrivi($adminId, 'assenza', $dipId, $prima, null, $nota);
                    $tolte++;
                }
            }
            return $tolte;
        });
    }

    /** @return list<string> date 'Y-m-d' da $dal ad $al inclusi */
    private static function giorniDelPeriodo(string $dal, string $al): array
    {
        $inizio = self::data($dal);
        $fine = self::data($al);
        if ($fine < $inizio) {
            throw new \InvalidArgumentException('La data di fine è prima di quella di inizio.');
        }
        if ($inizio->diff($fine)->days + 1 > 366) {
            throw new \InvalidArgumentException('Periodo troppo lungo (massimo 366 giorni).');
        }
        $giorni = [];
        for ($d = $inizio; $d <= $fine; $d = $d->modify('+1 day')) {
            $giorni[] = $d->format('Y-m-d');
        }
        return $giorni;
    }

    private static function tipo(string $tipo): void
    {
        if (!in_array($tipo, self::TIPI_ASSENZA, true)) {
            throw new \InvalidArgumentException('Tipo di assenza non valido.');
        }
    }

    private static function nota(string $nota): string
    {
        $nota = trim($nota);
        if ($nota === '') {
            throw new \InvalidArgumentException('La nota è obbligatoria: spiega il motivo della correzione.');
        }
        return mb_substr($nota, 0, 255);
    }

    private static function data(string $data): \DateTimeImmutable
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $data, Tempo::locale());
        if ($d === false || $d->format('Y-m-d') !== $data) {
            throw new \InvalidArgumentException('Data non valida.');
        }
        return $d;
    }

    private static function istante(string $data, string $ora): \DateTimeImmutable
    {
        self::data($data);
        if (!preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $ora)) {
            throw new \InvalidArgumentException('Ora non valida (formato HH:MM).');
        }
        return new \DateTimeImmutable("$data $ora:00", Tempo::locale());
    }
}
