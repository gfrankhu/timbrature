<?php
declare(strict_types=1);

namespace App\Timbratura;

use App\Auth\TagSicuro;
use App\Db\Db;
use App\Repo\TagContatoriRepo;

/** Decide se un tocco può arrivare alla timbratura, in base al tipo di tag scelto in Configurazione. */
final class VerificaTag
{
    /**
     * Il tocco porta l'indirizzo firmato di un tag crittografato: la firma e il contatore (già verificati da controlla)
     * provano che il telefono era sul tag, quindi non serve controllare la rete.
     * Va chiamato solo dopo che controlla() ha dato il via libera.
     *
     * @param array<string,string> $impostazioni
     */
    public static function toccoCifrato(array $impostazioni, string $e, string $c): bool
    {
        return ($impostazioni['tipo_tag'] ?? 'classico') === 'crittografato' && $e !== '' && $c !== '';
    }

    /**
     * Tag crittografato: con l'indirizzo firmato (e, c) serve un tocco valido e mai visto.
     * Senza firma (QR, comando rapido, indirizzo scritto a mano) si ammette solo se sono configurate
     * le reti consentite: il controllo dell'IP avviene poi nella timbratura.
     *
     * @param array<string,string> $impostazioni
     * @param list<string> $ipConsentiti
     * @return ?string null = tocco ammesso, altrimenti il messaggio da mostrare
     */
    public static function controlla(
        array $impostazioni,
        array $ipConsentiti,
        string $e,
        string $c,
        int $dispositivoId,
        Db $db,
        \DateTimeImmutable $ora,
    ): ?string {
        if (($impostazioni['tipo_tag'] ?? 'classico') !== 'crittografato') {
            return null;
        }
        if ($e === '' && $c === '') {
            return $ipConsentiti === [] ? 'Per timbrare avvicina il telefono al tag.' : null;
        }
        $tocco = TagSicuro::verifica((string) $impostazioni['chiave_tag'], $e, $c);
        if ($tocco === null) {
            return 'Tag non riconosciuto. Avvicina di nuovo il telefono al tag.';
        }
        $valido = (new TagContatoriRepo($db))->accetta(
            $tocco['uid'],
            $tocco['contatore'],
            $dispositivoId,
            $ora->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            (int) $impostazioni['soglia_doppio_tocco'],
        );
        return $valido ? null : 'Tocco già usato o non valido. Avvicina di nuovo il telefono al tag.';
    }
}
