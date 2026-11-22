<div class="daan-courses-page daan-stack">
    <section class="daan-course-stat-grid" aria-label="Course overview">
        <article class="daan-course-stat">
            <span>Enrolled courses</span>
            <strong><?= e($coursesData['stats']['enrolled']) ?></strong>
        </article>
        <article class="daan-course-stat">
            <span>In progress</span>
            <strong><?= e($coursesData['stats']['in_progress']) ?></strong>
        </article>
        <article class="daan-course-stat">
            <span>Completed</span>
            <strong><?= e($coursesData['stats']['completed']) ?></strong>
        </article>
        <article class="daan-course-stat">
            <span>Available to enroll</span>
            <strong><?= e($coursesData['stats']['available']) ?></strong>
        </article>
    </section>

    <section class="daan-card" aria-labelledby="course-collection-heading">
        <div class="daan-profile-section-heading">
            <div>
                <h2 id="course-collection-heading" class="daan-heading-subsection mb-1">Course collection</h2>
                <p class="mb-0 text-sm text-daan-text-secondary">Published courses and your enrollment progress.</p>
            </div>
        </div>

        <form class="daan-course-filters" action="/my-courses" method="get">
            <div class="daan-course-search">
                <label class="form-label" for="course-search">Search by course title</label>
                <input class="form-control" id="course-search" name="q" type="search" maxlength="100" value="<?= e($coursesData['filters']['q']) ?>" placeholder="Search courses">
            </div>
            <div>
                <label class="form-label" for="course-category-filter">Category</label>
                <select class="form-select" id="course-category-filter" name="category">
                    <option value="">All categories</option>
                    <?php foreach ($coursesData['categories'] as $category): ?>
                        <option value="<?= e($category) ?>" <?= $coursesData['filters']['category'] === $category ? 'selected' : '' ?>><?= e($category) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label" for="course-classification-filter">Driver classification</label>
                <select class="form-select" id="course-classification-filter" name="classification">
                    <option value="">All classifications</option>
                    <?php foreach ($coursesData['classifications'] as $classification): ?>
                        <option value="<?= e($classification['code']) ?>" <?= $coursesData['filters']['classification'] === $classification['code'] ? 'selected' : '' ?>><?= e($classification['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label" for="course-status-filter">Enrollment status</label>
                <select class="form-select" id="course-status-filter" name="status">
                    <?php foreach ([
                        'all' => 'All courses',
                        'available' => 'Available to enroll',
                        'not_enrolled' => 'Not enrolled',
                        'enrolled' => 'Enrolled',
                        'in_progress' => 'In progress',
                        'completed' => 'Completed',
                        'withdrawn' => 'Withdrawn',
                        'unavailable' => 'Unavailable',
                    ] as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $coursesData['filters']['status'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label" for="course-sort">Sort by</label>
                <select class="form-select" id="course-sort" name="sort">
                    <?php foreach ([
                        'recent_enrolled' => 'Recently enrolled',
                        'title' => 'Course title',
                        'progress' => 'Progress',
                    ] as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $coursesData['filters']['sort'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="daan-course-filter-actions">
                <button class="daan-button daan-button-primary" type="submit">Apply filters</button>
                <a class="daan-button daan-button-secondary" href="/my-courses">Clear</a>
            </div>
        </form>

        <?php if ($coursesData['courses'] === []): ?>
            <div class="daan-empty-state mt-5">
                <i data-lucide="library-big" aria-hidden="true"></i>
                <?php if ($coursesData['all_course_count'] === 0): ?>
                    <h3>No courses are available yet</h3>
                    <p>Published courses will appear here when they are added to DAAN.</p>
                <?php else: ?>
                    <h3>No courses match these filters</h3>
                    <p>Try a different search or clear some filters.</p>
                    <a class="daan-button daan-button-secondary" href="/my-courses">Clear filters</a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <p class="daan-course-result-count"><?= e(count($coursesData['courses'])) ?> course<?= count($coursesData['courses']) === 1 ? '' : 's' ?> shown</p>
            <div class="daan-course-grid">
                <?php foreach ($coursesData['courses'] as $course): ?>
                    <?php require DAAN_ROOT . '/app/views/courses/_course_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <section class="daan-card" aria-labelledby="completed-courses-heading">
        <div class="daan-profile-section-heading">
            <div>
                <h2 id="completed-courses-heading" class="daan-heading-subsection mb-1">Completed courses</h2>
                <p class="mb-0 text-sm text-daan-text-secondary">Courses are completed only after all published lessons are marked complete.</p>
            </div>
        </div>
        <?php if ($coursesData['completed_courses'] === []): ?>
            <p class="daan-empty-copy mt-4">Completed courses will appear here after you finish all required lessons.</p>
        <?php else: ?>
            <div class="daan-course-table-wrap mt-4">
                <table class="daan-course-table">
                    <thead>
                        <tr>
                            <th scope="col">Course</th>
                            <th scope="col">Completion date</th>
                            <th scope="col">Progress</th>
                            <th scope="col"><span class="daan-visually-hidden">Course link</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($coursesData['completed_courses'] as $course): ?>
                            <tr>
                                <td>
                                    <strong><?= e($course['title']) ?></strong>
                                    <span><?= e($course['summary']) ?></span>
                                </td>
                                <td><?= $course['completed_at'] !== null ? e((new DateTimeImmutable((string) $course['completed_at']))->format('M j, Y')) : '—' ?></td>
                                <td><?= $course['progress_percent'] !== null ? e(number_format((float) $course['progress_percent'], 1)) . '%' : 'Unavailable' ?></td>
                                <td><a class="daan-text-link" href="/course?slug=<?= e(rawurlencode($course['slug'])) ?>">View course</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="daan-card" aria-labelledby="learning-activity-heading">
        <div class="daan-profile-section-heading">
            <div>
                <h2 id="learning-activity-heading" class="daan-heading-subsection mb-1">My learning activity</h2>
                <p class="mb-0 text-sm text-daan-text-secondary">Recent activity recorded from your course enrollments and lesson visits.</p>
            </div>
        </div>
        <?php
        $activity = $coursesData['activity'];
        $hasActivity = $activity['recent_access'] !== []
            || $activity['completed_lessons'] !== []
            || $activity['recent_enrollments'] !== []
            || $activity['completed_courses'] !== [];
        ?>
        <?php if (!$hasActivity): ?>
            <div class="daan-empty-state mt-4">
                <i data-lucide="map" aria-hidden="true"></i>
                <h3>No learning activity yet</h3>
                <p>Explore published courses above to get started. Your activity will appear here when recorded.</p>
            </div>
        <?php else: ?>
            <div class="daan-activity-grid mt-4">
                <section class="daan-activity-panel" aria-labelledby="recent-access-heading">
                    <h3 id="recent-access-heading">Recently accessed courses</h3>
                    <?php if ($activity['recent_access'] === []): ?>
                        <p class="daan-empty-copy">No course lessons have been opened yet.</p>
                    <?php else: ?>
                        <ul>
                            <?php foreach ($activity['recent_access'] as $item): ?>
                                <li>
                                    <a href="/learn?lesson=<?= e(rawurlencode($item['lesson_id'])) ?>"><?= e($item['course_title']) ?></a>
                                    <span><?= e($item['lesson_title']) ?> &middot; <?= e((new DateTimeImmutable((string) $item['last_accessed_at']))->format('M j, Y')) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>
                <section class="daan-activity-panel" aria-labelledby="recent-lessons-heading">
                    <h3 id="recent-lessons-heading">Recently completed lessons</h3>
                    <?php if ($activity['completed_lessons'] === []): ?>
                        <p class="daan-empty-copy">Completed lessons will appear here.</p>
                    <?php else: ?>
                        <ul>
                            <?php foreach ($activity['completed_lessons'] as $item): ?>
                                <li>
                                    <a href="/course?slug=<?= e(rawurlencode($item['course_slug'])) ?>"><?= e($item['lesson_title']) ?></a>
                                    <span><?= e($item['course_title']) ?> &middot; <?= e((new DateTimeImmutable((string) $item['completed_at']))->format('M j, Y')) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>
                <section class="daan-activity-panel" aria-labelledby="recent-enrollments-heading">
                    <h3 id="recent-enrollments-heading">Recent course enrollments</h3>
                    <?php if ($activity['recent_enrollments'] === []): ?>
                        <p class="daan-empty-copy">Your course enrollments will appear here.</p>
                    <?php else: ?>
                        <ul>
                            <?php foreach ($activity['recent_enrollments'] as $item): ?>
                                <li>
                                    <a href="/course?slug=<?= e(rawurlencode($item['slug'])) ?>"><?= e($item['title']) ?></a>
                                    <span><?= e((new DateTimeImmutable((string) $item['enrolled_at']))->format('M j, Y')) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>
                <section class="daan-activity-panel" aria-labelledby="completion-history-heading">
                    <h3 id="completion-history-heading">Course completion history</h3>
                    <?php if ($activity['completed_courses'] === []): ?>
                        <p class="daan-empty-copy">Your completed courses will appear here.</p>
                    <?php else: ?>
                        <ul>
                            <?php foreach ($activity['completed_courses'] as $item): ?>
                                <li>
                                    <a href="/course?slug=<?= e(rawurlencode($item['slug'])) ?>"><?= e($item['title']) ?></a>
                                    <span><?= e((new DateTimeImmutable((string) $item['completed_at']))->format('M j, Y')) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </section>
            </div>
        <?php endif; ?>
    </section>
</div>
