<?php
declare(strict_types=1);

namespace App\Export;

use App\Formato;
use App\Tempo;

require_once APP_ROOT . '/vendor/fpdf/fpdf.php';

/** PDF mensile per il consulente paghe: una sezione per dipendente e un riepilogo finale. */
final class EsportatorePdf implements Esportatore
{
    /** Colonne della tabella giornaliera: [titolo, larghezza mm, allineamento]. Totale 277 mm (A4 orizzontale). */
    private const COLONNE = [
        ['Giorno', 20, 'L'], ['Timbrature', 66, 'L'], ['Previste', 19, 'R'], ['Lavorate', 19, 'R'],
        ['Ordinarie', 19, 'R'], ['Straord.', 19, 'R'], ['Mancanti', 19, 'R'],
        ['Ferie', 15, 'R'], ['Malattia', 15, 'R'], ['Altra', 15, 'R'], ['Anomalie', 51, 'L'],
    ];
    private const RIGA = 4.8;

    public function id(): string
    {
        return 'pdf';
    }

    public function nome(): string
    {
        return 'PDF';
    }

    public function estensione(): string
    {
        return 'pdf';
    }

    public function mime(): string
    {
        return 'application/pdf';
    }

    public function genera(array $azienda, array $reports): string
    {
        $titolo = $reports === [] ? 'Presenze' : 'Presenze ' . Formato::meseAnno($reports[0]['anno'], $reports[0]['mese']);
        $pdf = new PdfPresenze('L', 'mm', 'A4');
        $pdf->intestazione = [
            'ragione_sociale' => self::t($azienda['ragione_sociale']),
            'titolo' => self::t($titolo),
            'logo' => $azienda['logo_percorso'] !== null && is_file($azienda['logo_percorso']) ? $azienda['logo_percorso'] : null,
        ];
        $pdf->SetTitle(self::t($titolo));
        $pdf->SetCreator('Timbrature');
        $pdf->AliasNbPages();
        $pdf->SetMargins(10, 10, 10);
        $pdf->SetAutoPageBreak(true, 12);

        foreach ($reports as $r) {
            $pdf->AddPage();
            $this->sezioneDipendente($pdf, $r);
        }
        $pdf->AddPage();
        $this->riepilogo($pdf, $reports);

        return $pdf->Output('S');
    }

    private function sezioneDipendente(PdfPresenze $pdf, array $r): void
    {
        $d = $r['dipendente'];
        $pdf->SetFont('Helvetica', 'B', 12);
        $nome = $d['cognome'] . ' ' . $d['nome'] . (($d['matricola'] ?? '') !== '' ? '  -  matricola ' . $d['matricola'] : '');
        $pdf->Cell(0, 8, self::t($nome), 0, 1);

        $pdf->SetFont('Helvetica', 'B', 8);
        $pdf->SetFillColor(230, 233, 238);
        foreach (self::COLONNE as [$tit, $w, $al]) {
            $pdf->Cell($w, 6, self::t($tit), 1, 0, $al === 'R' ? 'R' : 'L', true);
        }
        $pdf->Ln();

        $pdf->SetFont('Helvetica', '', 8);
        $ore = static fn (int $m) => $m === 0 ? '' : Tempo::formatoOre($m);
        foreach ($r['giorni'] as $data => $g) {
            $giorno = new \DateTimeImmutable($data);
            $riempi = false;
            if ($g->anomalie !== []) {
                $pdf->SetFillColor(255, 236, 204);
                $riempi = true;
            } elseif ($g->previsti === 0) {
                $pdf->SetFillColor(243, 244, 246);
                $riempi = true;
            }
            $timbrature = ltrim(implode('  ', array_map(static fn ($c) => $c[0] . '-' . $c[1], $g->coppie))
                . ($g->spaiata !== null ? '  ' . $g->spaiata . '-?' : ''));
            $valori = [
                Formato::giornoBreve($giorno) . ' ' . $giorno->format('d'),
                $timbrature,
                $ore($g->previsti), $ore($g->lavorati), $ore($g->ordinari), $ore($g->straordinari),
                $ore($g->mancanti), $ore($g->assenzaDi('ferie')), $ore($g->assenzaDi('malattia')), $ore($g->assenzaDi('altra')),
                implode(', ', array_map([Formato::class, 'anomalia'], $g->anomalie)),
            ];
            foreach (self::COLONNE as $i => [, $w, $al]) {
                $pdf->Cell($w, self::RIGA, self::t($valori[$i]), 'LR', 0, $al, $riempi);
            }
            $pdf->Ln();
        }

        $t = $r['totali'];
        $pdf->SetFont('Helvetica', 'B', 8);
        $pdf->SetFillColor(230, 233, 238);
        $tot = ['Totali', '', Tempo::formatoOre($t['previsti']), Tempo::formatoOre($t['lavorati']), Tempo::formatoOre($t['ordinari']),
            Tempo::formatoOre($t['straordinari']), Tempo::formatoOre($t['mancanti']),
            Tempo::formatoOre($t['ferie']), Tempo::formatoOre($t['malattia']), Tempo::formatoOre($t['altra']),
            $t['anomalie'] > 0 ? $t['anomalie'] . ' anomalie' : ''];
        foreach (self::COLONNE as $i => [, $w, $al]) {
            $pdf->Cell($w, 6, self::t($tot[$i]), 1, 0, $al, true);
        }
        $pdf->Ln();
    }

