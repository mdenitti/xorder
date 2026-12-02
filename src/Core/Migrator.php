<?php

declare(strict_types=1);

namespace App\Core;

use PDOException;
use RuntimeException;
use Throwable;

/**
 * Idempotent schema migrator for SQLite and MySQL.
 *
 * - Tabellen: de schemabestanden gebruiken CREATE TABLE IF NOT EXISTS; ontbreekt een van REQUIRED_TABLES,
 *   dan wordt het schemabestand opnieuw uitgevoerd (voegt enkel ontbrekende tabellen toe).
 * - Kolommen die niet in een CREATE TABLE kunnen (bestaande installaties): ensureColumns().
 * - Gegevensmigraties die maar eenmaal horen te lopen (klanten uit bestaande bestellingen): backfillCustomers().
 */
final class Migrator
{
    /** Alle tabellen die de app nodig heeft. Nieuwe features voegen hier hun tabellen toe. */
    private const REQUIRED_TABLES = [
        'users',
        'products',
        'orders',
        'order_items',
        'password_resets',
        'widget_events',
        'login_attempts',
        'customers',
        'menu_cards',
        'menu_items',
        'reviews',
        'newsletters',
        'mailing_recipients',
        'shopping_list_items',
        'schema_migrations',
    ];

    private Database $db;
    private string $rootDir;

    public function __construct(Database $db, string $rootDir)
    {
        $this->db = $db;
        $this->rootDir = $rootDir;
    }

    public function ensureSchema(): void
    {
        foreach (self::REQUIRED_TABLES as $table) {
            if (!$this->tableExists($table)) {
                $this->applySchemaFile();
                break;
            }
        }

        $this->ensureColumns();

        // Bestaande bestellingen aan klanten koppelen: eenmalig, vastgelegd in schema_migrations.
        // Mislukt de poging, dan rolt ook de marker terug en probeert de volgende aanvraag het opnieuw.
        $this->runOnce('customers_backfill', fn () => $this->backfillInCurrentTransaction());
    }

