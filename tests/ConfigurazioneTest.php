<?php
declare(strict_types=1);

namespace Tests;

use App\Backup;
use App\Logo;
use App\Repo\ImpostazioniRepo;
use App\Servizi\Configurazione;

final class ConfigurazioneTest
{
    private function cartella(): string
    {
        $d = sys_get_temp_dir() . '/timbr_' . bin2hex(random_bytes(4));
        mkdir($d);
        return $d;
    }

    public function testLogoRifiutaNonImmagine(): void
    {
        $dir = $this->cartella();
        file_put_contents("$dir/finto.png", '<?php echo "ciao";');
        Assert::eccezione(\InvalidArgumentException::class, fn () => Logo::salva("$dir/finto.png", $dir));
        Assert::vero(!is_file("$dir/logo.png"));
    }

    public function testLogoTroppoGrande(): void
    {
        $dir = $this->cartella();
        file_put_contents("$dir/grande.png", str_repeat('x', 1024 * 1024 + 1));
        Assert::eccezione(\InvalidArgumentException::class, fn () => Logo::salva("$dir/grande.png", $dir));
    }

    public function testLogoRidimensiona(): void
    {
        $dir = $this->cartella();
        $img = imagecreatetruecolor(1200, 400);
        imagepng($img, "$dir/orig.png");
        Assert::uguale('logo.png', Logo::salva("$dir/orig.png", $dir));
        [$w, $h, $tipo] = getimagesize("$dir/logo.png");
        Assert::uguale([600, 200, IMAGETYPE_PNG], [$w, $h, $tipo]);
    }

    public function testLogoJpegPiccoloConvertitoInPng(): void
    {
        $dir = $this->cartella();
        $img = imagecreatetruecolor(100, 50);
        imagejpeg($img, "$dir/orig.jpg");
        Logo::salva("$dir/orig.jpg", $dir);
        [$w, $h, $tipo] = getimagesize("$dir/logo.png");
        Assert::uguale([100, 50, IMAGETYPE_PNG], [$w, $h, $tipo]);
    }

    public function testValidazioneConfigurazione(): void
    {
        $base = ['ragione_sociale' => 'Ditta', 'arrotondamento_passo' => '15', 'soglia_doppio_tocco' => '60',
            'ip_consentiti' => "192.168.1.0/24\n\n 10.0.0.1 \n", 'link_comando_rapido' => ''];
        [$valori, $errori] = Configurazione::valida($base);
        Assert::uguale([], $errori);
        Assert::uguale("192.168.1.0/24\n10.0.0.1", $valori['ip_consentiti']);
        Assert::uguale('15', $valori['arrotondamento_passo']);

        Assert::uguale('15', $valori['arrotondamento_totale'], 'senza campo: 15 minuti per difetto');
        Assert::uguale('30', Configurazione::valida(['arrotondamento_totale' => '30'] + $base)[0]['arrotondamento_totale']);
        Assert::uguale('0', Configurazione::valida(['arrotondamento_totale' => '0'] + $base)[0]['arrotondamento_totale']);
        Assert::uguale(1, count(Configurazione::valida(['arrotondamento_totale' => '7'] + $base)[1]));
        Assert::uguale('classico', $valori['tipo_tag']);
        Assert::uguale('crittografato', Configurazione::valida(['tipo_tag' => 'crittografato'] + $base)[0]['tipo_tag']);
        Assert::uguale(1, count(Configurazione::valida(['tipo_tag' => 'altro'] + $base)[1]));
        Assert::uguale(1, count(Configurazione::valida(['arrotondamento_passo' => '7'] + $base)[1]));
        Assert::uguale(1, count(Configurazione::valida(['soglia_doppio_tocco' => '601'] + $base)[1]));
        Assert::uguale(1, count(Configurazione::valida(['ip_consentiti' => 'abc'] + $base)[1]));
        Assert::uguale(1, count(Configurazione::valida(['link_comando_rapido' => 'http://x.it'] + $base)[1]));
        Assert::uguale([], Configurazione::valida(['link_comando_rapido' => 'https://www.icloud.com/shortcuts/abc'] + $base)[1]);
        Assert::uguale(1, count(Configurazione::valida(['ragione_sociale' => ' '] + $base)[1]));
    }

    public function testBackupRipristinabile(): void
    {
        $db = dbProva();
        $dip = creaDipendente($db, 'Niccolò', "D'Agostino");
        (new \App\Repo\TimbratureRepo($db))->inserisci($dip, '2026-12-02 07:52:00', 'nfc_qr_web', null, null, "nota con 'apici' e ;");
        (new ImpostazioniRepo($db))->imposta('ragione_sociale', 'Ditta "Prova"');
        $conta = fn () => array_map(fn ($t) => (int) $db->uno("SELECT COUNT(*) n FROM `$t`")['n'],
            ['dipendenti', 'orari', 'timbrature', 'impostazioni', 'migrazioni']);
        $prima = $conta();

        $dump = Backup::dump($db);
        Assert::vero(str_contains($dump, 'CREATE TABLE'));
        $db->query('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($db->tutti('SHOW TABLES') as $r) {
            $db->query('DROP TABLE `' . array_values($r)[0] . '`');
        }
        $db->query('SET FOREIGN_KEY_CHECKS = 1');
        $db->pdo->exec($dump);

        Assert::uguale($prima, $conta());
        Assert::uguale("D'Agostino", $db->uno('SELECT cognome FROM dipendenti')['cognome']);
        Assert::uguale('Niccolò', $db->uno('SELECT nome FROM dipendenti')['nome']);
        Assert::uguale('Ditta "Prova"', (new ImpostazioniRepo($db))->tutte()['ragione_sociale']);
    }
}
