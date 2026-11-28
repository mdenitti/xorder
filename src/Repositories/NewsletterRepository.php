<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/**
 * Tenant-scoped nieuwsbriefconcepten en mailinglijst. Er wordt niets verzonden.
 */
final class NewsletterRepository
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * @param array<string, mixed> $input subject, preheader, headline, body, cta_label, cta_url
     * @return array{ok: bool, error: string, data: array{subject: string, preheader: string, headline: string, body: string, cta_label: string, cta_url: string}}
     */
    public static function validateDraft(array $input): array
    {
        $data = [];
        foreach (['subject', 'preheader', 'headline', 'body', 'cta_label', 'cta_url'] as $field) {
            $value = $input[$field] ?? '';
            $data[$field] = is_string($value) ? trim($value) : '';
        }

        $error = '';
        if ($data['subject'] === '' || $data['headline'] === '' || $data['body'] === '') {
            $error = 'newsletter.error_required';
        } elseif (
            mb_strlen($data['subject']) > 150 || mb_strlen($data['preheader']) > 200 || mb_strlen($data['headline']) > 120
            || mb_strlen($data['body']) > 10000 || mb_strlen($data['cta_label']) > 60 || mb_strlen($data['cta_url']) > 2048
        ) {
            $error = 'newsletter.error_too_long';
        } elseif (($data['cta_label'] === '') !== ($data['cta_url'] === '')) {
            $error = 'newsletter.error_cta_pair';
        } elseif ($data['cta_url'] !== '') {
            $parts = filter_var($data['cta_url'], FILTER_VALIDATE_URL) !== false ? parse_url($data['cta_url']) : false;
            $scheme = is_array($parts) ? strtolower((string) ($parts['scheme'] ?? '')) : '';
            if (!in_array($scheme, ['http', 'https'], true) || (string) ($parts['host'] ?? '') === '') {
                $error = 'newsletter.error_cta_url';
            }
        }

        /** @var array{subject: string, preheader: string, headline: string, body: string, cta_label: string, cta_url: string} $data */
        return ['ok' => $error === '', 'error' => $error, 'data' => $data];
    }

    /**
     * @return array{ok: bool, error: string, data: array{name: string, email: string}}
     */
    public static function validateRecipient(string $name, string $email): array
    {
        $data = ['name' => trim($name), 'email' => mb_strtolower(trim($email))];

        $error = '';
        if ($data['name'] === '' || $data['email'] === '') {
            $error = 'newsletter.error_recipient_required';
        } elseif (mb_strlen($data['name']) > 100) {
            $error = 'newsletter.error_recipient_name_length';
        } elseif (mb_strlen($data['email']) > 254 || filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false) {
            $error = 'newsletter.error_recipient_email';
        }

        return ['ok' => $error === '', 'error' => $error, 'data' => $data];
    }

    /**
     * @return array<int, array{id: int, subject: string, headline: string, updated_at: string}>
     */
    public function drafts(int $userId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT id, subject, headline, updated_at FROM newsletters WHERE user_id = ? ORDER BY updated_at DESC, id DESC',
            [$userId]
        );

        return array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'subject' => (string) $r['subject'],
            'headline' => (string) $r['headline'],
            'updated_at' => (string) $r['updated_at'],
        ], $rows);
    }

    /**
     * @return array{id: int, subject: string, preheader: string, headline: string, body: string, cta_label: string, cta_url: string}|null
     */
    public function findDraft(int $id, int $userId): ?array
    {
        $row = $this->db->fetchOne(
            'SELECT id, subject, preheader, headline, body, cta_label, cta_url FROM newsletters WHERE id = ? AND user_id = ?',
            [$id, $userId]
        );
        if ($row === null) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'subject' => (string) $row['subject'],
            'preheader' => (string) $row['preheader'],
            'headline' => (string) $row['headline'],
            'body' => (string) $row['body'],
            'cta_label' => (string) $row['cta_label'],
            'cta_url' => (string) $row['cta_url'],
        ];
    }

    /**
     * Nieuw concept (id null) of bestaand concept bijwerken. Data is reeds gevalideerd.
     *
     * @param array{subject: string, preheader: string, headline: string, body: string, cta_label: string, cta_url: string} $data
     * @return int id van het concept, of 0 als het te bewerken concept niet bij deze handelaar hoort
     */
    public function saveDraft(int $userId, ?int $id, array $data): int
    {
        $now = date('Y-m-d H:i:s');
        if ($id === null) {
            $this->db->execute(
                'INSERT INTO newsletters (user_id, subject, preheader, headline, body, cta_label, cta_url, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$userId, $data['subject'], $data['preheader'], $data['headline'], $data['body'], $data['cta_label'], $data['cta_url'], $now, $now]
            );

            return $this->db->lastInsertId();
        }

        if ($this->findDraft($id, $userId) === null) {
            return 0;
        }
        $this->db->execute(
            'UPDATE newsletters SET subject = ?, preheader = ?, headline = ?, body = ?, cta_label = ?, cta_url = ?, updated_at = ?
             WHERE id = ? AND user_id = ?',
            [$data['subject'], $data['preheader'], $data['headline'], $data['body'], $data['cta_label'], $data['cta_url'], $now, $id, $userId]
        );

        return $id;
    }

    public function deleteDraft(int $id, int $userId): bool
    {
        return $this->db->execute('DELETE FROM newsletters WHERE id = ? AND user_id = ?', [$id, $userId]) > 0;
    }

    /**
     * @return array<int, array{id: int, name: string, email: string, status: string, created_at: string}>
     */
    public function recipients(int $userId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT id, name, email, status, created_at FROM mailing_recipients WHERE user_id = ? ORDER BY LOWER(name) ASC, id ASC',
            [$userId]
        );

        return array_map(static fn (array $r): array => [
            'id' => (int) $r['id'],
            'name' => (string) $r['name'],
            'email' => (string) $r['email'],
            'status' => (string) $r['status'],
            'created_at' => (string) $r['created_at'],
        ], $rows);
    }

    /**
     * @return array{id: int, name: string, email: string}|null
     */
    public function findRecipient(int $id, int $userId): ?array
    {
        $row = $this->db->fetchOne('SELECT id, name, email FROM mailing_recipients WHERE id = ? AND user_id = ?', [$id, $userId]);

        return $row === null ? null : ['id' => (int) $row['id'], 'name' => (string) $row['name'], 'email' => (string) $row['email']];
    }

    /**
     * @return array{total: int, subscribed: int}
     */
    public function recipientStats(int $userId): array
    {
        $row = $this->db->fetchOne(
            "SELECT COUNT(*) AS total, SUM(CASE WHEN status = 'subscribed' THEN 1 ELSE 0 END) AS subscribed
             FROM mailing_recipients WHERE user_id = ?",
            [$userId]
        ) ?? [];

        return ['total' => (int) ($row['total'] ?? 0), 'subscribed' => (int) ($row['subscribed'] ?? 0)];
    }

    /**
     * Voegt een ingeschreven contact toe. Naam en e-mail moeten gevalideerd zijn (e-mail kleine letters).
     *
     * @return 'ok'|'duplicate'
     */
    public function addRecipient(int $userId, string $name, string $email): string
    {
        $email = mb_strtolower(trim($email));
        if ($this->emailTaken($userId, $email, null)) {
            return 'duplicate';
        }
        $this->db->execute(
            "INSERT INTO mailing_recipients (user_id, name, email, status, created_at) VALUES (?, ?, ?, 'subscribed', ?)",
            [$userId, trim($name), $email, date('Y-m-d H:i:s')]
        );

        return 'ok';
    }

    /**
     * @return 'ok'|'duplicate'|'not_found'
     */
    public function updateRecipient(int $id, int $userId, string $name, string $email): string
    {
        if ($this->findRecipient($id, $userId) === null) {
            return 'not_found';
        }
        $email = mb_strtolower(trim($email));
        if ($this->emailTaken($userId, $email, $id)) {
            return 'duplicate';
        }
        $this->db->execute(
            'UPDATE mailing_recipients SET name = ?, email = ? WHERE id = ? AND user_id = ?',
            [trim($name), $email, $id, $userId]
        );

        return 'ok';
    }

    public function setRecipientStatus(int $id, int $userId, string $status): bool
    {
        if (!in_array($status, ['subscribed', 'unsubscribed'], true)) {
            return false;
        }

        return $this->db->execute(
            'UPDATE mailing_recipients SET status = ? WHERE id = ? AND user_id = ?',
            [$status, $id, $userId]
        ) > 0;
    }

    public function deleteRecipient(int $id, int $userId): bool
    {
        return $this->db->execute('DELETE FROM mailing_recipients WHERE id = ? AND user_id = ?', [$id, $userId]) > 0;
    }

    /**
     * Klanten met een geldig e-mailadres als ingeschreven contact toevoegen; bestaande contacten blijven onaangeroerd.
     *
     * @return int aantal toegevoegde contacten
     */
    public function importCustomers(int $userId): int
    {
        $added = 0;
        $rows = $this->db->fetchAll(
            "SELECT name, email FROM customers WHERE user_id = ? AND email != '' ORDER BY id ASC",
            [$userId]
        );
        foreach ($rows as $row) {
            $check = self::validateRecipient((string) $row['name'], (string) $row['email']);
            if (!$check['ok']) {
                continue;
            }
            if ($this->addRecipient($userId, $check['data']['name'], $check['data']['email']) === 'ok') {
                $added++;
            }
        }

        return $added;
    }

    private function emailTaken(int $userId, string $email, ?int $exceptId): bool
    {
        $row = $exceptId === null
            ? $this->db->fetchOne('SELECT id FROM mailing_recipients WHERE user_id = ? AND email = ?', [$userId, $email])
            : $this->db->fetchOne('SELECT id FROM mailing_recipients WHERE user_id = ? AND email = ? AND id != ?', [$userId, $email, $exceptId]);

        return $row !== null;
    }
}
