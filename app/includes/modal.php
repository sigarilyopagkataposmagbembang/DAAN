<?php
/** @var string $modalId */
/** @var string $modalTitle */
/** @var string|null $modalDescription */
/** @var string|null $modalMessage */
?>
<dialog id="<?= e($modalId) ?>" class="daan-modal" aria-labelledby="<?= e($modalId) ?>-title">
    <div class="daan-modal-content">
        <form method="dialog" class="text-right">
            <button class="daan-button daan-button-secondary" type="submit" aria-label="Close dialog">Close</button>
        </form>
        <h2 id="<?= e($modalId) ?>-title" class="mt-4 text-xl font-semibold text-daan-ink"><?= e($modalTitle) ?></h2>
        <?php if (!empty($modalDescription)): ?>
            <p class="mt-2 text-sm text-slate-600"><?= e($modalDescription) ?></p>
        <?php endif; ?>
        <?php if (!empty($modalMessage)): ?>
            <p class="mt-4 leading-6 text-slate-700"><?= e($modalMessage) ?></p>
        <?php endif; ?>
    </div>
</dialog>
