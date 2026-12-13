<?php

declare(strict_types=1);

namespace Daan\Repositories;

use PDO;
use Throwable;

final class CourseManagementRepository
{
    public function __construct(private readonly PDO $database)
    {
    }

    public function findCourses(): array
    {
        return $this->database->query(
            'SELECT c.id, c.title, c.slug, c.summary, c.description, c.category,
                    c.duration_minutes, c.learning_objectives, c.requirements, c.status,
                    c.enrollment_enabled, c.created_at, c.updated_at,
                    COUNT(DISTINCT enrollment.id)::int AS enrollment_count,
                    COUNT(DISTINCT request.id) FILTER (WHERE request.status = \'pending\')::int AS pending_request_count,
                    COALESCE(
                        STRING_AGG(DISTINCT classification.name, \', \' ORDER BY classification.name),
                        \'All classifications\'
                    ) AS classification_names
             FROM courses AS c
             LEFT JOIN course_enrollments AS enrollment ON enrollment.course_id = c.id
             LEFT JOIN course_enrollment_requests AS request ON request.course_id = c.id
             LEFT JOIN course_driver_classifications AS restriction ON restriction.course_id = c.id
             LEFT JOIN driver_classifications AS classification
                ON classification.id = restriction.driver_classification_id
              GROUP BY c.id
              ORDER BY c.updated_at DESC, c.title'
        )->fetchAll();
    }

    public function findCourse(string $courseId): ?array
    {
        $statement = $this->database->prepare(
            'SELECT id, title, summary, description, category, duration_minutes,
                    learning_objectives, requirements, status, enrollment_enabled
             FROM courses
             WHERE id = :course_id'
        );
        $statement->execute(['course_id' => $courseId]);
        $course = $statement->fetch();

        if (!is_array($course)) {
            return null;
        }

        $classifications = $this->database->prepare(
            'SELECT driver_classification_id
             FROM course_driver_classifications
             WHERE course_id = :course_id'
        );
        $classifications->execute(['course_id' => $courseId]);
        $course['classification_ids'] = $classifications->fetchAll(PDO::FETCH_COLUMN);

        return $course;
    }

    public function findClassifications(): array
    {
        return $this->database->query(
            'SELECT id, code, name FROM driver_classifications ORDER BY name'
        )->fetchAll();
    }

    public function findEnrollmentRequests(): array
    {
        return $this->database->query(
            'SELECT request.id, request.message, request.created_at,
                    learner.id AS learner_id, learner.name AS learner_name, learner.email AS learner_email,
                    course.id AS course_id, course.title AS course_title, course.slug AS course_slug
             FROM course_enrollment_requests AS request
             INNER JOIN users AS learner ON learner.id = request.user_id
             INNER JOIN courses AS course ON course.id = request.course_id
             WHERE request.status = \'pending\'
             ORDER BY request.created_at, request.id'
        )->fetchAll();
    }

    public function findUserEnrollmentRequests(string $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT request.id, request.message, request.status, request.created_at,
                    request.reviewed_at, course.title AS course_title, course.slug AS course_slug
             FROM course_enrollment_requests AS request
             INNER JOIN courses AS course ON course.id = request.course_id
             WHERE request.user_id = :user_id
             ORDER BY request.created_at DESC
             LIMIT 20'
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchAll();
    }

    public function createCourse(array $course, string $managerId, ?array $initialLesson): string
    {
        $this->database->beginTransaction();

        try {
            $insert = $this->database->prepare(
                'INSERT INTO courses (
                    title, slug, summary, description, category, duration_minutes,
                    learning_objectives, requirements, status, enrollment_enabled,
                    created_by, published_at
                ) VALUES (
                    :title, :slug, :summary, :description, :category, :duration_minutes,
                    :learning_objectives, :requirements, :status, :enrollment_enabled,
                    :manager_id, CASE WHEN :published THEN now() ELSE NULL END
                )
                RETURNING id'
            );
            $insert->execute([
                'title' => $course['title'],
                'slug' => $course['slug'],
                'summary' => $course['summary'],
                'description' => $course['description'],
                'category' => $course['category'],
                'duration_minutes' => $course['duration_minutes'],
                'learning_objectives' => $course['learning_objectives'],
                'requirements' => $course['requirements'],
                'status' => $course['status'],
                'enrollment_enabled' => $course['enrollment_enabled'],
                'manager_id' => $managerId,
                'published' => $course['status'] === 'published',
            ]);
            $courseId = $insert->fetchColumn();
            if (!is_string($courseId)) {
                throw new \RuntimeException('Course record was not created.');
            }

            $this->replaceClassifications($courseId, $course['classification_ids']);
            if ($initialLesson !== null) {
                $this->insertInitialLesson($courseId, $initialLesson, $course['status'] === 'published');
            }

            $this->writeAudit($managerId, 'course.created', $courseId, ['title' => $course['title']]);
            $this->database->commit();

            return $courseId;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    public function updateCourse(string $courseId, array $course, string $managerId): bool
    {
        $this->database->beginTransaction();

        try {
            $update = $this->database->prepare(
                'UPDATE courses
                 SET title = :title,
                     summary = :summary,
                     description = :description,
                     category = :category,
                     duration_minutes = :duration_minutes,
                     learning_objectives = :learning_objectives,
                     requirements = :requirements,
                     status = :status,
                     enrollment_enabled = :enrollment_enabled,
                     published_at = CASE
                         WHEN :publish_time AND published_at IS NULL THEN now()
                         WHEN NOT :clear_published_at THEN NULL
                         ELSE published_at
                     END,
                     updated_at = now()
                 WHERE id = :course_id
                 RETURNING id'
            );
            $update->execute([
                'title' => $course['title'],
                'summary' => $course['summary'],
                'description' => $course['description'],
                'category' => $course['category'],
                'duration_minutes' => $course['duration_minutes'],
                'learning_objectives' => $course['learning_objectives'],
                'requirements' => $course['requirements'],
                'status' => $course['status'],
                'enrollment_enabled' => $course['enrollment_enabled'],
                'publish_time' => $course['status'] === 'published',
                'clear_published_at' => $course['status'] === 'published',
                'course_id' => $courseId,
            ]);

            if (!is_string($update->fetchColumn())) {
                $this->database->rollBack();
                return false;
            }

            $this->replaceClassifications($courseId, $course['classification_ids']);
            $this->writeAudit($managerId, 'course.updated', $courseId, ['title' => $course['title']]);
            $this->database->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    public function deleteCourse(string $courseId, string $managerId): bool
    {
        $this->database->beginTransaction();

        try {
            $lookup = $this->database->prepare(
                'SELECT title
                 FROM courses
                 WHERE id = :course_id
                FOR UPDATE'
            );
            $lookup->execute(['course_id' => $courseId]);
            $title = $lookup->fetchColumn();

            if (!is_string($title)) {
                $this->database->rollBack();
                return false;
            }

            $this->writeAudit($managerId, 'course.deleted', $courseId, ['title' => $title]);
            $delete = $this->database->prepare('DELETE FROM courses WHERE id = :course_id');
            $delete->execute(['course_id' => $courseId]);
            $this->database->commit();

            return $delete->rowCount() === 1;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    public function createEnrollmentRequest(string $userId, string $courseId, ?string $message): bool
    {
        $this->database->beginTransaction();

        try {
            $insert = $this->database->prepare(
                'INSERT INTO course_enrollment_requests (user_id, course_id, message)
                 SELECT :user_id, course.id, :message
                 FROM courses AS course
                 WHERE course.id = :course_id
                   AND course.status = \'published\'
                   AND course.enrollment_enabled = true
                   AND EXISTS (
                       SELECT 1 FROM users
                       WHERE id = :registered_user AND role = \'registered_user\' AND is_active = true
                   )
                   AND NOT EXISTS (
                       SELECT 1 FROM course_enrollments
                       WHERE user_id = :enrolled_user AND course_id = course.id
                   )
                   AND NOT EXISTS (
                       SELECT 1 FROM course_enrollment_requests
                       WHERE user_id = :pending_user
                         AND course_id = course.id
                         AND status = \'pending\'
                   )
                   AND (
                       NOT EXISTS (
                           SELECT 1 FROM course_driver_classifications
                           WHERE course_id = course.id
                       )
                       OR EXISTS (
                           SELECT 1
                           FROM course_driver_classifications AS restriction
                           INNER JOIN driver_profiles AS profile
                               ON profile.driver_classification_id = restriction.driver_classification_id
                           WHERE restriction.course_id = course.id
                             AND profile.user_id = :eligible_user
                       )
                   )
                  RETURNING id'
            );
            $insert->execute([
                'user_id' => $userId,
                'message' => $message,
                'course_id' => $courseId,
                'registered_user' => $userId,
                'enrolled_user' => $userId,
                'pending_user' => $userId,
                'eligible_user' => $userId,
            ]);
            $requestId = $insert->fetchColumn();

            if (!is_string($requestId)) {
                $this->database->rollBack();
                return false;
            }

            $notifyManagers = $this->database->prepare(
                'INSERT INTO notifications (user_id, title, message)
                 SELECT id, :title, :message
                 FROM users
                 WHERE role = \'course_manager\' AND is_active = true'
            );
            $notifyManagers->execute([
                'title' => 'Course enrollment request',
                'message' => 'A learner has requested enrollment in a course. Review the request in Course Manager. Note: ' . ($message ?? ''),
            ]);

            $this->writeAudit($userId, 'course.enrollment_requested', $courseId, [
                'request_id' => $requestId,
            ]);
            $this->database->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    public function respondToEnrollmentRequest(string $requestId, string $managerId, string $decision): ?string
    {
        $this->database->beginTransaction();

        try {
            $lookup = $this->database->prepare(
                'SELECT request.user_id, request.course_id, learner.name AS learner_name,
                        course.title AS course_title, course.status AS course_status,
                        course.enrollment_enabled,
                        (
                            NOT EXISTS (
                                SELECT 1 FROM course_driver_classifications AS restriction
                                WHERE restriction.course_id = course.id
                            )
                            OR EXISTS (
                                SELECT 1
                                FROM course_driver_classifications AS restriction
                                INNER JOIN driver_profiles AS profile
                                    ON profile.driver_classification_id = restriction.driver_classification_id
                                WHERE restriction.course_id = course.id
                                  AND profile.user_id = learner.id
                            )
                        ) AS learner_is_eligible
                 FROM course_enrollment_requests AS request
                 INNER JOIN users AS learner ON learner.id = request.user_id
                 INNER JOIN courses AS course ON course.id = request.course_id
                 WHERE request.id = :request_id
                   AND request.status = \'pending\'
                 FOR UPDATE OF request'
            );
            $lookup->execute(['request_id' => $requestId]);
            $request = $lookup->fetch();

            if (!is_array($request)) {
                $this->database->rollBack();
                return null;
            }

            if ($decision === 'approve') {
                if ($request['course_status'] !== 'published' || !$this->databaseBoolean($request['enrollment_enabled'])) {
                    $this->database->rollBack();
                    return 'unavailable';
                }
                if (!$this->databaseBoolean($request['learner_is_eligible'])) {
                    $this->database->rollBack();
                    return 'ineligible';
                }

                $enrollment = $this->database->prepare(
                    'INSERT INTO course_enrollments (user_id, course_id)
                     SELECT learner.id, course.id
                     FROM users AS learner
                     INNER JOIN courses AS course ON course.id = :course_id
                     WHERE learner.id = :user_id
                       AND learner.role = \'registered_user\'
                       AND learner.is_active = true
                       AND course.status = \'published\'
                       AND course.enrollment_enabled = true
                       AND (
                           NOT EXISTS (
                               SELECT 1 FROM course_driver_classifications
                               WHERE course_id = course.id
                           )
                           OR EXISTS (
                               SELECT 1
                               FROM course_driver_classifications AS restriction
                               INNER JOIN driver_profiles AS profile
                                   ON profile.driver_classification_id = restriction.driver_classification_id
                               WHERE restriction.course_id = course.id
                                 AND profile.user_id = learner.id
                           )
                       )
                     ON CONFLICT (user_id, course_id) DO NOTHING
                     RETURNING id'
                );
                $enrollment->execute([
                    'user_id' => $request['user_id'],
                    'course_id' => $request['course_id'],
                ]);
                if (!is_string($enrollment->fetchColumn())) {
                    $this->database->rollBack();
                    return 'already_enrolled';
                }
                $status = 'approved';
                $notificationTitle = 'Course enrollment approved';
                $notificationMessage = 'Your request to enroll in ' . $request['course_title'] . ' was approved. You can start learning from My Courses.';
                $auditAction = 'course.enrollment_approved';
            } else {
                $status = 'declined';
                $notificationTitle = 'Course enrollment update';
                $notificationMessage = 'Your request to enroll in ' . $request['course_title'] . ' was not approved. You can contact the course manager for details.';
                $auditAction = 'course.enrollment_declined';
            }

            $update = $this->database->prepare(
                'UPDATE course_enrollment_requests
                 SET status = :status, reviewed_by = :manager_id, reviewed_at = now(), updated_at = now()
                 WHERE id = :request_id AND status = \'pending\''
            );
            $update->execute([
                'status' => $status,
                'manager_id' => $managerId,
                'request_id' => $requestId,
            ]);
            if ($update->rowCount() !== 1) {
                throw new \RuntimeException('Enrollment request could not be updated.');
            }

            $notification = $this->database->prepare(
                'INSERT INTO notifications (user_id, title, message)
                 VALUES (:user_id, :title, :message)'
            );
            $notification->execute([
                'user_id' => $request['user_id'],
                'title' => $notificationTitle,
                'message' => $notificationMessage,
            ]);
            $this->writeAudit($managerId, $auditAction, $request['course_id'], [
                'request_id' => $requestId,
                'learner_id' => $request['user_id'],
            ]);
            $this->database->commit();

            return $status;
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    private function replaceClassifications(string $courseId, array $classificationIds): void
    {
        $delete = $this->database->prepare(
            'DELETE FROM course_driver_classifications WHERE course_id = :course_id'
        );
        $delete->execute(['course_id' => $courseId]);

        if ($classificationIds === []) {
            return;
        }

        $insert = $this->database->prepare(
            'INSERT INTO course_driver_classifications (course_id, driver_classification_id)
             VALUES (:course_id, :classification_id)'
        );
        foreach ($classificationIds as $classificationId) {
            $insert->execute([
                'course_id' => $courseId,
                'classification_id' => $classificationId,
            ]);
        }
    }

    private function insertInitialLesson(string $courseId, array $lesson, bool $isPublished): void
    {
        $module = $this->database->prepare(
            'INSERT INTO course_modules (course_id, title, position, is_published)
             VALUES (:course_id, :title, 0, :is_published)
             RETURNING id'
        );
        $module->execute([
            'course_id' => $courseId,
            'title' => $lesson['module_title'],
            'is_published' => $isPublished,
        ]);
        $moduleId = $module->fetchColumn();
        if (!is_string($moduleId)) {
            throw new \RuntimeException('Course module was not created.');
        }

        $insert = $this->database->prepare(
            'INSERT INTO course_lessons (module_id, title, content, position, is_published)
             VALUES (:module_id, :title, :content, 0, :is_published)'
        );
        $insert->execute([
            'module_id' => $moduleId,
            'title' => $lesson['lesson_title'],
            'content' => $lesson['lesson_content'],
            'is_published' => $isPublished,
        ]);
    }

    private function writeAudit(string $actorId, string $action, string $entityId, array $details): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, details)
             VALUES (:actor_id, :action, :entity_type, :entity_id, CAST(:details AS jsonb))'
        );
        $statement->execute([
            'actor_id' => $actorId,
            'action' => $action,
            'entity_type' => 'course',
            'entity_id' => $entityId,
            'details' => json_encode($details, JSON_THROW_ON_ERROR),
        ]);
    }

    private function databaseBoolean(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 't', 'true'], true);
    }
}