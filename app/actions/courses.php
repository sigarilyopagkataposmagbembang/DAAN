<?php

declare(strict_types=1);

use Daan\Middleware\AuthMiddleware;
use Daan\Repositories\CourseRepository;
use Daan\Services\CourseEnrollmentService;
use Daan\Services\CourseService;

function require_course_user_id(): string
{
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user) || !is_string($user['id'] ?? null)) {
        flash('error', 'Please sign in again to continue.');
        redirect('/login');
    }

    return $user['id'];
}

function handle_course_enrollment(): void
{
    AuthMiddleware::requireRegisteredUser();

    if (!verify_csrf_token($_POST['_token'] ?? null)) {
        flash('error', 'Your form session expired. Please try again.');
        redirect('/my-courses');
    }

    try {
        $service = new CourseEnrollmentService(new CourseRepository(database_connection()));
        $service->enroll(require_course_user_id(), $_POST['course_id'] ?? null);
        flash('success', 'You are now enrolled in the course.');
        redirect('/my-courses');
    } catch (InvalidArgumentException $exception) {
        flash('error', $exception->getMessage());
        redirect('/my-courses');
    } catch (Throwable $exception) {
        error_log('DAAN course enrollment failed: ' . $exception->getMessage());
        flash('error', 'Enrollment could not be completed. Please refresh the page and try again.');
        redirect('/my-courses');
    }
}

function handle_lesson_completion(): void
{
    AuthMiddleware::requireRegisteredUser();

    if (!verify_csrf_token($_POST['_token'] ?? null)) {
        flash('error', 'Your form session expired. Please try again.');
        redirect('/my-courses');
    }

    $lessonId = $_POST['lesson_id'] ?? null;

    try {
        $service = new CourseService(new CourseRepository(database_connection()));
        $result = $service->markLessonComplete(require_course_user_id(), $lessonId);
        if ($result['course_completed']) {
            flash('success', 'Lesson completion saved. You have completed this course.');
        } else {
            flash('success', 'Lesson completion saved.');
        }

        redirect('/learn?lesson=' . rawurlencode((string) $lessonId));
    } catch (InvalidArgumentException $exception) {
        flash('error', $exception->getMessage());
        redirect('/my-courses');
    } catch (Throwable $exception) {
        error_log('DAAN lesson completion failed: ' . $exception->getMessage());
        flash('error', 'Lesson completion could not be saved. Please try again.');
        redirect('/my-courses');
    }
}
