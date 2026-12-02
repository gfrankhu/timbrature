<?php
declare(strict_types=1);

namespace App\Controller;

use App\Contesto;
use App\Export\Esportatori;
use App\Http\Richiesta;
use App\Http\Risposta;
use App\Repo\ImpostazioniRepo;
use App\Servizi\DatiReport;
use App\Tempo;

final class ReportController
{
    public static function anteprima(array $admin): Risposta
    {
        [$anno, $mese] = DatiReport::meseDaTesto(Richiesta::get('mese'), Tempo::adesso()->modify('first day of last month'));
        return Pagina::admin('admin/report', [
            'titolo' => 'Report mensile',
            'anno' => $anno,
            'mese' => $mese,
            'meseTesto' => sprintf('%04d-%02d', $anno, $mese),
            'reports' => DatiReport::perMese(Contesto::db(), $anno, $mese),
            'esportatori' => Esportatori::tutti(),
        ], $admin, 'report');
    }

    public static function scarica(array $admin): Risposta
    {
        $esportatori = Esportatori::tutti();
        $formato = Richiesta::get('formato');
        if (!isset($esportatori[$formato])) {
            flash('Formato di esportazione sconosciuto.', 'errore');
            return Risposta::redirect('/admin/report');
        }
        [$anno, $mese] = DatiReport::meseDaTesto(Richiesta::get('mese'), Tempo::adesso());
        $db = Contesto::db();
        $e = $esportatori[$formato];
        $corpo = $e->genera(self::azienda($db), DatiReport::perMese($db, $anno, $mese));
        return Risposta::file($corpo, $e->mime(), sprintf('presenze-%04d-%02d.%s', $anno, $mese, $e->estensione()));
    }

    /** @return array{ragione_sociale:string, logo_percorso:?string} */
    public static function azienda(\App\Db\Db $db): array
    {
        $imp = (new ImpostazioniRepo($db))->tutte();
        $logo = $imp['logo'] !== '' ? APP_ROOT . '/storage/' . basename($imp['logo']) : null;
        return ['ragione_sociale' => $imp['ragione_sociale'], 'logo_percorso' => $logo !== null && is_file($logo) ? $logo : null];
    }
}
