<?php

declare(strict_types=1);

namespace Daan\Services;

use Daan\Repositories\CourseRepository;
use InvalidArgumentException;

final class CourseService
{
    public function __construct(private readonly CourseRepository $courses)
    {
    }

    public function myCourses(string $userId, array $query): array
    {
        $classificationId = $this->courses->findUserClassificationId($userId);
        $allCourses = array_map(
            fn (array $course): array => $this->normalizeCourse($course),
            $this->courses->findPublishedCourses($userId, $classificationId)
        );
        $categories = $this->courses->findCategories();
        $classifications = $this->courses->findApplicableClassifications();
        $filters = $this->normalizeFilters($query, $categories, $classifications);

        $filteredCourses = array_values(array_filter(
            $allCourses,
            fn (array $course): bool => $this->matchesFilters($course, $filters)
        ));
        $this->sortCourses($filteredCourses, $filters['sort']);

        $completedCourses = array_values(array_filter(
            $allCourses,
            static fn (array $course): bool => $course['learning_status'] === 'completed'
        ));
        usort(
            $completedCourses,
            static fn (array $left, array $right): int => strcmp(
                (string) ($right['completed_at'] ?? ''),
                (string) ($left['completed_at'] ?? '')
            )
        );

        return [
            'courses' => $filteredCourses,
            'categories' => $categories,
            'classifications' => $classifications,
            'filters' => $filters,
            'stats' => [
                'enrolled' => $this->countCourses(
                    $allCourses,
                    static fn (array $course): bool => in_array($course['enrollment_status'], ['active', 'completed'], true)
                ),
                'in_progress' => $this->countCourses(
                    $allCourses,
                    static fn (array $course): bool => $course['learning_status'] === 'in_progress'
                ),
                'completed' => count($completedCourses),
                'available' => $this->countCourses(
                    $allCourses,
                    static fn (array $course): bool => $course['can_enroll']
                ),
            ],
            'all_course_count' => count($allCourses),
            'completed_courses' => $completedCourses,
            'activity' => $this->courses->findActivity($userId),
        ];
    }

    public function courseDetails(string $userId, mixed $slug): ?array
    {
        if (!is_string($slug)) {
            return null;
        }
        $slug = trim($slug);
        if (
            $slug === ''
            || !mb_check_encoding($slug, 'UTF-8')
            || mb_strlen($slug) > 200
            || preg_match('/[\x00-\x1F\x7F]/', $slug)
        ) {
            return null;
        }

        $classificationId = $this->courses->findUserClassificationId($userId);
        $course = $this->courses->findCourseBySlug($userId, $classificationId, $slug);
        if ($course === null) {
            return null;
        }

        $course = $this->normalizeCourse($course);
        return [
            'course' => $course,
            'modules' => $course['course_status'] === 'published'
                ? $this->courses->findModuleOutline($course['id'])
                : [],
        ];
    }

    public function learningSpace(string $userId, mixed $lessonId): ?array
    {
        $lessonId = $this->validateUuid($lessonId, 'Lesson');
        $lesson = $this->courses->findAccessibleLesson($userId, $lessonId);
        if ($lesson === null || !$this->courses->recordLessonAccess($userId, $lessonId)) {
            return null;
        }

        $lesson = $this->courses->findAccessibleLesson($userId, $lessonId);
        if ($lesson === null) {
            return null;
        }
        $lesson['is_completed'] = $this->databaseBoolean($lesson['is_completed']);
        $classificationId = $this->courses->findUserClassificationId($userId);
        $course = $this->courses->findCourseById($userId, $classificationId, $lesson['course_id']);
        if ($course === null || $course['course_status'] !== 'published') {
            return null;
        }
        $course = $this->normalizeCourse($course);
        $lessonRows = $this->courses->findLearningLessons($userId, $course['id']);
        if ($lessonRows === []) {
            return null;
        }

        $modules = [];
        $flatLessons = [];
        foreach ($lessonRows as $row) {
            $moduleId = (string) $row['module_id'];
            if (!isset($modules[$moduleId])) {
                $modules[$moduleId] = [
                    'id' => $moduleId,
                    'title' => $row['module_title'],
                    'position' => (int) $row['module_position'],
                    'lessons' => [],
                ];
            }
            $row['is_completed'] = $this->databaseBoolean($row['is_completed']);
            $modules[$moduleId]['lessons'][] = $row;
            $flatLessons[] = $row;
        }

        $currentIndex = null;
        foreach ($flatLessons as $index => $row) {
            if ($row['lesson_id'] === $lessonId) {
                $currentIndex = $index;
                break;
            }
        }
        if ($currentIndex === null) {
            return null;
        }

        return [
            'course' => $course,
            'lesson' => $lesson,
            'modules' => array_values($modules),
            'previous_lesson_id' => $currentIndex > 0 ? $flatLessons[$currentIndex - 1]['lesson_id'] : null,
            'next_lesson_id' => $currentIndex < count($flatLessons) - 1
                ? $flatLessons[$currentIndex + 1]['lesson_id']
                : null,
        ];
    }

    public function markLessonComplete(string $userId, mixed $lessonId): array
    {
        $lessonId = $this->validateUuid($lessonId, 'Lesson');
        $completion = $this->courses->markLessonComplete($userId, $lessonId);
        if ($completion === null) {
            throw new InvalidArgumentException('This lesson is unavailable or you are not enrolled in its course.');
        }

        return $completion;
    }

