<?php
declare(strict_types=1);

namespace Tests;

/** Orario locale del 2 dicembre 2026, es. t('08:52'). */
function t(string $hhmm, string $data = '2026-12-02'): \DateTimeImmutable
{
    return new \DateTimeImmutable("$data $hhmm");
}
