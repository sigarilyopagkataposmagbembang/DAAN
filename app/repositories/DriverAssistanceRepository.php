<?php

declare(strict_types=1);

namespace Daan\Repositories;

use PDO;

final class DriverAssistanceRepository
{
    public function __construct(private readonly PDO $database)
    {
    }

    public function createDocument(
        string $userId,
        string $originalFilename,
        string $documentType,
        string $storageKey,
        string $mimeType,
        int $fileSize
    ): string {
        $statement = $this->database->prepare(
            "INSERT INTO documents (
                owner_id, title, storage_key, mime_type, file_size_bytes,
                status, document_type, processing_status
             )
             SELECT :user_id, :title, :storage_key, :mime_type, :file_size,
                    'pending', :document_type, 'pending'
             FROM users
             WHERE id = :active_user AND role = 'registered_user' AND is_active = true
             RETURNING id"
        );
        $statement->execute([
            'user_id' => $userId,
            'title' => $originalFilename,
            'storage_key' => $storageKey,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
            'document_type' => $documentType,
            'active_user' => $userId,
        ]);
        $id = $statement->fetchColumn();
        if (!is_string($id)) {
            throw new \RuntimeException('Document could not be registered.');
        }
        return $id;
    }

    public function findDocument(string $userId, string $documentId): ?array
    {
        $statement = $this->database->prepare(
            'SELECT * FROM documents
             WHERE id = :document_id AND owner_id = :user_id
             LIMIT 1'
        );
        $statement->execute(['document_id' => $documentId, 'user_id' => $userId]);
        $document = $statement->fetch();
        return is_array($document) ? $document : null;
    }

    public function findDocuments(string $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT id, title, document_type, processing_status, status,
                    confirmed_at, processed_at, created_at, file_size_bytes, mime_type
             FROM documents
             WHERE owner_id = :user_id AND status <> \'deleted\'
             ORDER BY created_at DESC'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }

    public function updateProcessedDocument(
        string $documentId,
        string $userId,
        string $extractedText,
        string $provider,
        array $resultData,
        array $fields
    ): void {
        $this->database->beginTransaction();
        try {
            $document = $this->findDocument($userId, $documentId);
            if ($document === null) {
                throw new \RuntimeException('Document not found.');
            }
            $update = $this->database->prepare(
                "UPDATE documents
                 SET extracted_text = :extracted_text,
                     ocr_provider = :provider,
                     result_data = :result_data,
                     processing_status = 'processed',
                     status = 'processed',
                     processed_at = now(),
                     updated_at = now()
                 WHERE id = :document_id AND owner_id = :user_id"
            );
            $update->execute([
                'extracted_text' => $extractedText,
                'provider' => $provider,
                'result_data' => json_encode($resultData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'document_id' => $documentId,
                'user_id' => $userId,
            ]);

            $fieldInsert = $this->database->prepare(
                "INSERT INTO document_extracted_fields (
                    document_id, field_name, extracted_value, confidence_score, verification_status
                 ) VALUES (
                    :document_id, :field_name, :extracted_value, :confidence, 'unverified'
                 )
                 ON CONFLICT (document_id, field_name) DO UPDATE
                 SET extracted_value = EXCLUDED.extracted_value,
                     confidence_score = EXCLUDED.confidence_score,
                     verification_status = 'unverified',
                     updated_at = now()"
            );
            foreach ($fields as $fieldName => $field) {
                $fieldInsert->execute([
                    'document_id' => $documentId,
                    'field_name' => (string) $fieldName,
                    'extracted_value' => $field['value'] !== null ? (string) $field['value'] : null,
                    'confidence' => $field['confidence'] ?? null,
                ]);
            }
            $this->database->commit();
        } catch (\Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    public function updateFailedDocument(string $documentId, string $userId, string $message): void
    {
        $statement = $this->database->prepare(
            "UPDATE documents
             SET processing_status = 'failed',
                 status = 'rejected',
                 result_data = jsonb_build_object('error', :message),
                 updated_at = now()
             WHERE id = :document_id AND owner_id = :user_id"
        );
        $statement->execute([
            'message' => $message,
            'document_id' => $documentId,
            'user_id' => $userId,
        ]);
    }

    public function findExtractedFields(string $documentId, string $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT f.*
             FROM document_extracted_fields f
             INNER JOIN documents d ON d.id = f.document_id
             WHERE f.document_id = :document_id AND d.owner_id = :user_id
             ORDER BY f.field_name'
        );
        $statement->execute(['document_id' => $documentId, 'user_id' => $userId]);
        return $statement->fetchAll();
    }

    public function confirmFields(string $documentId, string $userId, array $values): void
    {
        $this->database->beginTransaction();
        try {
            $document = $this->findDocument($userId, $documentId);
            if ($document === null) {
                throw new \RuntimeException('Document not found.');
            }
            $update = $this->database->prepare(
                "UPDATE document_extracted_fields
                 SET user_confirmed_value = :value,
                     verification_status = 'confirmed',
                     updated_at = now()
                 WHERE document_id = :document_id AND field_name = :field_name"
            );
            foreach ($values as $fieldName => $value) {
                if (!preg_match('/^[a-z0-9_]{1,100}$/', (string) $fieldName)) {
                    continue;
                }
                $update->execute([
                    'value' => is_string($value) ? trim($value) : null,
                    'document_id' => $documentId,
                    'field_name' => (string) $fieldName,
                ]);
            }
            $confirm = $this->database->prepare(
                "UPDATE documents
                 SET confirmed_at = now(), updated_at = now()
                 WHERE id = :document_id AND owner_id = :user_id"
            );
            $confirm->execute(['document_id' => $documentId, 'user_id' => $userId]);
            $this->database->commit();
        } catch (\Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    public function deleteDocument(string $documentId, string $userId): ?array
    {
        $document = $this->findDocument($userId, $documentId);
        if ($document === null) {
            return null;
        }
        $statement = $this->database->prepare(
            "UPDATE documents
             SET status = 'deleted',
                 processing_status = 'deleted',
                 updated_at = now()
             WHERE id = :document_id AND owner_id = :user_id"
        );
        $statement->execute(['document_id' => $documentId, 'user_id' => $userId]);
        return $document;
    }

    public function findOrCreateConversation(
        string $userId,
        ?string $conversationId,
        ?string $documentId,
        string $title
    ): ?array {
        if (is_string($conversationId) && $conversationId !== '') {
            $statement = $this->database->prepare(
                'SELECT * FROM ai_conversations
                 WHERE id = :conversation_id AND user_id = :user_id
                 LIMIT 1'
            );
            $statement->execute(['conversation_id' => $conversationId, 'user_id' => $userId]);
            $conversation = $statement->fetch();
            return is_array($conversation) ? $conversation : null;
        }
        $statement = $this->database->prepare(
            "INSERT INTO ai_conversations (user_id, title, document_id)
             SELECT :user_id, :title, :document_id
             FROM users
             WHERE id = :active_user AND role = 'registered_user' AND is_active = true
             RETURNING *"
        );
        $statement->execute([
            'user_id' => $userId,
            'title' => mb_substr($title, 0, 180),
            'document_id' => $documentId,
            'active_user' => $userId,
        ]);
        $conversation = $statement->fetch();
        return is_array($conversation) ? $conversation : null;
    }

    public function findConversation(string $userId, string $conversationId): ?array
    {
        $statement = $this->database->prepare(
            'SELECT * FROM ai_conversations
             WHERE id = :conversation_id AND user_id = :user_id
             LIMIT 1'
        );
        $statement->execute(['conversation_id' => $conversationId, 'user_id' => $userId]);
        $conversation = $statement->fetch();
        return is_array($conversation) ? $conversation : null;
    }

    public function listConversations(string $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT * FROM ai_conversations
             WHERE user_id = :user_id
             ORDER BY updated_at DESC
             LIMIT 30'
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }

    public function findMessages(string $conversationId, string $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT m.*
             FROM ai_messages m
             INNER JOIN ai_conversations c ON c.id = m.conversation_id
             WHERE m.conversation_id = :conversation_id AND c.user_id = :user_id
             ORDER BY m.created_at ASC
             LIMIT 100'
        );
        $statement->execute(['conversation_id' => $conversationId, 'user_id' => $userId]);
        return $statement->fetchAll();
    }

    public function addMessage(
        string $conversationId,
        string $role,
        string $content,
        array $sources = []
    ): void {
        $this->database->beginTransaction();
        try {
            $statement = $this->database->prepare(
                'INSERT INTO ai_messages (conversation_id, role, message_content, sources)
                 VALUES (:conversation_id, :role, :content, :sources)'
            );
            $statement->execute([
                'conversation_id' => $conversationId,
                'role' => $role,
                'content' => $content,
                'sources' => json_encode($sources, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            ]);
            $touch = $this->database->prepare(
                'UPDATE ai_conversations
                 SET updated_at = now()
                 WHERE id = :conversation_id'
            );
            $touch->execute(['conversation_id' => $conversationId]);
            $this->database->commit();
        } catch (\Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    public function clearConversation(string $conversationId, string $userId): bool
    {
        $conversation = $this->findConversation($userId, $conversationId);
        if ($conversation === null) {
            return false;
        }
        $delete = $this->database->prepare(
            'DELETE FROM ai_conversations WHERE id = :conversation_id AND user_id = :user_id'
        );
        $delete->execute(['conversation_id' => $conversationId, 'user_id' => $userId]);
        return true;
    }

    public function retrieveKnowledge(string $query, int $limit = 4): array
    {
        $statement = $this->database->prepare(
            "SELECT ks.id, ks.title, ks.organization, ks.source_url, ks.category,
                    kc.chunk_content, ks.last_verified_at
             FROM knowledge_sources ks
             LEFT JOIN knowledge_chunks kc ON kc.knowledge_source_id = ks.id
             WHERE ks.is_published = true
               AND ks.processing_status = 'approved'
               AND (
                   coalesce(kc.chunk_content, ks.content) ILIKE :search
                   OR ks.title ILIKE :search
                   OR ks.category ILIKE :search
               )
             ORDER BY ks.last_verified_at DESC NULLS LAST
             LIMIT :limit"
        );
        $term = '%' . mb_substr(trim($query), 0, 100) . '%';
        $statement->bindValue('search', $term);
        $statement->bindValue('limit', $limit, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function allKnowledgeSources(): array
    {
        return $this->database->query(
            "SELECT id, title, organization, source_url, category,
                    publication_date, last_verified_at, is_published
             FROM knowledge_sources
             WHERE is_published = true
             ORDER BY last_verified_at DESC NULLS LAST"
        )->fetchAll();
    }
}
