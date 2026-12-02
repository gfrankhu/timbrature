<?php
declare(strict_types=1);

namespace App;

/** Logo aziendale: validato come immagine reale, ridimensionato e salvato sempre come PNG. */
final class Logo
{
    public const MAX_BYTE = 1024 * 1024;
    public const MAX_LARGHEZZA = 600;
    public const MAX_ALTEZZA = 200;
    public const NOME_FILE = 'logo.png';

    public static function salva(string $tmpPath, string $cartellaStorage): string
    {
        if (!is_file($tmpPath) || filesize($tmpPath) > self::MAX_BYTE) {
            throw new \InvalidArgumentException('Il logo deve essere un file di massimo 1 MB.');
        }
        $info = @getimagesize($tmpPath);
        if ($info === false || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG], true)) {
            throw new \InvalidArgumentException('Il logo deve essere un\'immagine PNG o JPEG.');
        }
        $src = $info[2] === IMAGETYPE_PNG ? @imagecreatefrompng($tmpPath) : @imagecreatefromjpeg($tmpPath);
        if ($src === false) {
            throw new \InvalidArgumentException('Immagine danneggiata o non leggibile.');
        }
        [$w, $h] = [$info[0], $info[1]];
        $scala = min(1, self::MAX_LARGHEZZA / $w, self::MAX_ALTEZZA / $h);
        $nw = max(1, (int) round($w * $scala));
        $nh = max(1, (int) round($h * $scala));

        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 255, 255, 255, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        $destinazione = rtrim($cartellaStorage, '/\\') . '/' . self::NOME_FILE;
        if (!imagepng($dst, $destinazione)) {
            throw new \RuntimeException('Impossibile salvare il logo: controlla i permessi della cartella storage.');
        }
        return self::NOME_FILE;
    }
}
