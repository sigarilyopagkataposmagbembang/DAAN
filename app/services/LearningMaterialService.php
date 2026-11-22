<?php

declare(strict_types=1);

namespace Daan\Services;

use Daan\Repositories\LearningMaterialRepository;
use InvalidArgumentException;

final class LearningMaterialService
{
    private const PER_PAGE = 12;

    public function __construct(private readonly LearningMaterialRepository $materials)
    {
    }

    public function dashboard(string $userId, array $query): array
    {
        $categories = $this->materials->findCategories();
        $categorySlugs = array_column($categories, 'slug');
        $filters = [
            'q' => $this->normalizeTextQuery($query['q'] ?? null),
            'category' => $this->normalizeEnum($query['category'] ?? null, $categorySlugs),
            'type' => $this->normalizeEnum(
                $query['type'] ?? null,
                ['article', 'pdf', 'image', 'external', 'video']
            ),
            'status' => $this->normalizeEnum($query['status'] ?? null, ['all', 'completed', 'bookmarked'], 'all'),
            'sort' => $this->normalizeEnum($query['sort'] ?? null, ['recent', 'title'], 'recent'),
        ];
        $page = filter_var($query['page'] ?? 1, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1, 'default' => 1],
        ]);
        $page = is_int($page) ? $page : 1;

        $result = $this->materials->findMaterials($filters, $userId, $page, self::PER_PAGE);
        $totalPages = max(1, (int) ceil($result['total'] / self::PER_PAGE));
        $page = min($page, $totalPages);
        if ($page !== (int) ($query['page'] ?? 1) && $result['items'] !== []) {
            $result = $this->materials->findMaterials($filters, $userId, $page, self::PER_PAGE);
        }

        $dashboard = $this->materials->findDashboardData($userId);
        foreach ($result['items'] as &$item) {
            $item = $this->normalizeRow($item);
        }
        unset($item);

        $stats = $dashboard['stats'];
        $total = (int) ($stats['total_materials'] ?? 0);
        $completed = (int) ($stats['completed_materials'] ?? 0);

        return [
            'categories' => $categories,
            'materials' => $result['items'],
            'filters' => $filters,
            'pagination' => [
                'page' => $page,
                'per_page' => self::PER_PAGE,
                'total' => $result['total'],
                'total_pages' => $totalPages,
            ],
            'stats' => $stats,
            'recent' => $dashboard['recent'],
            'progress_percent' => $total > 0 ? min(100, round(($completed / $total) * 100, 1)) : 0,
        ];
    }

    public function material(string $userId, mixed $slug): ?array
    {
        if (!is_string($slug)) {
            return null;
        }
        $slug = trim($slug);
        if ($slug === '' || mb_strlen($slug) > 220 || preg_match('/[\x00-\x1F\x7F]/', $slug) === 1) {
            return null;
        }
        $material = $this->materials->findMaterialBySlug($userId, $slug);
        if ($material === null) {
            return null;
        }
        $material = $this->normalizeRow($material);
        $adjacent = $this->materials->findAdjacentMaterials((string) $material['id']);
        return [
            'material' => $material,
            'adjacent' => $adjacent,
        ];
    }

    public function toggleBookmark(string $userId, mixed $materialId, mixed $value): void
    {
        $materialId = $this->validateUuid($materialId, 'Material');
        $bookmarked = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if (!is_bool($bookmarked)) {
            throw new InvalidArgumentException('Choose a valid bookmark action.');
        }
        if (!$this->materials->setBookmark($userId, $materialId, $bookmarked)) {
            throw new InvalidArgumentException('This learning material is unavailable.');
        }
    }

    public function complete(string $userId, mixed $materialId): void
    {
        $materialId = $this->validateUuid($materialId, 'Material');
        if (!$this->materials->markCompleted($userId, $materialId)) {
            throw new InvalidArgumentException('This learning material is unavailable.');
        }
    }

    public static function sanitizeContent(string $html): string
    {
        $allowedTags = '<p><br><strong><b><em><i><u><h2><h3><h4><ul><ol><li><table><thead><tbody><tr><th><td><a>';
        $html = strip_tags($html, $allowedTags);
        $html = preg_replace('/<(p|br|strong|b|em|i|u|h2|h3|h4|ul|ol|li|table|thead|tbody|tr|th|td)\b[^>]*>/i', '<$1>', $html) ?? '';
        $html = preg_replace_callback(
            '/<a\b[^>]*href=(["\'])(.*?)\1[^>]*>/i',
            static function (array $match): string {
                $url = html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $url = filter_var($url, FILTER_VALIDATE_URL);
                if (!is_string($url) || !preg_match('/^https?:\\/\\//i', $url)) {
                    return '<a>';
                }
                return '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" target="_blank" rel="noopener noreferrer">';
            },
            $html
        ) ?? '';
        return $html;
    }

    private function normalizeRow(array $row): array
    {
        $row['estimated_reading_time'] = (int) ($row['estimated_reading_time'] ?? 0);
        $row['is_completed'] = $this->databaseBoolean($row['is_completed'] ?? false);
        $row['is_bookmarked'] = $this->databaseBoolean($row['is_bookmarked'] ?? false);
        return $row;
    }

    private function normalizeTextQuery(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }
        $value = trim($value);
        return mb_strlen($value) <= 100 ? $value : mb_substr($value, 0, 100);
    }

    private function normalizeEnum(mixed $value, array $allowed, string $default = ''): string
    {
        if (!is_string($value)) {
            return $default;
        }
        return in_array($value, $allowed, true) ? $value : $default;
    }

    private function validateUuid(mixed $value, string $label): string
    {
        if (
            !is_string($value)
            || preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $value) !== 1
        ) {
            throw new InvalidArgumentException($label . ' is invalid.');
        }
        return strtolower($value);
    }

    private function databaseBoolean(mixed $value): bool
    {
        return $value === true || $value === 1 || $value === '1' || $value === 't';
    }
}
