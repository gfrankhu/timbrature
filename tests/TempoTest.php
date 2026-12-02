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
}
