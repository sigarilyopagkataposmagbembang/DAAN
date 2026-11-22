<?php
$role = $roleDashboardData['role'] ?? '';
$workspaces = [
    'course_manager' => [
        'eyebrow' => 'Course management',
        'title' => 'Build and maintain driver education',
        'copy' => 'Manage course structure, learning modules, and published learning materials.',
        'actions' => [
            ['/my-courses', 'Open course workspace', 'book-open'],
            ['/learning-materials', 'Review learning materials', 'library'],
        ],
    ],
    'driving_instructor' => [
        'eyebrow' => 'Practical driving',
        'title' => 'Support learner driving sessions',
        'copy' => 'Coordinate lesson activity, practical sessions, and learner readiness.',
        'actions' => [
            ['/my-courses', 'View enrolled learners and courses', 'users'],
            ['/learning-materials', 'Share learning resources', 'library'],
        ],
    ],
    'mentor' => [
        'eyebrow' => 'Learner guidance',
        'title' => 'Coach and monitor progress',
        'copy' => 'Help learners interpret resources, practice responsibly, and stay on track.',
        'actions' => [
            ['/learning-materials', 'Recommend learning materials', 'library'],
            ['/practice-exam', 'Review practice examination', 'clipboard-check'],
        ],
    ],
];
$workspace = $workspaces[$role] ?? $workspaces['mentor'];
?>
<div class="daan-role-workspace daan-stack">
    <section class="daan-card">
        <p class="daan-eyebrow"><?= e($workspace['eyebrow']) ?></p>
        <h2 class="daan-heading-subsection mb-2"><?= e($workspace['title']) ?></h2>
        <p class="text-daan-text-secondary mb-0"><?= e($workspace['copy']) ?></p>
    </section>

    <section class="daan-role-action-grid" aria-label="Workspace actions">
        <?php foreach ($workspace['actions'] as [$href, $label, $icon]): ?>
            <a class="daan-role-action-card" href="<?= e($href) ?>">
                <i data-lucide="<?= e($icon) ?>" aria-hidden="true"></i>
                <strong><?= e($label) ?></strong>
                <span>Open workspace &rarr;</span>
            </a>
        <?php endforeach; ?>
        <a class="daan-role-action-card" href="/profile">
            <i data-lucide="user-round" aria-hidden="true"></i>
            <strong>Account profile</strong>
            <span>Manage personal details &rarr;</span>
        </a>
        <a class="daan-role-action-card" href="/ai-assistant">
            <i data-lucide="bot" aria-hidden="true"></i>
            <strong>DAAN AI Assistant</strong>
            <span>Ask a driving question &rarr;</span>
        </a>
    </section>
</div>
