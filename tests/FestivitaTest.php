<?php
declare(strict_types=1);

namespace Tests;

use App\Calcolo\Festivita;

final class FestivitaTest
{
    public function testFestivita2026(): void
    {
        $f = Festivita::nazionali(2026);
        foreach (['2026-01-01', '2026-01-06', '2026-04-05', '2026-04-06', '2026-04-25', '2026-05-01',
                  '2026-06-02', '2026-08-15', '2026-11-01', '2026-12-08', '2026-12-25', '2026-12-26'] as $d) {
            Assert::vero(isset($f[$d]), $d);
        }
        Assert::uguale(12, count($f));
    }

    public function testPasquetta(): void
    {
        Assert::vero(isset(Festivita::nazionali(2027)['2027-03-29']), 'Pasquetta 2027');
        Assert::vero(isset(Festivita::nazionali(2025)['2025-04-21']), 'Pasquetta 2025');
        Assert::vero(isset(Festivita::nazionali(2038)['2038-04-26']), 'Pasquetta 2038');
    }

    public function testChiusure(): void
    {
        Assert::vero(Festivita::isChiusura('2026-08-14', ['2026-08-14']));
        Assert::vero(Festivita::isChiusura('2026-12-25', []));
        Assert::vero(!Festivita::isChiusura('2026-12-02', []));
    }
}
