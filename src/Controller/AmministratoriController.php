<?php
declare(strict_types=1);

namespace App\Controller;

use App\Contesto;
use App\Http\Richiesta;
use App\Http\Risposta;
use App\Install\Installatore;
use App\Repo\AmministratoriRepo;

final class AmministratoriController
{
    public static function elenco(array $admin): Risposta
    {
        return Pagina::admin('admin/amministratori', [
            'titolo' => 'Amministratori',
            'elenco' => (new AmministratoriRepo(Contesto::db()))->tutti(),
        ], $admin, 'amministratori');
    }

    public static function crea(array $admin): Risposta
    {
        $repo = new AmministratoriRepo(Contesto::db());
        $u = Richiesta::post('username');
        $p = (string) ($_POST['password'] ?? '');
        if ($u === '' || mb_strlen($u) > 60) {
            flash('Il nome utente è obbligatorio (massimo 60 caratteri).', 'errore');
        } elseif (mb_strlen($p) < Installatore::PASSWORD_MIN) {
            flash('La password deve avere almeno ' . Installatore::PASSWORD_MIN . ' caratteri.', 'errore');
        } elseif ($repo->perUsername($u) !== null || self::eNomeDelSuperutente($u)) {
            flash('Esiste già un amministratore con questo nome.', 'errore');
        } else {
            $repo->crea($u, password_hash($p, PASSWORD_DEFAULT));
            flash("Amministratore «{$u}» creato.");
        }
        return Risposta::redirect('/admin/amministratori');
    }

    public static function elimina(array $admin): Risposta
    {
        $id = (int) Richiesta::post('id');
        if ($id === $admin['id']) {
            flash('Non puoi eliminare il tuo stesso account.', 'errore');
        } else {
            try {
                (new AmministratoriRepo(Contesto::db()))->elimina($id);
                flash('Amministratore eliminato.');
            } catch (\RuntimeException $e) {
                flash($e->getMessage(), 'errore');
            }
        }
        return Risposta::redirect('/admin/amministratori');
    }

    public static function cambiaPassword(array $admin): Risposta
    {
        if ($admin['id'] === null) {
            flash('La password di questo account non si cambia da qui.', 'errore');
            return Risposta::redirect('/admin/amministratori');
        }
        $repo = new AmministratoriRepo(Contesto::db());
        $attuale = (string) ($_POST['attuale'] ?? '');
        $nuova = (string) ($_POST['nuova'] ?? '');
        $riga = $repo->trova($admin['id']);
        if ($riga === null || !password_verify($attuale, $riga['password_hash'])) {
            flash('La password attuale non è corretta.', 'errore');
        } elseif (mb_strlen($nuova) < Installatore::PASSWORD_MIN) {
            flash('La nuova password deve avere almeno ' . Installatore::PASSWORD_MIN . ' caratteri.', 'errore');
        } elseif ($nuova !== (string) ($_POST['nuova2'] ?? '')) {
            flash('Le due password non coincidono.', 'errore');
        } else {
            $repo->aggiornaPassword($admin['id'], password_hash($nuova, PASSWORD_DEFAULT));
            flash('Password aggiornata.');
        }
        return Risposta::redirect('/admin/amministratori');
    }

    /** Il nome del superutente (solo in config.php) non è assegnabile: stesso messaggio di un duplicato qualsiasi. */
    private static function eNomeDelSuperutente(string $u): bool
    {
        $nome = is_array(CONFIG) ? (CONFIG['superutente']['username'] ?? null) : null;
        return is_string($nome) && $nome !== '' && hash_equals($nome, $u);
    }
}
