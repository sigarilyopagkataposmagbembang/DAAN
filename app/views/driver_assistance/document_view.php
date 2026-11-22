<div class="daan-stack">
    <?php if ($document === null): ?>
        <section class="daan-empty-state daan-card">
            <i data-lucide="file-x" aria-hidden="true"></i>
            <h2>Document unavailable</h2>
            <p>This document could not be found or it does not belong to your account.</p>
            <a class="daan-button daan-button-secondary" href="/my-documents">Back to My Documents</a>
        </section>
    <?php else: ?>
        <section class="daan-card">
            <div class="daan-profile-section-heading">
                <div>
                    <p class="daan-eyebrow">OCR results</p>
                    <h2 class="daan-heading-subsection mb-1"><?= e($document['title']) ?></h2>
                    <p class="mb-0 text-sm text-daan-text-secondary"><?= e(str_replace('_', ' ', (string) $document['document_type'])) ?> · <?= e((string) $document['processing_status']) ?></p>
                </div>
                <div class="daan-document-actions">
                    <?php if ($document['mime_type'] === 'application/pdf'): ?>
                        <a class="daan-button daan-button-secondary" href="/documents/file?id=<?= e(rawurlencode($document['id'])) ?>" target="_blank" rel="noopener noreferrer">Open document</a>
                    <?php else: ?>
                        <a class="daan-button daan-button-secondary" href="/documents/file?id=<?= e(rawurlencode($document['id'])) ?>" target="_blank" rel="noopener noreferrer">Open preview</a>
                    <?php endif; ?>
                    <form action="/documents/delete" method="post" data-confirm-delete-document>
                        <?= csrf_field() ?>
                        <input type="hidden" name="document_id" value="<?= e($document['id']) ?>">
                        <button class="daan-button daan-button-danger" type="submit">Delete</button>
                    </form>
                </div>
            </div>
        </section>

        <?php $resultData = json_decode((string) $document['result_data'], true); ?>
        <?php if (!is_array($resultData) || ($document['processing_status'] === 'failed')): ?>
            <section class="daan-card daan-alert-warning">
                <h3>Processing needs attention</h3>
                <p><?= e(is_array($resultData) ? ($resultData['error'] ?? 'OCR processing was unavailable.') : 'OCR processing was unavailable.') ?></p>
            </section>
        <?php endif; ?>

        <?php if ($document['processing_status'] === 'processed'): ?>
            <div class="daan-document-results-grid">
                <section class="daan-card">
                    <h3 class="daan-heading-subsection mb-3">Extracted information</h3>
                    <form action="/documents/confirm" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="document_id" value="<?= e($document['id']) ?>">
                        <div class="daan-extracted-fields">
                            <?php foreach ($fields as $field): ?>
                                <div>
                                    <label class="form-label" for="field-<?= e($field['field_name']) ?>">
                                        <?= e(str_replace('_', ' ', (string) $field['field_name'])) ?>
                                    </label>
                                    <input class="form-control"
                                           id="field-<?= e($field['field_name']) ?>"
                                           name="field_<?= e($field['field_name']) ?>"
                                           value="<?= e((string) ($field['user_confirmed_value'] ?: $field['extracted_value'])) ?>">
                                    <?php if ($field['confidence_score'] !== null): ?>
                                        <small>OCR confidence: <?= e(number_format((float) $field['confidence_score'], 0)) ?>%</small>
                                    <?php else: ?>
                                        <small>Unreadable or not found</small>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button class="daan-button daan-button-primary mt-4" type="submit">Confirm information</button>
                    </form>
                </section>

                <section class="daan-card">
                    <h3 class="daan-heading-subsection mb-3">Extracted text</h3>
                    <pre class="daan-extracted-text"><?= e((string) $document['extracted_text']) ?></pre>
                    <p class="daan-field-help mt-3">OCR text is shown as detected. It has not authenticated the original document.</p>
                    <?php if ($document['ocr_provider']): ?>
                        <p class="daan-field-help">Provider: <?= e((string) $document['ocr_provider']) ?></p>
                    <?php endif; ?>
                </section>
            </div>

            <section class="daan-card">
                <h3 class="daan-heading-subsection mb-2">Ask DAAN AI about this document</h3>
                <p class="text-sm text-daan-text-secondary">The assistant will distinguish extracted fields from general educational information.</p>
                <form action="/ai-assistant/message" method="post" class="daan-document-question-form mt-3">
                    <?= csrf_field() ?>
                    <input type="hidden" name="document_id" value="<?= e($document['id']) ?>">
                    <input class="form-control" name="message" maxlength="3000" placeholder="What does this field mean?" required>
                    <button class="daan-button daan-button-primary" type="submit">Ask DAAN AI</button>
                </form>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</div>