    /**
     * Voert $work hoogstens eenmaal uit. De marker en het werk staan in dezelfde transactie; een gelijktijdige
     * aanvraag loopt vast op de unieke sleutel van de marker en slaat het werk over.
     */
    private function runOnce(string $name, callable $work): void
    {
        $done = $this->db->fetchOne('SELECT name FROM schema_migrations WHERE name = ?', [$name]);
        if ($done !== null) {
            return;
        }

        $this->db->beginTransaction();
        try {
            try {
                $this->db->execute('INSERT INTO schema_migrations (name, applied_at) VALUES (?, ?)', [$name, date('Y-m-d H:i:s')]);
            } catch (PDOException $e) {
                $this->db->rollBack();

                return; // een gelijktijdige aanvraag was ons voor
            }
            $work();
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Maakt klanten aan uit bestellingen zonder customer_id en koppelt ze. Groepeert per handelaar op
     * e-mail (hoofdletterongevoelig), anders op telefoon (enkel cijfers), anders op naam. De klantgegevens komen
     * van de recentste bestelling van de groep. Bestaande klanten met dezelfde sleutel worden hergebruikt.
     *
     * @return int aantal nieuw aangemaakte klanten
     */
    public function backfillCustomers(): int
    {
        $this->db->beginTransaction();
        try {
            $created = $this->backfillInCurrentTransaction();
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return $created;
    }

    /**
     * Het eigenlijke werk van backfillCustomers(), zonder eigen transactie (die beheert de aanroeper).
     */
    private function backfillInCurrentTransaction(): int
    {
        $orders = $this->db->fetchAll(
            "SELECT id, user_id, customer_name, customer_phone, customer_email, is_demo
             FROM orders WHERE customer_id IS NULL AND TRIM(customer_name) != '' ORDER BY id ASC"
        );
        if ($orders === []) {
            return 0;
        }

        /** @var array<string, array{user_id: int, row: array<string, mixed>, order_ids: array<int, int>, all_demo: bool}> $groups */
        $groups = [];
        foreach ($orders as $row) {
            $key = $row['user_id'] . '|' . $this->customerKey(
                (string) $row['customer_email'],
                (string) $row['customer_phone'],
                (string) $row['customer_name']
            );
            if (!isset($groups[$key])) {
                $groups[$key] = ['user_id' => (int) $row['user_id'], 'row' => $row, 'order_ids' => [], 'all_demo' => true];
            }
            $groups[$key]['all_demo'] = $groups[$key]['all_demo'] && (int) $row['is_demo'] === 1;
            $groups[$key]['row'] = $row; // oplopend op id: de laatste is de recentste
            $groups[$key]['order_ids'][] = (int) $row['id'];
        }

        // Bestaande klanten per handelaar op sleutel (idempotent bij herhaling)
        $existing = [];
        foreach ($this->db->fetchAll('SELECT id, user_id, name, phone, email FROM customers ORDER BY id ASC') as $c) {
            $k = $c['user_id'] . '|' . $this->customerKey((string) $c['email'], (string) $c['phone'], (string) $c['name']);
            $existing[$k] ??= (int) $c['id'];
        }

        $created = 0;
        $now = date('Y-m-d H:i:s');
        foreach ($groups as $key => $group) {
            $customerId = $existing[$key] ?? null;
            if ($customerId === null) {
                $this->db->execute(
                    'INSERT INTO customers (user_id, name, phone, email, address, notes, is_demo, created_at, updated_at)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        $group['user_id'],
                        mb_substr(trim((string) $group['row']['customer_name']), 0, 160),
                        mb_substr(trim((string) $group['row']['customer_phone']), 0, 60),
                        mb_substr(trim((string) $group['row']['customer_email']), 0, 190),
                        '',
                        '',
                        $group['all_demo'] ? 1 : 0,
                        $now,
                        $now,
                    ]
                );
                $customerId = $this->db->lastInsertId();
                $existing[$key] = $customerId;
                $created++;
            }

            foreach (array_chunk($group['order_ids'], 200) as $chunk) {
                $placeholders = implode(',', array_fill(0, count($chunk), '?'));
                $this->db->execute(
                    "UPDATE orders SET customer_id = ? WHERE id IN ({$placeholders}) AND customer_id IS NULL",
                    array_merge([$customerId], $chunk)
                );
            }
        }

        return $created;
    }

    private function customerKey(string $email, string $phone, string $name): string
    {
        $email = mb_strtolower(trim($email));
        if ($email !== '') {
            return 'e:' . $email;
        }

        $digits = (string) preg_replace('/\D+/', '', $phone);
        if ($digits !== '') {
            return 'p:' . $digits;
        }

        return 'n:' . mb_strtolower(trim($name));
    }

    private function applySchemaFile(): void
    {
        $driver = $this->db->driver();
        $schemaFile = $this->rootDir . '/database/schema.' . $driver . '.sql';
        if (!is_file($schemaFile)) {
            throw new RuntimeException('Schema-bestand niet gevonden: ' . $schemaFile);
        }

        $sql = file_get_contents($schemaFile);
        if ($sql === false) {
            throw new RuntimeException('Kan schema-bestand niet lezen: ' . $schemaFile);
        }

        foreach ($this->splitStatements($sql) as $statement) {
            $this->db->pdo()->exec($statement);
        }
    }

    /**
     * @return bool true als er een kolom is toegevoegd door deze aanroep
     */
    private function ensureColumns(): bool
    {
        $changed = false;

        if (!$this->columnExists('orders', 'customer_id')) {
            try {
                if ($this->db->driver() === 'sqlite') {
                    $this->db->pdo()->exec(
                        'ALTER TABLE orders ADD COLUMN customer_id INTEGER NULL REFERENCES customers (id) ON DELETE SET NULL'
                    );
                    $this->db->pdo()->exec('CREATE INDEX IF NOT EXISTS idx_orders_customer ON orders (customer_id)');
                } else {
                    $this->db->pdo()->exec(
                        'ALTER TABLE orders ADD COLUMN customer_id INT UNSIGNED NULL DEFAULT NULL, '
                        . 'ADD KEY idx_orders_customer (customer_id), '
                        . 'ADD CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers (id) ON DELETE SET NULL'
                    );
                }
                $changed = true;
            } catch (PDOException $e) {
                // Gelijktijdig verzoek was ons voor: kolom bestaat nu en de backfill is dan al gelopen of loopt daar.
                if (!$this->columnExists('orders', 'customer_id')) {
                    throw $e;
                }
            }
        }

        $userColumns = [
            'is_active' => [
                'sqlite' => 'ALTER TABLE users ADD COLUMN is_active INTEGER NOT NULL DEFAULT 1',
                'mysql' => 'ALTER TABLE users ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1',
            ],
            'admin_notes' => [
                'sqlite' => 'ALTER TABLE users ADD COLUMN admin_notes TEXT NULL DEFAULT NULL',
                'mysql' => 'ALTER TABLE users ADD COLUMN admin_notes TEXT NULL DEFAULT NULL',
            ],
            'last_login_at' => [
                'sqlite' => 'ALTER TABLE users ADD COLUMN last_login_at TEXT NULL DEFAULT NULL',
                'mysql' => 'ALTER TABLE users ADD COLUMN last_login_at DATETIME NULL DEFAULT NULL',
            ],
            'onboarding_tour' => [
                'sqlite' => 'ALTER TABLE users ADD COLUMN onboarding_tour TEXT NULL DEFAULT NULL',
                'mysql' => 'ALTER TABLE users ADD COLUMN onboarding_tour VARCHAR(64) NULL DEFAULT NULL',
            ],
            'onboarding_last_step' => [
                'sqlite' => 'ALTER TABLE users ADD COLUMN onboarding_last_step INTEGER NULL DEFAULT NULL',
                'mysql' => 'ALTER TABLE users ADD COLUMN onboarding_last_step INT NULL DEFAULT NULL',
            ],
            'onboarding_completed_at' => [
                'sqlite' => 'ALTER TABLE users ADD COLUMN onboarding_completed_at TEXT NULL DEFAULT NULL',
                'mysql' => 'ALTER TABLE users ADD COLUMN onboarding_completed_at DATETIME NULL DEFAULT NULL',
            ],
            'onboarding_dismissed_at' => [
                'sqlite' => 'ALTER TABLE users ADD COLUMN onboarding_dismissed_at TEXT NULL DEFAULT NULL',
                'mysql' => 'ALTER TABLE users ADD COLUMN onboarding_dismissed_at DATETIME NULL DEFAULT NULL',
            ],
        ];

        $driver = $this->db->driver() === 'sqlite' ? 'sqlite' : 'mysql';
        foreach ($userColumns as $column => $sqlByDriver) {
            if ($this->columnExists('users', $column)) {
                continue;
            }
            try {
                $this->db->pdo()->exec($sqlByDriver[$driver]);
                $changed = true;
            } catch (PDOException $e) {
                if (!$this->columnExists('users', $column)) {
                    throw $e;
                }
            }
        }

        return $changed;
    }

    private function columnExists(string $table, string $column): bool
    {
        if ($this->db->driver() === 'sqlite') {
            foreach ($this->db->fetchAll('PRAGMA table_info(' . $table . ')') as $col) {
                if ((string) $col['name'] === $column) {
                    return true;
                }
            }

            return false;
        }

        $row = $this->db->fetchOne(
            'SELECT COLUMN_NAME FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$table, $column]
        );

        return $row !== null;
    }

    private function tableExists(string $tableName): bool
    {
        if ($this->db->driver() === 'sqlite') {
            $row = $this->db->fetchOne(
                "SELECT name FROM sqlite_master WHERE type = 'table' AND name = ?",
                [$tableName]
            );
            return $row !== null;
        }

        // SHOW TABLES LIKE ? werkt niet als echte prepared statement in MySQL
        $row = $this->db->fetchOne(
            'SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            [$tableName]
        );
        return $row !== null;
    }

    /**
     * @return array<int, string>
     */
    private function splitStatements(string $sql): array
    {
        $lines = preg_split('/\R/', $sql) ?: [];
        $filtered = [];
        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                continue;
            }
            $filtered[] = $line;
        }

        $cleanSql = implode("\n", $filtered);
        $parts = explode(';', $cleanSql);
        $statements = [];

        foreach ($parts as $part) {
            $stmt = trim($part);
            if ($stmt !== '') {
                $statements[] = $stmt;
            }
        }

        return $statements;
    }
}
