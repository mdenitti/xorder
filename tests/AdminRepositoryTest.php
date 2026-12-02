<?php

declare(strict_types=1);

use App\Core\Config;
use App\Core\Database;
use App\Core\Migrator;
use App\Core\Session;
use App\Repositories\AdminRepository;
use App\Services\AdminAuthService;

test('admin_migrator_adds_backoffice_columns_to_existing_users_table', function (Database $unused): void {
    $db = emptyDb($unused->driver());
    if ($db->driver() === 'sqlite') {
        $db->pdo()->exec(
            "CREATE TABLE users (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                business_name TEXT NOT NULL,
                sector TEXT NOT NULL DEFAULT 'traiteur',
                email TEXT NOT NULL UNIQUE,
                password_hash TEXT NOT NULL,
                locale TEXT NOT NULL DEFAULT 'nl',
                pickup_dates_json TEXT NOT NULL,
                time_slots_json TEXT NOT NULL,
                is_founding_user INTEGER NOT NULL DEFAULT 1,
                has_demo_data INTEGER NOT NULL DEFAULT 0,
                last_backup_at TEXT NULL DEFAULT NULL,
                created_at TEXT NOT NULL,
                updated_at TEXT NOT NULL
            )"
        );
    } else {
        $db->pdo()->exec(
            "CREATE TABLE `users` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `business_name` VARCHAR(160) NOT NULL,
                `sector` VARCHAR(40) NOT NULL DEFAULT 'traiteur',
                `email` VARCHAR(190) NOT NULL,
                `password_hash` VARCHAR(255) NOT NULL,
                `locale` VARCHAR(8) NOT NULL DEFAULT 'nl',
                `pickup_dates_json` TEXT NOT NULL,
                `time_slots_json` TEXT NOT NULL,
                `is_founding_user` TINYINT(1) NOT NULL DEFAULT 1,
                `has_demo_data` TINYINT(1) NOT NULL DEFAULT 0,
                `last_backup_at` DATETIME NULL DEFAULT NULL,
                `created_at` DATETIME NOT NULL,
                `updated_at` DATETIME NOT NULL,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_users_email` (`email`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    $uid = makeUser($db, 'legacy@test.local');
    (new Migrator($db, dirname(__DIR__)))->ensureSchema();

    $row = $db->fetchOne('SELECT is_active, admin_notes, last_login_at FROM users WHERE id = ?', [$uid]);
    assertTrue($row !== null, 'legacy gebruiker bestaat');
    assertSame(1, (int) $row['is_active']);
    assertSame(null, $row['admin_notes']);
    assertSame(null, $row['last_login_at']);
});

test('admin_platform_stats_aggregates_users_orders_and_sectors', function (Database $db): void {
    $repo = new AdminRepository($db);
    $now = date('Y-m-d H:i:s');

    $r1 = $repo->createRegistration([
        'business_name' => 'Traiteur A',
        'sector' => 'traiteur',
        'email' => 'a@zaak.test',
        'password_hash' => 'hash',
        'locale' => 'nl',
        'is_founding_user' => true,
        'is_active' => true,
        'has_demo_data' => false,
        'admin_notes' => 'VIP',
    ]);
    $r2 = $repo->createRegistration([
        'business_name' => 'Boulangerie B',
        'sector' => 'bakker',
        'email' => 'b@zaak.test',
        'password_hash' => 'hash',
        'locale' => 'fr',
        'is_founding_user' => false,
        'is_active' => false,
        'has_demo_data' => true,
        'admin_notes' => '',
    ]);
    assertTrue($r1['ok'] && $r2['ok']);
    $u1 = (int) $r1['id'];
    $u2 = (int) $r2['id'];

    $db->execute(
        'INSERT INTO orders (user_id, order_number, customer_name, customer_phone, customer_email, pickup_date,
            pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$u1, 'XO-1', 'Klant 1', '', '', '2026-12-24', '10:00 - 11:00', 'confirmed', 'paid', 120.50, 120.50, '', 0, $now, $now]
    );
    $db->execute(
        'INSERT INTO orders (user_id, order_number, customer_name, customer_phone, customer_email, pickup_date,
            pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$u1, 'XO-2', 'Klant 2', '', '', '2026-12-24', '10:00 - 11:00', 'cancelled', 'unpaid', 0, 999.00, '', 0, $now, $now]
    );
    $db->execute(
        'INSERT INTO orders (user_id, order_number, customer_name, customer_phone, customer_email, pickup_date,
            pickup_slot, status, payment_status, deposit_amount, total_amount, notes, is_demo, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        [$u2, 'XO-3', 'Demo Klant', '', '', '2026-12-24', '10:00 - 11:00', 'new', 'unpaid', 0, 50.00, '', 1, $now, $now]
    );

    $stats = $repo->platformStats();
    assertSame(2, $stats['total_users']);
    assertSame(1, $stats['active_users']);
    assertSame(1, $stats['blocked_users']);
    assertSame(1, $stats['founding_users']);
    assertSame(1, $stats['demo_users']);
    assertSame(3, $stats['total_orders']);
    assertSame(2, $stats['real_orders']);
    assertSame(170.5, $stats['total_revenue']);
    assertSame(1, $stats['by_sector']['traiteur']);
    assertSame(1, $stats['by_sector']['bakker']);
    assertSame(1, $stats['by_locale']['nl']);
    assertSame(1, $stats['by_locale']['fr']);
});

test('admin_list_registrations_filters_searches_literally_and_sorts', function (Database $db): void {
    $repo = new AdminRepository($db);

    $repo->createRegistration([
        'business_name' => '100% Vers Traiteur',
        'sector' => 'traiteur',
        'email' => 'vers@zaak.test',
        'password_hash' => 'x',
        'locale' => 'nl',
        'is_founding_user' => true,
        'is_active' => true,
        'has_demo_data' => false,
        'admin_notes' => 'Bellen in november',
    ]);
    $repo->createRegistration([
        'business_name' => 'Slagerij Alpha',
        'sector' => 'slager',
        'email' => 'alpha@zaak.test',
        'password_hash' => 'x',
        'locale' => 'nl',
        'is_founding_user' => false,
        'is_active' => false,
        'has_demo_data' => false,
        'admin_notes' => '',
    ]);

    // Letterlijke zoekopdracht op '%' mag enkel '100% Vers Traiteur' vinden
    $percentSearch = $repo->listRegistrations(['q' => '100%']);
    assertSame(1, count($percentSearch));
    assertSame('100% Vers Traiteur', $percentSearch[0]['user']->businessName);

    // Zoeken op interne notitie
    $noteSearch = $repo->listRegistrations(['q' => 'november']);
    assertSame(1, count($noteSearch));
    assertSame('vers@zaak.test', $noteSearch[0]['user']->email);

    // Filter op status geblokkeerd
    $blocked = $repo->listRegistrations(['status' => 'blocked']);
    assertSame(1, count($blocked));
    assertSame('Slagerij Alpha', $blocked[0]['user']->businessName);

    // Filter op sector
    $slagers = $repo->listRegistrations(['sector' => 'slager']);
    assertSame(1, count($slagers));
    assertSame('Slagerij Alpha', $slagers[0]['user']->businessName);

    // Sorteren op naam
    $byName = $repo->listRegistrations(['sort' => 'name']);
    assertSame(['100% Vers Traiteur', 'Slagerij Alpha'], array_map(static fn (array $r): string => $r['user']->businessName, $byName));
});

test('admin_create_update_toggle_and_delete_registration', function (Database $db): void {
    $repo = new AdminRepository($db);

    $created = $repo->createRegistration([
        'business_name' => 'Bakkerij Zon',
        'sector' => 'bakker',
        'email' => 'zon@bakker.test',
        'password_hash' => password_hash('start123', PASSWORD_DEFAULT),
        'locale' => 'nl',
        'is_founding_user' => true,
        'is_active' => true,
        'has_demo_data' => false,
        'admin_notes' => 'Eerste contact',
    ]);
    assertTrue($created['ok']);
    $id = (int) $created['id'];

    // Dubbel e-mailadres geweigerd (hoofdletterongevoelig)
    $dup = $repo->createRegistration([
        'business_name' => 'Andere Zaak',
        'sector' => 'bakker',
        'email' => 'ZON@BAKKER.TEST',
        'password_hash' => 'x',
        'locale' => 'nl',
        'is_founding_user' => false,
        'is_active' => true,
        'has_demo_data' => false,
        'admin_notes' => '',
    ]);
    assertSame(false, $dup['ok']);
    assertSame('duplicate_email', $dup['error']);

    // Bijwerken
    $res = $repo->updateRegistration($id, [
        'business_name' => 'Bakkerij De Zon',
        'sector' => 'traiteur',
        'email' => 'info@dezon.test',
        'locale' => 'fr',
        'is_founding_user' => false,
        'is_active' => false,
        'admin_notes' => 'Account tijdelijk gepauzeerd',
    ]);
    assertSame('ok', $res);

    $detail = $repo->findRegistrationDetail($id);
    assertTrue($detail !== null);
    assertSame('Bakkerij De Zon', $detail['user']->businessName);
    assertSame('traiteur', $detail['user']->sector);
    assertSame('info@dezon.test', $detail['user']->email);
    assertSame('fr', $detail['user']->locale);
    assertSame(false, $detail['user']->isFoundingUser);
    assertSame(false, $detail['user']->isActive);
    assertSame('Account tijdelijk gepauzeerd', $detail['user']->adminNotes);

    // Activeren + wachtwoord updaten
    assertTrue($repo->setActive($id, true));
    assertTrue($repo->setFounding($id, true));
    $newHash = password_hash('nieuw456', PASSWORD_DEFAULT);
    assertTrue($repo->updatePassword($id, $newHash));

    $updated = $repo->findRegistrationDetail($id);
    assertTrue($updated !== null && $updated['user']->isActive && $updated['user']->isFoundingUser);
    assertTrue(password_verify('nieuw456', $updated['user']->passwordHash));

    // Verwijderen ruimt ook gekoppelde rijen op
    $now = date('Y-m-d H:i:s');
    $db->execute(
        'INSERT INTO products (user_id, name, category, unit, price, is_active, is_demo, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, 1, 0, ?, ?)',
        [$id, 'Kerststronk', 'Dessert', 'stuk', 25.00, $now, $now]
    );
    assertTrue($repo->deleteRegistration($id));
    assertSame(null, $repo->findRegistrationDetail($id));
    assertSame(0, (int) $db->fetchOne('SELECT COUNT(*) AS c FROM products WHERE user_id = ?', [$id])['c']);
});

test('admin_auth_service_verifies_config_credentials_and_blocks_unconfigured', function (): void {
    $_SESSION = [];
    $session = new Session();

    // Niet geconfigureerd: login mag nooit slagen
    $emptyAuth = new AdminAuthService(new Config(['admin' => ['email' => 'admin@x.be', 'password_hash' => '']]), $session);
    assertSame(false, $emptyAuth->isConfigured());
    assertSame(false, $emptyAuth->attemptLogin('admin@x.be', ''));
    assertSame(false, $emptyAuth->isAuthenticated());

    // Wel geconfigureerd
    $hash = password_hash('geheim-999', PASSWORD_DEFAULT);
    $auth = new AdminAuthService(new Config(['admin' => ['email' => 'admin@xorder.local', 'password_hash' => $hash]]), $session);
    assertSame(true, $auth->isConfigured());
    assertSame(false, $auth->attemptLogin('admin@xorder.local', 'fout'));
    assertSame(false, $auth->attemptLogin('anders@xorder.local', 'geheim-999'));
    assertSame(true, $auth->attemptLogin('ADMIN@xorder.local', 'geheim-999'));
    assertSame(true, $auth->isAuthenticated());
    assertSame('admin@xorder.local', $auth->currentAdminEmail());

    $auth->logout();
    assertSame(false, $auth->isAuthenticated());
    $_SESSION = [];
});
