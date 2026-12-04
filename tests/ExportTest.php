<?php
declare(strict_types=1);

namespace Tests;

use App\Calcolo\ReportMese;
use App\Export\EsportatoreCsv;
use App\Export\EsportatorePdf;
use App\Export\Esportatori;

final class ExportTest
{
    private static function reportDi(string $nome, string $cognome, array $assenze = []): array
    {
        return ReportMese::genera(
            ['id' => 1, 'nome' => $nome, 'cognome' => $cognome, 'matricola' => '7'],
            2026, 12,
            [t('08:52', '2026-12-01'), t('13:01', '2026-12-01'), t('14:00', '2026-12-01'), t('18:05', '2026-12-01')],
            $assenze,
            [['dal' => '2026-01-01', 'minuti' => [1 => 480, 2 => 480, 3 => 480, 4 => 480, 5 => 480, 6 => 0, 7 => 0]]],
            [], 0,
        );
    }

    private const AZIENDA = ['ragione_sociale' => 'Ditta Srl', 'logo_percorso' => null];

    public function testCsvBomSeparatoreAccenti(): void
    {
        $csv = (new EsportatoreCsv())->genera(self::AZIENDA, [self::reportDi('Niccolò', "D'Agostino")]);
        Assert::uguale("\xEF\xBB\xBF", substr($csv, 0, 3));
        Assert::vero(str_contains($csv, "D'Agostino;Niccolò;2026-12-01;"));
        $righe = explode("\r\n", trim(substr($csv, 3)));
        Assert::uguale('matricola;cognome;nome;data;timbrature;previste;lavorate;ordinarie;straordinario;mancanti;ferie;malattia;altra_assenza;anomalie', $righe[0]);
        Assert::uguale(32, count($righe)); // intestazione + 31 giorni
    }

    public function testCsvRigaGiornataNormale(): void
    {
        $csv = (new EsportatoreCsv())->genera(self::AZIENDA, [self::reportDi('Mario', 'Rossi')]);
        Assert::vero(str_contains($csv, "7;Rossi;Mario;2026-12-01;08:52-13:01 14:00-18:05;8:00;8:14;8:00;0:14;0:00;0:00;0:00;0:00;\r\n"));
        Assert::vero(str_contains($csv, "7;Rossi;Mario;2026-12-02;;8:00;0:00;0:00;0:00;8:00;0:00;0:00;0:00;nessuna timbratura\r\n"));
    }

    public function testCsvColonneAssenzaPerTipo(): void
    {
        $r = self::reportDi('Mario', 'Rossi', ['2026-12-02' => ['minuti' => 0, 'giornata_intera' => true, 'tipo' => 'ferie']]);
        $csv = (new EsportatoreCsv())->genera(self::AZIENDA, [$r]);
        Assert::vero(str_contains($csv, "7;Rossi;Mario;2026-12-02;;8:00;0:00;0:00;0:00;0:00;8:00;0:00;0:00;\r\n"));
    }

    public function testCsvCampoConSeparatoreTraVirgolette(): void
    {
        $csv = (new EsportatoreCsv())->genera(self::AZIENDA, [self::reportDi('Anna;Maria', 'Bianchi "Bi"')]);
        Assert::vero(str_contains($csv, '7;"Bianchi ""Bi""";"Anna;Maria";2026-12-01'));
    }

    public function testPdfValido(): void
    {
        $pdf = (new EsportatorePdf())->genera(['ragione_sociale' => 'Ditta Srl', 'logo_percorso' => null],
            [self::reportDi('Mario', 'Rossi'), self::reportDi('Niccolò', "D'Agostino")]);
        Assert::uguale('%PDF', substr($pdf, 0, 4));
        Assert::vero(strlen($pdf) > 2000);
    }

    public function testPdfConLogo(): void
    {
        $logo = sys_get_temp_dir() . '/logo_test.png';
        $img = imagecreatetruecolor(300, 100);
        imagepng($img, $logo);
        $pdf = (new EsportatorePdf())->genera(['ragione_sociale' => 'Ditta', 'logo_percorso' => $logo], [self::reportDi('Mario', 'Rossi')]);
        Assert::uguale('%PDF', substr($pdf, 0, 4));
        unlink($logo);
    }

    public function testRegistro(): void
    {
        $tutti = Esportatori::tutti();
        Assert::uguale(['pdf', 'csv'], array_keys($tutti));
        Assert::uguale('application/pdf', $tutti['pdf']->mime());
        Assert::uguale('csv', $tutti['csv']->estensione());
    }
}
