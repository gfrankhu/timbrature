<?php
declare(strict_types=1);

namespace App\Auth;

/** Segreti casuali. Nel database si salva solo l'hash. */
final class Token
{
    public static function nuovo(int $byte = 32): string
    {
        return bin2hex(random_bytes($byte));
    }

    public static function hash(string $t): string
    {
        return hash('sha256', $t);
    }
}
