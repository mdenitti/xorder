<?php

declare(strict_types=1);

test('lang_nl_and_fr_have_identical_keys', function (): void {
    $nl = require dirname(__DIR__) . '/lang/nl.php';
    $fr = require dirname(__DIR__) . '/lang/fr.php';
    assertSame([], array_values(array_diff(array_keys($nl), array_keys($fr))), 'sleutels enkel in nl');
    assertSame([], array_values(array_diff(array_keys($fr), array_keys($nl))), 'sleutels enkel in fr');
});

test('lang_every_literal_key_used_in_views_and_src_exists', function (): void {
    $root = dirname(__DIR__);
    $nl = require $root . '/lang/nl.php';
    $missing = [];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $file) {
        $path = (string) $file;
        if (!str_ends_with($path, '.php') || !preg_match('#/(views|src)/#', $path)) {
            continue;
        }
        if (preg_match_all('/(?:\$t|->t)\(\s*\'([a-z0-9_]+(?:\.[a-z0-9_]+)+)\'\s*[,)]/i', (string) file_get_contents($path), $m)) {
            foreach ($m[1] as $key) {
                if (!array_key_exists($key, $nl)) {
                    $missing[$key] = str_replace($root . '/', '', $path);
                }
            }
        }
    }
    assertSame([], $missing, 'ontbrekende vertaalsleutels');
});
