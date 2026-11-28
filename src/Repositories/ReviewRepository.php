<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use Throwable;

/**
 * Tenant-scoped klantbeoordelingen met sterren. Verwijderen is "zacht" (deleted_at).
 */
final class ReviewRepository
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * @param array<string, mixed> $input reviewer_name, title, rating, comment
     * @return array{ok: bool, error: string, data: array{reviewer_name: string, title: string, rating: int, comment: string}}
     *         error is een vertaalsleutel (reviews.err_*) of ''
     */
    public static function validate(array $input): array
    {
        $name = trim((string) ($input['reviewer_name'] ?? ''));
        $title = trim((string) ($input['title'] ?? ''));
        $comment = trim((string) ($input['comment'] ?? ''));
        $rating = filter_var($input['rating'] ?? null, FILTER_VALIDATE_INT);

        $data = [
            'reviewer_name' => $name,
            'title' => $title,
            'rating' => is_int($rating) ? $rating : 0,
            'comment' => $comment,
        ];

        $nameLen = mb_strlen($name);
        $commentLen = mb_strlen($comment);
        $error = match (true) {
            $nameLen < 1 || $nameLen > 120 => 'reviews.err_name',
            mb_strlen($title) > 160 => 'reviews.err_title',
            !is_int($rating) || $rating < 1 || $rating > 5 => 'reviews.err_rating',
            $commentLen < 1 || $commentLen > 1500 => 'reviews.err_comment',
            default => '',
        };

        return ['ok' => $error === '', 'error' => $error, 'data' => $data];
    }

    /**
     * @param array{rating: ?int, sort: string, q: string} $filters
     * @return array<int, array{id: int, reviewer_name: string, title: string, rating: int, comment: string, is_demo: int, created_at: string, updated_at: string}>
     */
    public function list(int $userId, array $filters): array
    {
        $where = ['user_id = ?', 'deleted_at IS NULL'];
        $params = [$userId];

        if ($filters['rating'] !== null) {
            $where[] = 'rating = ?';
            $params[] = $filters['rating'];
        }

        $q = mb_substr(trim($filters['q']), 0, 120);
        if ($q !== '') {
            $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
            $where[] = "(reviewer_name LIKE ? ESCAPE '!' OR title LIKE ? ESCAPE '!' OR comment LIKE ? ESCAPE '!')";
            array_push($params, $like, $like, $like);
        }

        $orderBy = match ($filters['sort']) {
            'oldest' => 'created_at ASC, id ASC',
            'highest' => 'rating DESC, created_at DESC, id DESC',
            'lowest' => 'rating ASC, created_at DESC, id DESC',
            default => 'created_at DESC, id DESC',
        };

        $rows = $this->db->fetchAll(
            'SELECT id, reviewer_name, title, rating, comment, is_demo, created_at, updated_at
             FROM reviews WHERE ' . implode(' AND ', $where) . ' ORDER BY ' . $orderBy,
            $params
        );

        return array_map(fn (array $r): array => $this->normalize($r), $rows);
    }

    /**
     * @return array{count: int, average: float, distribution: array<int, int>}
     */
    public function stats(int $userId): array
    {
        $rows = $this->db->fetchAll(
            'SELECT rating, COUNT(*) AS cnt FROM reviews WHERE user_id = ? AND deleted_at IS NULL GROUP BY rating',
            [$userId]
        );

        $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $count = 0;
        $sum = 0;
        foreach ($rows as $row) {
            $rating = (int) $row['rating'];
            $cnt = (int) $row['cnt'];
            if ($rating >= 1 && $rating <= 5 && $cnt > 0) {
                $distribution[$rating] = $cnt;
                $count += $cnt;
                $sum += $rating * $cnt;
            }
        }

        return ['count' => $count, 'average' => $count > 0 ? round($sum / $count, 1) : 0.0, 'distribution' => $distribution];
    }

    /**
     * @return array{id: int, reviewer_name: string, title: string, rating: int, comment: string, is_demo: int, created_at: string, updated_at: string}|null
     */
    public function find(int $id, int $userId): ?array
    {
        $row = $this->db->fetchOne(
            'SELECT id, reviewer_name, title, rating, comment, is_demo, created_at, updated_at
             FROM reviews WHERE id = ? AND user_id = ? AND deleted_at IS NULL LIMIT 1',
            [$id, $userId]
        );

        return $row === null ? null : $this->normalize($row);
    }

    /**
     * @param array{reviewer_name: string, title: string, rating: int, comment: string} $data reeds gevalideerd
     */
    public function create(int $userId, array $data, bool $isDemo = false, ?string $createdAt = null): int
    {
        $now = $createdAt ?? date('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO reviews (user_id, reviewer_name, title, rating, comment, is_demo, created_at, updated_at, deleted_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULL)',
            [$userId, $data['reviewer_name'], $data['title'], $data['rating'], $data['comment'], $isDemo ? 1 : 0, $now, $now]
        );

        return $this->db->lastInsertId();
    }

    /**
     * @param array{reviewer_name: string, title: string, rating: int, comment: string} $data reeds gevalideerd
     */
    public function update(int $id, int $userId, array $data): bool
    {
        return $this->db->execute(
            'UPDATE reviews SET reviewer_name = ?, title = ?, rating = ?, comment = ?, updated_at = ?
             WHERE id = ? AND user_id = ? AND deleted_at IS NULL',
            [$data['reviewer_name'], $data['title'], $data['rating'], $data['comment'], date('Y-m-d H:i:s'), $id, $userId]
        ) > 0;
    }

    public function softDelete(int $id, int $userId): bool
    {
        $now = date('Y-m-d H:i:s');

        return $this->db->execute(
            'UPDATE reviews SET deleted_at = ?, updated_at = ? WHERE id = ? AND user_id = ? AND deleted_at IS NULL',
            [$now, $now, $id, $userId]
        ) > 0;
    }

    /** Verwijdert de voorbeeldreviews van een handelaar definitief (ook de zacht verwijderde). */
    public function deleteDemoForUser(int $userId): void
    {
        $this->db->execute('DELETE FROM reviews WHERE user_id = ? AND is_demo = 1', [$userId]);
    }

    /**
     * Zet 6 voorbeeldreviews klaar (NL of FR).
     *
     * @param bool $onlyIfNeverSeeded true: enkel als de handelaar nog helemaal geen reviews had (ook geen verwijderde).
     *                                false: eerst verwijderde voorbeeldreviews herstellen, anders nieuwe toevoegen
     *                                (niets doen als er al actieve voorbeeldreviews zijn).
     * @return int aantal toegevoegde of herstelde reviews
     */
    public function seedDemo(int $userId, string $locale, bool $onlyIfNeverSeeded): int
    {
        if ($onlyIfNeverSeeded) {
            $existing = $this->db->fetchOne('SELECT COUNT(*) AS cnt FROM reviews WHERE user_id = ?', [$userId]);
            if ((int) ($existing['cnt'] ?? 0) > 0) {
                return 0;
            }
        } else {
            $active = $this->db->fetchOne(
                'SELECT COUNT(*) AS cnt FROM reviews WHERE user_id = ? AND is_demo = 1 AND deleted_at IS NULL',
                [$userId]
            );
            if ((int) ($active['cnt'] ?? 0) > 0) {
                return 0;
            }

            $restored = $this->db->execute(
                'UPDATE reviews SET deleted_at = NULL, updated_at = ? WHERE user_id = ? AND is_demo = 1 AND deleted_at IS NOT NULL',
                [date('Y-m-d H:i:s'), $userId]
            );
            if ($restored > 0) {
                return $restored;
            }
        }

        $nowTs = time();
        $inserted = 0;
        $this->db->beginTransaction();
        try {
            foreach (self::demoSamples($locale) as $i => $sample) {
                $ts = date('Y-m-d H:i:s', $nowTs - ($sample['days_ago'] * 86400) - ($i * 1800));
                $this->create($userId, [
                    'reviewer_name' => $sample['name'],
                    'title' => $sample['title'],
                    'rating' => $sample['rating'],
                    'comment' => $sample['comment'],
                ], true, $ts);
                $inserted++;
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return $inserted;
    }

    /**
     * @param array<string, mixed> $row
     * @return array{id: int, reviewer_name: string, title: string, rating: int, comment: string, is_demo: int, created_at: string, updated_at: string}
     */
    private function normalize(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'reviewer_name' => (string) $row['reviewer_name'],
            'title' => (string) $row['title'],
            'rating' => (int) $row['rating'],
            'comment' => (string) $row['comment'],
            'is_demo' => (int) $row['is_demo'],
            'created_at' => (string) $row['created_at'],
            'updated_at' => (string) $row['updated_at'],
        ];
    }

    /**
     * @return array<int, array{name: string, title: string, rating: int, comment: string, days_ago: int}>
     */
    private static function demoSamples(string $locale): array
    {
        if ($locale === 'fr') {
            return [
                ['name' => 'Sofie Peeters', 'title' => 'Menu de fête impeccable', 'rating' => 5, 'comment' => 'Commande prête à l\'heure convenue et emballage très soigné. Nos invités ont adoré la bisque de homard et le filet de biche.', 'days_ago' => 1],
                ['name' => 'Marc De Smet', 'title' => 'Organisation parfaite pour le réveillon', 'rating' => 5, 'comment' => 'Retrait fluide sans file d\'attente malgré l\'affluence. Les fiches de réchauffage étaient claires et précises.', 'days_ago' => 3],
                ['name' => 'Annelies Claes', 'title' => 'Très bons plateaux fromage et charcuterie', 'rating' => 4, 'comment' => 'Produits bien frais et belle présentation sur plateau. Une petite étiquette avec le nom de chaque fromage serait un plus.', 'days_ago' => 5],
                ['name' => 'Bram Vermeulen', 'title' => 'Bûche pralinée très appréciée', 'rating' => 4, 'comment' => 'Saveurs équilibrées et pas trop sucrées. Le créneau horaire choisi le matin a été respecté à la minute.', 'days_ago' => 8],
                ['name' => 'Katrien Janssens', 'title' => 'Bonne qualité, un peu d\'attente', 'rating' => 3, 'comment' => 'Plats savoureux, surtout la sauce aux champignons. Il a fallu patienter dix minutes au comptoir vers midi.', 'days_ago' => 11],
                ['name' => 'Pieter Maes', 'title' => 'Portion d\'accompagnement un peu juste', 'rating' => 2, 'comment' => 'La viande était tendre mais il manquait quelques croquettes par rapport au nombre de personnes annoncé.', 'days_ago' => 13],
            ];
        }

        return [
            ['name' => 'Sofie Peeters', 'title' => 'Feestmenu tot in de puntjes verzorgd', 'rating' => 5, 'comment' => 'Alles stond op het afgesproken uur klaar en heel netjes verpakt. Onze gasten waren vol lof over de kreeftensoep en het hertenfilet.', 'days_ago' => 1],
            ['name' => 'Marc De Smet', 'title' => 'Vlotte afhaling op kerstavond', 'rating' => 5, 'comment' => 'Geen wachttijd aan de toog ondanks de drukte. De opwarminstructies op het kaartje waren duidelijk en handig.', 'days_ago' => 3],
            ['name' => 'Annelies Claes', 'title' => 'Lekkere kaas- en charcuterieschotel', 'rating' => 4, 'comment' => 'Mooie variatie en alles kraakvers. Een klein kaartje met de namen van de kazen erbij zou het helemaal af maken.', 'days_ago' => 5],
            ['name' => 'Bram Vermeulen', 'title' => 'Kerststronk viel enorm in de smaak', 'rating' => 4, 'comment' => 'Luchtige praline en zeker niet te zoet. Het gekozen tijdslot in de voormiddag werd mooi gerespecteerd.', 'days_ago' => 8],
            ['name' => 'Katrien Janssens', 'title' => 'Lekker gegeten, even moeten wachten', 'rating' => 3, 'comment' => 'De gerechten waren heerlijk, vooral de wildsaus. Rond de middag was er wel een tiental minuten vertraging bij afhaling.', 'days_ago' => 11],
            ['name' => 'Pieter Maes', 'title' => 'Bijgerechten mochten royaler', 'rating' => 2, 'comment' => 'Het vlees was heel mals, maar de portie kroketten en groenten was aan de krappe kant voor zes personen.', 'days_ago' => 13],
        ];
    }
}
