<?php
declare(strict_types=1);

namespace App\Auth;

use App\Contesto;
use App\Db\Migratore;
use App\Http\Risposta;
use App\Repo\AmministratoriRepo;
use App\Repo\TentativiLoginRepo;

/** Login amministratori con blocco dopo troppi tentativi falliti per IP. */
final class AuthAdmin
{
    public const MAX_TENTATIVI = 5;
    public const FINESTRA_MINUTI = 15;

    /** @var callable():\DateTimeImmutable */
    private $adesso;

    public function __construct(
        private readonly AmministratoriRepo $amministratori,
        private readonly TentativiLoginRepo $tentativi,
        ?callable $adesso = null,
        /** Superutente definito solo in config/config.php: nessuna riga nel database, quindi invisibile ovunque. */
        private readonly ?array $superutente = null,
    ) {
        $this->adesso = $adesso ?? static fn () => new \DateTimeImmutable('now', new \DateTimeZone('UTC'));
    }

    public static function standard(): self
    {
        $db = Contesto::db();
        $super = is_array(CONFIG) ? (CONFIG['superutente'] ?? null) : null;
        return new self(new AmministratoriRepo($db), new TentativiLoginRepo($db), null, is_array($super) ? $super : null);
    }

    public function bloccato(string $ip): bool
    {
        $da = ($this->adesso)()->modify('-' . self::FINESTRA_MINUTI . ' minutes')->format('Y-m-d H:i:s');
        return $this->tentativi->conta($ip, $da) >= self::MAX_TENTATIVI;
    }

    public function accedi(string $username, string $password, string $ip): bool
    {
        if ($this->bloccato($ip)) {
            return false;
        }
        $super = $this->superutenteValido();
        if ($super !== null && hash_equals($super['username'], $username)) {
            return $this->accediSuperutente($super, $password, $ip);
        }
        $admin = $this->amministratori->perUsername($username);
        // Verifica comunque un hash per non rivelare se l'utente esiste dai tempi di risposta.
        $hash = $admin['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        if (!password_verify($password, $hash) || $admin === null) {
            $this->tentativi->registra($ip, ($this->adesso)()->format('Y-m-d H:i:s'));
            return false;
        }
        if (password_needs_rehash($admin['password_hash'], PASSWORD_DEFAULT)) {
            $this->amministratori->aggiornaPassword((int) $admin['id'], password_hash($password, PASSWORD_DEFAULT));
        }
        $this->tentativi->pulisci($ip);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        unset($_SESSION['superutente']);
        $_SESSION['admin_id'] = (int) $admin['id'];
        return true;
    }

    /** @return array{username:string, password_hash:string}|null */
    private function superutenteValido(): ?array
    {
        $s = $this->superutente;
        if (is_array($s) && is_string($s['username'] ?? null) && $s['username'] !== '' && is_string($s['password_hash'] ?? null)) {
            return $s;
        }
        return null;
    }

    private function accediSuperutente(array $super, string $password, string $ip): bool
    {
        if (!password_verify($password, $super['password_hash'])) {
            $this->tentativi->registra($ip, ($this->adesso)()->format('Y-m-d H:i:s'));
            return false;
        }
        $this->tentativi->pulisci($ip);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        unset($_SESSION['admin_id']);
        $_SESSION['superutente'] = true;
        return true;
    }

    /** @return array{id:?int, username:string}|null  id nullo = superutente (non esiste nel database). */
    public function adminCorrente(): ?array
    {
        if (($_SESSION['superutente'] ?? false) === true) {
            $super = $this->superutenteValido();
            return $super === null ? null : ['id' => null, 'username' => $super['username']];
        }
        $id = $_SESSION['admin_id'] ?? null;
        if (!is_int($id)) {
            return null;
        }
        $a = $this->amministratori->trova($id);
        return $a === null ? null : ['id' => (int) $a['id'], 'username' => $a['username']];
    }

    public function esci(): void
    {
        unset($_SESSION['admin_id'], $_SESSION['superutente']);
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    /**
     * Admin corrente oppure una Risposta di redirect al login.
     * Applica le migrazioni di una versione appena caricata via FTP (idempotente, costo trascurabile).
     */
    public static function richiedi(): array|Risposta
    {
        $a = self::standard()->adminCorrente();
        if ($a === null) {
            return Risposta::redirect('/admin/login');
        }
        Migratore::applica(Contesto::db(), APP_ROOT . '/migrations');
        return $a;
    }
}
