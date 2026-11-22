<section class="daan-container-narrow daan-page-section">
    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-wide text-daan-blue">DAAN information</p>
        <h1 class="mt-2 text-3xl font-semibold tracking-tight text-daan-ink"><?= e($title) ?></h1>
        <p class="mt-4 text-lg leading-8 text-slate-600"><?= e($description) ?></p>
    </div>
    <div class="daan-card">
        <h2 class="text-lg font-semibold text-daan-ink"><?= e($sectionHeading ?? 'Explore this topic') ?></h2>
        <p class="mt-3 leading-7 text-slate-600"><?= e($sectionCopy ?? 'This section is prepared for verified, helpful information. Content and services will be added in a future development phase.') ?></p>
        <?php if (isset($disclaimer)): ?>
            <p class="daan-info-panel mt-6 text-sm leading-6"><?= e($disclaimer) ?></p>
        <?php endif; ?>
        <div class="mt-6">
            <a class="daan-button daan-button-secondary" href="/register">Create an account</a>
        </div>
    </div>
</section>
