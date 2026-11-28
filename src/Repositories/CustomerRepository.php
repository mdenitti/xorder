<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use App\Models\Customer;
use App\Models\Order;

/**
 * Tenant-scoped persistence for customers (klanten).
 */
final class CustomerRepository
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * @return array<int, array{customer: Customer, order_count: int, total_amount: float, last_order_date: ?string}>
     */
    public function listForUser(int $userId, string $search = ''): array
    {
        $sql = "SELECT c.*,
                    COUNT(o.id) AS order_count,
                    COALESCE(SUM(CASE WHEN o.status != 'cancelled' THEN o.total_amount ELSE 0 END), 0) AS total_amount,
                    MAX(o.pickup_date) AS last_order_date
                FROM customers c
                LEFT JOIN orders o ON o.customer_id = c.id AND o.user_id = c.user_id
                WHERE c.user_id = ?";
        $params = [$userId];

        $search = trim($search);
        if ($search !== '') {
            $like = $this->likeTerm($search);
            $sql .= " AND (c.name LIKE ? ESCAPE '!' OR c.email LIKE ? ESCAPE '!' OR c.phone LIKE ? ESCAPE '!')";
            array_push($params, $like, $like, $like);
        }

        $sql .= ' GROUP BY c.id, c.user_id, c.name, c.phone, c.email, c.address, c.notes, c.is_demo, c.created_at, c.updated_at
                  ORDER BY c.name ASC, c.id ASC';

        $result = [];
        foreach ($this->db->fetchAll($sql, $params) as $row) {
            $result[] = [
                'customer' => Customer::fromArray($row),
                'order_count' => (int) $row['order_count'],
                'total_amount' => round((float) $row['total_amount'], 2),
                'last_order_date' => $row['last_order_date'] !== null && $row['last_order_date'] !== ''
                    ? (string) $row['last_order_date']
                    : null,
            ];
        }

        return $result;
    }

    /**
     * @return array<int, Customer>
     */
    public function search(int $userId, string $term, int $limit = 10): array
    {
        $term = mb_substr(trim($term), 0, 100);
        if ($term === '') {
            return [];
        }

        $like = $this->likeTerm($term);
        $rows = $this->db->fetchAll(
            "SELECT * FROM customers
             WHERE user_id = ? AND (name LIKE ? ESCAPE '!' OR email LIKE ? ESCAPE '!' OR phone LIKE ? ESCAPE '!')
             ORDER BY name ASC, id ASC
             LIMIT " . max(1, min(50, $limit)),
            [$userId, $like, $like, $like]
        );

        return array_map(static fn (array $row): Customer => Customer::fromArray($row), $rows);
    }

    public function findForUser(int $id, int $userId): ?Customer
    {
        $row = $this->db->fetchOne(
            'SELECT * FROM customers WHERE id = ? AND user_id = ? LIMIT 1',
            [$id, $userId]
        );

        return $row !== null ? Customer::fromArray($row) : null;
    }

    /**
     * @param array<string, mixed> $data name, phone, email, address, notes
     */
    public function create(int $userId, array $data, bool $isDemo = false): int
    {
        $now = date('Y-m-d H:i:s');
        $f = $this->clean($data);
        $this->db->execute(
            'INSERT INTO customers (user_id, name, phone, email, address, notes, is_demo, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$userId, $f['name'], $f['phone'], $f['email'], $f['address'], $f['notes'], $isDemo ? 1 : 0, $now, $now]
        );

        return $this->db->lastInsertId();
    }

    /**
     * @param array<string, mixed> $data
     */
    public function update(int $id, int $userId, array $data): bool
    {
        $f = $this->clean($data);
        $count = $this->db->execute(
            'UPDATE customers SET name = ?, phone = ?, email = ?, address = ?, notes = ?, updated_at = ?
             WHERE id = ? AND user_id = ?',
            [$f['name'], $f['phone'], $f['email'], $f['address'], $f['notes'], date('Y-m-d H:i:s'), $id, $userId]
        );

        return $count > 0 || $this->findForUser($id, $userId) !== null;
    }

    public function delete(int $id, int $userId): void
    {
        if ($this->findForUser($id, $userId) === null) {
            return;
        }

        // Bestellingen blijven bestaan met hun momentopname van naam/telefoon/e-mail.
        $this->db->execute('UPDATE orders SET customer_id = NULL WHERE customer_id = ? AND user_id = ?', [$id, $userId]);
        $this->db->execute('DELETE FROM customers WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    /** Verwijdert de demoklanten van een handelaar (bestellingen blijven, hun koppeling wordt leeg). */
    public function deleteDemoForUser(int $userId): void
    {
        $this->db->execute(
            'UPDATE orders SET customer_id = NULL WHERE user_id = ? AND customer_id IN (SELECT id FROM customers WHERE user_id = ? AND is_demo = 1)',
            [$userId, $userId]
        );
        $this->db->execute('DELETE FROM customers WHERE user_id = ? AND is_demo = 1', [$userId]);
    }

    /**
     * @return array<int, Order>
     */
    public function ordersFor(int $customerId, int $userId): array
    {
        return (new OrderRepository($this->db))->listForCustomer($userId, $customerId);
    }

    /**
     * Geeft het id terug als de klant bij deze handelaar hoort, anders null.
     */
    public function validateForUser(?int $customerId, int $userId): ?int
    {
        if ($customerId === null || $customerId < 1) {
            return null;
        }

        return $this->findForUser($customerId, $userId) !== null ? $customerId : null;
    }

    /**
     * @param array<string, mixed> $data
     * @return array{name: string, phone: string, email: string, address: string, notes: string}
     */
    private function clean(array $data): array
    {
        return [
            'name' => mb_substr(trim((string) ($data['name'] ?? '')), 0, 160),
            'phone' => mb_substr(trim((string) ($data['phone'] ?? '')), 0, 60),
            'email' => mb_substr(trim((string) ($data['email'] ?? '')), 0, 190),
            'address' => mb_substr(trim((string) ($data['address'] ?? '')), 0, 255),
            'notes' => trim((string) ($data['notes'] ?? '')),
        ];
    }

    /** LIKE-patroon dat de zoekterm letterlijk neemt (!, % en _ escapen; ESCAPE '!' is portabel tussen MySQL en SQLite). */
    private function likeTerm(string $term): string
    {
        return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term) . '%';
    }
}
