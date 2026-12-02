<?php
declare(strict_types=1);

// Uso: php tests/run.php [filtro]
require __DIR__ . '/../src/bootstrap.php';
require __DIR__ . '/Assert.php';
foreach (glob(__DIR__ . '/support/*.php') as $f) {
    require_once $f;
}

$filtro = $argv[1] ?? '';
$pass = $fail = $skip = 0;
foreach (glob(__DIR__ . '/*Test.php') as $file) {
    $classe = basename($file, '.php');
    if ($filtro !== '' && stripos($classe, $filtro) === false) {
        continue;
    }
    require_once $file;
    $fqcn = 'Tests\\' . $classe;
    foreach (get_class_methods($fqcn) as $m) {
        if (!str_starts_with($m, 'test')) {
            continue;
        }
        $nome = "$classe::$m";
        try {
            (new $fqcn())->$m();
            echo "PASS $nome\n";
            $pass++;
        } catch (Tests\Skip $e) {
            echo "SKIP $nome — {$e->getMessage()}\n";
            $skip++;
        } catch (Throwable $e) {
            echo "FAIL $nome — " . get_class($e) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ")\n";
            $fail++;
        }
    }
}
echo "\n$pass passati, $fail falliti, $skip saltati\n";
exit($fail > 0 ? 1 : 0);
