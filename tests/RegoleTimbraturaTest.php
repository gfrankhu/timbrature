<?php
declare(strict_types=1);

namespace Tests;

use App\Timbratura\RegoleTimbratura;

final class RegoleTimbraturaTest
{
    public function testPrimaDelGiornoEntrata(): void
    {
        Assert::uguale(['esito' => 'registra', 'verso' => 'E'], RegoleTimbratura::valuta(t('08:50'), [], 60, [], '1.2.3.4'));
    }

    public function testSecondaUscita(): void
    {
        Assert::uguale('U', RegoleTimbratura::valuta(t('13:00'), [t('08:50')], 60, [], '1.2.3.4')['verso']);
    }

    public function testDoppioTocco(): void
    {
        Assert::uguale(['esito' => 'duplicata', 'verso' => 'E'],
            RegoleTimbratura::valuta(new \DateTimeImmutable('2026-12-02 08:50:59'), [t('08:50')], 60, [], 'x'));
    }

    public function testDoppioToccoUsaUltimaAnticheSeNonOrdinate(): void
    {
        Assert::uguale(['esito' => 'duplicata', 'verso' => 'U'],
            RegoleTimbratura::valuta(new \DateTimeImmutable('2026-12-02 13:00:30'), [t('13:00'), t('08:50')], 60, [], 'x'));
    }

    public function testOltreSoglia(): void
    {
        Assert::uguale('registra',
            RegoleTimbratura::valuta(new \DateTimeImmutable('2026-12-02 08:51:01'), [t('08:50')], 60, [], 'x')['esito']);
    }

    public function testIp(): void
    {
        Assert::vero(RegoleTimbratura::ipConsentito('192.168.1.77', ['192.168.1.0/24']));
        Assert::vero(!RegoleTimbratura::ipConsentito('192.168.2.1', ['192.168.1.0/24', '10.0.0.1']));
        Assert::vero(RegoleTimbratura::ipConsentito('2001:db8::1', ['2001:db8::1']));
        Assert::vero(!RegoleTimbratura::ipConsentito('10.0.0.1', ['banana']));
        Assert::uguale('ip_non_consentito', RegoleTimbratura::valuta(t('08:50'), [], 60, ['10.0.0.1'], '10.0.0.2')['esito']);
        Assert::uguale(null, RegoleTimbratura::valuta(t('08:50'), [], 60, ['10.0.0.1'], '10.0.0.2')['verso']);
    }
}
