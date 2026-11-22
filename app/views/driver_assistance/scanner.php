<div class="daan-assistance-stack">
    <section class="daan-card daan-document-scanner">
        <div class="daan-profile-section-heading">
            <div>
                <h2 class="daan-heading-subsection mb-1">Document Scanner</h2>
                <p class="mb-0 text-sm text-daan-text-secondary">Upload an LTO-related document for OCR text extraction and field review.</p>
            </div>
        </div>
        <form class="daan-document-upload-form mt-4" action="/documents/upload" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div>
                <label class="form-label" for="document-type">Document type</label>
                <select class="form-select" id="document-type" name="document_type" required>
                    <option value="other">Other relevant LTO document</option>
                    <option value="official_receipt">Official Receipt (OR)</option>
                    <option value="certificate_of_registration">Certificate of Registration (CR)</option>
                    <option value="drivers_license">Driver's License</option>
                    <option value="temporary_operator_permit">Temporary Operator's Permit (TOP)</option>
                    <option value="mvis">Vehicle inspection / MVIS document</option>
                </select>
            </div>
            <label class="daan-document-dropzone" for="document-file">
                <i data-lucide="scan-text" aria-hidden="true"></i>
                <strong>Choose a document</strong>
                <span>PDF, JPG, or PNG up to 5 MB</span>
                <input class="form-control" id="document-file" name="document" type="file"
                       accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
            </label>
            <button class="daan-button daan-button-primary" type="submit">
                <i data-lucide="scan-line" aria-hidden="true"></i>
                Process document
            </button>
        </form>
        <div class="daan-info-panel mt-4">
            OCR information is not proof of document authenticity or validity. Verify every extracted value against the original document and official sources.
        </div>
    </section>

    <section class="daan-card">
        <h2 class="daan-heading-subsection mb-3">Recent documents</h2>
        <?php if (($documentList ?? []) === []): ?>
            <p class="daan-empty-copy">You have not processed any documents yet.</p>
        <?php else: ?>
            <div class="daan-document-list">
                <?php foreach (array_slice($documentList, 0, 5) as $document): ?>
                    <a href="/documents/view?id=<?= e(rawurlencode($document['id'])) ?>">
                        <i data-lucide="file-text" aria-hidden="true"></i>
                        <span><strong><?= e($document['title']) ?></strong><small><?= e(str_replace('_', ' ', (string) $document['document_type'])) ?> / <?= e((string) $document['processing_status']) ?></small></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>
