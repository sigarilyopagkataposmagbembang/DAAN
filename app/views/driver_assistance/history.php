<div class="daan-stack">
    <section class="daan-card">
        <div class="daan-profile-section-heading">
            <div>
                <h2 class="daan-heading-subsection mb-1">My Documents</h2>
                <p class="mb-0 text-sm text-daan-text-secondary">Privately stored documents and their OCR processing status.</p>
            </div>
        </div>
        <?php if (($documentList ?? []) === []): ?>
            <div class="daan-empty-state mt-4">
                <i data-lucide="folder-lock" aria-hidden="true"></i>
                <h3>No documents processed</h3>
                <p>Upload a document using the secure Document Scanner.</p>
                <a class="daan-button daan-button-secondary" href="/document-scanner">Open scanner</a>
            </div>
        <?php else: ?>
            <div class="daan-document-history-table mt-4">
                <table>
                    <thead><tr><th>Document</th><th>Type</th><th>Processed</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($documentList as $document): ?>
                            <tr>
                                <td><strong><?= e($document['title']) ?></strong></td>
                                <td><?= e(str_replace('_', ' ', (string) $document['document_type'])) ?></td>
                                <td><?= $document['processed_at'] ? e((new DateTimeImmutable((string) $document['processed_at']))->format('M j, Y')) : '—' ?></td>
                                <td>
                                    <?php if ($document['confirmed_at']): ?>
                                        <span class="daan-badge daan-badge-success">Confirmed</span>
                                    <?php else: ?>
                                        <span class="daan-badge"><?= e((string) $document['processing_status']) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><a class="daan-text-link" href="/documents/view?id=<?= e(rawurlencode($document['id'])) ?>">View results</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
