<?php
declare(strict_types=1);

namespace Tests;

use App\Tempo;

final class TempoTest
{
    public function testIntervalloGiornoUtcCambioOra(): void
    {
        [$a, $b] = Tempo::intervalloGiornoUtc('2026-10-25'); // 25 ore
        Assert::uguale('2026-10-24 22:00:00', $a);
        Assert::uguale('2026-10-25 23:00:00', $b);
        [$a, $b] = Tempo::intervalloGiornoUtc('2026-03-29'); // 23 ore
        Assert::uguale('2026-03-28 23:00:00', $a);
        Assert::uguale('2026-03-29 22:00:00', $b);
    }

    public function testConversioni(): void
    {
        Assert::uguale('08:52', Tempo::daUtc('2026-12-02 07:52:40')->format('H:i'));
        Assert::uguale('Europe/Rome', Tempo::daUtc('2026-12-02 07:52:40')->getTimezone()->getName());
        Assert::uguale('2026-07-01 06:30:00', Tempo::aUtc(new \DateTimeImmutable('2026-07-01 08:30:00')));
        Assert::uguale(532, Tempo::minutoDelGiorno(new \DateTimeImmutable('2026-12-02 08:52:59')));
    }

    public function testFormatoOre(): void
    {
        Assert::uguale(['8:14', '0:00', '152:30', '0:05'], [Tempo::formatoOre(494), Tempo::formatoOre(0), Tempo::formatoOre(9150), Tempo::formatoOre(5)]);
    }

    public function testMinutiDaTesto(): void
    {
        Assert::uguale(510, Tempo::minutiDaTesto('8:30'));
        Assert::uguale(480, Tempo::minutiDaTesto('8'));
        Assert::uguale(0, Tempo::minutiDaTesto(''));
        Assert::uguale(450, Tempo::minutiDaTesto(' 7:30 '));
        Assert::uguale(null, Tempo::minutiDaTesto('8:75'));
        Assert::uguale(null, Tempo::minutiDaTesto('abc'));
        Assert::uguale(null, Tempo::minutiDaTesto('25:00'));
    }

    public function testDataLunga(): void
    {
        Assert::uguale('mercoledì 2 dicembre 2026', \App\Formato::dataLunga(new \DateTimeImmutable('2026-12-02')));
        Assert::uguale('Dicembre 2026', \App\Formato::meseAnno(2026, 12));
        Assert::uguale('lun', \App\Formato::giornoBreve(new \DateTimeImmutable('2026-11-30')));
    }
}
