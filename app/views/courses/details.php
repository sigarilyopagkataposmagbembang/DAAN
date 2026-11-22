<?php
$course = $courseDetail['course'];
?>
<div class="daan-course-detail daan-stack">
    <a class="daan-text-link" href="/my-courses">&larr; Back to My Courses</a>
    <section class="daan-card">
        <div class="daan-course-detail-header">
            <div class="daan-course-placeholder daan-course-placeholder-large" aria-hidden="true">
                <i data-lucide="book-open-check"></i>
            </div>
            <div class="daan-course-detail-heading">
                <div class="daan-course-tags">
                    <?php if (!empty($course['category'])): ?>
                        <span class="daan-badge daan-badge-primary"><?= e($course['category']) ?></span>
                    <?php endif; ?>
                    <span class="daan-badge <?= $course['learning_status'] === 'completed' ? 'daan-badge-success' : 'daan-badge-primary' ?>">
                        <?= e(ucfirst(str_replace('_', ' ', $course['learning_status']))) ?>
                    </span>
                </div>
                <h2 class="daan-heading-subsection mt-3"><?= e($course['title']) ?></h2>
                <p class="mt-2 text-daan-text-secondary"><?= e($course['summary']) ?></p>
            </div>
        </div>

        <?php if ($course['course_status'] !== 'published'): ?>
            <div class="daan-alert daan-alert-warning mt-5" role="status">
                This course is no longer available. Its learning materials cannot be opened.
            </div>
        <?php else: ?>
            <dl class="daan-course-detail-facts mt-5">
                <div>
                    <dt>Category</dt>
                    <dd><?= e($course['category'] ?: 'Not categorized') ?></dd>
                </div>
                <div>
                    <dt>Applicable driver classifications</dt>
                    <dd><?= e($course['classification_names'] ?: 'All classifications') ?></dd>
                </div>
                <div>
                    <dt>Estimated duration</dt>
                    <dd>
                        <?php if ($course['duration_minutes'] !== null): ?>
                            <?php $durationMinutes = (int) $course['duration_minutes']; ?>
                            <?= e((string) $durationMinutes) ?> minutes
                        <?php else: ?>
                            Not specified
                        <?php endif; ?>
                    </dd>
                </div>
                <div>
                    <dt>Lessons</dt>
                    <dd><?= e($course['total_lessons']) ?> published lessons</dd>
                </div>
                <?php if ($course['enrolled_at'] !== null): ?>
                    <div>
                        <dt>Enrolled</dt>
                        <dd><?= e((new DateTimeImmutable((string) $course['enrolled_at']))->format('F j, Y')) ?></dd>
                    </div>
                <?php endif; ?>
            </dl>

            <?php if ($course['progress_percent'] !== null && $course['enrollment_status'] !== null): ?>
                <div class="daan-course-progress-block mt-5">
                    <div class="daan-course-progress-label">
                        <span>Your progress</span>
                        <strong><?= e(number_format((float) $course['progress_percent'], 1)) ?>%</strong>
                    </div>
                    <div class="daan-course-progress" role="progressbar" aria-label="Course progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= e($course['progress_percent']) ?>">
                        <span style="width: <?= e((string) $course['progress_percent']) ?>%"></span>
                    </div>
                    <p class="daan-course-progress-caption"><?= e($course['completed_lessons']) ?> of <?= e($course['total_lessons']) ?> lessons complete &middot; <?= e($course['remaining_lessons']) ?> remaining</p>
                </div>
            <?php elseif ($course['enrollment_status'] !== null): ?>
                <p class="daan-course-unavailable-note mt-4">Progress is unavailable until published lessons are added.</p>
            <?php endif; ?>

            <div class="daan-course-enrollment-action mt-5">
                <?php if ($course['can_enroll']): ?>
                    <form action="/courses/enroll" method="post" data-confirm-enrollment data-course-title="<?= e($course['title']) ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="course_id" value="<?= e($course['id']) ?>">
                        <button class="daan-button daan-button-primary" type="submit">Enroll in this course</button>
                    </form>
                <?php elseif (in_array($course['enrollment_status'], ['active', 'completed'], true)): ?>
                    <?php if ($course['continue_lesson_id'] !== null): ?>
                        <a class="daan-button daan-button-primary" href="/learn?lesson=<?= e(rawurlencode($course['continue_lesson_id'])) ?>">
                            <?= $course['learning_status'] === 'completed' ? 'Review course' : 'Continue learning' ?>
                        </a>
                    <?php else: ?>
                        <p class="daan-empty-copy">Learning materials are not available yet.</p>
                    <?php endif; ?>
                <?php elseif ($course['enrollment_status'] === 'withdrawn'): ?>
                    <p class="daan-alert daan-alert-warning" role="status">A previous enrollment for this course was withdrawn. Contact support if you need to re-enroll.</p>
                <?php elseif (!$course['driver_eligible']): ?>
                    <p class="daan-alert daan-alert-warning" role="status">
                        Your driver classification does not match this course. Review your <a href="/profile">driver profile</a> for eligibility.
                    </p>
                <?php else: ?>
                    <p class="daan-empty-copy">Enrollment is not currently available for this course.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </section>

    <?php if ($course['course_status'] === 'published'): ?>
        <section class="daan-card" aria-labelledby="course-description-heading">
            <h2 id="course-description-heading" class="daan-heading-subsection">About this course</h2>
            <div class="daan-course-reading-text"><?= nl2br(e($course['description'] ?: $course['summary'])) ?></div>

            <?php if (!empty($course['learning_objectives'])): ?>
                <h3 class="daan-course-section-title">Learning objectives</h3>
                <div class="daan-course-reading-text"><?= nl2br(e($course['learning_objectives'])) ?></div>
            <?php endif; ?>

            <?php if (!empty($course['requirements'])): ?>
                <h3 class="daan-course-section-title">Requirements</h3>
                <div class="daan-course-reading-text"><?= nl2br(e($course['requirements'])) ?></div>
            <?php endif; ?>
        </section>

        <section class="daan-card" aria-labelledby="course-outline-heading">
            <div class="daan-profile-section-heading">
                <div>
                    <h2 id="course-outline-heading" class="daan-heading-subsection mb-1">Course modules</h2>
                    <p class="mb-0 text-sm text-daan-text-secondary"><?= e(count($courseDetail['modules'])) ?> published modules &middot; <?= e($course['total_lessons']) ?> published lessons</p>
                </div>
            </div>
            <?php if ($courseDetail['modules'] === []): ?>
                <p class="daan-empty-copy mt-4">Course modules are not available yet.</p>
            <?php else: ?>
                <ol class="daan-course-outline mt-4">
                    <?php foreach ($courseDetail['modules'] as $index => $module): ?>
                        <li>
                            <span class="daan-course-outline-number"><?= e($index + 1) ?></span>
                            <span class="daan-course-outline-content">
                                <strong><?= e($module['title']) ?></strong>
                                <span><?= e($module['lesson_count']) ?> published lessons</span>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
