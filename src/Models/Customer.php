<?php

declare(strict_types=1);

namespace App\Models;

/**
 * Customer (klant) of a merchant. Orders keep their own name/phone/email snapshot.
 */
final class Customer
{
    public function __construct(
        public int $id,
        public int $userId,
        public string $name,
        public string $phone,
        public string $email,
        public string $address,
        public string $notes,
        public bool $isDemo,
        public string $createdAt,
        public string $updatedAt
    ) {
    }

    /**
     * @param array<string, mixed> $row
     */
    public static function fromArray(array $row): self
    {
        return new self(
            (int) $row['id'],
            (int) $row['user_id'],
            (string) $row['name'],
            (string) ($row['phone'] ?? ''),
            (string) ($row['email'] ?? ''),
            (string) ($row['address'] ?? ''),
            (string) ($row['notes'] ?? ''),
            (bool) ($row['is_demo'] ?? false),
            (string) $row['created_at'],
            (string) $row['updated_at']
        );
    }
}
