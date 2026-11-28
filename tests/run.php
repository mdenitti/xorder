<?php

declare(strict_types=1);

/**
 * Draait alle unit-/repositorytests.
 *   php tests/run.php           enkel SQLite
 *   php tests/run.php --mysql   SQLite en MySQL (lokale root zonder wachtwoord)
 *   php tests/run.php --filter=customer   enkel tests waarvan de naam dit bevat
 */
if (PHP_SAPI !== 'cli') {
    exit('CLI only');
}

require __DIR__ . '/bootstrap.php';

foreach (glob(__DIR__ . '/*Test.php') ?: [] as $file) {
    require $file;
}

$drivers = in_array('--mysql', $argv, true) ? ['sqlite', 'mysql'] : ['sqlite'];
$filter = '';
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--filter=')) {
        $filter = substr($arg, 9);
    }
}

$passed = 0;
$failed = 0;
foreach ($drivers as $driver) {
    foreach ($GLOBALS['__tests'] as $t) {
        if ($filter !== '' && !str_contains($t['name'], $filter)) {
            continue;
        }
        try {
            ($t['fn'])(freshDb($driver));
            $passed++;
            echo "OK   [$driver] {$t['name']}\n";
        } catch (Throwable $e) {
            $failed++;
            echo "FAIL [$driver] {$t['name']}: " . get_class($e) . ': ' . $e->getMessage() . "\n";
        }
    }
}

echo "\n$passed geslaagd, $failed mislukt\n";
exit($failed > 0 ? 1 : 0);
