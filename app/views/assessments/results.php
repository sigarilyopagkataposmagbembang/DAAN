<?php
$attempt = $examData['attempt'] ?? null;
$rows = $examData['rows'] ?? [];
$language = $examData['language'] ?? ($attempt['language'] ?? 'en');
$fil = $language === 'fil';
$questions = [];
foreach ($rows as $row) {
    $id = (string) $row['question_id'];
    if (!isset($questions[$id])) {
        $questions[$id] = [
            'prompt' => $row['prompt'],
            'prompt_fil' => $row['prompt_fil'],
            'explanation' => $row['explanation'],
            'explanation_fil' => $row['explanation_fil'],
            'category_name' => $row['category_name'],
            'category_name_fil' => $row['category_name_fil'],
            'selected' => $row['answer_choice_id'],
            'choices' => [],
        ];
    }
    $questions[$id]['choices'][] = [
        'id' => $row['choice_id'],
        'text' => $row['choice_text'],
        'text_fil' => $row['choice_text_fil'],
        'correct' => (bool) $row['is_correct'],
    ];
}
?>
<div class="daan-exam-results daan-stack">
    <?php if ($attempt === null): ?>
        <div class="daan-empty-state"><h2>Result unavailable</h2></div>
    <?php else: ?>
        <div class="daan-language-switch">
            <a class="<?= !$fil ? 'is-active' : '' ?>" href="?attempt=<?= e(rawurlencode($attempt['id'])) ?>&lang=en">English</a>
            <a class="<?= $fil ? 'is-active' : '' ?>" href="?attempt=<?= e(rawurlencode($attempt['id'])) ?>&lang=fil">Filipino</a>
        </div>
        <section class="daan-card daan-exam-result-summary">
            <div>
                <p class="daan-eyebrow"><?= e($attempt['title']) ?></p>
                <h1><?= $fil ? 'Mga Resulta' : 'Examination Results' ?></h1>
            </div>
            <span class="<?= $attempt['result_status'] === 'passed' ? 'daan-badge daan-badge-success' : 'daan-badge daan-badge-danger' ?>">
                <?= $attempt['result_status'] === 'passed' ? 'PASSED / PUMASA' : 'FAILED / HINDI PUMASA' ?>
            </span>
            <div class="daan-exam-result-grid">
                <article><span><?= $fil ? 'Iskor' : 'Score' ?></span><strong><?= e($attempt['correct_answers']) ?>/<?= e($attempt['total_questions']) ?></strong></article>
                <article><span><?= $fil ? 'Porsiyento' : 'Percentage' ?></span><strong><?= e(number_format((float) $attempt['score'], 2)) ?>%</strong></article>
                <article><span><?= $fil ? 'Mali' : 'Incorrect' ?></span><strong><?= e($attempt['incorrect_answers']) ?></strong></article>
                <article><span><?= $fil ? 'Hindi sinagot' : 'Unanswered' ?></span><strong><?= e($attempt['unanswered_questions']) ?></strong></article>
            </div>
        </section>

        <section class="daan-card">
            <h2 class="daan-heading-subsection mb-4"><?= $fil ? 'Pagsusuri ng Sagot' : 'Answer Review' ?></h2>
            <?php foreach ($questions as $question): ?>
                <?php
                $selectedChoice = null;
                $correctChoice = null;
                foreach ($question['choices'] as $choice) {
                    if ($choice['id'] === $question['selected']) {
                        $selectedChoice = $choice;
                    }
                    if ($choice['correct']) {
                        $correctChoice = $choice;
                    }
                }
                $isCorrect = $selectedChoice !== null && $selectedChoice['correct'];
                ?>
                <article class="daan-exam-review-item">
                    <p class="daan-eyebrow"><?= e($fil ? ($question['category_name_fil'] ?: $question['category_name']) : $question['category_name']) ?></p>
                    <h3><?= e($fil ? ($question['prompt_fil'] ?: $question['prompt']) : $question['prompt']) ?></h3>
                    <ul>
                        <?php foreach ($question['choices'] as $choice): ?>
                            <li class="<?= $choice['correct'] ? 'is-correct' : '' ?> <?= $choice['id'] === $question['selected'] ? 'is-selected' : '' ?>">
                                <?= e($fil ? ($choice['text_fil'] ?: $choice['text']) : $choice['text']) ?>
                                <?php if ($choice['correct']): ?><span><?= $fil ? 'Tamang sagot' : 'Correct answer' ?></span><?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                    <p><strong><?= $isCorrect ? ($fil ? 'Tama' : 'Correct') : ($fil ? 'Mali o hindi sinagot' : 'Incorrect or unanswered') ?>.</strong>
                        <?= e($fil ? ($question['explanation_fil'] ?: $question['explanation']) : $question['explanation']) ?>
                    </p>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</div>
