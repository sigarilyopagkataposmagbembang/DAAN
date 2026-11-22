<?php

declare(strict_types=1);

namespace Daan\Repositories;

use PDO;

final class LearningMaterialRepository
{
    public function __construct(private readonly PDO $database)
    {
    }

    public function findCategories(): array
    {
        $statement = $this->database->query(
            'SELECT lc.id, lc.name, lc.slug, lc.description, lc.icon,
                    COUNT(lm.id)::int AS material_count
             FROM learning_categories lc
             LEFT JOIN learning_materials lm
                 ON lm.category_id = lc.id AND lm.is_published = true
             GROUP BY lc.id, lc.name, lc.slug, lc.description, lc.icon
             ORDER BY lc.name'
        );
        return $statement->fetchAll();
    }

    public function findDashboardData(string $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT
                (SELECT COUNT(*)::int FROM learning_materials WHERE is_published = true) AS total_materials,
                (SELECT COUNT(*)::int FROM learning_categories lc
                 WHERE EXISTS (SELECT 1 FROM learning_materials lm
                               WHERE lm.category_id = lc.id AND lm.is_published = true)) AS available_categories,
                (SELECT COUNT(*)::int FROM user_learning_progress
                 WHERE user_id = :completed_user AND completed_at IS NOT NULL) AS completed_materials,
                (SELECT COUNT(*)::int FROM user_bookmarks WHERE user_id = :bookmark_user) AS bookmarked_materials,
                (SELECT COUNT(*)::int FROM learning_materials WHERE is_published = true) AS published_materials'
        );
        $statement->execute([
            'completed_user' => $userId,
            'bookmark_user' => $userId,
        ]);
        $stats = $statement->fetch();

        $recent = $this->database->query(
            'SELECT lm.id, lm.title, lm.slug, lm.updated_at, lm.published_at,
                    lc.name AS category_name, lc.slug AS category_slug
             FROM learning_materials lm
             INNER JOIN learning_categories lc ON lc.id = lm.category_id
             WHERE lm.is_published = true
             ORDER BY COALESCE(lm.published_at, lm.updated_at) DESC, lm.title ASC
             LIMIT 5'
        )->fetchAll();

