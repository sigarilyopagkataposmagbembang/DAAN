<?php
$attempt = $examData['attempt'];
$questions = $examData['questions'];
$answers = $examData['answers'];
$language = $examData['language'];
$fil = $language === 'fil';
?>
<div class="daan-exam-taking" data-exam-taking data-attempt-id="<?= e($attempt['id']) ?>" data-expires="<?= e(strtotime((string) $attempt['expires_at'])) ?>">
    <header class="daan-exam-header">
        <div>
            <p class="daan-eyebrow">DAAN TDC</p>
            <h1><?= e($attempt['title']) ?></h1>
        </div>
        <div class="daan-exam-language-and-timer">
            <a href="?attempt=<?= e(rawurlencode($attempt['id'])) ?>&lang=<?= $fil ? 'en' : 'fil' ?>">
                <?= $fil ? 'English' : 'Filipino' ?>
            </a>
            <strong data-exam-timer>--:--</strong>
        </div>
    </header>

    <div class="daan-exam-layout">
        <aside class="daan-exam-navigator" aria-label="Question navigator">
            <strong><?= $fil ? 'Mga Tanong' : 'Questions' ?></strong>
            <div>
                <?php foreach ($questions as $index => $question): ?>
                    <button type="button" data-question-nav="<?= e((string) $index) ?>" data-question-id="<?= e($question['id']) ?>" class="<?= $index === 0 ? 'is-current' : '' ?>">
                        <?= e((string) ($index + 1)) ?>
                    </button>
                <?php endforeach; ?>
            </div>
        </aside>

        <main class="daan-exam-question-area">
            <?php foreach ($questions as $index => $question): ?>
                <section class="daan-exam-question <?= $index === 0 ? 'is-active' : '' ?>" data-question-panel="<?= e((string) $index) ?>" <?= $index === 0 ? '' : 'hidden' ?>>
                    <p class="daan-exam-question-count"><?= $fil ? 'Tanong' : 'Question' ?> <?= e((string) ($index + 1)) ?> <?= $fil ? 'ng' : 'of' ?> <?= e((string) count($questions)) ?></p>
                    <h2><?= e($fil ? ($question['prompt_fil'] ?: $question['prompt']) : $question['prompt']) ?></h2>
                    <div class="daan-exam-choices">
                        <?php foreach ($question['choices'] as $choice): ?>
                            <?php $selected = ($answers[$question['id']] ?? '') === $choice['id']; ?>
                            <label>
                                <input type="radio"
                                       name="choice_<?= e($question['id']) ?>"
                                       value="<?= e($choice['id']) ?>"
                                       data-attempt-id="<?= e($attempt['id']) ?>"
                                       data-question-id="<?= e($question['id']) ?>"
                                       <?= $selected ? 'checked' : '' ?>>
                                <span><?= e($fil ? ($choice['choice_text_fil'] ?: $choice['choice_text']) : $choice['choice_text']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endforeach; ?>

            <div class="daan-exam-controls">
                <button class="daan-button daan-button-secondary" type="button" data-exam-prev><?= $fil ? 'Nakaraan' : 'Previous' ?></button>
                <button class="daan-button daan-button-primary" type="button" data-exam-next><?= $fil ? 'Susunod' : 'Next' ?></button>
                <form action="/practice-exam/submit" method="post" data-exam-submit>
                    <?= csrf_field() ?>
                    <input type="hidden" name="attempt_id" value="<?= e($attempt['id']) ?>">
                    <button class="daan-button daan-button-primary" type="submit"><?= $fil ? 'Isumite ang Pagsusulit' : 'Submit Examination' ?></button>
                </form>
            </div>
        </main>
    </div>
</div>
