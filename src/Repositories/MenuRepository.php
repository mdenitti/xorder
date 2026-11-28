<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/**
 * Tenant-scoped persistence voor de feestelijke menukaart (kaart + items). Het assortiment (products)
 * wordt enkel gelezen, nooit gewijzigd.
 */
final class MenuRepository
{
    public const COURSES = ['starter', 'main', 'dessert'];

    private const COURSE_ORDER_SQL = "CASE course WHEN 'starter' THEN 1 WHEN 'main' THEN 2 WHEN 'dessert' THEN 3 ELSE 4 END";

    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /** Gang voorstellen op basis van de categorie van een product (de handelaar kan ze aanpassen). */
    public static function courseForCategory(string $category): string
    {
        $category = mb_strtolower($category);
        foreach (['voorgerecht', 'soep', 'aperitief', 'hapje', 'amuse', 'entrée', 'starter'] as $word) {
            if (str_contains($category, $word)) {
                return 'starter';
            }
        }
        foreach (['dessert', 'nagerecht', 'gebak', 'taart', 'ijs', 'tiramisu', 'mousse', 'pudding', 'stronk', 'bavarois'] as $word) {
            if (str_contains($category, $word)) {
                return 'dessert';
            }
        }

        return 'main';
    }

    /** "12,50" of "12.50" → 12.5; geldig is 0 tot 99999, anders null. */
    public static function parsePrice(string $input): ?float
    {
        $input = str_replace(',', '.', trim($input));
        if ($input === '' || !is_numeric($input) || (float) $input < 0 || (float) $input > 99999) {
            return null;
        }

        return round((float) $input, 2);
    }

    /**
     * @return array{title: string, subtitle: string}|null null = nog geen eigen titel opgeslagen
     */
    public function card(int $userId): ?array
    {
        $row = $this->db->fetchOne('SELECT title, subtitle FROM menu_cards WHERE user_id = ?', [$userId]);

        return $row === null ? null : ['title' => (string) $row['title'], 'subtitle' => (string) $row['subtitle']];
    }

    public function saveCard(int $userId, string $title, string $subtitle): void
    {
        $title = mb_substr(trim($title), 0, 120);
        $subtitle = mb_substr(trim($subtitle), 0, 200);
        $now = date('Y-m-d H:i:s');

        if ($this->card($userId) === null) {
            $this->db->execute(
                'INSERT INTO menu_cards (user_id, title, subtitle, updated_at) VALUES (?, ?, ?, ?)',
                [$userId, $title, $subtitle, $now]
            );

            return;
        }
        $this->db->execute(
            'UPDATE menu_cards SET title = ?, subtitle = ?, updated_at = ? WHERE user_id = ?',
            [$title, $subtitle, $now, $userId]
        );
    }

    /**
     * Items per gang (voorgerecht, hoofdgerecht, dessert) en dan in de ingestelde volgorde.
     *
     * @return array<int, array{id: int, product_id: ?int, name: string, description: string, price: float, course: string, position: int}>
     */
    public function items(int $userId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT id, product_id, name, description, price, course, position FROM menu_items
             WHERE user_id = ? ORDER BY ' . self::COURSE_ORDER_SQL . ', position ASC, id ASC',
            [$userId]
        );

