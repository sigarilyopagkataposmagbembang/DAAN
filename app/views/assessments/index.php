<?php
$language = $examData['language'] ?? 'en';
$fil = $language === 'fil';
$assessment = $examData['assessment'];
?>
<div class="daan-exam-dashboard daan-stack">
    <div class="daan-language-switch" aria-label="Examination language">
        <a class="<?= $language === 'en' ? 'is-active' : '' ?>" href="/practice-exam?lang=en">English</a>
        <a class="<?= $language === 'fil' ? 'is-active' : '' ?>" href="/practice-exam?lang=fil">Filipino</a>
    </div>

    <section class="daan-exam-stat-grid" aria-label="Examination overview">
        <article><span><?= $fil ? 'Mga pagsubok' : 'Attempts' ?></span><strong><?= e($examData['attempt_count']) ?></strong></article>
        <article><span><?= $fil ? 'Pinakamataas na iskor' : 'Best score' ?></span><strong><?= e(number_format((float) ($examData['summary']['best_score'] ?? 0), 2)) ?>%</strong></article>
        <article><span><?= $fil ? 'Average score' : 'Average score' ?></span><strong><?= e(number_format((float) ($examData['summary']['average_score'] ?? 0), 2)) ?>%</strong></article>
        <article><span><?= $fil ? 'Rate ng pagpasa' : 'Passing rate' ?></span><strong><?= e(number_format((float) ($examData['summary']['passing_rate'] ?? 0), 1)) ?>%</strong></article>
    </section>

    <section class="daan-card">
        <div class="daan-profile-section-heading">
            <div>
                <h2 class="daan-heading-subsection mb-1"><?= $fil ? 'DAAN TDC Practice Examination' : 'DAAN TDC Practice Examination' ?></h2>
                <p class="mb-0 text-sm text-daan-text-secondary">
                    <?= $fil
                        ? 'Subukan ang iyong kaalaman sa mga regulasyon sa trapiko sa Pilipinas, kaligtasan sa kalsada, at responsableng pagmamaneho.'
                        : 'Test your knowledge of Philippine traffic regulations, road safety, and responsible driving.' ?>
                </p>
            </div>
        </div>
        <?php if ($assessment === null): ?>
            <div class="daan-empty-state mt-4">
                <i data-lucide="clipboard-x" aria-hidden="true"></i>
                <h3><?= $fil ? 'Walang available na pagsusulit' : 'No practice examination is available' ?></h3>
            </div>
        <?php else: ?>
            <div class="daan-exam-facts mt-4">
                <span><strong><?= e((int) ($assessment['question_count'] ?? 30)) ?></strong> <?= $fil ? 'mga tanong' : 'questions' ?></span>
                <span><strong><?= e((int) ($assessment['time_limit_minutes'] ?? 30)) ?></strong> <?= $fil ? 'minuto' : 'minutes' ?></span>
                <span><strong><?= e((float) ($assessment['passing_percentage'] ?? 80)) ?>%</strong> <?= $fil ? 'pasa' : 'passing score' ?></span>
            </div>
            <form action="/practice-exam/start" method="post" class="mt-4">
                <?= csrf_field() ?>
                <input type="hidden" name="assessment_id" value="<?= e($assessment['id']) ?>">
                <input type="hidden" name="language" value="<?= e($language) ?>">
                <button class="daan-button daan-button-primary" type="submit">
                    <?= $fil ? 'Magsimula ng Practice Exam' : 'Start Practice Exam' ?>
                </button>
            </form>
        <?php endif; ?>
    </section>

    <section class="daan-card" aria-labelledby="exam-instructions">
        <h2 id="exam-instructions" class="daan-heading-subsection mb-3"><?= $fil ? 'Mga Tagubilin' : 'Examination Instructions' ?></h2>
        <ol class="daan-exam-instructions">
            <?php
            $instructions = $fil
                ? ['Pumili ng isang sagot sa bawat tanong.', 'Maaaring bumalik sa nakaraang tanong at baguhin ang sagot bago isumite.', 'Bibilangin ang hindi nasagot na tanong bilang mali.', 'Awtomatikong magtatapos ang pagsusulit kapag natapos ang oras.', 'Makikita ang mga paliwanag pagkatapos ng pagsusulit.']
                : ['Select only one answer per question.', 'You may revisit questions and change answers before submitting.', 'Unanswered questions are counted as incorrect.', 'The examination automatically submits when the timer expires.', 'Answer explanations become available after submission.'];
            ?>
            <?php foreach ($instructions as $instruction): ?><li><?= e($instruction) ?></li><?php endforeach; ?>
        </ol>
        <div class="daan-info-panel mt-4">
            <?= $fil
                ? 'Ang pagsusulit na ito ay para sa edukasyon at self-assessment lamang ng DAAN. Hindi ito opisyal na pagsusulit ng LTO at hindi pumapalit sa accredited Theoretical Driving Course o anumang sertipikasyon ng pamahalaan.'
                : 'This examination is provided by DAAN for educational and self-assessment purposes only. It is not an official LTO examination and does not replace an accredited Theoretical Driving Course or any government-issued certification.' ?>
        </div>
    </section>

    <?php if ($examData['category_performance'] !== []): ?>
        <section class="daan-card">
            <h2 class="daan-heading-subsection mb-3"><?= $fil ? 'Pagganap ayon sa Kategorya' : 'Category Performance' ?></h2>
            <?php foreach ($examData['category_performance'] as $category): ?>
                <?php
                $answered = (int) $category['answered_questions'];
                $correct = (int) $category['correct_answers'];
                $percent = $answered > 0 ? round(($correct / $answered) * 100, 1) : 0;
                ?>
                <div class="daan-exam-category-result">
                    <div><strong><?= e($fil ? $category['name_fil'] : $category['name']) ?></strong><span><?= e($correct) ?>/<?= e($answered) ?></span></div>
                    <div class="daan-exam-progress"><span style="width: <?= e((string) $percent) ?>%"></span></div>
                </div>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</div>
