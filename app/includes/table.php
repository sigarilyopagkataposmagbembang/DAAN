<?php
/** @var array<int, string> $tableHeaders */
/** @var array<int, array<int, string|int|float|null>> $tableRows */
?>
<div class="table-scroll">
    <table class="daan-table">
        <thead>
            <tr>
                <?php foreach ($tableHeaders as $heading): ?>
                    <th scope="col"><?= e($heading) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($tableRows as $row): ?>
                <tr>
                    <?php foreach ($row as $cell): ?>
                        <td><?= e($cell) ?></td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            <?php if ($tableRows === []): ?>
                <tr><td class="text-slate-500" colspan="<?= max(1, count($tableHeaders)) ?>">No records to display.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
