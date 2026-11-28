<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/**
 * Tenant-scoped aggregaties voor de Inzichten-pagina. Alle methodes nemen een optioneel jaar
 * (null = alle jaren) en sluiten geannuleerde bestellingen uit van omzet en rankings.
 */
final class InsightsRepository
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * @return array<int, string> jaren met bestellingen, nieuwste eerst
     */
    public function years(int $userId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT DISTINCT SUBSTR(pickup_date, 1, 4) AS y FROM orders WHERE user_id = ? ORDER BY y DESC',
            [$userId]
        );

        return array_values(array_filter(
            array_map(static fn (array $r): string => (string) ($r['y'] ?? ''), $rows),
            static fn (string $y): bool => preg_match('/^\d{4}$/', $y) === 1
        ));
    }

    /**
     * @return array{total_orders: int, active_orders: int, cancelled_orders: int, revenue: float, open_balance: float, paid_orders: int}
     */
    public function summary(int $userId, ?string $year): array
    {
        [$yearSql, $params] = $this->yearFilter($userId, $year);
        $row = $this->db->fetchOne(
            "SELECT
                COUNT(*) AS total_orders,
                SUM(CASE WHEN o.status != 'cancelled' THEN 1 ELSE 0 END) AS active_orders,
                SUM(CASE WHEN o.status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_orders,
                SUM(CASE WHEN o.status != 'cancelled' THEN o.total_amount ELSE 0 END) AS revenue,
                SUM(CASE WHEN o.status != 'cancelled' AND o.payment_status != 'paid' AND o.total_amount > o.deposit_amount
                         THEN o.total_amount - o.deposit_amount ELSE 0 END) AS open_balance,
                SUM(CASE WHEN o.status != 'cancelled' AND o.payment_status = 'paid' THEN 1 ELSE 0 END) AS paid_orders
             FROM orders o
             WHERE o.user_id = ?{$yearSql}",
            $params
        ) ?? [];

        return [
            'total_orders' => (int) ($row['total_orders'] ?? 0),
            'active_orders' => (int) ($row['active_orders'] ?? 0),
            'cancelled_orders' => (int) ($row['cancelled_orders'] ?? 0),
            'revenue' => round((float) ($row['revenue'] ?? 0), 2),
            'open_balance' => round((float) ($row['open_balance'] ?? 0), 2),
            'paid_orders' => (int) ($row['paid_orders'] ?? 0),
        ];
    }

    /**
     * @return array<int, array{product_name: string, unit: string, total_qty: float, total_revenue: float, order_count: int}>
     */
    public function topDishes(int $userId, ?string $year): array
    {
        [$yearSql, $params] = $this->yearFilter($userId, $year);
        $rows = $this->db->fetchAll(
            "SELECT oi.product_name, oi.unit,
                    SUM(oi.quantity) AS total_qty,
                    SUM(oi.line_total) AS total_revenue,
                    COUNT(DISTINCT o.id) AS order_count
             FROM order_items oi
             INNER JOIN orders o ON o.id = oi.order_id
             WHERE o.user_id = ? AND o.status != 'cancelled'{$yearSql}
             GROUP BY oi.product_name, oi.unit
             ORDER BY total_revenue DESC, total_qty DESC, oi.product_name ASC",
            $params
        );

        return array_map(static fn (array $r): array => [
            'product_name' => (string) $r['product_name'],
            'unit' => (string) $r['unit'],
            'total_qty' => (float) $r['total_qty'],
            'total_revenue' => round((float) $r['total_revenue'], 2),
            'order_count' => (int) $r['order_count'],
        ], $rows);
    }

    /**
     * Klanten gegroepeerd op customer_id (indien gekoppeld), anders op de naam (hoofdletterongevoelig).
     *
     * @return array<int, array{customer_name: string, customer_email: string, customer_phone: string, order_count: int, total_spent: float, avg_order: float, last_pickup_date: string, total_items: float}>
     */
    public function topCustomers(int $userId, ?string $year, int $limit = 10): array
    {
        return array_slice($this->customerAggregates($userId, $year), 0, max(1, $limit));
    }

    /**
     * @return array{unique_customers: int, repeat_customers: int}
     */
    public function customerStats(int $userId, ?string $year): array
    {
        $all = $this->customerAggregates($userId, $year);

        return [
            'unique_customers' => count($all),
            'repeat_customers' => count(array_filter($all, static fn (array $c): bool => $c['order_count'] >= 2)),
        ];
    }

    /**
     * @return array<int, array{pickup_date: string, order_count: int, revenue: float}>
     */
    public function peakDays(int $userId, ?string $year): array
    {
        [$yearSql, $params] = $this->yearFilter($userId, $year);
        $rows = $this->db->fetchAll(
            "SELECT o.pickup_date, COUNT(*) AS order_count, SUM(o.total_amount) AS revenue
             FROM orders o
             WHERE o.user_id = ? AND o.status != 'cancelled'{$yearSql}
             GROUP BY o.pickup_date
             ORDER BY order_count DESC, revenue DESC, o.pickup_date ASC",
            $params
        );

        return array_map(static fn (array $r): array => [
            'pickup_date' => (string) $r['pickup_date'],
            'order_count' => (int) $r['order_count'],
            'revenue' => round((float) $r['revenue'], 2),
        ], $rows);
    }

    /**
     * Een leeg tijdslot komt terug als lege string (de view toont daarvoor een vertaalde tekst).
     *
     * @return array<int, array{slot: string, order_count: int, revenue: float}>
     */
    public function peakSlots(int $userId, ?string $year): array
    {
        [$yearSql, $params] = $this->yearFilter($userId, $year);
        $rows = $this->db->fetchAll(
            "SELECT TRIM(o.pickup_slot) AS slot, COUNT(*) AS order_count, SUM(o.total_amount) AS revenue
             FROM orders o
             WHERE o.user_id = ? AND o.status != 'cancelled'{$yearSql}
             GROUP BY TRIM(o.pickup_slot)
             ORDER BY order_count DESC, revenue DESC, slot ASC",
            $params
        );

        return array_map(static fn (array $r): array => [
            'slot' => (string) $r['slot'],
            'order_count' => (int) $r['order_count'],
            'revenue' => round((float) $r['revenue'], 2),
        ], $rows);
    }

    /**
     * Actieve producten zonder bestelling in de periode.
     *
     * @return array<int, array{name: string}>
     */
    public function unsoldProducts(int $userId, ?string $year): array
    {
        [$yearSql, $params] = $this->yearFilter($userId, $year);
        $rows = $this->db->fetchAll(
            "SELECT p.name
             FROM products p
             WHERE p.user_id = ? AND p.is_active = 1
               AND NOT EXISTS (
                   SELECT 1 FROM order_items oi
                   INNER JOIN orders o ON o.id = oi.order_id
                   WHERE o.user_id = p.user_id AND o.status != 'cancelled'{$yearSql}
                     AND (oi.product_id = p.id OR LOWER(oi.product_name) = LOWER(p.name))
               )
             ORDER BY p.name ASC",
            $params
        );

        return array_map(static fn (array $r): array => ['name' => (string) $r['name']], $rows);
    }

    /**
     * @return array{0: string, 1: array<int, mixed>} SQL-fragment (met alias o) en parameters incl. user_id
     */
    private function yearFilter(int $userId, ?string $year): array
    {
        if ($year !== null && preg_match('/^\d{4}$/', $year) === 1) {
            return [' AND SUBSTR(o.pickup_date, 1, 4) = ?', [$userId, $year]];
        }

        return ['', [$userId]];
    }

    /**
     * @return array<int, array{customer_name: string, customer_email: string, customer_phone: string, order_count: int, total_spent: float, avg_order: float, last_pickup_date: string, total_items: float}>
     */
    private function customerAggregates(int $userId, ?string $year): array
    {
        [$yearSql, $params] = $this->yearFilter($userId, $year);
        $rows = $this->db->fetchAll(
            "SELECT o.id, o.customer_id, o.customer_name, o.customer_email, o.customer_phone,
                    o.total_amount, o.pickup_date,
                    (SELECT COALESCE(SUM(oi.quantity), 0) FROM order_items oi WHERE oi.order_id = o.id) AS items_qty
             FROM orders o
             WHERE o.user_id = ? AND o.status != 'cancelled' AND TRIM(o.customer_name) != ''{$yearSql}
             ORDER BY o.pickup_date ASC, o.id ASC",
            $params
        );

        $groups = [];
        foreach ($rows as $r) {
            $key = $r['customer_id'] !== null && $r['customer_id'] !== ''
                ? 'c:' . $r['customer_id']
                : 'n:' . mb_strtolower(trim((string) $r['customer_name']));
            if (!isset($groups[$key])) {
                $groups[$key] = ['name' => '', 'email' => '', 'phone' => '', 'count' => 0, 'spent' => 0.0, 'items' => 0.0, 'last' => ''];
            }
            $g = &$groups[$key];
            $g['count']++;
            $g['spent'] += (float) $r['total_amount'];
            $g['items'] += (float) $r['items_qty'];
            // Rijen lopen oplopend: de laatste (recentste) bestelling bepaalt de weergegeven gegevens
            $g['name'] = trim((string) $r['customer_name']);
            $email = trim((string) $r['customer_email']);
            $phone = trim((string) $r['customer_phone']);
            $g['email'] = $email !== '' ? $email : $g['email'];
            $g['phone'] = $phone !== '' ? $phone : $g['phone'];
            $g['last'] = (string) $r['pickup_date'];
            unset($g);
        }

        $result = [];
        foreach ($groups as $g) {
            $result[] = [
                'customer_name' => $g['name'],
                'customer_email' => $g['email'],
                'customer_phone' => $g['phone'],
                'order_count' => $g['count'],
                'total_spent' => round($g['spent'], 2),
                'avg_order' => round($g['spent'] / $g['count'], 2),
                'last_pickup_date' => $g['last'],
                'total_items' => $g['items'],
            ];
        }

        usort($result, static fn (array $a, array $b): int => [$b['order_count'], $b['total_spent'], $a['customer_name']]
            <=> [$a['order_count'], $a['total_spent'], $b['customer_name']]);

        return $result;
    }
}
