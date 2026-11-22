<div class="daan-dashboard-grid daan-dashboard-grid-3">
    <?php foreach ([
        ['users', 'User management', 'Review and manage registered accounts.'],
        ['book-open', 'Course management', 'Prepare courses and learning modules.'],
        ['clipboard-check', 'Assessment management', 'Manage assessments, questions, and answer choices.'],
        ['file-text', 'Content management', 'Maintain public information and knowledge-base articles.'],
        ['chart-no-axes-column-increasing', 'Analytics', 'A future home for platform activity and learning reports.'],
    ] as [$icon, $heading, $copy]): ?>
        <article class="dashboard-card">
            <i data-lucide="<?= e($icon) ?>" class="h-6 w-6 text-daan-blue"></i>
            <h2 class="mt-4 font-semibold text-daan-ink"><?= e($heading) ?></h2>
            <p class="mt-2 text-sm leading-6 text-slate-600"><?= e($copy) ?></p>
            <p class="mt-4 text-xs font-medium uppercase tracking-wide text-slate-400">Foundation only</p>
        </article>
    <?php endforeach; ?>
</div>
