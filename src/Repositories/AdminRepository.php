<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Order;
use App\Models\User;
use App\Services\AuthService;
use Throwable;

/**
 * Cross-tenant queries and management operations for the /admin backoffice.
 */
final class AdminRepository
{
    public const ALLOWED_SECTORS = ['traiteur', 'slager', 'bakker', 'vishandel', 'other'];

    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Platform-wide metrics across all registered merchant accounts.
     *
     * @return array{
     *     total_users: int,
     *     active_users: int,
     *     blocked_users: int,
     *     founding_users: int,
     *     demo_users: int,
     *     with_backup: int,
     *     new_last_7_days: int,
     *     new_last_30_days: int,
     *     total_orders: int,
     *     real_orders: int,
     *     total_revenue: float,
     *     total_products: int,
     *     total_customers: int,
     *     total_reviews: int,
     *     by_sector: array<string, int>,
     *     by_locale: array<string, int>,
     *     widget_events: array<string, int>
     * }
     */
    public function platformStats(): array
    {
        $since7 = date('Y-m-d H:i:s', time() - (7 * 86400));
        $since30 = date('Y-m-d H:i:s', time() - (30 * 86400));

        $userRow = $this->db->fetchOne(
            'SELECT
                COUNT(*) AS total_users,
                COALESCE(SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END), 0) AS active_users,
                COALESCE(SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END), 0) AS blocked_users,
                COALESCE(SUM(CASE WHEN is_founding_user = 1 THEN 1 ELSE 0 END), 0) AS founding_users,
                COALESCE(SUM(CASE WHEN has_demo_data = 1 THEN 1 ELSE 0 END), 0) AS demo_users,
                COALESCE(SUM(CASE WHEN last_backup_at IS NOT NULL THEN 1 ELSE 0 END), 0) AS with_backup,
                COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) AS new_last_7_days,
                COALESCE(SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END), 0) AS new_last_30_days
             FROM users',
            [$since7, $since30]
        ) ?? [];

        $orderRow = $this->db->fetchOne(
            "SELECT
                COUNT(*) AS total_orders,
                COALESCE(SUM(CASE WHEN is_demo = 0 THEN 1 ELSE 0 END), 0) AS real_orders,
                COALESCE(SUM(CASE WHEN status != 'cancelled' THEN total_amount ELSE 0 END), 0) AS total_revenue
             FROM orders"
        ) ?? [];

        $productCount = (int) (($this->db->fetchOne('SELECT COUNT(*) AS c FROM products') ?? [])['c'] ?? 0);
        $customerCount = (int) (($this->db->fetchOne('SELECT COUNT(*) AS c FROM customers') ?? [])['c'] ?? 0);
        $reviewCount = (int) (($this->db->fetchOne('SELECT COUNT(*) AS c FROM reviews WHERE deleted_at IS NULL') ?? [])['c'] ?? 0);

        $bySector = [];
        foreach (self::ALLOWED_SECTORS as $sector) {
            $bySector[$sector] = 0;
        }
        foreach ($this->db->fetchAll('SELECT sector, COUNT(*) AS cnt FROM users GROUP BY sector') as $row) {
            $key = (string) ($row['sector'] ?? 'other');
            $bySector[$key] = (int) $row['cnt'];
        }

        $byLocale = [];
        foreach ($this->db->fetchAll('SELECT locale, COUNT(*) AS cnt FROM users GROUP BY locale ORDER BY cnt DESC, locale ASC') as $row) {
            $byLocale[(string) ($row['locale'] ?? 'nl')] = (int) $row['cnt'];
        }

        $widgetEvents = [];
        foreach ($this->db->fetchAll('SELECT event, COUNT(*) AS cnt FROM widget_events GROUP BY event ORDER BY cnt DESC') as $row) {
            $widgetEvents[(string) $row['event']] = (int) $row['cnt'];
        }

        return [
            'total_users' => (int) ($userRow['total_users'] ?? 0),
            'active_users' => (int) ($userRow['active_users'] ?? 0),
            'blocked_users' => (int) ($userRow['blocked_users'] ?? 0),
            'founding_users' => (int) ($userRow['founding_users'] ?? 0),
            'demo_users' => (int) ($userRow['demo_users'] ?? 0),
            'with_backup' => (int) ($userRow['with_backup'] ?? 0),
            'new_last_7_days' => (int) ($userRow['new_last_7_days'] ?? 0),
            'new_last_30_days' => (int) ($userRow['new_last_30_days'] ?? 0),
            'total_orders' => (int) ($orderRow['total_orders'] ?? 0),
            'real_orders' => (int) ($orderRow['real_orders'] ?? 0),
            'total_revenue' => round((float) ($orderRow['total_revenue'] ?? 0), 2),
            'total_products' => $productCount,
            'total_customers' => $customerCount,
            'total_reviews' => $reviewCount,
            'by_sector' => $bySector,
            'by_locale' => $byLocale,
            'widget_events' => $widgetEvents,
        ];
    }

    /**
     * Lists all merchant registrations with per-account activity counts and filter/sort support.
     *
     * @param array{
     *     q?: string,
     *     sector?: string,
     *     status?: string,
     *     locale?: string,
     *     founding?: string,
     *     demo?: string,
     *     sort?: string
     * } $filters
     * @return array<int, array{
     *     user: User,
     *     order_count: int,
     *     real_order_count: int,
     *     total_revenue: float,
     *     product_count: int,
     *     customer_count: int,
     *     review_count: int
     * }>
     */
    public function listRegistrations(array $filters = []): array
    {
        $sql = "SELECT
                    u.*,
                    COALESCE(o.order_count, 0) AS order_count,
                    COALESCE(o.real_order_count, 0) AS real_order_count,
                    COALESCE(o.total_revenue, 0) AS total_revenue,
                    COALESCE(p.product_count, 0) AS product_count,
                    COALESCE(c.customer_count, 0) AS customer_count,
                    COALESCE(r.review_count, 0) AS review_count
                FROM users u
                LEFT JOIN (
                    SELECT
                        user_id,
                        COUNT(*) AS order_count,
                        COALESCE(SUM(CASE WHEN is_demo = 0 THEN 1 ELSE 0 END), 0) AS real_order_count,
                        COALESCE(SUM(CASE WHEN status != 'cancelled' THEN total_amount ELSE 0 END), 0) AS total_revenue
                    FROM orders
                    GROUP BY user_id
                ) o ON o.user_id = u.id
                LEFT JOIN (
                    SELECT user_id, COUNT(*) AS product_count
                    FROM products
                    GROUP BY user_id
                ) p ON p.user_id = u.id
                LEFT JOIN (
                    SELECT user_id, COUNT(*) AS customer_count
                    FROM customers
                    GROUP BY user_id
                ) c ON c.user_id = u.id
                LEFT JOIN (
                    SELECT user_id, COUNT(*) AS review_count
                    FROM reviews
                    WHERE deleted_at IS NULL
                    GROUP BY user_id
                ) r ON r.user_id = u.id
                WHERE 1 = 1";

        $params = [];

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $like = $this->likeTerm($search);
            $sql .= " AND (LOWER(u.business_name) LIKE LOWER(?) ESCAPE '!' OR LOWER(u.email) LIKE LOWER(?) ESCAPE '!' OR LOWER(COALESCE(u.admin_notes, '')) LIKE LOWER(?) ESCAPE '!')";
            array_push($params, $like, $like, $like);
        }

        $sector = trim((string) ($filters['sector'] ?? ''));
        if ($sector !== '' && in_array($sector, self::ALLOWED_SECTORS, true)) {
            $sql .= ' AND u.sector = ?';
            $params[] = $sector;
        }

        $status = trim((string) ($filters['status'] ?? ''));
        if ($status === 'active') {
            $sql .= ' AND u.is_active = 1';
        } elseif ($status === 'blocked') {
            $sql .= ' AND u.is_active = 0';
        }

        $locale = trim((string) ($filters['locale'] ?? ''));
        if ($locale !== '') {
            $sql .= ' AND u.locale = ?';
            $params[] = $locale;
        }

        $founding = trim((string) ($filters['founding'] ?? ''));
        if ($founding === '1') {
            $sql .= ' AND u.is_founding_user = 1';
        } elseif ($founding === '0') {
            $sql .= ' AND u.is_founding_user = 0';
        }

        $demo = trim((string) ($filters['demo'] ?? ''));
        if ($demo === '1') {
            $sql .= ' AND u.has_demo_data = 1';
        } elseif ($demo === '0') {
            $sql .= ' AND u.has_demo_data = 0';
        }

        $sort = trim((string) ($filters['sort'] ?? 'newest'));
        $orderBy = match ($sort) {
            'oldest' => 'u.created_at ASC, u.id ASC',
            'name' => 'LOWER(u.business_name) ASC, u.id ASC',
            'orders' => 'order_count DESC, u.created_at DESC, u.id DESC',
            'revenue' => 'total_revenue DESC, u.created_at DESC, u.id DESC',
            'last_login' => 'CASE WHEN u.last_login_at IS NULL THEN 1 ELSE 0 END ASC, u.last_login_at DESC, u.id DESC',
            default => 'u.created_at DESC, u.id DESC',
        };
        $sql .= ' ORDER BY ' . $orderBy;

        $rows = [];
        foreach ($this->db->fetchAll($sql, $params) as $row) {
            $rows[] = [
                'user' => User::fromArray($row),
                'order_count' => (int) $row['order_count'],
                'real_order_count' => (int) $row['real_order_count'],
                'total_revenue' => round((float) $row['total_revenue'], 2),
                'product_count' => (int) $row['product_count'],
                'customer_count' => (int) $row['customer_count'],
                'review_count' => (int) $row['review_count'],
            ];
        }

        return $rows;
    }

    /**
     * Full detail view for one merchant registration.
     *
     * @return array{
     *     user: User,
     *     stats: array{
     *         order_count: int,
     *         real_order_count: int,
     *         demo_order_count: int,
     *         total_revenue: float,
     *         open_balance: float,
     *         product_count: int,
     *         customer_count: int,
     *         review_count: int,
     *         newsletter_count: int,
     *         recipient_count: int
     *     },
     *     recent_orders: array<int, Order>
     * }|null
     */
    public function findRegistrationDetail(int $userId): ?array
    {
        $userRow = $this->db->fetchOne('SELECT * FROM users WHERE id = ? LIMIT 1', [$userId]);
        if ($userRow === null) {
            return null;
        }

        $orderRow = $this->db->fetchOne(
            "SELECT
                COUNT(*) AS order_count,
                COALESCE(SUM(CASE WHEN is_demo = 0 THEN 1 ELSE 0 END), 0) AS real_order_count,
                COALESCE(SUM(CASE WHEN is_demo = 1 THEN 1 ELSE 0 END), 0) AS demo_order_count,
                COALESCE(SUM(CASE WHEN status != 'cancelled' THEN total_amount ELSE 0 END), 0) AS total_revenue,
                COALESCE(SUM(CASE
                    WHEN status = 'cancelled' OR payment_status = 'paid' THEN 0
                    WHEN total_amount > deposit_amount THEN total_amount - deposit_amount
                    ELSE 0
                END), 0) AS open_balance
             FROM orders
             WHERE user_id = ?",
            [$userId]
        ) ?? [];

        $productCount = (int) (($this->db->fetchOne('SELECT COUNT(*) AS c FROM products WHERE user_id = ?', [$userId]) ?? [])['c'] ?? 0);
        $customerCount = (int) (($this->db->fetchOne('SELECT COUNT(*) AS c FROM customers WHERE user_id = ?', [$userId]) ?? [])['c'] ?? 0);
        $reviewCount = (int) (($this->db->fetchOne('SELECT COUNT(*) AS c FROM reviews WHERE user_id = ? AND deleted_at IS NULL', [$userId]) ?? [])['c'] ?? 0);
        $newsletterCount = (int) (($this->db->fetchOne('SELECT COUNT(*) AS c FROM newsletters WHERE user_id = ?', [$userId]) ?? [])['c'] ?? 0);
        $recipientCount = (int) (($this->db->fetchOne('SELECT COUNT(*) AS c FROM mailing_recipients WHERE user_id = ?', [$userId]) ?? [])['c'] ?? 0);

        $orderRows = $this->db->fetchAll(
            'SELECT * FROM orders WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 10',
            [$userId]
        );
        $recentOrders = array_map(static fn (array $r): Order => Order::fromArray($r), $orderRows);

        return [
            'user' => User::fromArray($userRow),
            'stats' => [
                'order_count' => (int) ($orderRow['order_count'] ?? 0),
                'real_order_count' => (int) ($orderRow['real_order_count'] ?? 0),
                'demo_order_count' => (int) ($orderRow['demo_order_count'] ?? 0),
                'total_revenue' => round((float) ($orderRow['total_revenue'] ?? 0), 2),
                'open_balance' => round((float) ($orderRow['open_balance'] ?? 0), 2),
                'product_count' => $productCount,
                'customer_count' => $customerCount,
                'review_count' => $reviewCount,
                'newsletter_count' => $newsletterCount,
                'recipient_count' => $recipientCount,
            ],
            'recent_orders' => $recentOrders,
        ];
    }

    /**
     * Creates a merchant registration directly from the backoffice.
     *
     * @param array{
     *     business_name: string,
     *     sector: string,
     *     email: string,
     *     password_hash: string,
     *     locale: string,
     *     is_founding_user: bool,
     *     is_active: bool,
     *     has_demo_data: bool,
     *     admin_notes: string
     * } $data
     * @return array{ok: bool, id?: int, error?: string}
     */
    public function createRegistration(array $data): array
    {
        $email = strtolower(trim($data['email']));
        $existing = $this->db->fetchOne('SELECT id FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1', [$email]);
        if ($existing !== null) {
            return ['ok' => false, 'error' => 'duplicate_email'];
        }

        $sector = in_array($data['sector'], self::ALLOWED_SECTORS, true) ? $data['sector'] : 'traiteur';
        $now = date('Y-m-d H:i:s');
        $notes = trim($data['admin_notes']);

        $this->db->execute(
            'INSERT INTO users (
                business_name, sector, email, password_hash, locale,
                pickup_dates_json, time_slots_json, is_founding_user, has_demo_data,
                is_active, admin_notes, last_login_at, last_backup_at, created_at, updated_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, NULL, ?, ?)',
            [
                mb_substr(trim($data['business_name']), 0, 160),
                $sector,
                mb_substr($email, 0, 190),
                $data['password_hash'],
                $data['locale'],
                json_encode(AuthService::DEFAULT_PICKUP_DATES, JSON_UNESCAPED_UNICODE) ?: '[]',
                json_encode(AuthService::DEFAULT_TIME_SLOTS, JSON_UNESCAPED_UNICODE) ?: '[]',
                $data['is_founding_user'] ? 1 : 0,
                $data['has_demo_data'] ? 1 : 0,
                $data['is_active'] ? 1 : 0,
                $notes !== '' ? mb_substr($notes, 0, 5000) : null,
                $now,
                $now,
            ]
        );

        return ['ok' => true, 'id' => $this->db->lastInsertId()];
    }

    /**
     * Updates a merchant registration's metadata and backoffice fields.
     *
     * @param array{
     *     business_name: string,
     *     sector: string,
     *     email: string,
     *     locale: string,
     *     is_founding_user: bool,
     *     is_active: bool,
     *     admin_notes: string
     * } $data
     * @return string 'ok'|'not_found'|'duplicate_email'
     */
    public function updateRegistration(int $userId, array $data): string
    {
        $exists = $this->db->fetchOne('SELECT id FROM users WHERE id = ? LIMIT 1', [$userId]);
        if ($exists === null) {
            return 'not_found';
        }

        $email = strtolower(trim($data['email']));
        $dup = $this->db->fetchOne(
            'SELECT id FROM users WHERE LOWER(email) = LOWER(?) AND id != ? LIMIT 1',
            [$email, $userId]
        );
        if ($dup !== null) {
            return 'duplicate_email';
        }

        $sector = in_array($data['sector'], self::ALLOWED_SECTORS, true) ? $data['sector'] : 'traiteur';
        $notes = trim($data['admin_notes']);

        $this->db->execute(
            'UPDATE users
             SET business_name = ?, sector = ?, email = ?, locale = ?,
                 is_founding_user = ?, is_active = ?, admin_notes = ?, updated_at = ?
             WHERE id = ?',
            [
                mb_substr(trim($data['business_name']), 0, 160),
                $sector,
                mb_substr($email, 0, 190),
                $data['locale'],
                $data['is_founding_user'] ? 1 : 0,
                $data['is_active'] ? 1 : 0,
                $notes !== '' ? mb_substr($notes, 0, 5000) : null,
                date('Y-m-d H:i:s'),
                $userId,
            ]
        );

        return 'ok';
    }

    public function setActive(int $userId, bool $active): bool
    {
        $exists = $this->db->fetchOne('SELECT id FROM users WHERE id = ? LIMIT 1', [$userId]);
        if ($exists === null) {
            return false;
        }

        $this->db->execute(
            'UPDATE users SET is_active = ?, updated_at = ? WHERE id = ?',
            [$active ? 1 : 0, date('Y-m-d H:i:s'), $userId]
        );

        return true;
    }

    public function setFounding(int $userId, bool $founding): bool
    {
        $exists = $this->db->fetchOne('SELECT id FROM users WHERE id = ? LIMIT 1', [$userId]);
        if ($exists === null) {
            return false;
        }

        $this->db->execute(
            'UPDATE users SET is_founding_user = ?, updated_at = ? WHERE id = ?',
            [$founding ? 1 : 0, date('Y-m-d H:i:s'), $userId]
        );

        return true;
    }

    public function updatePassword(int $userId, string $passwordHash): bool
    {
        $exists = $this->db->fetchOne('SELECT id FROM users WHERE id = ? LIMIT 1', [$userId]);
        if ($exists === null) {
            return false;
        }

        $this->db->execute(
            'UPDATE users SET password_hash = ?, updated_at = ? WHERE id = ?',
            [$passwordHash, date('Y-m-d H:i:s'), $userId]
        );

        return true;
    }

    public function deleteRegistration(int $userId): bool
    {
        $exists = $this->db->fetchOne('SELECT id FROM users WHERE id = ? LIMIT 1', [$userId]);
        if ($exists === null) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            // Expliciet opruimen voor het geval foreign_keys pragma ergens uit staat
            $this->db->execute('DELETE FROM order_items WHERE order_id IN (SELECT id FROM orders WHERE user_id = ?)', [$userId]);
            $this->db->execute('DELETE FROM orders WHERE user_id = ?', [$userId]);
            $this->db->execute('DELETE FROM shopping_list_items WHERE user_id = ?', [$userId]);
            $this->db->execute('DELETE FROM mailing_recipients WHERE user_id = ?', [$userId]);
            $this->db->execute('DELETE FROM newsletters WHERE user_id = ?', [$userId]);
            $this->db->execute('DELETE FROM menu_items WHERE user_id = ?', [$userId]);
            $this->db->execute('DELETE FROM menu_cards WHERE user_id = ?', [$userId]);
            $this->db->execute('DELETE FROM reviews WHERE user_id = ?', [$userId]);
            $this->db->execute('DELETE FROM customers WHERE user_id = ?', [$userId]);
            $this->db->execute('DELETE FROM products WHERE user_id = ?', [$userId]);
            $this->db->execute('DELETE FROM password_resets WHERE user_id = ?', [$userId]);
            $this->db->execute('DELETE FROM users WHERE id = ?', [$userId]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return true;
    }

    private function likeTerm(string $search): string
    {
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
        return '%' . $escaped . '%';
    }
}
