<?php
declare(strict_types=1);

namespace Tests;

final class BootstrapTest
{
    public function testAutoloadETimezone(): void
    {
        Assert::uguale('Europe/Rome', date_default_timezone_get());
        Assert::uguale('UTF-8', mb_internal_encoding());
    }
}
