<div class="daan-ai-layout">
    <aside class="daan-ai-sidebar" aria-label="DAAN AI conversations">
        <div class="daan-profile-section-heading">
            <h2 class="daan-heading-subsection mb-0">Conversations</h2>
        </div>
        <a class="daan-button daan-button-secondary mt-3" href="/ai-assistant">New conversation</a>
        <div class="daan-ai-conversation-list mt-3">
            <?php foreach ($conversationList as $item): ?>
                <a class="<?= ($conversation['id'] ?? '') === $item['id'] ? 'is-active' : '' ?>"
                   href="/ai-assistant?conversation=<?= e(rawurlencode($item['id'])) ?>">
                    <?= e($item['title']) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </aside>

    <section class="daan-ai-chat daan-card" aria-label="DAAN AI chat">
        <header class="daan-ai-chat-header">
            <div class="daan-ai-brand">
                <i data-lucide="bot" aria-hidden="true"></i>
                <div>
                    <h1>DAAN AI</h1>
                    <p>Driving assistance companion</p>
                </div>
            </div>
            <?php if ($conversation !== null): ?>
                <form action="/ai-assistant/clear" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="conversation_id" value="<?= e($conversation['id']) ?>">
                    <button class="daan-button daan-button-secondary" type="submit">Clear conversation</button>
                </form>
            <?php endif; ?>
        </header>

        <div class="daan-ai-messages" aria-live="polite">
            <?php if (($conversationMessages ?? []) === []): ?>
                <div class="daan-ai-welcome">
                    <h2>Hello! I'm DAAN AI.</h2>
                    <p>I can help explain Philippine traffic regulations, licensing procedures, vehicle documents, and road safety.</p>
                    <div class="daan-ai-prompts">
                        <form action="/ai-assistant/message" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="message" value="What are the requirements for applying for a student permit?">
                            <button type="submit">Understanding LTO Requirements</button>
                        </form>
                        <form action="/ai-assistant/message" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="message" value="Please explain Philippine traffic signs and road markings.">
                            <button type="submit">Traffic Signs and Regulations</button>
                        </form>
                        <form action="/ai-assistant/message" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="message" value="Explain the difference between a student permit and a non-professional license.">
                            <button type="submit">Driver's License Application</button>
                        </form>
                        <form action="/ai-assistant/message" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="message" value="What documents should I prepare for vehicle registration?">
                            <button type="submit">Vehicle Registration</button>
                        </form>
                        <form action="/ai-assistant/message" method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="message" value="Please explain basic road safety for pedestrians and motorcycle riders.">
                            <button type="submit">Road Safety Questions</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($conversationMessages as $message): ?>
                    <article class="daan-ai-message daan-ai-message-<?= e($message['role']) ?>">
                        <strong><?= $message['role'] === 'assistant' ? 'DAAN AI' : 'You' ?></strong>
                        <div><?= nl2br(e((string) $message['message_content'])) ?></div>
                        <?php
                        $sources = json_decode((string) $message['sources'], true);
                        ?>
                        <?php if ($message['role'] === 'assistant' && is_array($sources) && $sources !== []): ?>
                            <div class="daan-ai-source-list">
                                <strong>Official references</strong>
                                <?php foreach ($sources as $source): ?>
                                    <?php if (!empty($source['source_url'])): ?>
                                        <a href="<?= e($source['source_url']) ?>" target="_blank" rel="noopener noreferrer">
                                            <?= e($source['organization'] ?: $source['title']) ?>
                                        </a>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <form class="daan-ai-compose" action="/ai-assistant/message" method="post">
            <?= csrf_field() ?>
            <?php if ($conversation !== null): ?>
                <input type="hidden" name="conversation_id" value="<?= e($conversation['id']) ?>">
            <?php endif; ?>
            <?php if (!empty($conversation['document_id'])): ?>
                <input type="hidden" name="document_id" value="<?= e($conversation['document_id']) ?>">
            <?php endif; ?>
            <label class="visually-hidden" for="ai-message">Message DAAN AI</label>
            <input class="form-control" id="ai-message" name="message" maxlength="3000"
                   placeholder="Ask about traffic rules, licensing, or your document..." required>
            <button class="daan-button daan-button-primary" type="submit">
                <i data-lucide="send" aria-hidden="true"></i>
                Send
            </button>
        </form>

        <?php if (($knowledgeSources ?? []) !== []): ?>
            <details class="daan-ai-source-details">
                <summary>Verified knowledge sources</summary>
                <?php foreach (array_slice($knowledgeSources, 0, 6) as $source): ?>
                    <a href="<?= e($source['source_url']) ?>" target="_blank" rel="noopener noreferrer">
                        <?= e($source['organization'] ?: $source['title']) ?>
                    </a>
                <?php endforeach; ?>
            </details>
        <?php endif; ?>
    </section>
</div>
