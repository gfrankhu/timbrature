<?php
declare(strict_types=1);

namespace App\Controller;

use App\Auth\Dispositivi;
use App\Contesto;
use App\Http\Richiesta;
use App\Http\Risposta;
use App\Repo\DipendentiRepo;
use App\Repo\DispositiviRepo;
use App\Repo\OrariRepo;
use App\Tempo;

final class DipendentiController
{
    public static function elenco(array $admin): Risposta
    {
        $db = Contesto::db();
        $disp = new DispositiviRepo($db);
        $righe = [];
        foreach ((new DipendentiRepo($db))->tutti() as $d) {
            $d['dispositivo'] = $disp->attivoPerDipendente((int) $d['id']);
            $righe[] = $d;
        }
        usort($righe, static fn ($a, $b) => (int) $b['attivo'] <=> (int) $a['attivo']);
        return Pagina::admin('admin/dipendenti', ['titolo' => 'Dipendenti', 'dipendenti' => $righe], $admin, 'dipendenti');
    }

    public static function nuovo(array $admin): Risposta
    {
        return Pagina::admin('admin/dipendente_nuovo', [
            'titolo' => 'Nuovo dipendente',
            'v' => [],
            'orario' => [1 => 480, 2 => 480, 3 => 480, 4 => 480, 5 => 480, 6 => 0, 7 => 0],
            'errore' => null,
        ], $admin, 'dipendenti');
    }

    public static function crea(array $admin): Risposta
    {
        [$dati, $errore] = self::anagraficaDaPost();
        [$minuti, $erroreOrario] = self::orarioDaPost();
        $errore ??= $erroreOrario;
        if ($errore !== null) {
            return Pagina::admin('admin/dipendente_nuovo', [
                'titolo' => 'Nuovo dipendente', 'v' => $dati, 'orario' => $minuti, 'errore' => $errore,
            ], $admin, 'dipendenti', 422);
        }
        $db = Contesto::db();
        $id = (new DipendentiRepo($db))->crea($dati);
        (new OrariRepo($db))->salva($id, self::dataValida(Richiesta::post('dal')) ?? Tempo::adesso()->format('Y-m-d'), $minuti);
        flash("Dipendente {$dati['nome']} {$dati['cognome']} creato. Ora genera il link di attivazione del telefono.");
        return Risposta::redirect("/admin/dipendenti/$id");
    }

    public static function scheda(array $admin, int $id): Risposta
    {
        $db = Contesto::db();
        $dip = (new DipendentiRepo($db))->trova($id);
        if ($dip === null) {
            return Risposta::redirect('/admin/dipendenti');
        }
        $codice = null;
        if (($_SESSION['codice_attivazione']['dip'] ?? null) === $id) {
            $codice = $_SESSION['codice_attivazione']['codice'];
            unset($_SESSION['codice_attivazione']);
        }
        return Pagina::admin('admin/dipendente', [
            'titolo' => $dip['cognome'] . ' ' . $dip['nome'],
            'd' => $dip,
            'orari' => array_reverse((new OrariRepo($db))->perDipendente($id)),
            'dispositivo' => (new DispositiviRepo($db))->attivoPerDipendente($id),
            'linkAttivazione' => $codice === null ? null : Richiesta::urlAssoluto('/attiva/' . $codice),
            'oggi' => Tempo::adesso()->format('Y-m-d'),
            'ferie' => \App\Servizi\FerieUsate::calcola($db, $dip, Tempo::adesso()),
        ], $admin, 'dipendenti');
    }

    public static function aggiorna(array $admin, int $id): Risposta
    {
        $db = Contesto::db();
        $repo = new DipendentiRepo($db);
        if ($repo->trova($id) === null) {
            return Risposta::redirect('/admin/dipendenti');
        }
        [$dati, $errore] = self::anagraficaDaPost();
        if ($errore !== null) {
            flash($errore, 'errore');
            return Risposta::redirect("/admin/dipendenti/$id");
        }
        $dati['attivo'] = isset($_POST['attivo']) ? 1 : 0;
        $repo->aggiorna($id, $dati);
        if ($dati['attivo'] === 0) {
            (new DispositiviRepo($db))->revocaPerDipendente($id);
        }
        flash('Dati salvati.');
        return Risposta::redirect("/admin/dipendenti/$id");
    }

