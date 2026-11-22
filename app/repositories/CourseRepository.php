<?php

declare(strict_types=1);

namespace Daan\Repositories;

use PDO;
use Throwable;

final class CourseRepository
{
    public function __construct(private readonly PDO $database)
    {
    }

    public function findUserClassificationId(string $userId): ?string
    {
        $statement = $this->database->prepare(
            'SELECT driver_classification_id
             FROM driver_profiles
             WHERE user_id = :user_id
             LIMIT 1'
        );
        $statement->execute(['user_id' => $userId]);
        $classificationId = $statement->fetchColumn();

        return is_string($classificationId) ? $classificationId : null;
    }

    public function findPublishedCourses(string $userId, ?string $classificationId): array
    {
        $statement = $this->database->prepare(
            $this->courseSelectSql()
            . " WHERE (c.status = 'published' OR enrollment.id IS NOT NULL)
               ORDER BY c.title ASC"
        );
        $statement->execute($this->courseParameters($userId, $classificationId));

        return $statement->fetchAll();
    }

    public function findCourseBySlug(string $userId, ?string $classificationId, string $slug): ?array
    {
        $statement = $this->database->prepare(
            $this->courseSelectSql()
            . " WHERE (c.status = 'published' OR enrollment.id IS NOT NULL)
               AND c.slug = :slug
               LIMIT 1"
        );
        $statement->execute($this->courseParameters($userId, $classificationId) + ['slug' => $slug]);
        $course = $statement->fetch();

        return is_array($course) ? $course : null;
    }

    public function findCourseById(string $userId, ?string $classificationId, string $courseId): ?array
    {
        $statement = $this->database->prepare(
            $this->courseSelectSql()
            . " WHERE (c.status = 'published' OR enrollment.id IS NOT NULL)
               AND c.id = :course_id
               LIMIT 1"
        );
        $statement->execute($this->courseParameters($userId, $classificationId) + ['course_id' => $courseId]);
        $course = $statement->fetch();

        return is_array($course) ? $course : null;
    }

    public function findCategories(): array
    {
        return $this->database->query(
            "SELECT DISTINCT category
             FROM courses
             WHERE status = 'published' AND category IS NOT NULL AND btrim(category) <> ''
             ORDER BY category"
        )->fetchAll(PDO::FETCH_COLUMN);
    }

    public function findApplicableClassifications(): array
    {
        return $this->database->query(
            "SELECT DISTINCT dc.code, dc.name
             FROM course_driver_classifications AS course_classification
             INNER JOIN driver_classifications AS dc
                 ON dc.id = course_classification.driver_classification_id
             INNER JOIN courses AS c ON c.id = course_classification.course_id
             WHERE c.status = 'published'
             ORDER BY dc.name"
        )->fetchAll();
    }

    public function findModuleOutline(string $courseId): array
    {
        $statement = $this->database->prepare(
            'SELECT cm.id, cm.title, cm.position, COUNT(cl.id)::int AS lesson_count
             FROM course_modules AS cm
             LEFT JOIN course_lessons AS cl
                 ON cl.module_id = cm.id AND cl.is_published = true
             WHERE cm.course_id = :course_id AND cm.is_published = true
             GROUP BY cm.id
             ORDER BY cm.position'
        );
        $statement->execute(['course_id' => $courseId]);

        return $statement->fetchAll();
    }

    public function createEnrollment(string $userId, string $courseId): bool
    {
        $statement = $this->database->prepare(
            'INSERT INTO course_enrollments (user_id, course_id)
             SELECT :insert_user, c.id
             FROM courses AS c
             WHERE c.id = :course_id
               AND c.status = \'published\'
               AND c.enrollment_enabled = true
               AND NOT EXISTS (
                   SELECT 1
                   FROM course_enrollments AS existing_enrollment
                   WHERE existing_enrollment.user_id = :existing_user
                     AND existing_enrollment.course_id = c.id
               )
               AND (
                   NOT EXISTS (
                       SELECT 1
                       FROM course_driver_classifications AS restriction
                       WHERE restriction.course_id = c.id
                   )
                   OR EXISTS (
                       SELECT 1
                       FROM course_driver_classifications AS restriction
                       INNER JOIN driver_profiles AS profile
                           ON profile.driver_classification_id = restriction.driver_classification_id
                       WHERE restriction.course_id = c.id
                         AND profile.user_id = :eligible_user
                   )
               )
               AND EXISTS (
                   SELECT 1 FROM users
                   WHERE id = :registered_user AND role = \'registered_user\' AND is_active = true
               )
             ON CONFLICT (user_id, course_id) DO NOTHING
             RETURNING id'
        );
        $statement->execute([
            'insert_user' => $userId,
            'course_id' => $courseId,
            'existing_user' => $userId,
            'eligible_user' => $userId,
            'registered_user' => $userId,
        ]);

        return is_string($statement->fetchColumn());
    }

