<?php
/** @var string $title */
/** @var string $description */
$isAdmin = true;
require DAAN_ROOT . '/app/includes/header.php';
?>
<div class="daan-admin-banner">
    <div class="daan-admin-banner-inner mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <p class="text-sm font-semibold tracking-wide">DAAN ADMINISTRATION</p>
        <span class="rounded-full border border-white/25 px-3 py-1 text-xs text-slate-100">Restricted workspace</span>
    </div>
</div>
<div class="daan-admin-page">
    <div class="daan-dashboard-heading border-l-4 border-daan-teal pl-4">
        <p class="mb-2 text-sm font-semibold uppercase tracking-wide text-daan-blue">Platform operations</p>
        <h1 class="text-3xl font-semibold tracking-tight text-daan-ink"><?= e($title) ?></h1>
        <p class="mt-2 max-w-3xl text-slate-600"><?= e($description) ?></p>
    </div>
    <div class="dashboard-layout">
        <?php require DAAN_ROOT . '/app/includes/sidebar.php'; ?>
        <section class="dashboard-content" aria-label="Administrator content">
            <?php require $contentView; ?>
        </section>
    </div>
</div>
<?php require DAAN_ROOT . '/app/includes/footer.php'; ?>
