<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/**
 * Tenant-scoped inkooplijst (wat de handelaar moet inkopen voor de feestdagen).
 */
final class ShoppingListRepository
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * @return array<int, array{id: int, product_name: string, quantity: float, unit_price: float, is_bought: bool}>
     */
    public function items(int $userId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT id, product_name, quantity, unit_price, is_bought FROM shopping_list_items WHERE user_id = ? ORDER BY id ASC',
            [$userId]
        );

        return array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'product_name' => (string) $r['product_name'],
            'quantity' => round((float) $r['quantity'], 2),
            'unit_price' => round((float) $r['unit_price'], 2),
            'is_bought' => (int) $r['is_bought'] === 1,
        ], $rows);
    }

    /**
     * @return int id van de nieuwe regel, of 0 als de invoer ongeldig is
     */
    public function add(int $userId, string $name, float $quantity, float $unitPrice): int
    {
        $name = mb_substr(trim($name), 0, 160);
        if ($name === '' || $quantity <= 0.0 || $quantity > 99999.0 || $unitPrice < 0.0 || $unitPrice > 99999.0) {
            return 0;
        }

        $this->db->execute(
            'INSERT INTO shopping_list_items (user_id, product_name, quantity, unit_price, is_bought, created_at) VALUES (?, ?, ?, ?, 0, ?)',
            [$userId, $name, round($quantity, 2), round($unitPrice, 2), date('Y-m-d H:i:s')]
        );

        return $this->db->lastInsertId();
    }

    public function setQuantity(int $id, int $userId, float $quantity): bool
    {
        if ($quantity <= 0.0 || $quantity > 99999.0) {
            return false;
        }

        return $this->db->execute(
            'UPDATE shopping_list_items SET quantity = ? WHERE id = ? AND user_id = ?',
            [round($quantity, 2), $id, $userId]
        ) > 0;
    }

    public function toggleBought(int $id, int $userId): bool
    {
        return $this->db->execute(
            'UPDATE shopping_list_items SET is_bought = CASE WHEN is_bought = 1 THEN 0 ELSE 1 END WHERE id = ? AND user_id = ?',
            [$id, $userId]
        ) > 0;
    }

    public function delete(int $id, int $userId): bool
    {
        return $this->db->execute('DELETE FROM shopping_list_items WHERE id = ? AND user_id = ?', [$id, $userId]) > 0;
    }

    public function clear(int $userId): void
    {
        $this->db->execute('DELETE FROM shopping_list_items WHERE user_id = ?', [$userId]);
    }

    /**
     * Kopieert de regels van een eigen bestelling naar de inkooplijst.
     *
     * @return int aantal toegevoegde regels (0 als de bestelling niet bij deze handelaar hoort)
     */
    public function addFromOrder(int $userId, int $orderId): int
    {
        $order = $this->db->fetchOne('SELECT id FROM orders WHERE id = ? AND user_id = ?', [$orderId, $userId]);
        if ($order === null) {
            return 0;
        }

        $added = 0;
        $lines = $this->db->fetchAll(
            'SELECT product_name, quantity, unit_price FROM order_items WHERE order_id = ? ORDER BY id ASC',
            [$orderId]
        );
        foreach ($lines as $line) {
            if ($this->add($userId, (string) $line['product_name'], (float) $line['quantity'], (float) $line['unit_price']) > 0) {
                $added++;
            }
        }

        return $added;
    }

    /**
     * @return array{open: float, bought: float, count: int}
     */
    public function totals(int $userId): array
    {
        $row = $this->db->fetchOne(
            'SELECT COUNT(*) AS cnt,
                    SUM(CASE WHEN is_bought = 1 THEN quantity * unit_price ELSE 0 END) AS bought,
                    SUM(CASE WHEN is_bought = 1 THEN 0 ELSE quantity * unit_price END) AS open_total
             FROM shopping_list_items WHERE user_id = ?',
            [$userId]
        ) ?? [];

        return [
            'open' => round((float) ($row['open_total'] ?? 0), 2),
            'bought' => round((float) ($row['bought'] ?? 0), 2),
            'count' => (int) ($row['cnt'] ?? 0),
        ];
    }
}
