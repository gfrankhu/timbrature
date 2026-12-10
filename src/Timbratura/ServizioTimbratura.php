<?php
declare(strict_types=1);

namespace App\Timbratura;

use App\Db\Db;
use App\Repo\DipendentiRepo;
use App\Repo\DispositiviRepo;
use App\Repo\ImpostazioniRepo;
use App\Repo\TimbratureRepo;
use App\Tempo;

/** Registra una timbratura applicando le regole, in modo sicuro rispetto a tocchi simultanei. */
final class ServizioTimbratura
{
    public function __construct(private readonly Db $db)
    {
    }

    /**
     * @param bool $controllaRete false per i tocchi di un tag crittografato: la firma sostituisce il filtro sulle reti
     * @return array{esito:string, verso:?string, ora:string, nome:string}
     */
    public function timbra(array $dispositivo, array $dipendente, string $fonte, string $ip, \DateTimeImmutable $ora, bool $controllaRete = true): array
    {
        $ora = $ora->setTimezone(Tempo::locale());
        $impostazioni = new ImpostazioniRepo($this->db);
        $soglia = (int) $impostazioni->tutte()['soglia_doppio_tocco'];
        $ipConsentiti = $controllaRete ? $impostazioni->ipConsentiti() : [];
        $dipId = (int) $dipendente['id'];

        return $this->db->transazione(function () use ($dispositivo, $dipId, $dipendente, $fonte, $ip, $ora, $soglia, $ipConsentiti) {
            (new DipendentiRepo($this->db))->perUpdate($dipId);
            $timbrature = new TimbratureRepo($this->db);
            $oggi = array_column($timbrature->delGiorno($dipId, $ora->format('Y-m-d')), 'istante_locale');

            $decisione = RegoleTimbratura::valuta($ora, $oggi, $soglia, $ipConsentiti, $ip);
            $oraMostrata = $ora;
            if ($decisione['esito'] === 'registra') {
                $timbrature->inserisci($dipId, Tempo::aUtc($ora), $fonte, (int) $dispositivo['id'], null, null);
                (new DispositiviRepo($this->db))->tocca((int) $dispositivo['id']);
            } elseif ($decisione['esito'] === 'duplicata') {
                $oraMostrata = max($oggi);
            }
            return [
                'esito' => $decisione['esito'],
                'verso' => $decisione['verso'],
                'ora' => $oraMostrata->format('H:i'),
                'nome' => (string) $dipendente['nome'],
            ];
        });
    }
}
