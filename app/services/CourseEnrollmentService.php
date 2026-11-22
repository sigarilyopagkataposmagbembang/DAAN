<?php

declare(strict_types=1);

namespace Daan\Services;

use Daan\Repositories\CourseRepository;
use InvalidArgumentException;

final class CourseEnrollmentService
{
    public function __construct(private readonly CourseRepository $courses)
    {
    }

    public function enroll(string $userId, mixed $courseId): void
    {
        if (
            !is_string($courseId)
            || !preg_match('/\A[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/i', $courseId)
        ) {
            throw new InvalidArgumentException('Choose a valid course.');
        }
        $courseId = strtolower($courseId);

        $classificationId = $this->courses->findUserClassificationId($userId);
        $course = $this->courses->findCourseById($userId, $classificationId, $courseId);
        if ($course === null) {
            throw new InvalidArgumentException('This course is no longer available.');
        }

        $this->assertEnrollmentAllowed($course);
        if (!$this->courses->createEnrollment($userId, $courseId)) {
            $latestCourse = $this->courses->findCourseById($userId, $classificationId, $courseId);
            if ($latestCourse === null) {
                throw new InvalidArgumentException('This course is no longer available.');
            }
            $this->assertEnrollmentAllowed($latestCourse);
            throw new InvalidArgumentException('The course could not be enrolled in. Refresh the page and try again.');
        }
    }

    private function assertEnrollmentAllowed(array $course): void
    {
        if (in_array($course['enrollment_status'], ['active', 'completed'], true)) {
            throw new InvalidArgumentException('You are already enrolled in this course.');
        }
        if ($course['enrollment_status'] === 'withdrawn') {
            throw new InvalidArgumentException('A previous enrollment for this course was withdrawn. Contact support if you need to re-enroll.');
        }
        if (
            $course['course_status'] !== 'published'
            || !$this->databaseBoolean($course['enrollment_enabled'])
        ) {
            throw new InvalidArgumentException('Enrollment for this course is currently unavailable.');
        }
        if (!$this->databaseBoolean($course['driver_eligible'])) {
            throw new InvalidArgumentException('Your driver classification is not eligible for this course. Update your classification in your profile or choose another course.');
        }
        if (!$this->databaseBoolean($course['can_enroll'])) {
            throw new InvalidArgumentException('This course is not available for enrollment.');
        }
    }

    private function databaseBoolean(mixed $value): bool
    {
        return in_array($value, [true, 1, '1', 't', 'true'], true);
    }
}
