<div class="daan-stack">
    <section class="daan-card">
        <div class="daan-profile-section-heading">
            <div>
                <h2 class="daan-heading-subsection mb-1">Examination History</h2>
                <p class="mb-0 text-sm text-daan-text-secondary">Kasaysayan ng Pagsusulit / Completed practice attempts.</p>
            </div>
            <div class="daan-language-switch">
                <a class="<?= ($examData['language'] ?? 'en') === 'en' ? 'is-active' : '' ?>" href="/results?lang=en">English</a>
                <a class="<?= ($examData['language'] ?? 'en') === 'fil' ? 'is-active' : '' ?>" href="/results?lang=fil">Filipino</a>
            </div>
        </div>
        <?php if (($examData['history'] ?? []) === []): ?>
            <p class="daan-empty-copy mt-4">No completed examination attempts yet.</p>
        <?php else: ?>
            <div class="daan-exam-history-table mt-4">
                <table>
                    <thead><tr><th>Examination</th><th>Attempt</th><th>Date</th><th>Score</th><th>Result</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($examData['history'] as $attempt): ?>
                            <tr>
                                <td><?= e($attempt['title']) ?></td>
                                <td><?= e($attempt['attempt_number']) ?></td>
                                <td><?= $attempt['submitted_at'] ? e((new DateTimeImmutable((string) $attempt['submitted_at']))->format('M j, Y')) : '—' ?></td>
                                <td><?= e(number_format((float) $attempt['score'], 2)) ?>%</td>
                                <td><span class="<?= $attempt['passed'] ? 'daan-badge daan-badge-success' : 'daan-badge daan-badge-danger' ?>"><?= $attempt['passed'] ? 'PASSED' : 'FAILED' ?></span></td>
                                <td><a class="daan-text-link" href="/practice-exam/results?attempt=<?= e(rawurlencode($attempt['id'])) ?>&lang=<?= e($examData['language']) ?>">View results</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
