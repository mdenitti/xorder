<?php

declare(strict_types=1);

test('migrator_creates_core_tables', function (App\Core\Database $db): void {
    foreach (['users', 'orders', 'order_items', 'products'] as $table) {
        $db->fetchOne("SELECT COUNT(*) AS c FROM {$table}");
    }
    assertTrue(true);
});
