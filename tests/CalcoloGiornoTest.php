<?php
declare(strict_types=1);

namespace Tests;

use App\Calcolo\CalcoloGiorno;

final class CalcoloGiornoTest
{
    public function testGiornataNormale(): void
    {
        $e = CalcoloGiorno::calcola([t('08:52'), t('13:01'), t('14:00'), t('18:05')], 480, null, false, 0);
        Assert::uguale([494, 480, 14, 0], [$e->lavorati, $e->ordinari, $e->straordinari, $e->mancanti]);
        Assert::uguale([['08:52', '13:01'], ['14:00', '18:05']], $e->coppie);
        Assert::uguale([], $e->anomalie);
        Assert::uguale(null, $e->spaiata);
    }

    public function testArrotondamento15(): void
    {
        $e = CalcoloGiorno::calcola([t('08:52'), t('13:01'), t('14:00'), t('18:05')], 480, null, false, 15);
        Assert::uguale([480, 0], [$e->lavorati, $e->straordinari]);
        Assert::uguale(['08:52', '13:01'], $e->coppie[0]); // originali invariati
    }

    public function testTotaleGiornalieroPerDifettoAiQuindiciMinuti(): void
    {
        // 8 h 07 → 8 h 00; 7 h 56 → 7 h 45; 7 h 45 esatte restano
        $a = CalcoloGiorno::calcola([t('08:00'), t('12:00'), t('13:00'), t('17:07')], 480, null, false, 0, 15);
        Assert::uguale([487 - 7, 0], [$a->lavorati, $a->straordinari]);
        $b = CalcoloGiorno::calcola([t('08:00'), t('12:00'), t('13:00'), t('16:56')], 480, null, false, 0, 15);
        Assert::uguale([465, 15], [$b->lavorati, $b->mancanti]);
        $c = CalcoloGiorno::calcola([t('08:00'), t('15:45')], 480, null, false, 0, 15);
        Assert::uguale(465, $c->lavorati);
        Assert::uguale(487, CalcoloGiorno::calcola([t('08:00'), t('12:00'), t('13:00'), t('17:07')], 480, null, false, 0, 0)->lavorati);
    }

    public function testTotaleGiornalieroApplicatoDopoArrotondamentoDiEntrataEUscita(): void
    {
        // entrata 08:07→08:15, uscita 17:08→17:00 (passo 15) = 525; totale a 30 minuti → 510
        $e = CalcoloGiorno::calcola([t('08:07'), t('17:08')], 480, null, false, 15, 30);
        Assert::uguale(510, $e->lavorati);
    }

    public function testArrotondamentoCoppiaNegativa(): void
    {
        Assert::uguale(0, CalcoloGiorno::calcola([t('08:58'), t('09:05')], 480, null, false, 15)->lavorati);
    }

    public function testTimbratureDispari(): void
    {
        $e = CalcoloGiorno::calcola([t('08:55'), t('13:02'), t('14:00')], 480, null, false, 0);
        Assert::uguale(247, $e->lavorati);
        Assert::uguale('14:00', $e->spaiata);
        Assert::uguale(['manca_uscita'], $e->anomalie);
    }

    public function testTimbratureNonOrdinate(): void
    {
        $e = CalcoloGiorno::calcola([t('14:00'), t('18:00'), t('08:00'), t('12:00')], 480, null, false, 0);
        Assert::uguale([['08:00', '12:00'], ['14:00', '18:00']], $e->coppie);
        Assert::uguale(480, $e->lavorati);
    }

    public function testAssenzaAOre(): void
    {
        $e = CalcoloGiorno::calcola([t('08:00'), t('12:00'), t('13:00'), t('16:00')], 480, 120, false, 0);
        Assert::uguale([420, 120, 360, 360, 60, 0],
            [$e->lavorati, $e->assenza, $e->dovuti, $e->ordinari, $e->straordinari, $e->mancanti]);
    }

    public function testAssenzaGiornataIntera(): void
    {
        $e = CalcoloGiorno::calcola([], 480, null, true, 0);
        Assert::uguale([480, 0, 0], [$e->assenza, $e->dovuti, $e->mancanti]);
        Assert::uguale([], $e->anomalie);
    }

    public function testGiornoVuoto(): void
    {
        $e = CalcoloGiorno::calcola([], 480, null, false, 0);
        Assert::uguale(480, $e->mancanti);
        Assert::uguale(['giorno_vuoto'], $e->anomalie);
    }

    public function testLavoroInChiusura(): void
    {
        $e = CalcoloGiorno::calcola([t('09:00'), t('11:00')], 0, null, false, 0);
        Assert::uguale([120, 0, 120], [$e->lavorati, $e->ordinari, $e->straordinari]);
        Assert::uguale([], $e->anomalie);
        Assert::uguale(['assenza_in_chiusura'], CalcoloGiorno::calcola([], 0, 60, false, 0)->anomalie);
    }

    public function testTipoAssenza(): void
    {
        $e = CalcoloGiorno::calcola([], 480, null, true, 0, 0, 'ferie');
        Assert::uguale('ferie', $e->tipoAssenza);
        Assert::uguale(480, $e->assenzaDi('ferie'));
        Assert::uguale(0, $e->assenzaDi('malattia'));
        Assert::uguale(null, CalcoloGiorno::calcola([], 480, null, false, 0)->tipoAssenza);
    }
}