        return [
            'stats' => is_array($stats) ? $stats : [],
            'recent' => $recent,
        ];
    }

    public function findMaterials(array $filters, string $userId, int $page, int $perPage): array
    {
        $where = ['lm.is_published = true'];
        $params = ['user_id' => $userId];

        $search = trim((string) $filters['q']);
        if ($search !== '') {
            $where[] = '(lm.title ILIKE :search OR lm.description ILIKE :search OR lm.content ILIKE :search
                         OR lc.name ILIKE :search)';
            $params['search'] = '%' . $search . '%';
        }
        if ($filters['category'] !== '') {
            $where[] = 'lc.slug = :category';
            $params['category'] = $filters['category'];
        }
        if ($filters['type'] !== '') {
            $where[] = 'lm.material_type = :material_type';
            $params['material_type'] = $filters['type'];
        }
        if ($filters['status'] === 'completed') {
            $where[] = 'progress.completed_at IS NOT NULL';
        } elseif ($filters['status'] === 'bookmarked') {
            $where[] = 'bookmark.id IS NOT NULL';
        }

        $order = $filters['sort'] === 'title'
            ? 'lm.title ASC'
            : 'COALESCE(lm.published_at, lm.updated_at) DESC, lm.title ASC';

        $base = 'FROM learning_materials lm
                 INNER JOIN learning_categories lc ON lc.id = lm.category_id
                 LEFT JOIN user_learning_progress progress
                     ON progress.material_id = lm.id AND progress.user_id = :user_id
                 LEFT JOIN user_bookmarks bookmark
                     ON bookmark.material_id = lm.id AND bookmark.user_id = :user_id
                 WHERE ' . implode(' AND ', $where);

        $count = $this->database->prepare('SELECT COUNT(*)::int ' . $base);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $offset = ($page - 1) * $perPage;
        $statement = $this->database->prepare(
            'SELECT lm.id, lm.title, lm.slug, lm.description, lm.material_type,
                    lm.resource_url, lm.thumbnail_url, lm.estimated_reading_time,
                    lm.published_at, lm.updated_at,
                    lc.name AS category_name, lc.slug AS category_slug, lc.icon AS category_icon,
                    (progress.completed_at IS NOT NULL) AS is_completed,
                    (bookmark.id IS NOT NULL) AS is_bookmarked ' . $base . ' ORDER BY ' . $order . ' LIMIT :limit OFFSET :offset'
        );
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value);
        }
        $statement->bindValue('limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue('offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return ['items' => $statement->fetchAll(), 'total' => $total];
    }

    public function findMaterialBySlug(string $userId, string $slug): ?array
    {
        $statement = $this->database->prepare(
            'SELECT lm.*, lc.name AS category_name, lc.slug AS category_slug, lc.icon AS category_icon,
                    (progress.completed_at IS NOT NULL) AS is_completed,
                    (bookmark.id IS NOT NULL) AS is_bookmarked
             FROM learning_materials lm
             INNER JOIN learning_categories lc ON lc.id = lm.category_id
             LEFT JOIN user_learning_progress progress
                 ON progress.material_id = lm.id AND progress.user_id = :progress_user
             LEFT JOIN user_bookmarks bookmark
                 ON bookmark.material_id = lm.id AND bookmark.user_id = :bookmark_user
             WHERE lm.is_published = true AND lm.slug = :slug
             LIMIT 1'
        );
        $statement->execute([
            'progress_user' => $userId,
            'bookmark_user' => $userId,
            'slug' => $slug,
        ]);
        $material = $statement->fetch();
        return is_array($material) ? $material : null;
    }

    public function findAdjacentMaterials(string $materialId): array
    {
        $statement = $this->database->prepare(
            'WITH published AS (
                SELECT id, slug, title, published_at, updated_at
                FROM learning_materials
                WHERE is_published = true
            ),
            ordered AS (
                SELECT *, row_number() OVER (
                    ORDER BY COALESCE(published_at, updated_at) DESC, title ASC
                ) - 1 AS position
                FROM published
            )
            SELECT
                (SELECT slug FROM ordered o2 WHERE o2.position = o.position - 1) AS previous_slug,
                (SELECT title FROM ordered o2 WHERE o2.position = o.position - 1) AS previous_title,
                (SELECT slug FROM ordered o2 WHERE o2.position = o.position + 1) AS next_slug,
                (SELECT title FROM ordered o2 WHERE o2.position = o.position + 1) AS next_title
            FROM ordered o
            WHERE o.id = :material_id
            LIMIT 1'
        );
        $statement->execute(['material_id' => $materialId]);
        $adjacent = $statement->fetch();
        return is_array($adjacent) ? $adjacent : [];
    }

    public function setBookmark(string $userId, string $materialId, bool $bookmarked): bool
    {
        if ($bookmarked) {
            $statement = $this->database->prepare(
                'INSERT INTO user_bookmarks (user_id, material_id)
                 SELECT :user_id, lm.id FROM learning_materials lm
                 WHERE lm.id = :material_id AND lm.is_published = true
                   AND EXISTS (SELECT 1 FROM users WHERE id = :active_user AND role = \'registered_user\' AND is_active = true)
                 ON CONFLICT (user_id, material_id) DO NOTHING
                 RETURNING id'
            );
            $statement->execute([
                'user_id' => $userId,
                'material_id' => $materialId,
                'active_user' => $userId,
            ]);
            return is_string($statement->fetchColumn());
        }

        $statement = $this->database->prepare(
            'DELETE FROM user_bookmarks WHERE user_id = :user_id AND material_id = :material_id'
        );
        $statement->execute(['user_id' => $userId, 'material_id' => $materialId]);
        return true;
    }

    public function markCompleted(string $userId, string $materialId): bool
    {
        $statement = $this->database->prepare(
            'INSERT INTO user_learning_progress (user_id, material_id, status, completed_at)
             SELECT :insert_user, lm.id, \'completed\', now()
             FROM learning_materials lm
             WHERE lm.id = :material_id AND lm.is_published = true
               AND EXISTS (SELECT 1 FROM users WHERE id = :active_user AND role = \'registered_user\' AND is_active = true)
             ON CONFLICT (user_id, material_id) DO UPDATE
             SET status = \'completed\',
                 completed_at = COALESCE(user_learning_progress.completed_at, now()),
                 updated_at = now()
             RETURNING id'
        );
        $statement->execute([
            'insert_user' => $userId,
            'material_id' => $materialId,
            'active_user' => $userId,
        ]);
        return is_string($statement->fetchColumn());
    }
}
