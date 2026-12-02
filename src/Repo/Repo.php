<?php
declare(strict_types=1);

namespace App\Repo;

use App\Db\Db;
use App\Tempo;

abstract class Repo
{
    public function __construct(protected readonly Db $db)
    {
    }

    protected static function adessoUtc(): string
    {
        return Tempo::aUtc(Tempo::adesso());
    }
}
