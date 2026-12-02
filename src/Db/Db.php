<?php
declare(strict_types=1);

namespace App\Db;

/** Wrapper sottile su PDO. La sessione MySQL lavora in UTC. */
final class Db
{
    public function __construct(public readonly \PDO $pdo)
    {
    }

    /** @param array{host:string, porta?:int, nome:string, utente:string, password:string} $c */
    public static function da(array $c): self
    {
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $c['host'], $c['porta'] ?? 3306, $c['nome']);
        $pdo = new \PDO($dsn, $c['utente'], $c['password'], [
            \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            \PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_ASSOC,
            \PDO::ATTR_EMULATE_PREPARES => false,
            \PDO::ATTR_TIMEOUT => 10,
        ]);
        $pdo->exec("SET time_zone = '+00:00'");
        return new self($pdo);
    }

    public function query(string $sql, array $p = []): \PDOStatement
    {
        $st = $this->pdo->prepare($sql);
        $st->execute($p);
        return $st;
    }

    public function uno(string $sql, array $p = []): ?array
    {
        $r = $this->query($sql, $p)->fetch();
        return $r === false ? null : $r;
    }

    public function tutti(string $sql, array $p = []): array
    {
        return $this->query($sql, $p)->fetchAll();
    }

    public function ultimoId(): int
    {
        return (int) $this->pdo->lastInsertId();
    }

    /**
     * @template T
     * @param callable(self):T $f
     * @return T
     */
    public function transazione(callable $f): mixed
    {
        $this->pdo->beginTransaction();
        try {
            $r = $f($this);
            $this->pdo->commit();
            return $r;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
}
