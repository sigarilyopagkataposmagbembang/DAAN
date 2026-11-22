<?php
/** @var string $title */
/** @var string $description */
$isAdmin = $isAdmin ?? false;
require DAAN_ROOT . '/app/includes/header.php';
?>
<div class="daan-dashboard-page">
    <div class="daan-dashboard-heading">
        <p class="mb-2 text-sm font-semibold uppercase tracking-wide text-daan-blue"><?= $isAdmin ? 'Administrator workspace' : 'Your DAAN workspace' ?></p>
        <h1 class="text-3xl font-semibold tracking-tight text-daan-ink"><?= e($title) ?></h1>
        <p class="mt-2 max-w-3xl text-slate-600"><?= e($description) ?></p>
    </div>
    <div class="dashboard-layout">
        <?php require DAAN_ROOT . '/app/includes/sidebar.php'; ?>
        <section class="dashboard-content">
            <?php require $contentView; ?>
        </section>
    </div>
</div>
<?php require DAAN_ROOT . '/app/includes/footer.php'; ?>
