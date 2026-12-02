<?php
declare(strict_types=1);

namespace Tests;

use App\Auth\AuthAdmin;
use App\Repo\AmministratoriRepo;
use App\Repo\TentativiLoginRepo;

final class AuthAdminTest
{
    private function auth(\App\Db\Db $db, string $adesso): AuthAdmin
    {
        return new AuthAdmin(new AmministratoriRepo($db), new TentativiLoginRepo($db),
            fn () => new \DateTimeImmutable($adesso, new \DateTimeZone('UTC')));
    }

    private function prepara(): \App\Db\Db
    {
        $db = dbProva();
        (new AmministratoriRepo($db))->crea('admin', password_hash('giusta-123456', PASSWORD_DEFAULT));
        $_SESSION = [];
        return $db;
    }

    public function testLoginCorretto(): void
    {
        $db = $this->prepara();
        $a = $this->auth($db, '2026-12-02 10:00:00');
        Assert::vero($a->accedi('admin', 'giusta-123456', '1.1.1.1'));
        Assert::uguale('admin', $a->adminCorrente()['username']);
        Assert::vero(!isset($a->adminCorrente()['password_hash']));
        Assert::vero(!$a->accedi('admin', 'sbagliata', '1.1.1.1'));
        Assert::vero(!$a->accedi('nessuno', 'giusta-123456', '1.1.1.1'));
    }

    public function testBloccoDopoCinqueErrori(): void
    {
        $db = $this->prepara();
        $a = $this->auth($db, '2026-12-02 10:00:00');
        for ($i = 0; $i < 5; $i++) {
            Assert::vero(!$a->accedi('admin', 'sbagliata', '2.2.2.2'));
        }
        Assert::vero(!$a->accedi('admin', 'giusta-123456', '2.2.2.2'), 'bloccato');
        Assert::vero($a->bloccato('2.2.2.2'));
        Assert::vero($a->accedi('admin', 'giusta-123456', '3.3.3.3'), 'altro IP non bloccato');
    }

    public function testSbloccoDopoQuindiciMinuti(): void
    {
        $db = $this->prepara();
        $prima = $this->auth($db, '2026-12-02 10:00:00');
        for ($i = 0; $i < 5; $i++) {
            $prima->accedi('admin', 'sbagliata', '2.2.2.2');
        }
        $dopo = $this->auth($db, '2026-12-02 10:16:00');
        Assert::vero($dopo->accedi('admin', 'giusta-123456', '2.2.2.2'));
    }

    public function testEsci(): void
    {
        $db = $this->prepara();
        $a = $this->auth($db, '2026-12-02 10:00:00');
        $a->accedi('admin', 'giusta-123456', '1.1.1.1');
        $a->esci();
        Assert::uguale(null, $a->adminCorrente());
    }

    private function authSuper(\App\Db\Db $db): AuthAdmin
    {
        return new AuthAdmin(new AmministratoriRepo($db), new TentativiLoginRepo($db),
            fn () => new \DateTimeImmutable('2026-12-02 10:00:00', new \DateTimeZone('UTC')),
            ['username' => 'root', 'password_hash' => password_hash('super-123456', PASSWORD_DEFAULT)]);
    }

    public function testSuperutenteAccedeSenzaRigaNelDatabase(): void
    {
        $db = $this->prepara();
        $a = $this->authSuper($db);
        Assert::vero(!$a->accedi('root', 'sbagliata', '1.1.1.1'));
        Assert::vero($a->accedi('root', 'super-123456', '1.1.1.1'));
        $c = $a->adminCorrente();
        Assert::uguale('root', $c['username']);
        Assert::uguale(null, $c['id'], 'nessun id: non compare in tabelle e registro');
        Assert::uguale(0, count($db->tutti("SELECT * FROM amministratori WHERE username = 'root'")));
        Assert::uguale(1, count((new AmministratoriRepo($db))->tutti()), 'elenco senza superutente');
        $a->esci();
        Assert::uguale(null, $a->adminCorrente());
    }

    public function testSuperutenteRimossoDallaConfigurazioneNonEntraPiu(): void
    {
        $db = $this->prepara();
        $this->authSuper($db)->accedi('root', 'super-123456', '1.1.1.1');
        Assert::uguale(null, $this->auth($db, '2026-12-02 10:00:00')->adminCorrente());
    }

    public function testSuperutenteSoggettoAlBloccoPerTentativi(): void
    {
        $db = $this->prepara();
        $a = $this->authSuper($db);
        for ($i = 0; $i < 5; $i++) {
            $a->accedi('root', 'sbagliata', '4.4.4.4');
        }
        Assert::vero(!$a->accedi('root', 'super-123456', '4.4.4.4'));
    }

    /** Dopo il caricamento di una nuova versione, la prima pagina admin applica le migrazioni nuove. */
    public function testAccessoAdminApplicaMigrazioniNuove(): void
    {
        $db = $this->prepara();
        \App\Contesto::impostaDb($db);
        $file = APP_ROOT . '/migrations/999_prova_aggiornamento.sql';
        file_put_contents($file, "CREATE TABLE prova_aggiornamento (id INT PRIMARY KEY);
");
        try {
            Assert::vero($this->auth($db, '2026-12-02 10:00:00')->accedi('admin', 'giusta-123456', '1.1.1.1'));
            $a = AuthAdmin::richiedi();
            Assert::uguale('admin', $a['username']);
            Assert::uguale(1, count($db->tutti("SHOW TABLES LIKE 'prova_aggiornamento'")));
        } finally {
            @unlink($file);
            $_SESSION = [];
        }
    }
}