        return array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'product_id' => $r['product_id'] !== null ? (int) $r['product_id'] : null,
            'name' => (string) $r['name'],
            'description' => (string) $r['description'],
            'price' => round((float) $r['price'], 2),
            'course' => (string) $r['course'],
            'position' => (int) $r['position'],
        ], $rows);
    }

    /**
     * Actieve producten van de handelaar die nog niet op de kaart staan.
     *
     * @return array<int, array{id: int, name: string, category: string, price: float}>
     */
    public function availableProducts(int $userId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT id, name, category, price FROM products
             WHERE user_id = ? AND is_active = 1
               AND id NOT IN (SELECT product_id FROM menu_items WHERE user_id = ? AND product_id IS NOT NULL)
             ORDER BY category ASC, name ASC',
            [$userId, $userId]
        );

        return array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'name' => (string) $r['name'],
            'category' => (string) $r['category'],
            'price' => round((float) $r['price'], 2),
        ], $rows);
    }

    public function countActiveProducts(int $userId): int
    {
        $row = $this->db->fetchOne('SELECT COUNT(*) AS cnt FROM products WHERE user_id = ? AND is_active = 1', [$userId]);

        return (int) ($row['cnt'] ?? 0);
    }

    /**
     * @return 'ok'|'duplicate'|'not_found'
     */
    public function addFromProduct(int $userId, int $productId): string
    {
        $product = $this->db->fetchOne(
            'SELECT id, name, category, price FROM products WHERE id = ? AND user_id = ? AND is_active = 1',
            [$productId, $userId]
        );
        if ($product === null) {
            return 'not_found';
        }
        $exists = $this->db->fetchOne(
            'SELECT id FROM menu_items WHERE user_id = ? AND product_id = ?',
            [$userId, $productId]
        );
        if ($exists !== null) {
            return 'duplicate';
        }

        $this->insert($userId, $productId, (string) $product['name'], '', (float) $product['price'], self::courseForCategory((string) $product['category']));

        return 'ok';
    }

    /**
     * Alle actieve producten die nog niet op de kaart staan overnemen.
     *
     * @return int aantal toegevoegde items
     */
    public function takeOverAll(int $userId): int
    {
        $added = 0;
        foreach ($this->availableProducts($userId) as $product) {
            $this->insert($userId, $product['id'], $product['name'], '', $product['price'], self::courseForCategory($product['category']));
            $added++;
        }

        return $added;
    }

    /**
     * @param array{name: string, description: string, price: float, course: string} $data
     */
    public function addCustom(int $userId, array $data): int
    {
        return $this->insert(
            $userId,
            null,
            $this->clean((string) $data['name'], 160),
            $this->clean((string) $data['description'], 300),
            (float) $data['price'],
            $this->course((string) $data['course'])
        );
    }

    /**
     * @param array{name: string, description: string, price: float, course: string} $data
     */
    public function updateItem(int $id, int $userId, array $data): bool
    {
        $count = $this->db->execute(
            'UPDATE menu_items SET name = ?, description = ?, price = ?, course = ? WHERE id = ? AND user_id = ?',
            [
                $this->clean((string) $data['name'], 160),
                $this->clean((string) $data['description'], 300),
                round((float) $data['price'], 2),
                $this->course((string) $data['course']),
                $id,
                $userId,
            ]
        );

        return $count > 0;
    }

    public function deleteItem(int $id, int $userId): bool
    {
        return $this->db->execute('DELETE FROM menu_items WHERE id = ? AND user_id = ?', [$id, $userId]) > 0;
    }

    /**
     * Verplaatst een item één plaats omhoog of omlaag binnen zijn gang en nummert daarna alles opnieuw.
     *
     * @param 'up'|'down' $direction
     * @return 'moved'|'edge'|'not_found'
     */
    public function move(int $id, int $userId, string $direction): string
    {
        $rows = $this->db->fetchAll(
            'SELECT id, course FROM menu_items WHERE user_id = ? ORDER BY ' . self::COURSE_ORDER_SQL . ', position ASC, id ASC',
            [$userId]
        );
        $ids = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $index = array_search($id, $ids, true);
        if ($index === false) {
            return 'not_found';
        }

        $neighbour = $direction === 'up' ? $index - 1 : $index + 1;
        if (!isset($rows[$neighbour]) || $rows[$neighbour]['course'] !== $rows[$index]['course']) {
            return 'edge';
        }

        [$ids[$index], $ids[$neighbour]] = [$ids[$neighbour], $ids[$index]];
        $this->db->beginTransaction();
        try {
            foreach ($ids as $i => $itemId) {
                $this->db->execute('UPDATE menu_items SET position = ? WHERE id = ? AND user_id = ?', [$i + 1, $itemId, $userId]);
            }
            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return 'moved';
    }

    private function insert(int $userId, ?int $productId, string $name, string $description, float $price, string $course): int
    {
        $row = $this->db->fetchOne('SELECT COALESCE(MAX(position), 0) AS top FROM menu_items WHERE user_id = ?', [$userId]);
        $this->db->execute(
            'INSERT INTO menu_items (user_id, product_id, name, description, price, position, course, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$userId, $productId, $name, $description, round($price, 2), (int) ($row['top'] ?? 0) + 1, $course, date('Y-m-d H:i:s')]
        );

        return $this->db->lastInsertId();
    }

    private function clean(string $value, int $max): string
    {
        return mb_substr(trim($value), 0, $max);
    }

    private function course(string $course): string
    {
        return in_array($course, self::COURSES, true) ? $course : 'main';
    }
}