    private function normalizeCourse(array $course): array
    {
        $course['total_lessons'] = (int) $course['total_lessons'];
        $course['completed_lessons'] = (int) $course['completed_lessons'];
        $course['restriction_count'] = (int) $course['restriction_count'];
        $course['enrollment_enabled'] = $this->databaseBoolean($course['enrollment_enabled']);
        $course['driver_eligible'] = $this->databaseBoolean($course['driver_eligible']);
        $course['can_enroll'] = $this->databaseBoolean($course['can_enroll']);
        $course['progress_percent'] = $course['total_lessons'] > 0
            ? round(($course['completed_lessons'] / $course['total_lessons']) * 100, 1)
            : null;
        $course['remaining_lessons'] = max(0, $course['total_lessons'] - $course['completed_lessons']);

        if ($course['enrollment_status'] === 'completed') {
            $course['learning_status'] = 'completed';
        } elseif ($course['course_status'] !== 'published') {
            $course['learning_status'] = 'unavailable';
        } elseif (
            $course['enrollment_status'] === 'active'
            && ($course['completed_lessons'] > 0 || $course['last_accessed_at'] !== null)
        ) {
            $course['learning_status'] = 'in_progress';
        } elseif ($course['enrollment_status'] === 'active') {
            $course['learning_status'] = 'enrolled';
        } elseif ($course['enrollment_status'] === 'withdrawn') {
            $course['learning_status'] = 'withdrawn';
        } else {
            $course['learning_status'] = 'not_enrolled';
        }

        return $course;
    }

    private function normalizeFilters(array $query, array $categories, array $classifications): array
    {
        $search = is_string($query['q'] ?? null) ? trim($query['q']) : '';
        if (!mb_check_encoding($search, 'UTF-8') || mb_strlen($search) > 100) {
            $search = '';
        }

        $category = is_string($query['category'] ?? null) ? trim($query['category']) : '';
        if (!in_array($category, $categories, true)) {
            $category = '';
        }

        $classification = is_string($query['classification'] ?? null)
            ? trim($query['classification'])
            : '';
        $classificationCodes = array_column($classifications, 'code');
        if (!in_array($classification, $classificationCodes, true)) {
            $classification = '';
        }

        $status = is_string($query['status'] ?? null) ? $query['status'] : 'all';
        if (!in_array($status, ['all', 'available', 'not_enrolled', 'enrolled', 'in_progress', 'completed', 'withdrawn', 'unavailable'], true)) {
            $status = 'all';
        }

        $sort = is_string($query['sort'] ?? null) ? $query['sort'] : 'recent_enrolled';
        if (!in_array($sort, ['recent_enrolled', 'title', 'progress'], true)) {
            $sort = 'recent_enrolled';
        }

        return [
            'q' => $search,
            'category' => $category,
            'classification' => $classification,
            'status' => $status,
            'sort' => $sort,
        ];
    }

    private function matchesFilters(array $course, array $filters): bool
    {
        if ($filters['q'] !== '' && mb_stripos((string) $course['title'], $filters['q']) === false) {
            return false;
        }
        if ($filters['category'] !== '' && $course['category'] !== $filters['category']) {
            return false;
        }
        if (
            $filters['classification'] !== ''
            && $course['restriction_count'] > 0
            && !in_array($filters['classification'], explode(',', (string) $course['classification_codes']), true)
        ) {
            return false;
        }

        return match ($filters['status']) {
            'available' => $course['can_enroll'],
            'not_enrolled' => $course['learning_status'] === 'not_enrolled',
            'enrolled' => $course['learning_status'] === 'enrolled',
            'in_progress' => $course['learning_status'] === 'in_progress',
            'completed' => $course['learning_status'] === 'completed',
            'withdrawn' => $course['learning_status'] === 'withdrawn',
            'unavailable' => $course['learning_status'] === 'unavailable',
            default => true,
        };
    }

    private function sortCourses(array &$courses, string $sort): void
    {
        usort($courses, static function (array $left, array $right) use ($sort): int {
            if ($sort === 'title') {
                return strcasecmp((string) $left['title'], (string) $right['title']);
            }
            if ($sort === 'progress') {
                $leftProgress = $left['progress_percent'] === null ? -1.0 : (float) $left['progress_percent'];
                $rightProgress = $right['progress_percent'] === null ? -1.0 : (float) $right['progress_percent'];
                $comparison = $rightProgress <=> $leftProgress;
                if ($comparison !== 0) {
                    return $comparison;
                }

                return strcasecmp((string) $left['title'], (string) $right['title']);
            }

            $leftDate = (string) ($left['enrolled_at'] ?? '');
            $rightDate = (string) ($right['enrolled_at'] ?? '');
            if (($leftDate === '') !== ($rightDate === '')) {
                return $leftDate === '' ? 1 : -1;
            }
            $comparison = strcmp($rightDate, $leftDate);

            return $comparison !== 0
                ? $comparison
                : strcasecmp((string) $left['title'], (string) $right['title']);
        });
    }

    private function countCourses(array $courses, callable $predicate): int
    {
        $count = 0;
        foreach ($courses as $course) {
            if ($predicate($course)) {
                $count++;
            }
        }

        return $count;
    }

    private function databaseBoolean(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 't', 'true'], true);
    }

    private function validateUuid(mixed $value, string $label): string
    {
        if (!is_string($value) || !preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/i', $value)) {
            throw new InvalidArgumentException($label . ' identifier is invalid.');
        }

        return strtolower($value);
    }
}
