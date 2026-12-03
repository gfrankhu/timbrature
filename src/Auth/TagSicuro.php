<?php
declare(strict_types=1);

namespace App\Auth;

/**
 * Verifica dei tocchi su tag NTAG 424 DNA con Secure Unique NFC (NXP AN12196).
 *
 * Il tag scrive nell'indirizzo due valori che cambiano a ogni tocco:
 *   e = 16 byte cifrati (AES-128-CBC, IV a zero) con UID e contatore dei tocchi;
 *   c = firma di 8 byte (AES-CMAC) calcolata con una chiave di sessione derivata da UID e contatore.
 * Il server conosce la chiave, quindi può controllare entrambi senza altre informazioni.
 */
final class TagSicuro
{
    /** @return array{uid:string, contatore:int}|null  uid in esadecimale maiuscolo; null se non valido */
    public static function verifica(string $chiaveHex, string $e, string $c): ?array
    {
        if (!preg_match('/^[0-9a-fA-F]{32}$/', $chiaveHex)
            || !preg_match('/^[0-9a-fA-F]{32}$/', $e)
            || !preg_match('/^[0-9a-fA-F]{16}$/', $c)) {
            return null;
        }
        $chiave = hex2bin($chiaveHex);
        $chiaro = openssl_decrypt(hex2bin($e), 'aes-128-cbc', $chiave, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING, str_repeat("\0", 16));
        if ($chiaro === false || strlen($chiaro) !== 16) {
            return null;
        }
        $tipo = ord($chiaro[0]);
        // 0xC7 = UID e contatore presenti, UID di 7 byte
        if (($tipo & 0xC0) !== 0xC0 || ($tipo & 0x0F) !== 7) {
            return null;
        }
        $uid = substr($chiaro, 1, 7);
        $ctr = substr($chiaro, 8, 3);

        $sessione = self::cmac($chiave, "\x3C\xC3\x00\x01\x00\x80" . $uid . $ctr);
        $mac = self::cmac($sessione, '');
        $atteso = '';
        for ($i = 1; $i < 16; $i += 2) { // il tag trasmette solo i byte in posizione dispari
            $atteso .= $mac[$i];
        }
        if (!hash_equals(bin2hex($atteso), strtolower($c))) {
            return null;
        }
        return ['uid' => strtoupper(bin2hex($uid)), 'contatore' => unpack('V', $ctr . "\0")[1]];
    }

    /** Chiave casuale di 16 byte in esadecimale (32 caratteri). */
    public static function nuovaChiave(): string
    {
        return bin2hex(random_bytes(16));
    }

    /** AES-128-CMAC (RFC 4493). */
    public static function cmac(string $chiave, string $messaggio): string
    {
        $aes = static fn (string $blocco): string => openssl_encrypt($blocco, 'aes-128-ecb', $chiave, OPENSSL_RAW_DATA | OPENSSL_ZERO_PADDING);
        $k1 = self::raddoppia($aes(str_repeat("\0", 16)));
        $k2 = self::raddoppia($k1);

        $n = max(1, intdiv(strlen($messaggio) + 15, 16));
        $completo = $messaggio !== '' && strlen($messaggio) % 16 === 0;
        $ultimo = substr($messaggio, ($n - 1) * 16);
        $ultimo = $completo ? ($ultimo ^ $k1) : (str_pad($ultimo . "\x80", 16, "\0") ^ $k2);

        $x = str_repeat("\0", 16);
        for ($i = 0; $i < $n - 1; $i++) {
            $x = $aes($x ^ substr($messaggio, $i * 16, 16));
        }
        return $aes($x ^ $ultimo);
    }

    private static function raddoppia(string $b): string
    {
        $riporto = (ord($b[0]) & 0x80) !== 0;
        $out = '';
        for ($i = 0; $i < 16; $i++) {
            $successivo = $i < 15 ? (ord($b[$i + 1]) >> 7) : 0;
            $out .= chr(((ord($b[$i]) << 1) | $successivo) & 0xFF);
        }
        return $riporto ? substr($out, 0, 15) . chr(ord($out[15]) ^ 0x87) : $out;
    }
}
