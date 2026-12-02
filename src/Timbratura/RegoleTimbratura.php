<?php
declare(strict_types=1);

namespace App\Timbratura;

/** Decide se una timbratura va registrata (spec §7.4). Nessun accesso al DB. */
final class RegoleTimbratura
{
    /**
     * @param list<\DateTimeImmutable> $timbratureOggi valide del giorno locale, ordine qualsiasi
     * @param list<string> $ipConsentiti vuoto = nessun filtro
     * @return array{esito:'registra'|'duplicata'|'ip_non_consentito', verso:?string}
     */
    public static function valuta(
        \DateTimeImmutable $ora,
        array $timbratureOggi,
        int $sogliaSecondi,
        array $ipConsentiti,
        string $ip,
    ): array {
        if ($ipConsentiti !== [] && !self::ipConsentito($ip, $ipConsentiti)) {
            return ['esito' => 'ip_non_consentito', 'verso' => null];
        }
        $n = count($timbratureOggi);
        if ($n > 0) {
            $ultima = max($timbratureOggi);
            if ($ora->getTimestamp() - $ultima->getTimestamp() < $sogliaSecondi) {
                return ['esito' => 'duplicata', 'verso' => $n % 2 === 1 ? 'E' : 'U'];
            }
        }
        return ['esito' => 'registra', 'verso' => $n % 2 === 0 ? 'E' : 'U'];
    }

    /** @param list<string> $consentiti IP esatti o CIDR IPv4 */
    public static function ipConsentito(string $ip, array $consentiti): bool
    {
        foreach ($consentiti as $voce) {
            $voce = trim($voce);
            if ($voce === $ip) {
                return true;
            }
            if (str_contains($voce, '/') && self::inCidr($ip, $voce)) {
                return true;
            }
        }
        return false;
    }

    public static function voceValida(string $voce): bool
    {
        if (filter_var($voce, FILTER_VALIDATE_IP) !== false) {
            return true;
        }
        if (!preg_match('~^(\d{1,3}(?:\.\d{1,3}){3})/(\d{1,2})$~', $voce, $m)) {
            return false;
        }
        return filter_var($m[1], FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false && (int) $m[2] <= 32;
    }

    private static function inCidr(string $ip, string $cidr): bool
    {
        if (!self::voceValida($cidr) || filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false) {
            return false;
        }
        [$rete, $bit] = explode('/', $cidr);
        $maschera = (int) $bit === 0 ? 0 : (~0 << (32 - (int) $bit)) & 0xFFFFFFFF;
        return (ip2long($ip) & $maschera) === (ip2long($rete) & $maschera);
    }
}