    private function riepilogo(PdfPresenze $pdf, array $reports): void
    {
        $pdf->SetFont('Helvetica', 'B', 12);
        $pdf->Cell(0, 8, 'Riepilogo', 0, 1);
        $col = [['Dipendente', 60, 'L'], ['Matricola', 20, 'L'], ['Previste', 22, 'R'], ['Lavorate', 22, 'R'], ['Ordinarie', 22, 'R'],
            ['Straord.', 22, 'R'], ['Mancanti', 22, 'R'], ['Ferie', 20, 'R'], ['Malattia', 20, 'R'], ['Altra', 20, 'R'], ['Anomalie', 27, 'R']];
        $pdf->SetFont('Helvetica', 'B', 9);
        $pdf->SetFillColor(230, 233, 238);
        foreach ($col as [$tit, $w, $al]) {
            $pdf->Cell($w, 7, $tit, 1, 0, $al, true);
        }
        $pdf->Ln();
        $pdf->SetFont('Helvetica', '', 9);
        foreach ($reports as $r) {
            $d = $r['dipendente'];
            $t = $r['totali'];
            $v = [$d['cognome'] . ' ' . $d['nome'], (string) ($d['matricola'] ?? ''), Tempo::formatoOre($t['previsti']),
                Tempo::formatoOre($t['lavorati']), Tempo::formatoOre($t['ordinari']), Tempo::formatoOre($t['straordinari']),
                Tempo::formatoOre($t['mancanti']), Tempo::formatoOre($t['ferie']), Tempo::formatoOre($t['malattia']),
                Tempo::formatoOre($t['altra']), (string) $t['anomalie']];
            foreach ($col as $i => [, $w, $al]) {
                $pdf->Cell($w, 6.5, self::t($v[$i]), 1, 0, $al);
            }
            $pdf->Ln();
        }
    }

    /** FPDF con i font standard usa Windows-1252. */
    private static function t(string $s): string
    {
        $conv = @iconv('UTF-8', 'windows-1252//TRANSLIT', $s);
        return $conv === false ? mb_convert_encoding($s, 'Windows-1252', 'UTF-8') : $conv;
    }
}

/** Intestazione e piè di pagina ripetuti su ogni pagina. */
final class PdfPresenze extends \FPDF
{
    /** @var array{ragione_sociale:string, titolo:string, logo:?string} */
    public array $intestazione = ['ragione_sociale' => '', 'titolo' => '', 'logo' => null];

    public function Header(): void
    {
        $x = 10;
        if ($this->intestazione['logo'] !== null) {
            try {
                $this->Image($this->intestazione['logo'], 10, 8, 0, 12);
                $x = 10 + (12 * $this->rapportoLogo());
                $x += 4;
            } catch (\Throwable) {
                // Logo illeggibile: si prosegue senza.
            }
        }
        $this->SetXY($x, 9);
        $this->SetFont('Helvetica', 'B', 13);
        $this->Cell(140, 6, $this->intestazione['ragione_sociale'], 0, 2);
        $this->SetFont('Helvetica', '', 10);
        $this->Cell(140, 5, $this->intestazione['titolo'], 0, 0);
        $this->SetDrawColor(200, 205, 212);
        $this->Line(10, 23, 287, 23);
        $this->SetDrawColor(0, 0, 0);
        $this->SetY(26);
    }

    public function Footer(): void
    {
        $this->SetY(-10);
        $this->SetFont('Helvetica', '', 7);
        $this->SetTextColor(110, 110, 110);
        $this->Cell(0, 5, 'Pagina ' . $this->PageNo() . '/{nb}', 0, 0, 'R');
        $this->SetTextColor(0, 0, 0);
    }

    private function rapportoLogo(): float
    {
        $info = @getimagesize((string) $this->intestazione['logo']);
        return $info && $info[1] > 0 ? $info[0] / $info[1] : 3.0;
    }
}
