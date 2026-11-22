<div class="daan-learning-materials-page daan-stack">
    <section class="daan-learning-material-stats" aria-label="Learning Materials overview">
        <article class="daan-learning-material-stat">
            <i data-lucide="library" aria-hidden="true"></i>
            <span>Available materials</span>
            <strong><?= e((int) ($learningMaterialsData['stats']['total_materials'] ?? 0)) ?></strong>
        </article>
        <article class="daan-learning-material-stat">
            <i data-lucide="shapes" aria-hidden="true"></i>
            <span>Learning categories</span>
            <strong><?= e((int) ($learningMaterialsData['stats']['available_categories'] ?? 0)) ?></strong>
        </article>
        <article class="daan-learning-material-stat">
            <i data-lucide="circle-check" aria-hidden="true"></i>
            <span>Completed</span>
            <strong><?= e((int) ($learningMaterialsData['stats']['completed_materials'] ?? 0)) ?></strong>
        </article>
        <article class="daan-learning-material-stat">
            <i data-lucide="bookmark" aria-hidden="true"></i>
            <span>Bookmarked</span>
            <strong><?= e((int) ($learningMaterialsData['stats']['bookmarked_materials'] ?? 0)) ?></strong>
        </article>
    </section>

    <section class="daan-card daan-learning-progress-card" aria-labelledby="learning-progress-heading">
        <div>
            <h2 id="learning-progress-heading" class="daan-heading-subsection mb-1">My learning progress</h2>
            <p class="mb-0 text-sm text-daan-text-secondary">
                <?= e((int) ($learningMaterialsData['stats']['completed_materials'] ?? 0)) ?> of
                <?= e((int) ($learningMaterialsData['stats']['total_materials'] ?? 0)) ?> materials completed
            </p>
        </div>
        <div class="daan-learning-progress-track" role="progressbar"
             aria-label="Learning materials progress"
             aria-valuemin="0" aria-valuemax="100"
             aria-valuenow="<?= e($learningMaterialsData['progress_percent']) ?>">
            <span style="width: <?= e((string) $learningMaterialsData['progress_percent']) ?>%"></span>
        </div>
        <strong><?= e(number_format((float) $learningMaterialsData['progress_percent'], 1)) ?>%</strong>
    </section>

    <section aria-labelledby="learning-category-heading">
        <div class="daan-profile-section-heading">
            <div>
                <h2 id="learning-category-heading" class="daan-heading-subsection mb-1">Learning categories</h2>
                <p class="mb-0 text-sm text-daan-text-secondary">Browse resources organized by topic.</p>
            </div>
        </div>
        <div class="daan-learning-category-grid mt-4">
            <?php foreach ($learningMaterialsData['categories'] as $category): ?>
                <?php $isActive = $learningMaterialsData['filters']['category'] === $category['slug']; ?>
                <a class="daan-learning-category-card <?= $isActive ? 'is-active' : '' ?>"
                   href="/learning-materials?<?= e(http_build_query(array_merge(
                       $learningMaterialsData['filters'],
                       ['category' => $category['slug'], 'page' => 1]
                   ), '', '&', PHP_QUERY_RFC3986)) ?>">
                    <i data-lucide="<?= e($category['icon']) ?>" aria-hidden="true"></i>
                    <div>
                        <h3><?= e($category['name']) ?></h3>
                        <p><?= e($category['description']) ?></p>
                        <span><?= e((int) $category['material_count']) ?> material<?= (int) $category['material_count'] === 1 ? '' : 's' ?></span>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="daan-card" aria-labelledby="learning-library-heading">
        <div class="daan-profile-section-heading">
            <div>
                <h2 id="learning-library-heading" class="daan-heading-subsection mb-1">Learning library</h2>
                <p class="mb-0 text-sm text-daan-text-secondary">Search articles and official references.</p>
            </div>
        </div>

        <form class="daan-learning-material-filters" action="/learning-materials" method="get">
            <div class="daan-learning-material-search">
                <label class="form-label" for="learning-material-search">Search</label>
                <input class="form-control" id="learning-material-search" name="q" type="search"
                       maxlength="100" value="<?= e($learningMaterialsData['filters']['q']) ?>"
                       placeholder="Title, description, keyword, or category">
            </div>
            <div>
                <label class="form-label" for="learning-category-filter">Category</label>
                <select class="form-select" id="learning-category-filter" name="category">
                    <option value="">All categories</option>
                    <?php foreach ($learningMaterialsData['categories'] as $category): ?>
                        <option value="<?= e($category['slug']) ?>"
                            <?= $learningMaterialsData['filters']['category'] === $category['slug'] ? 'selected' : '' ?>>
                            <?= e($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label" for="learning-type-filter">Material type</label>
                <select class="form-select" id="learning-type-filter" name="type">
                    <option value="">All types</option>
                    <?php foreach ([
                        'article' => 'Article',
                        'pdf' => 'PDF Document',
                        'image' => 'Image / Infographic',
                        'external' => 'External Reference',
                        'video' => 'Video Resource',
                    ] as $value => $label): ?>
                        <option value="<?= e($value) ?>" <?= $learningMaterialsData['filters']['type'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label" for="learning-status-filter">My materials</label>
                <select class="form-select" id="learning-status-filter" name="status">
                    <option value="all" <?= $learningMaterialsData['filters']['status'] === 'all' ? 'selected' : '' ?>>All materials</option>
                    <option value="completed" <?= $learningMaterialsData['filters']['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                    <option value="bookmarked" <?= $learningMaterialsData['filters']['status'] === 'bookmarked' ? 'selected' : '' ?>>Bookmarked</option>
                </select>
            </div>
            <div>
                <label class="form-label" for="learning-sort">Sort</label>
                <select class="form-select" id="learning-sort" name="sort">
                    <option value="recent" <?= $learningMaterialsData['filters']['sort'] === 'recent' ? 'selected' : '' ?>>Newest</option>
                    <option value="title" <?= $learningMaterialsData['filters']['sort'] === 'title' ? 'selected' : '' ?>>Title</option>
                </select>
            </div>
            <div class="daan-learning-filter-actions">
                <button class="daan-button daan-button-primary" type="submit">Apply filters</button>
                <a class="daan-button daan-button-secondary" href="/learning-materials">Clear</a>
            </div>
        </form>

        <?php if ($learningMaterialsData['materials'] === []): ?>
            <div class="daan-empty-state mt-5">
                <i data-lucide="search-x" aria-hidden="true"></i>
                <h3>No learning materials match these filters</h3>
                <p>Try another search or clear the category and type filters.</p>
                <a class="daan-button daan-button-secondary" href="/learning-materials">Clear filters</a>
            </div>
        <?php else: ?>
            <p class="daan-learning-result-count mt-4">
                <?= e($learningMaterialsData['pagination']['total']) ?> material<?= $learningMaterialsData['pagination']['total'] === 1 ? '' : 's' ?> found
            </p>
            <div class="daan-learning-material-grid">
                <?php foreach ($learningMaterialsData['materials'] as $material): ?>
                    <?php
                    $typeLabels = [
                        'article' => 'Article',
                        'pdf' => 'PDF Document',
                        'image' => 'Image / Infographic',
                        'external' => 'External Reference',
                        'video' => 'Video Resource',
                    ];
                    $typeIcons = [
                        'article' => 'file-text',
                        'pdf' => 'file-down',
                        'image' => 'image',
                        'external' => 'external-link',
                        'video' => 'circle-play',
                    ];
                    ?>
                    <article class="daan-learning-material-card">
                        <div class="daan-learning-material-card-head">
                            <span class="daan-material-type">
                                <i data-lucide="<?= e($typeIcons[$material['material_type']] ?? 'file') ?>" aria-hidden="true"></i>
                                <?= e($typeLabels[$material['material_type']] ?? 'Resource') ?>
                            </span>
                            <?php if ($material['is_completed']): ?>
                                <span class="daan-badge daan-badge-success">Completed</span>
                            <?php elseif ($material['is_bookmarked']): ?>
                                <span class="daan-badge">Bookmarked</span>
                            <?php endif; ?>
                        </div>
                        <p class="daan-learning-category-label"><?= e($material['category_name']) ?></p>
                        <h3><?= e($material['title']) ?></h3>
                        <p class="daan-learning-material-description"><?= e($material['description']) ?></p>
                        <div class="daan-learning-material-meta">
                            <span><i data-lucide="clock-3" aria-hidden="true"></i> <?= e($material['estimated_reading_time']) ?> min</span>
                            <span><?= $material['published_at'] !== null ? e((new DateTimeImmutable((string) $material['published_at']))->format('M j, Y')) : e((new DateTimeImmutable((string) $material['updated_at']))->format('M j, Y')) ?></span>
                        </div>
                        <div class="daan-learning-material-card-actions">
                            <a class="daan-button daan-button-primary"
                               href="/learning-material/view?slug=<?= e(rawurlencode($material['slug'])) ?>">View material</a>
                            <form action="/learning-materials/action" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="intent" value="toggle_bookmark">
                                <input type="hidden" name="material_id" value="<?= e($material['id']) ?>">
                                <input type="hidden" name="slug" value="<?= e($material['slug']) ?>">
                                <input type="hidden" name="bookmarked" value="<?= $material['is_bookmarked'] ? 'false' : 'true' ?>">
                                <button class="daan-icon-button" type="submit"
                                        title="<?= $material['is_bookmarked'] ? 'Remove bookmark' : 'Bookmark material' ?>"
                                        aria-label="<?= $material['is_bookmarked'] ? 'Remove bookmark' : 'Bookmark material' ?>">
                                    <i data-lucide="bookmark<?= $material['is_bookmarked'] ? '-check' : '' ?>" aria-hidden="true"></i>
                                </button>
                            </form>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($learningMaterialsData['pagination']['total_pages'] > 1): ?>
                <nav class="daan-learning-pagination" aria-label="Learning material pages">
                    <?php
                    $query = $learningMaterialsData['filters'];
                    $query['page'] = $learningMaterialsData['pagination']['page'] - 1;
                    ?>
                    <?php if ($learningMaterialsData['pagination']['page'] > 1): ?>
                        <a class="daan-button daan-button-secondary" href="/learning-materials?<?= e(http_build_query($query, '', '&', PHP_QUERY_RFC3986)) ?>">Previous</a>
                    <?php endif; ?>
                    <span>Page <?= e($learningMaterialsData['pagination']['page']) ?> of <?= e($learningMaterialsData['pagination']['total_pages']) ?></span>
                    <?php
                    $query['page'] = $learningMaterialsData['pagination']['page'] + 1;
                    ?>
                    <?php if ($learningMaterialsData['pagination']['page'] < $learningMaterialsData['pagination']['total_pages']): ?>
                        <a class="daan-button daan-button-secondary" href="/learning-materials?<?= e(http_build_query($query, '', '&', PHP_QUERY_RFC3986)) ?>">Next</a>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <?php if ($learningMaterialsData['recent'] !== []): ?>
        <section class="daan-card" aria-labelledby="recent-materials-heading">
            <h2 id="recent-materials-heading" class="daan-heading-subsection mb-3">Recently added</h2>
            <div class="daan-recent-material-list">
                <?php foreach ($learningMaterialsData['recent'] as $material): ?>
                    <a href="/learning-material/view?slug=<?= e(rawurlencode($material['slug'])) ?>">
                        <span><?= e($material['title']) ?></span>
                        <small><?= e($material['category_name']) ?></small>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>
</div>
