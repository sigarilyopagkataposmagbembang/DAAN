<?php
$course = $learningSpace['course'];
$lesson = $learningSpace['lesson'];
$lessonHasContent = preg_match('/\S/u', (string) $lesson['lesson_content']) === 1;
?>
<div class="daan-learning-space">
    <header class="daan-learning-header">
        <a class="daan-text-link" href="/my-courses">&larr; My Courses</a>
        <div class="daan-learning-course-summary">
            <div>
                <p class="daan-eyebrow"><?= e($course['title']) ?></p>
                <h2 class="daan-heading-subsection"><?= e($lesson['lesson_title']) ?></h2>
            </div>
            <?php if ($course['progress_percent'] !== null): ?>
                <div class="daan-learning-progress">
                    <span><?= e($course['completed_lessons']) ?> / <?= e($course['total_lessons']) ?> lessons</span>
                    <strong><?= e(number_format((float) $course['progress_percent'], 1)) ?>%</strong>
                    <div class="daan-course-progress" role="progressbar" aria-label="Course progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= e($course['progress_percent']) ?>">
                        <span style="width: <?= e((string) $course['progress_percent']) ?>%"></span>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </header>

    <div class="daan-learning-layout">
        <aside class="daan-learning-sidebar" aria-label="Course lessons">
            <h3><?= e($course['title']) ?></h3>
            <nav>
                <?php foreach ($learningSpace['modules'] as $module): ?>
                    <section class="daan-learning-module">
                        <h4><?= e($module['title']) ?></h4>
                        <ul>
                            <?php foreach ($module['lessons'] as $moduleLesson): ?>
                                <?php $isCurrentLesson = $moduleLesson['lesson_id'] === $lesson['lesson_id']; ?>
                                <li>
                                    <a class="<?= $isCurrentLesson ? 'is-current' : '' ?>" href="/learn?lesson=<?= e(rawurlencode($moduleLesson['lesson_id'])) ?>" <?= $isCurrentLesson ? 'aria-current="page"' : '' ?>>
                                        <span class="daan-lesson-indicator" aria-hidden="true">
                                            <i data-lucide="<?= $moduleLesson['is_completed'] ? 'circle-check' : ($isCurrentLesson ? 'play' : 'circle') ?>"></i>
                                        </span>
                                        <span><?= e($moduleLesson['lesson_title']) ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                <?php endforeach; ?>
            </nav>
        </aside>

        <section class="daan-learning-main">
            <article class="daan-learning-lesson">
                <p class="daan-eyebrow"><?= e($lesson['module_title']) ?></p>
                <h1><?= e($lesson['lesson_title']) ?></h1>
                <?php if (!empty($lesson['lesson_summary'])): ?>
                    <p class="daan-learning-lesson-summary"><?= e($lesson['lesson_summary']) ?></p>
                <?php endif; ?>
                <div class="daan-learning-content">
                    <?php if ($lessonHasContent): ?>
                        <?= nl2br(e($lesson['lesson_content'])) ?>
                    <?php else: ?>
                        <div class="daan-empty-state">
                            <i data-lucide="file-question" aria-hidden="true"></i>
                            <h2>Lesson content is not available</h2>
                            <p>This lesson cannot be completed until learning content is published.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="daan-lesson-actions">
                    <?php if ($learningSpace['previous_lesson_id'] !== null): ?>
                        <a class="daan-button daan-button-secondary" href="/learn?lesson=<?= e(rawurlencode($learningSpace['previous_lesson_id'])) ?>">Previous lesson</a>
                    <?php else: ?>
                        <span></span>
                    <?php endif; ?>

                    <?php if ($lesson['is_completed']): ?>
                        <span class="daan-badge daan-badge-success">Lesson completed</span>
                    <?php elseif ($lessonHasContent): ?>
                        <form action="/lessons/complete" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="lesson_id" value="<?= e($lesson['lesson_id']) ?>">
                            <button class="daan-button daan-button-primary" type="submit">Mark as complete</button>
                        </form>
                    <?php else: ?>
                        <span class="daan-course-unavailable-note">Completion is unavailable</span>
                    <?php endif; ?>

                    <?php if ($learningSpace['next_lesson_id'] !== null): ?>
                        <a class="daan-button daan-button-secondary" href="/learn?lesson=<?= e(rawurlencode($learningSpace['next_lesson_id'])) ?>">Next lesson</a>
                    <?php else: ?>
                        <a class="daan-button daan-button-secondary" href="/my-courses">Back to My Courses</a>
                    <?php endif; ?>
                </div>
            </article>
        </section>
    </div>
</div>
