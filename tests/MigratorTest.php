<?php

declare(strict_types=1);

use App\Core\Database;
use App\Core\Migrator;

/**
 * Database zoals een bestaande installatie van vóór klantenbeheer: schema zonder tabel customers
 * en zonder kolom orders.customer_id.
 */
function legacyDb(string $driver): Database
{
    $db = emptyDb($driver);
    $sql = (string) file_get_contents(dirname(__DIR__) . '/database/schema.' . $driver . '.sql');
    $lines = array_filter(preg_split('/\R/', $sql) ?: [], static fn (string $l): bool => !str_starts_with(trim($l), '--'));
    foreach (array_filter(array_map('trim', explode(';', implode("\n", $lines)))) as $statement) {
        if (stripos($statement, 'customers') !== false) {
            continue;
        }
        $db->pdo()->exec($statement);
    }

    return $db;
}

function addOrder(Database $db, int $userId, string $name, string $phone, string $email, int $isDemo = 0): int
{
    $now = date('Y-m-d H:i:s');
    $db->execute(
        'INSERT INTO orders (user_id, order_number, customer_name, customer_phone, customer_email, pickup_date,
            pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$userId, 'T-' . bin2hex(random_bytes(4)), $name, $phone, $email, '2026-12-24', '', 'confirmed', 'unpaid', 0, 10, '', $isDemo, $now, $now]
    );

    return $db->lastInsertId();
}

function migrateLegacy(string $driver): array
{
    // Test krijgt een verse $db van de runner; we bouwen zelf een legacy-database op dezelfde driver.
    $db = legacyDb($driver);

    return [$db, new Migrator($db, dirname(__DIR__))];
}

test('migrator_adds_customer_id_to_existing_orders', function (Database $unused): void {
    [$db, $migrator] = migrateLegacy($unused->driver());
    $uid = makeUser($db);
    addOrder($db, $uid, 'Anna', '', 'a@x.be');

    $migrator->ensureSchema();

    $row = $db->fetchOne('SELECT customer_id FROM orders LIMIT 1');
    assertTrue($row !== null && array_key_exists('customer_id', $row), 'kolom customer_id bestaat');
    $db->fetchOne('SELECT COUNT(*) AS c FROM customers');
});

test('backfill_groups_orders_by_email_then_phone_then_name', function (Database $unused): void {
    [$db, $migrator] = migrateLegacy($unused->driver());
    $uid = makeUser($db);
    addOrder($db, $uid, 'Anna', '', 'a@x.be');
    addOrder($db, $uid, 'Anna V.', '', 'A@X.BE ');
    addOrder($db, $uid, 'Piet', '0470 12 34 56', '');
    addOrder($db, $uid, 'Pieter', '0470123456', '');
    addOrder($db, $uid, 'Els', '', '');
    addOrder($db, $uid, 'els ', '', '');

    $migrator->ensureSchema();

    $customers = $db->fetchAll('SELECT name, phone, email FROM customers ORDER BY name');
    assertSame(3, count($customers));
    $names = array_column($customers, 'name');
    sort($names);
    assertSame(['Anna V.', 'Pieter', 'els'], $names);
    assertSame(0, (int) $db->fetchOne('SELECT COUNT(*) AS c FROM orders WHERE customer_id IS NULL')['c']);
});

test('backfill_is_idempotent_and_per_tenant', function (Database $unused): void {
    [$db, $migrator] = migrateLegacy($unused->driver());
    $u1 = makeUser($db, 'one@test.local');
    $u2 = makeUser($db, 'two@test.local');
    addOrder($db, $u1, 'Anna', '', 'a@x.be');
    addOrder($db, $u2, 'Anna', '', 'a@x.be');

    $migrator->ensureSchema();
    $migrator->ensureSchema();
    $migrator->backfillCustomers();

    assertSame(2, (int) $db->fetchOne('SELECT COUNT(*) AS c FROM customers')['c']);
    assertSame(2, (int) $db->fetchOne('SELECT COUNT(DISTINCT user_id) AS c FROM customers')['c']);
});

test('backfill_keeps_order_snapshot_fields', function (Database $unused): void {
    [$db, $migrator] = migrateLegacy($unused->driver());
    $uid = makeUser($db);
    addOrder($db, $uid, 'Anna', '', 'a@x.be');
    addOrder($db, $uid, 'Anna V.', '', 'a@x.be');

    $migrator->ensureSchema();

    $names = array_column($db->fetchAll('SELECT customer_name FROM orders ORDER BY id'), 'customer_name');
    assertSame(['Anna', 'Anna V.'], $names);
    assertSame(1, (int) $db->fetchOne('SELECT COUNT(*) AS c FROM customers')['c']);
});

test('backfill_marks_customers_from_demo_orders_as_demo_but_mixed_groups_as_real', function (Database $unused): void {
    [$db, $migrator] = migrateLegacy($unused->driver());
    $uid = makeUser($db);
    addOrder($db, $uid, 'Fam. Peeters', '', 'p@x.be', 1);
    addOrder($db, $uid, 'Echte Klant', '', 'e@x.be', 0);
    addOrder($db, $uid, 'Gemengd', '', 'g@x.be', 1);
    addOrder($db, $uid, 'Gemengd', '', 'g@x.be', 0);

    $migrator->ensureSchema();

    $flags = array_column($db->fetchAll('SELECT name, is_demo FROM customers'), 'is_demo', 'name');
    assertSame([1, 0, 0], [(int) $flags['Fam. Peeters'], (int) $flags['Echte Klant'], (int) $flags['Gemengd']]);
});

test('backfill_is_retried_until_its_marker_exists_and_never_runs_twice', function (Database $unused): void {
    [$db, $migrator] = migrateLegacy($unused->driver());
    $uid = makeUser($db);
    addOrder($db, $uid, 'Anna', '', 'a@x.be');
    $migrator->ensureSchema();
    assertSame(1, (int) $db->fetchOne('SELECT COUNT(*) AS c FROM schema_migrations')['c']);

    // Order die na de migratie zonder klant is aangemaakt (bv. oude code na een rollback): marker aanwezig => blijft ongekoppeld
    addOrder($db, $uid, 'Bert', '', 'b@x.be');
    $migrator->ensureSchema();
    assertSame(1, (int) $db->fetchOne('SELECT COUNT(*) AS c FROM customers')['c']);

    // Marker weg (bv. eerdere poging mislukt): de volgende aanroep herstelt alles, zonder dubbele klanten
    $db->execute('DELETE FROM schema_migrations');
    $migrator->ensureSchema();
    $migrator->ensureSchema();
    assertSame(2, (int) $db->fetchOne('SELECT COUNT(*) AS c FROM customers')['c']);
    assertSame(0, (int) $db->fetchOne('SELECT COUNT(*) AS c FROM orders WHERE customer_id IS NULL')['c']);
    assertSame(1, (int) $db->fetchOne('SELECT COUNT(*) AS c FROM schema_migrations')['c']);
});
