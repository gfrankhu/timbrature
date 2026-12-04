<?php
declare(strict_types=1);

namespace Tests;

use App\Calcolo\ReportMese;

final class ReportMeseTest
{
    private const OTTO_ORE = [1 => 480, 2 => 480, 3 => 480, 4 => 480, 5 => 480, 6 => 0, 7 => 0];

    public function testOrarioCambiaAMetaMese(): void
    {
        $orari = [
            ['dal' => '2026-01-01', 'minuti' => self::OTTO_ORE],
            ['dal' => '2026-12-16', 'minuti' => [1 => 240, 2 => 240, 3 => 240, 4 => 240, 5 => 240, 6 => 0, 7 => 0]],
        ];
        Assert::uguale(480, ReportMese::minutiPrevisti('2026-12-15', $orari, []));
        Assert::uguale(240, ReportMese::minutiPrevisti('2026-12-16', $orari, []));
        Assert::uguale(0, ReportMese::minutiPrevisti('2026-12-08', $orari, []));   // Immacolata
        Assert::uguale(0, ReportMese::minutiPrevisti('2025-12-01', $orari, []));   // prima di ogni orario
        Assert::uguale(0, ReportMese::minutiPrevisti('2026-12-14', $orari, ['2026-12-14'])); // chiusura aziendale
    }

    public function testOrariNonOrdinati(): void
    {
        $orari = [
            ['dal' => '2026-12-16', 'minuti' => [1 => 240, 2 => 240, 3 => 240, 4 => 240, 5 => 240, 6 => 0, 7 => 0]],
            ['dal' => '2026-01-01', 'minuti' => self::OTTO_ORE],
        ];
        Assert::uguale(240, ReportMese::minutiPrevisti('2026-12-17', $orari, []));
    }

    public function testTotaliMese(): void
    {
        $r = ReportMese::genera(
            ['id' => 1, 'nome' => 'Mario', 'cognome' => 'Rossi', 'matricola' => '7'],
            2026, 12, [],
            ['2026-12-02' => ['minuti' => 0, 'giornata_intera' => true]],
            [['dal' => '2026-01-01', 'minuti' => self::OTTO_ORE]], [], 0,
        );
        Assert::uguale(31, count($r['giorni']));
        // giorni lavorativi dic 2026: 23 feriali − 8 e 25 dicembre = 21
        Assert::uguale(10080, $r['totali']['previsti']);
        Assert::uguale(480, $r['totali']['assenza']);
        Assert::uguale(9600, $r['totali']['mancanti']);
        Assert::uguale(20, $r['totali']['anomalie']);
    }

    public function testTotaleGiornalieroArrotondatoNeiTotaliDelMese(): void
    {
        $t = static fn (string $d, string $o) => new \DateTimeImmutable("$d $o", new \DateTimeZone('Europe/Rome'));
        $r = ReportMese::genera(
            ['id' => 1, 'nome' => 'Mario', 'cognome' => 'Rossi', 'matricola' => '7'],
            2026, 12,
            [$t('2026-12-02', '08:00'), $t('2026-12-02', '16:07'), $t('2026-12-03', '08:00'), $t('2026-12-03', '15:56')],
            [], [['dal' => '2026-01-01', 'minuti' => self::OTTO_ORE]], [], 0, null, 15,
        );
        Assert::uguale(480, $r['giorni']['2026-12-02']->lavorati);
        Assert::uguale(465, $r['giorni']['2026-12-03']->lavorati);
        Assert::uguale(945, $r['totali']['lavorati']);
    }

    public function testTimbratureRaggruppatePerGiorno(): void
    {
        $r = ReportMese::genera(
            ['id' => 1, 'nome' => 'Mario', 'cognome' => 'Rossi', 'matricola' => '7'],
            2026, 12,
            [t('08:00', '2026-12-01'), t('12:00', '2026-12-01'), t('09:00', '2026-12-03'), t('10:30', '2026-12-03')],
            [], [['dal' => '2026-01-01', 'minuti' => self::OTTO_ORE]], [], 0,
        );
        Assert::uguale(240, $r['giorni']['2026-12-01']->lavorati);
        Assert::uguale(90, $r['giorni']['2026-12-03']->lavorati);
        Assert::uguale(330, $r['totali']['lavorati']);
    }

    public function testGiorniDaOggiInPoiSenzaAnomalie(): void
    {
        $r = ReportMese::genera(
            ['id' => 1, 'nome' => 'Mario', 'cognome' => 'Rossi', 'matricola' => '7'],
            2026, 12, [t('08:00', '2026-12-02')], [],
            [['dal' => '2026-01-01', 'minuti' => self::OTTO_ORE]], [], 0, '2026-12-02',
        );
        Assert::uguale(['giorno_vuoto'], $r['giorni']['2026-12-01']->anomalie);   // passato
        Assert::uguale(480, $r['giorni']['2026-12-01']->mancanti);
        Assert::uguale([], $r['giorni']['2026-12-02']->anomalie);                 // oggi: ancora al lavoro
        Assert::uguale(0, $r['giorni']['2026-12-02']->mancanti);
        Assert::uguale([], $r['giorni']['2026-12-03']->anomalie);                 // futuro
        Assert::uguale(0, $r['giorni']['2026-12-03']->mancanti);
        Assert::uguale(480, $r['giorni']['2026-12-03']->previsti);
        Assert::uguale(1, $r['totali']['anomalie']);
        Assert::uguale(480, $r['totali']['mancanti']);
    }

    public function testTotaliPerTipo(): void
    {
        $r = ReportMese::genera(
            ['id' => 1, 'nome' => 'Mario', 'cognome' => 'Rossi', 'matricola' => '7'],
            2026, 12, [],
            [
                '2026-12-01' => ['minuti' => 0, 'giornata_intera' => true, 'tipo' => 'ferie'],
                '2026-12-02' => ['minuti' => 0, 'giornata_intera' => true, 'tipo' => 'ferie'],
                '2026-12-03' => ['minuti' => 120, 'giornata_intera' => false, 'tipo' => 'malattia'],
                '2026-12-04' => ['minuti' => 0, 'giornata_intera' => true, 'tipo' => 'altra'],
            ],
            [['dal' => '2026-01-01', 'minuti' => self::OTTO_ORE]], [], 0,
        );
        $t = $r['totali'];
        Assert::uguale([960, 120, 480, 1560, 2], [$t['ferie'], $t['malattia'], $t['altra'], $t['assenza'], $t['giorni_ferie']]);
    }

    public function testFerieFutureConservateNelMeseInCorso(): void
    {
        $r = ReportMese::genera(
            ['id' => 1, 'nome' => 'Mario', 'cognome' => 'Rossi', 'matricola' => '7'],
            2026, 12, [],
            ['2026-12-10' => ['minuti' => 0, 'giornata_intera' => true, 'tipo' => 'ferie']],
            [['dal' => '2026-01-01', 'minuti' => self::OTTO_ORE]], [], 0, '2026-12-05',
        );
        Assert::uguale(480, $r['totali']['ferie']);
        Assert::uguale('ferie', $r['giorni']['2026-12-10']->tipoAssenza);
    }
}
