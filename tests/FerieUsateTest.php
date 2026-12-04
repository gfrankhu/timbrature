<?php
declare(strict_types=1);

namespace Tests;

use App\Repo\DipendentiRepo;
use App\Repo\AssenzeRepo;
use App\Servizi\FerieUsate;

final class FerieUsateTest
{
    public function testFerieUsateMeseEAnno(): void
    {
        $db = dbProva();
        $id = creaDipendente($db);
        $ass = new AssenzeRepo($db);
        $ass->salva($id, '2026-03-02', 0, true, 'ferie');
        $ass->salva($id, '2026-03-03', 0, true, 'ferie');
        $ass->salva($id, '2026-03-04', 0, true, 'malattia');
        $ass->salva($id, '2026-12-01', 240, false, 'ferie');
        $ass->salva($id, '2026-12-10', 0, true, 'ferie');
        $ass->salva($id, '2025-12-15', 0, true, 'ferie'); // anno precedente: non conta
        $dip = (new DipendentiRepo($db))->trova($id);
        $f = FerieUsate::calcola($db, $dip, new \DateTimeImmutable('2026-12-05'));
        Assert::uguale(['mese_giorni' => 1, 'mese_minuti' => 720, 'anno_giorni' => 3, 'anno_minuti' => 1680], $f);
    }
}
