<?php

declare(strict_types=1);

test('cheese_board_js_only_looks_up_ids_that_exist_in_the_view', function (): void {
    $root = dirname(__DIR__);
    $js = (string) file_get_contents($root . '/public/assets/js/cheese-board.js');
    $view = (string) file_get_contents($root . '/views/app/cheese-board.php');
    preg_match_all('/getElementById\(\'([^\']+)\'\)/', $js, $m);
    $missing = [];
    foreach (array_unique($m[1]) as $id) {
        if (!str_contains($view, 'id="' . $id . '"')) {
            $missing[] = $id;
        }
    }
    assertSame([], $missing, 'ids in JS zonder element in de view');
});

test('cheese_board_i18n_keys_used_by_js_are_provided_by_controller', function (): void {
    $root = dirname(__DIR__);
    $js = (string) file_get_contents($root . '/public/assets/js/cheese-board.js');
    $controller = (string) file_get_contents($root . '/src/Controllers/CheeseBoardController.php');
    preg_match_all('/\bL\.([A-Za-z]+)/', $js, $m);
    $missing = [];
    foreach (array_unique($m[1]) as $key) {
        if (!str_contains($controller, "'" . $key . "' =>")) {
            $missing[] = $key;
        }
    }
    assertSame([], $missing, 'L.<sleutel> in JS zonder waarde uit de controller');
});
