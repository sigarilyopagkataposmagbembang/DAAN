<?php
use Daan\Services\LearningMaterialService;
?>
<div class="daan-learning-material-viewer">
    <a class="daan-text-link" href="/learning-materials">&larr; Back to Learning Materials</a>
    <?php if ($materialData === null): ?>
        <div class="daan-empty-state mt-5">
            <i data-lucide="file-question" aria-hidden="true"></i>
            <h2>Learning material unavailable</h2>
            <p>This resource could not be found or is no longer published.</p>
            <a class="daan-button daan-button-secondary" href="/learning-materials">Return to library</a>
        </div>
    <?php else: ?>
        <?php
        $material = $materialData['material'];
        $adjacent = $materialData['adjacent'];
        $typeLabels = [
            'article' => 'Article',
            'pdf' => 'PDF Document',
            'image' => 'Image / Infographic',
            'external' => 'External Reference',
            'video' => 'Video Resource',
        ];
        ?>
        <article class="daan-learning-material-document">
            <header class="daan-learning-material-viewer-header">
                <div>
                    <p class="daan-eyebrow"><?= e($material['category_name']) ?> &middot; <?= e($typeLabels[$material['material_type']] ?? 'Resource') ?></p>
                    <h1><?= e($material['title']) ?></h1>
                    <p class="daan-learning-viewer-summary"><?= e($material['description']) ?></p>
                    <div class="daan-learning-material-meta">
                        <span><i data-lucide="clock-3" aria-hidden="true"></i> <?= e($material['estimated_reading_time']) ?> min read</span>
                        <?php if ($material['published_at'] !== null): ?>
                            <span>Published <?= e((new DateTimeImmutable((string) $material['published_at']))->format('M j, Y')) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <form action="/learning-materials/action" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="intent" value="toggle_bookmark">
                    <input type="hidden" name="material_id" value="<?= e($material['id']) ?>">
                    <input type="hidden" name="slug" value="<?= e($material['slug']) ?>">
                    <input type="hidden" name="bookmarked" value="<?= $material['is_bookmarked'] ? 'false' : 'true' ?>">
                    <button class="daan-button <?= $material['is_bookmarked'] ? 'daan-button-secondary' : 'daan-button-outline' ?>" type="submit">
                        <i data-lucide="bookmark<?= $material['is_bookmarked'] ? '-check' : '' ?>" aria-hidden="true"></i>
                        <?= $material['is_bookmarked'] ? 'Bookmarked' : 'Bookmark' ?>
                    </button>
                </form>
            </header>

            <section class="daan-learning-viewer-content">
                <?php if ($material['material_type'] === 'article'): ?>
                    <?= LearningMaterialService::sanitizeContent((string) $material['content']) ?>
                <?php elseif ($material['material_type'] === 'pdf'): ?>
                    <?php if (!empty($material['resource_url']) && preg_match('/^https?:\\/\\//i', (string) $material['resource_url'])): ?>
                        <iframe class="daan-learning-pdf-viewer" src="<?= e($material['resource_url']) ?>" title="<?= e($material['title']) ?>"></iframe>
                        <a class="daan-button daan-button-secondary" href="<?= e($material['resource_url']) ?>" target="_blank" rel="noopener noreferrer">Download / open PDF</a>
                    <?php else: ?>
                        <p class="daan-empty-copy">The PDF resource is not currently available.</p>
                    <?php endif; ?>
                <?php elseif ($material['material_type'] === 'image'): ?>
                    <?php if (!empty($material['resource_url']) && preg_match('/^https?:\\/\\//i', (string) $material['resource_url'])): ?>
                        <a href="<?= e($material['resource_url']) ?>" target="_blank" rel="noopener noreferrer">
                            <img class="daan-learning-infographic" src="<?= e($material['resource_url']) ?>" alt="<?= e($material['title']) ?>">
                        </a>
                    <?php else: ?>
                        <p class="daan-empty-copy">The infographic is not currently available.</p>
                    <?php endif; ?>
                <?php elseif ($material['material_type'] === 'external'): ?>
                    <?php if (!empty($material['resource_url']) && preg_match('/^https?:\\/\\//i', (string) $material['resource_url'])): ?>
                        <div class="daan-info-panel">
                            <h2>Official external resource</h2>
                            <p><?= LearningMaterialService::sanitizeContent((string) $material['content']) ?></p>
                            <a class="daan-button daan-button-primary" href="<?= e($material['resource_url']) ?>" target="_blank" rel="noopener noreferrer">
                                Open official resource
                                <i data-lucide="external-link" aria-hidden="true"></i>
                            </a>
                        </div>
                    <?php else: ?>
                        <p class="daan-empty-copy">The external resource is not currently available.</p>
                    <?php endif; ?>
                <?php elseif ($material['material_type'] === 'video'): ?>
                    <?php
                    $videoUrl = (string) ($material['resource_url'] ?? '');
                    $embedUrl = null;
                    if (preg_match('/(?:youtube\\.com\\/watch\\?v=|youtu\\.be\\/)([A-Za-z0-9_-]{6,})/', $videoUrl, $matches)) {
                        $embedUrl = 'https://www.youtube-nocookie.com/embed/' . rawurlencode($matches[1]);
                    }
                    ?>
                    <?php if ($embedUrl !== null): ?>
                        <div class="daan-learning-video">
                            <iframe src="<?= e($embedUrl) ?>" title="<?= e($material['title']) ?>" allowfullscreen></iframe>
                        </div>
                    <?php elseif (preg_match('/^https?:\\/\\//i', $videoUrl)): ?>
                        <a class="daan-button daan-button-primary" href="<?= e($videoUrl) ?>" target="_blank" rel="noopener noreferrer">Open video resource</a>
                    <?php endif; ?>
                    <?= LearningMaterialService::sanitizeContent((string) $material['content']) ?>
                <?php endif; ?>
            </section>

            <footer class="daan-learning-viewer-footer">
                <?php if (!empty($adjacent['previous_slug'])): ?>
                    <a class="daan-button daan-button-secondary" href="/learning-material/view?slug=<?= e(rawurlencode($adjacent['previous_slug'])) ?>">
                        &larr; Previous
                    </a>
                <?php else: ?>
                    <span></span>
                <?php endif; ?>

                <?php if ($material['is_completed']): ?>
                    <span class="daan-badge daan-badge-success">Completed</span>
                <?php else: ?>
                    <form action="/learning-materials/action" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="intent" value="complete">
                        <input type="hidden" name="material_id" value="<?= e($material['id']) ?>">
                        <input type="hidden" name="slug" value="<?= e($material['slug']) ?>">
                        <button class="daan-button daan-button-primary" type="submit">Mark as completed</button>
                    </form>
                <?php endif; ?>

                <?php if (!empty($adjacent['next_slug'])): ?>
                    <a class="daan-button daan-button-secondary" href="/learning-material/view?slug=<?= e(rawurlencode($adjacent['next_slug'])) ?>">
                        Next &rarr;
                    </a>
                <?php else: ?>
                    <a class="daan-button daan-button-secondary" href="/learning-materials">Back to library</a>
                <?php endif; ?>
            </footer>
        </article>
    <?php endif; ?>
</div>
