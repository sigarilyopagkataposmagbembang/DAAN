<?php
$courseStatusLabels = [
    'not_enrolled' => 'Not enrolled',
    'enrolled' => 'Enrolled',
    'in_progress' => 'In progress',
    'completed' => 'Completed',
    'unavailable' => 'Unavailable',
    'withdrawn' => 'Enrollment withdrawn',
];
$courseStatusClass = match ($course['learning_status']) {
    'completed' => 'daan-badge-success',
    'in_progress' => 'daan-badge-primary',
    'unavailable', 'withdrawn' => 'daan-badge-warning',
    default => 'daan-badge-primary',
};
?>
<article class="daan-course-card">
    <div class="daan-course-placeholder" aria-hidden="true">
        <i data-lucide="book-open-check"></i>
    </div>
    <div class="daan-course-card-body">
        <div class="daan-course-card-heading">
            <div class="daan-course-tags">
                <?php if (!empty($course['category'])): ?>
                    <span class="daan-badge daan-badge-primary"><?= e($course['category']) ?></span>
                <?php endif; ?>
                <span class="daan-badge <?= $courseStatusClass ?>"><?= e($courseStatusLabels[$course['learning_status']] ?? 'Not enrolled') ?></span>
            </div>
            <h3 class="daan-course-title"><?= e($course['title']) ?></h3>
            <p class="daan-course-summary"><?= e($course['summary']) ?></p>
        </div>

        <dl class="daan-course-facts">
            <div>
                <dt>Driver classification</dt>
                <dd><?= e($course['classification_names'] ?: 'All classifications') ?></dd>
            </div>
            <div>
                <dt>Duration</dt>
                <dd>
                    <?php if ($course['duration_minutes'] !== null): ?>
                        <?php $durationMinutes = (int) $course['duration_minutes']; ?>
                        <?= $durationMinutes >= 60 ? e((string) intdiv($durationMinutes, 60) . ' hr' . (intdiv($durationMinutes, 60) === 1 ? '' : 's')) : '' ?>
                        <?= $durationMinutes % 60 > 0 ? e((string) ($durationMinutes % 60) . ' min') : '' ?>
                    <?php else: ?>
                        Not specified
                    <?php endif; ?>
                </dd>
            </div>
            <?php if ($course['enrolled_at'] !== null): ?>
                <div>
                    <dt>Enrolled</dt>
                    <dd><?= e((new DateTimeImmutable((string) $course['enrolled_at']))->format('M j, Y')) ?></dd>
                </div>
            <?php endif; ?>
        </dl>

        <?php if ($course['total_lessons'] > 0 && $course['enrollment_status'] !== null): ?>
            <div class="daan-course-progress-block">
                <div class="daan-course-progress-label">
                    <span>Course progress</span>
                    <strong><?= e(number_format((float) $course['progress_percent'], 1)) ?>%</strong>
                </div>
                <div class="daan-course-progress" role="progressbar" aria-label="<?= e($course['title']) ?> progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= e($course['progress_percent']) ?>">
                    <span style="width: <?= e((string) $course['progress_percent']) ?>%"></span>
                </div>
                <p class="daan-course-progress-caption"><?= e($course['completed_lessons']) ?> of <?= e($course['total_lessons']) ?> lessons complete &middot; <?= e($course['remaining_lessons']) ?> remaining</p>
            </div>
        <?php elseif ($course['enrollment_status'] !== null): ?>
            <p class="daan-course-unavailable-note">Progress is unavailable until published lessons are added.</p>
        <?php else: ?>
            <p class="daan-course-unavailable-note"><?= e($course['total_lessons']) ?> published lessons</p>
        <?php endif; ?>

        <div class="daan-course-actions">
            <a class="daan-button daan-button-secondary" href="/course?slug=<?= e(rawurlencode($course['slug'])) ?>">View course</a>
            <?php if (in_array($course['learning_status'], ['enrolled', 'in_progress', 'completed'], true)): ?>
                <?php if ($course['course_status'] === 'published' && $course['continue_lesson_id'] !== null): ?>
                    <a class="daan-button daan-button-primary" href="/learn?lesson=<?= e(rawurlencode($course['continue_lesson_id'])) ?>">
                        <?= $course['learning_status'] === 'completed' ? 'Review course' : 'Continue learning' ?>
                    </a>
                <?php elseif ($course['course_status'] !== 'published'): ?>
                    <span class="daan-course-unavailable-note">Course materials are no longer available.</span>
                <?php else: ?>
                    <span class="daan-course-unavailable-note">Learning materials are not available yet.</span>
                <?php endif; ?>
            <?php elseif ($course['can_enroll']): ?>
                <form action="/courses/enroll" method="post" data-confirm-enrollment data-course-title="<?= e($course['title']) ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="course_id" value="<?= e($course['id']) ?>">
                    <button class="daan-button daan-button-primary" type="submit">Enroll</button>
                </form>
            <?php elseif ($course['learning_status'] === 'withdrawn'): ?>
                <span class="daan-course-unavailable-note">Contact support to restore this enrollment.</span>
            <?php elseif ($course['learning_status'] === 'unavailable'): ?>
                <span class="daan-course-unavailable-note">This course is no longer published.</span>
            <?php elseif (!$course['driver_eligible']): ?>
                <span class="daan-course-unavailable-note">Not eligible for your driver classification.</span>
            <?php elseif ($course['course_status'] === 'published'): ?>
                <span class="daan-course-unavailable-note">Enrollment is not available.</span>
            <?php endif; ?>
        </div>
    </div>
</article>
