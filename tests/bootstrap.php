<?php

declare(strict_types=1);

/**
 * Minimaal testharnas zonder dependencies.
 *
 * Gebruik in een tests/*Test.php-bestand:
 *   test('naam_van_gedrag', function (App\Core\Database $db): void { assertSame(1, 1); });
 * Elke test draait op een verse, gemigreerde database (per driver).
 */

use App\Core\Config;
use App\Core\Database;
use App\Core\Migrator;

require_once dirname(__DIR__) . '/src/autoload.php';

final class AssertionFailed extends RuntimeException
{
}

/** @var array<int, array{name: string, fn: callable}> $GLOBALS['__tests'] */
$GLOBALS['__tests'] = [];

function test(string $name, callable $fn): void
{
    $GLOBALS['__tests'][] = ['name' => $name, 'fn' => $fn];
}

function assertSame(mixed $expected, mixed $actual, string $msg = ''): void
{
    if ($expected !== $actual) {
        throw new AssertionFailed(
            ($msg !== '' ? $msg . ': ' : '')
            . 'verwacht ' . var_export($expected, true) . ', kreeg ' . var_export($actual, true)
        );
    }
}

function assertTrue(bool $value, string $msg = ''): void
{
    if (!$value) {
        throw new AssertionFailed($msg !== '' ? $msg : 'verwacht true');
    }
}

function assertContains(string $needle, string $haystack, string $msg = ''): void
{
    if (!str_contains($haystack, $needle)) {
        throw new AssertionFailed(
            ($msg !== '' ? $msg . ': ' : '') . 'verwacht "' . $needle . '" in "' . mb_substr($haystack, 0, 300) . '"'
        );
    }
}

function assertNotContains(string $needle, string $haystack, string $msg = ''): void
{
    if (str_contains($haystack, $needle)) {
        throw new AssertionFailed(($msg !== '' ? $msg . ': ' : '') . 'onverwacht "' . $needle . '" gevonden');
    }
}

/** MySQL-instellingen voor tests (lokale root zonder wachtwoord, overschrijfbaar met omgevingsvariabelen). */
function testMysqlSettings(): array
{
    return [
        'driver' => 'mysql',
        'host' => (string) (getenv('XORDER_TEST_MYSQL_HOST') ?: '127.0.0.1'),
        'port' => (int) (getenv('XORDER_TEST_MYSQL_PORT') ?: 3306),
        'database' => (string) (getenv('XORDER_TEST_MYSQL_DB') ?: 'xorder_test'),
        'username' => (string) (getenv('XORDER_TEST_MYSQL_USER') ?: 'root'),
        'password' => (string) (getenv('XORDER_TEST_MYSQL_PASS') ?: ''),
        'charset' => 'utf8mb4',
    ];
}

/** Lege database zonder schema (voor migratietests); gebruik freshDb() voor een gemigreerde. */
function emptyDb(string $driver): Database
{
    if ($driver === 'mysql') {
        $s = testMysqlSettings();
        $pdo = new PDO(
            sprintf('mysql:host=%s;port=%d;charset=utf8mb4', $s['host'], $s['port']),
            $s['username'],
            $s['password'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
        );
        $pdo->exec('DROP DATABASE IF EXISTS `' . $s['database'] . '`');
        $pdo->exec('CREATE DATABASE `' . $s['database'] . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');

        return new Database(new Config(['db' => $s]));
    }

    $path = sys_get_temp_dir() . '/xorder-test-' . bin2hex(random_bytes(6)) . '.sqlite';
    register_shutdown_function(static function () use ($path): void {
        foreach ([$path, $path . '-wal', $path . '-shm'] as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
    });

    return new Database(new Config(['db' => ['driver' => 'sqlite', 'sqlite_path' => $path]]));
}

function freshDb(string $driver): Database
{
    $db = emptyDb($driver);
    (new Migrator($db, dirname(__DIR__)))->ensureSchema();

    return $db;
}

function makeUser(Database $db, string $email = 'a@test.local'): int
{
    $now = date('Y-m-d H:i:s');
    $db->execute(
        'INSERT INTO users (business_name, sector, email, password_hash, locale, pickup_dates_json, time_slots_json,
            is_founding_user, has_demo_data, created_at, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
        ['Test Zaak', 'traiteur', $email, 'x', 'nl', '["2026-12-24"]', '["10:00 - 11:00"]', 1, 0, $now, $now]
    );

    return $db->lastInsertId();
}