    public static function salvaOrario(array $admin, int $id): Risposta
    {
        [$minuti, $errore] = self::orarioDaPost();
        $dal = self::dataValida(Richiesta::post('dal'));
        if ($dal === null) {
            $errore ??= 'Indica la data da cui vale il nuovo orario.';
        }
        if ($errore !== null) {
            flash($errore, 'errore');
        } else {
            (new OrariRepo(Contesto::db()))->salva($id, $dal, $minuti);
            flash('Orario salvato: vale dal ' . (new \DateTimeImmutable($dal))->format('d/m/Y') . '.');
        }
        return Risposta::redirect("/admin/dipendenti/$id");
    }

    public static function eliminaOrario(array $admin, int $id): Risposta
    {
        $repo = new OrariRepo(Contesto::db());
        if (count($repo->perDipendente($id)) <= 1) {
            flash('Deve restare almeno un orario.', 'errore');
        } elseif (($dal = self::dataValida(Richiesta::post('dal'))) !== null) {
            $repo->elimina($id, $dal);
            flash('Orario eliminato.');
        }
        return Risposta::redirect("/admin/dipendenti/$id");
    }

    public static function codice(array $admin, int $id): Risposta
    {
        $dip = (new DipendentiRepo(Contesto::db()))->trova($id);
        if ($dip === null || !(int) $dip['attivo']) {
            flash('Il dipendente non è attivo.', 'errore');
            return Risposta::redirect("/admin/dipendenti/$id");
        }
        $_SESSION['codice_attivazione'] = ['dip' => $id, 'codice' => (new Dispositivi(Contesto::db()))->generaCodice($id)];
        return Risposta::redirect("/admin/dipendenti/$id");
    }

    public static function revoca(array $admin, int $id): Risposta
    {
        (new DispositiviRepo(Contesto::db()))->revocaPerDipendente($id);
        flash('Telefono revocato: non potrà più timbrare finché non viene riattivato.');
        return Risposta::redirect("/admin/dipendenti/$id");
    }

    /** @return array{0:array, 1:?string} */
    private static function anagraficaDaPost(): array
    {
        $d = [
            'nome' => Richiesta::post('nome'),
            'cognome' => Richiesta::post('cognome'),
            'matricola' => Richiesta::post('matricola'),
            'codice_fiscale' => strtoupper(Richiesta::post('codice_fiscale')),
            'email' => Richiesta::post('email'),
        ];
        $errore = null;
        if ($d['nome'] === '' || $d['cognome'] === '') {
            $errore = 'Nome e cognome sono obbligatori.';
        } elseif (mb_strlen($d['nome']) > 100 || mb_strlen($d['cognome']) > 100 || mb_strlen($d['matricola']) > 30) {
            $errore = 'Uno dei campi è troppo lungo.';
        } elseif ($d['codice_fiscale'] !== '' && !preg_match('/^[A-Z0-9]{16}$/', $d['codice_fiscale'])) {
            $errore = 'Il codice fiscale deve avere 16 caratteri (lettere e numeri).';
        } elseif ($d['email'] !== '' && filter_var($d['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errore = "L'indirizzo email non è valido.";
        }
        foreach (['matricola', 'codice_fiscale', 'email'] as $opz) {
            if ($d[$opz] === '') {
                $d[$opz] = null;
            }
        }
        return [$d, $errore];
    }

    /** @return array{0:array<int,int>, 1:?string} */
    private static function orarioDaPost(): array
    {
        $minuti = [];
        $errore = null;
        for ($g = 1; $g <= 7; $g++) {
            $v = Tempo::minutiDaTesto(Richiesta::post("g$g"));
            if ($v === null) {
                $errore = 'Orario non valido: scrivi le ore come 8 oppure 7:30.';
                $v = 0;
            }
            $minuti[$g] = $v;
        }
        return [$minuti, $errore];
    }

    private static function dataValida(string $s): ?string
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $s);
        return $d !== false && $d->format('Y-m-d') === $s ? $s : null;
    }
}
