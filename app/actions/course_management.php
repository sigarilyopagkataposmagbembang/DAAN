<?php

declare(strict_types=1);

use Daan\Middleware\AuthMiddleware;
use Daan\Repositories\CourseManagementRepository;
use Daan\Services\CourseManagementService;
function course_management_service(): CourseManagementService
{
    return new CourseManagementService(
        new CourseManagementRepository(database_connection())
    );
}

function require_course_actor_id(): string
{
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user) || !is_string($user['id'] ?? null)) {
        flash('error', 'Please sign in again to continue.');
        redirect('/login');
    }

    return $user['id'];
}

function handle_course_management_action(string $path): void
{
    AuthMiddleware::requireAnyRole(['course_manager']);

    if (!verify_csrf_token($_POST['_token'] ?? null)) {
        flash('error', 'Your form session expired. Please try again.');
        redirect('/course-manager');
    }

    $managerId = require_course_actor_id();

    try {
        $service = course_management_service();
        if ($path === '/course-manager/courses/create') {
            $service->createCourse($_POST, $managerId);
            flash('success', 'Course created.');
        } elseif ($path === '/course-manager/courses/update') {
            if (!$service->updateCourse($_POST['course_id'] ?? null, $_POST, $managerId)) {
                flash('error', 'This course no longer exists.');
            } else {
                flash('success', 'Course changes saved.');
            }
        } elseif ($path === '/course-manager/courses/delete') {
            if (!$service->deleteCourse($_POST['course_id'] ?? null, $managerId)) {
                flash('error', 'The course could not be deleted. It may have dependent records.');
            } else {
                flash('success', 'Course deleted.');
            }
        } elseif ($path === '/course-manager/requests/respond') {
            $result = $service->respondToRequest(
                $_POST['request_id'] ?? null,
                $managerId,
                $_POST['decision'] ?? null
            );
            if ($result === null) {
                flash('error', 'This request has already been handled or is no longer available.');
            } elseif ($result === 'unavailable') {
                flash('error', 'The course is no longer published or enrollment has been closed.');
            } elseif ($result === 'ineligible') {
                flash('error', 'The learner no longer meets this course\'s classification requirements. The request remains pending.');
            } elseif ($result === 'already_enrolled') {
                flash('error', 'This learner already has an enrollment for the course. The request was left unchanged.');
            } else {
                flash('success', $result === 'approved' ? 'Enrollment approved and learner notified.' : 'Enrollment request declined and learner notified.');
            }
        } else {
            http_response_code(404);
            echo 'Page not found.';
            exit;
        }
    } catch (InvalidArgumentException $exception) {
        flash('error', $exception->getMessage());
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23505') {
            flash('error', 'A course with that title already exists. Use a distinct title and try again.');
        } else {
            error_log('DAAN course management database operation failed: ' . $exception->getMessage());
            flash('error', 'The course operation could not be completed. Please try again.');
        }
    } catch (Throwable $exception) {
        error_log('DAAN course management operation failed: ' . $exception->getMessage());
        flash('error', 'The course operation could not be completed. Please try again.');
    }

    redirect('/course-manager');
}

function handle_course_enrollment_request(): void
{
    AuthMiddleware::requireRegisteredUser();

    if (!verify_csrf_token($_POST['_token'] ?? null)) {
        flash('error', 'Your form session expired. Please try again.');
        redirect('/my-courses');
    }

    try {
        if (!course_management_service()->requestEnrollment(
            require_course_actor_id(),
            $_POST['course_id'] ?? null,
            $_POST['message'] ?? null
        )) {
            flash('error', 'The course is no longer available, your classification is not eligible, or you already have a pending request or enrollment.');
        } else {
            flash('success', 'Your enrollment request was sent to the course manager for review.');
        }
    } catch (InvalidArgumentException $exception) {
        flash('error', $exception->getMessage());
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23505') {
            flash('error', 'An enrollment request already exists for this course.');
        } else {
            error_log('DAAN enrollment request database operation failed: ' . $exception->getMessage());
            flash('error', 'Your enrollment request could not be sent. Please try again.');
        }
    } catch (Throwable $exception) {
        error_log('DAAN course enrollment request failed: ' . $exception->getMessage());
        flash('error', 'Your enrollment request could not be sent. Please try again.');
    }

    redirect('/my-courses');
}