    public function findAccessibleLesson(string $userId, string $lessonId): ?array
    {
        $statement = $this->database->prepare(
            'SELECT cl.id AS lesson_id, cl.title AS lesson_title, cl.summary AS lesson_summary,
                    cl.content AS lesson_content, cl.position AS lesson_position,
                    cm.id AS module_id, cm.title AS module_title, cm.position AS module_position,
                    c.id AS course_id, c.title AS course_title, c.slug AS course_slug,
                    c.summary AS course_summary, c.status AS course_status,
                    COALESCE(progress.completed_at IS NOT NULL, false) AS is_completed,
                    progress.completed_at, progress.last_accessed_at
             FROM course_lessons AS cl
             INNER JOIN course_modules AS cm ON cm.id = cl.module_id
             INNER JOIN courses AS c ON c.id = cm.course_id
             INNER JOIN course_enrollments AS enrollment
                 ON enrollment.course_id = c.id
                AND enrollment.user_id = :enrollment_user
                AND enrollment.status IN (\'active\', \'completed\')
             LEFT JOIN lesson_progress AS progress
                 ON progress.lesson_id = cl.id AND progress.user_id = :progress_user
             WHERE cl.id = :lesson_id
               AND cl.is_published = true
               AND cm.is_published = true
               AND c.status = \'published\'
             LIMIT 1'
        );
        $statement->execute([
            'enrollment_user' => $userId,
            'progress_user' => $userId,
            'lesson_id' => $lessonId,
        ]);
        $lesson = $statement->fetch();

        return is_array($lesson) ? $lesson : null;
    }

    public function recordLessonAccess(string $userId, string $lessonId): bool
    {
        $statement = $this->database->prepare(
            'INSERT INTO lesson_progress (user_id, lesson_id, last_accessed_at)
             SELECT :progress_user, cl.id, now()
             FROM course_lessons AS cl
             INNER JOIN course_modules AS cm ON cm.id = cl.module_id
             INNER JOIN courses AS c ON c.id = cm.course_id
             WHERE cl.id = :lesson_id
               AND cl.is_published = true
               AND cm.is_published = true
               AND c.status = \'published\'
               AND EXISTS (
                   SELECT 1 FROM course_enrollments AS enrollment
                   WHERE enrollment.course_id = c.id
                     AND enrollment.user_id = :enrollment_user
                     AND enrollment.status IN (\'active\', \'completed\')
               )
             ON CONFLICT (user_id, lesson_id) DO UPDATE
             SET last_accessed_at = now(), updated_at = now()
             RETURNING lesson_id'
        );
        $statement->execute([
            'progress_user' => $userId,
            'lesson_id' => $lessonId,
            'enrollment_user' => $userId,
        ]);

        return is_string($statement->fetchColumn());
    }

    public function findLearningLessons(string $userId, string $courseId): array
    {
        $statement = $this->database->prepare(
            'SELECT cm.id AS module_id, cm.title AS module_title, cm.position AS module_position,
                    cl.id AS lesson_id, cl.title AS lesson_title, cl.position AS lesson_position,
                    (progress.completed_at IS NOT NULL) AS is_completed
             FROM course_modules AS cm
             INNER JOIN course_lessons AS cl ON cl.module_id = cm.id
             INNER JOIN courses AS c ON c.id = cm.course_id
             INNER JOIN course_enrollments AS enrollment
                 ON enrollment.course_id = c.id
                AND enrollment.user_id = :enrollment_user
                AND enrollment.status IN (\'active\', \'completed\')
             LEFT JOIN lesson_progress AS progress
                 ON progress.lesson_id = cl.id AND progress.user_id = :progress_user
             WHERE c.id = :course_id
               AND c.status = \'published\'
               AND cm.is_published = true
               AND cl.is_published = true
             ORDER BY cm.position, cl.position'
        );
        $statement->execute([
            'enrollment_user' => $userId,
            'progress_user' => $userId,
            'course_id' => $courseId,
        ]);

        return $statement->fetchAll();
    }

    public function markLessonComplete(string $userId, string $lessonId): ?array
    {
        $this->database->beginTransaction();

        try {
            $progress = $this->database->prepare(
                'INSERT INTO lesson_progress (user_id, lesson_id, last_accessed_at, completed_at)
                 SELECT :progress_user, cl.id, now(), now()
                 FROM course_lessons AS cl
                 INNER JOIN course_modules AS cm ON cm.id = cl.module_id
                 INNER JOIN courses AS c ON c.id = cm.course_id
                 WHERE cl.id = :lesson_id
                   AND cl.is_published = true
                   AND cl.content ~ \'[^[:space:]]\'
                   AND cm.is_published = true
                   AND c.status = \'published\'
                   AND EXISTS (
                       SELECT 1 FROM course_enrollments AS enrollment
                       WHERE enrollment.course_id = c.id
                         AND enrollment.user_id = :enrollment_user
                         AND enrollment.status IN (\'active\', \'completed\')
                   )
                 ON CONFLICT (user_id, lesson_id) DO UPDATE
                 SET last_accessed_at = now(),
                     completed_at = COALESCE(lesson_progress.completed_at, now()),
                     updated_at = now()
                 RETURNING lesson_id'
            );
            $progress->execute([
                'progress_user' => $userId,
                'lesson_id' => $lessonId,
                'enrollment_user' => $userId,
            ]);
            if (!is_string($progress->fetchColumn())) {
                $this->database->rollBack();
                return null;
            }

            $courseLookup = $this->database->prepare(
                'SELECT cm.course_id
                 FROM course_lessons AS cl
                 INNER JOIN course_modules AS cm ON cm.id = cl.module_id
                 INNER JOIN course_enrollments AS enrollment
                     ON enrollment.course_id = cm.course_id
                    AND enrollment.user_id = :user_id
                    AND enrollment.status IN (\'active\', \'completed\')
                 WHERE cl.id = :lesson_id'
                 . ' FOR UPDATE OF enrollment'
            );
            $courseLookup->execute(['user_id' => $userId, 'lesson_id' => $lessonId]);
            $courseId = $courseLookup->fetchColumn();
            if (!is_string($courseId)) {
                $this->database->rollBack();
                return null;
            }

            $counts = $this->database->prepare(
                'SELECT COUNT(cl.id)::int AS total_lessons,
                        COUNT(progress.completed_at)::int AS completed_lessons
                 FROM course_modules AS cm
                 INNER JOIN course_lessons AS cl ON cl.module_id = cm.id AND cl.is_published = true
                 LEFT JOIN lesson_progress AS progress
                     ON progress.lesson_id = cl.id AND progress.user_id = :progress_user
                 WHERE cm.course_id = :course_id AND cm.is_published = true'
            );
            $counts->execute(['progress_user' => $userId, 'course_id' => $courseId]);
            $summary = $counts->fetch();
            if (!is_array($summary)) {
                throw new \RuntimeException('Course progress could not be calculated.');
            }

            $totalLessons = (int) $summary['total_lessons'];
            $completedLessons = (int) $summary['completed_lessons'];
            $completeCourse = $this->database->prepare(
                'UPDATE course_enrollments
                 SET status = \'completed\', completed_at = COALESCE(completed_at, now())
                 WHERE user_id = :user_id
                   AND course_id = :course_id
                   AND status = \'active\'
                   AND :total_lessons > 0
                   AND :completed_lessons >= :required_lessons'
            );
            $completeCourse->execute([
                'user_id' => $userId,
                'course_id' => $courseId,
                'total_lessons' => $totalLessons,
                'completed_lessons' => $completedLessons,
                'required_lessons' => $totalLessons,
            ]);

            $enrollment = $this->database->prepare(
                'SELECT status, completed_at
                 FROM course_enrollments
                 WHERE user_id = :user_id AND course_id = :course_id'
            );
            $enrollment->execute(['user_id' => $userId, 'course_id' => $courseId]);
            $enrollmentData = $enrollment->fetch();
            $this->database->commit();

            return [
                'course_id' => $courseId,
                'total_lessons' => $totalLessons,
                'completed_lessons' => $completedLessons,
                'course_completed' => is_array($enrollmentData) && $enrollmentData['status'] === 'completed',
                'completed_at' => is_array($enrollmentData) ? $enrollmentData['completed_at'] : null,
            ];
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    public function findActivity(string $userId): array
    {
        $recentAccess = $this->database->prepare(
            'SELECT * FROM (
                SELECT DISTINCT ON (c.id)
                       c.id AS course_id, c.title AS course_title, c.slug AS course_slug,
                       cl.id AS lesson_id, cl.title AS lesson_title, lp.last_accessed_at
                FROM lesson_progress AS lp
                INNER JOIN course_lessons AS cl ON cl.id = lp.lesson_id
                INNER JOIN course_modules AS cm ON cm.id = cl.module_id
                INNER JOIN courses AS c ON c.id = cm.course_id
                INNER JOIN course_enrollments AS enrollment
                    ON enrollment.course_id = c.id
                   AND enrollment.user_id = lp.user_id
                   AND enrollment.status IN (\'active\', \'completed\')
                WHERE lp.user_id = :user_id
                  AND c.status = \'published\'
                  AND cm.is_published = true
                  AND cl.is_published = true
                ORDER BY c.id, lp.last_accessed_at DESC, cm.position, cl.position
             ) AS recent_courses
             ORDER BY last_accessed_at DESC
             LIMIT 5'
        );
        $recentAccess->execute(['user_id' => $userId]);

        $completedLessons = $this->database->prepare(
            'SELECT cl.id AS lesson_id, cl.title AS lesson_title,
                    cm.title AS module_title, c.title AS course_title, c.slug AS course_slug,
                    lp.completed_at
             FROM lesson_progress AS lp
             INNER JOIN course_lessons AS cl ON cl.id = lp.lesson_id
             INNER JOIN course_modules AS cm ON cm.id = cl.module_id
             INNER JOIN courses AS c ON c.id = cm.course_id
             WHERE lp.user_id = :user_id
               AND lp.completed_at IS NOT NULL
               AND c.status = \'published\'
               AND cm.is_published = true
               AND cl.is_published = true
             ORDER BY lp.completed_at DESC
             LIMIT 5'
        );
        $completedLessons->execute(['user_id' => $userId]);

        $recentEnrollments = $this->database->prepare(
            'SELECT c.title, c.slug, c.summary, enrollment.enrolled_at
             FROM course_enrollments AS enrollment
             INNER JOIN courses AS c ON c.id = enrollment.course_id
             WHERE enrollment.user_id = :user_id
               AND enrollment.status IN (\'active\', \'completed\')
             ORDER BY enrollment.enrolled_at DESC
             LIMIT 5'
        );
        $recentEnrollments->execute(['user_id' => $userId]);

        $completedCourses = $this->database->prepare(
            'SELECT c.title, c.slug, c.summary, enrollment.completed_at
             FROM course_enrollments AS enrollment
             INNER JOIN courses AS c ON c.id = enrollment.course_id
             WHERE enrollment.user_id = :user_id
               AND enrollment.status = \'completed\'
               AND enrollment.completed_at IS NOT NULL
             ORDER BY enrollment.completed_at DESC
             LIMIT 10'
        );
        $completedCourses->execute(['user_id' => $userId]);

        return [
            'recent_access' => $recentAccess->fetchAll(),
            'completed_lessons' => $completedLessons->fetchAll(),
            'recent_enrollments' => $recentEnrollments->fetchAll(),
            'completed_courses' => $completedCourses->fetchAll(),
        ];
    }

    private function courseSelectSql(): string
    {
        return 'SELECT c.id, c.title, c.slug, c.summary, c.description, c.category,
                       c.duration_minutes, c.learning_objectives, c.requirements,
                       c.status AS course_status, c.enrollment_enabled,
                       enrollment.id AS enrollment_id,
                       enrollment.status AS enrollment_status,
                       enrollment.enrolled_at, enrollment.completed_at,
                       COALESCE(lesson_stats.total_lessons, 0)::int AS total_lessons,
                       COALESCE(lesson_stats.completed_lessons, 0)::int AS completed_lessons,
                       COALESCE(classification.restriction_count, 0)::int AS restriction_count,
                       classification.classification_names,
                       classification.classification_codes,
                       CASE
                           WHEN COALESCE(classification.restriction_count, 0) = 0 THEN true
                           ELSE COALESCE(classification.user_is_eligible, false)
                       END AS driver_eligible,
                       CASE
                           WHEN c.status = \'published\'
                            AND c.enrollment_enabled = true
                            AND enrollment.id IS NULL
                            AND (
                                COALESCE(classification.restriction_count, 0) = 0
                                OR COALESCE(classification.user_is_eligible, false)
                            )
                           THEN true ELSE false
                       END AS can_enroll,
                       recent_access.last_accessed_at,
                       COALESCE(recent_access.lesson_id, first_lesson.lesson_id) AS continue_lesson_id
                FROM courses AS c
                LEFT JOIN course_enrollments AS enrollment
                    ON enrollment.course_id = c.id AND enrollment.user_id = :enrollment_user
                LEFT JOIN LATERAL (
                    SELECT COUNT(cl.id)::int AS total_lessons,
                           COUNT(progress.completed_at)::int AS completed_lessons
                    FROM course_modules AS cm
                    INNER JOIN course_lessons AS cl
                        ON cl.module_id = cm.id AND cl.is_published = true
                    LEFT JOIN lesson_progress AS progress
                        ON progress.lesson_id = cl.id AND progress.user_id = :progress_user
                    WHERE cm.course_id = c.id AND cm.is_published = true
                ) AS lesson_stats ON true
                LEFT JOIN LATERAL (
                    SELECT COUNT(*)::int AS restriction_count,
                           BOOL_OR(cc.driver_classification_id = :eligibility_classification) AS user_is_eligible,
                           STRING_AGG(dc.name, \', \' ORDER BY dc.name) AS classification_names,
                           STRING_AGG(dc.code, \',\' ORDER BY dc.code) AS classification_codes
                    FROM course_driver_classifications AS cc
                    INNER JOIN driver_classifications AS dc
                        ON dc.id = cc.driver_classification_id
                    WHERE cc.course_id = c.id
                ) AS classification ON true
                LEFT JOIN LATERAL (
                    SELECT progress.last_accessed_at, cl.id AS lesson_id
                    FROM lesson_progress AS progress
                    INNER JOIN course_lessons AS cl ON cl.id = progress.lesson_id
                    INNER JOIN course_modules AS cm ON cm.id = cl.module_id
                    WHERE progress.user_id = :activity_user
                      AND cm.course_id = c.id
                      AND cm.is_published = true
                      AND cl.is_published = true
                    ORDER BY progress.last_accessed_at DESC, cm.position, cl.position
                    LIMIT 1
                ) AS recent_access ON true
                LEFT JOIN LATERAL (
                    SELECT cl.id AS lesson_id
                    FROM course_modules AS cm
                    INNER JOIN course_lessons AS cl ON cl.module_id = cm.id
                    WHERE cm.course_id = c.id
                      AND cm.is_published = true
                      AND cl.is_published = true
                    ORDER BY cm.position, cl.position
                    LIMIT 1
                ) AS first_lesson ON true';
    }

    private function courseParameters(string $userId, ?string $classificationId): array
    {
        return [
            'enrollment_user' => $userId,
            'progress_user' => $userId,
            'eligibility_classification' => $classificationId,
            'activity_user' => $userId,
        ];
    }
}
