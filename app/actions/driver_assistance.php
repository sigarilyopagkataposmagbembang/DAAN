<?php

declare(strict_types=1);

use Daan\Middleware\AuthMiddleware;
use Daan\Repositories\DriverAssistanceRepository;
use Daan\Services\AiDrivingAssistantService;
use Daan\Services\DocumentOcrService;
use Daan\Services\UploadPolicyService;

function require_assistance_user_id(): string
{
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user) || !is_string($user['id'] ?? null)) {
        redirect('/login');
    }
    return $user['id'];
}

function private_document_root(): string
{
    $root = DAAN_ROOT . '/storage/uploads/private';
    if (!is_dir($root) && !mkdir($root, 0700, true) && !is_dir($root)) {
        throw new RuntimeException('Private document storage could not be created.');
    }
    return $root;
}

function handle_document_upload(): void
{
    AuthMiddleware::requireRegisteredUser();
    if (!verify_csrf_token($_POST['_token'] ?? null)) {
        flash('error', 'Your form session expired. Please try again.');
        redirect('/document-scanner');
    }

    $userId = require_assistance_user_id();
    try {
        $policy = new UploadPolicyService();
        $metadata = $policy->validate($_FILES['document'] ?? []);
        $documentType = is_string($_POST['document_type'] ?? null)
            ? trim((string) $_POST['document_type'])
            : 'other';
        $allowedTypes = [
            'official_receipt', 'certificate_of_registration', 'drivers_license',
            'temporary_operator_permit', 'mvis', 'other',
        ];
        if (!in_array($documentType, $allowedTypes, true)) {
            throw new InvalidArgumentException('Choose a valid document type.');
        }
        $originalName = is_string($_FILES['document']['name'] ?? null)
            ? mb_substr(basename((string) $_FILES['document']['name']), 0, 180)
            : 'document';
        $root = private_document_root();
        $storageKey = $userId . '/' . $metadata['storage_name'];
        $destination = $root . '/' . str_replace('/', DIRECTORY_SEPARATOR, $storageKey);
        if (!is_dir(dirname($destination)) && !mkdir(dirname($destination), 0700, true) && !is_dir(dirname($destination))) {
            throw new RuntimeException('Document storage could not be created.');
        }
        if (!move_uploaded_file($_FILES['document']['tmp_name'], $destination)) {
            throw new RuntimeException('The uploaded document could not be stored.');
        }
        chmod($destination, 0600);

        $repository = new DriverAssistanceRepository(database_connection());
        $documentId = $repository->createDocument(
            $userId,
            $originalName,
            $documentType,
            $storageKey,
            $metadata['mime_type'],
            $metadata['size_bytes']
        );
        $ocr = new DocumentOcrService();
        $result = $ocr->process($destination, $metadata['mime_type']);
        $repository->updateProcessedDocument(
            $documentId,
            $userId,
            $result['text'],
            $result['provider'],
            $result,
            $result['fields']
        );
        flash('success', 'The document was processed. Review and confirm the extracted fields.');
        redirect('/documents/view?id=' . rawurlencode($documentId));
    } catch (Throwable $exception) {
        if (isset($destination) && is_file($destination)) {
            @unlink($destination);
        }
        if ($exception instanceof InvalidArgumentException) {
            flash('error', $exception->getMessage());
        } else {
            error_log('DAAN document processing failed: ' . $exception->getMessage());
            if (isset($repository, $documentId)) {
                $repository->updateFailedDocument(
                    $documentId,
                    $userId,
                    mb_substr($exception->getMessage(), 0, 500)
                );
            }
            flash('error', 'The document could not be processed. OCR may be unavailable or the file may not contain readable text.');
        }
        redirect('/document-scanner');
    }
}

function handle_document_confirm(): void
{
    AuthMiddleware::requireRegisteredUser();
    if (!verify_csrf_token($_POST['_token'] ?? null)) {
        flash('error', 'Your form session expired. Please try again.');
        redirect('/my-documents');
    }
    $userId = require_assistance_user_id();
    $documentId = is_string($_POST['document_id'] ?? null) ? $_POST['document_id'] : '';
    try {
        $values = [];
        foreach ($_POST as $key => $value) {
            if (str_starts_with($key, 'field_') && is_string($value)) {
                $values[substr($key, 6)] = mb_substr(trim($value), 0, 500);
            }
        }
        (new DriverAssistanceRepository(database_connection()))
            ->confirmFields($documentId, $userId, $values);
        flash('success', 'The extracted information was saved and marked as confirmed.');
        redirect('/documents/view?id=' . rawurlencode($documentId));
    } catch (Throwable $exception) {
        error_log('DAAN document confirmation failed: ' . $exception->getMessage());
        flash('error', 'The extracted information could not be confirmed.');
        redirect('/documents/view?id=' . rawurlencode($documentId));
    }
}

function handle_document_delete(): void
{
    AuthMiddleware::requireRegisteredUser();
    if (!verify_csrf_token($_POST['_token'] ?? null)) {
        flash('error', 'Your form session expired. Please try again.');
        redirect('/my-documents');
    }
    $userId = require_assistance_user_id();
    $documentId = is_string($_POST['document_id'] ?? null) ? $_POST['document_id'] : '';
    try {
        $repository = new DriverAssistanceRepository(database_connection());
        $document = $repository->deleteDocument($documentId, $userId);
        if ($document !== null) {
            $path = private_document_root() . '/' . str_replace('/', DIRECTORY_SEPARATOR, (string) $document['storage_key']);
            if (str_starts_with(realpath(dirname($path)) ?: '', realpath(private_document_root()) ?: '') && is_file($path)) {
                @unlink($path);
            }
        }
        flash('success', 'The document was deleted.');
        redirect('/my-documents');
    } catch (Throwable $exception) {
        error_log('DAAN document deletion failed: ' . $exception->getMessage());
        flash('error', 'The document could not be deleted.');
        redirect('/my-documents');
    }
}

function handle_ai_message(): void
{
    AuthMiddleware::requireRegisteredUser();
    if (!verify_csrf_token($_POST['_token'] ?? null)) {
        flash('error', 'Your form session expired. Please try again.');
        redirect('/ai-assistant');
    }
    $userId = require_assistance_user_id();
    $message = is_string($_POST['message'] ?? null) ? trim((string) $_POST['message']) : '';
    $conversationId = is_string($_POST['conversation_id'] ?? null) ? trim((string) $_POST['conversation_id']) : '';
    $documentId = is_string($_POST['document_id'] ?? null) ? trim((string) $_POST['document_id']) : null;
    if ($message === '' || mb_strlen($message) > 3000) {
        flash('error', 'Enter a message between 1 and 3000 characters.');
        redirect('/ai-assistant');
    }
    try {
        $repository = new DriverAssistanceRepository(database_connection());
        $conversation = $repository->findOrCreateConversation(
            $userId,
            $conversationId !== '' ? $conversationId : null,
            $documentId !== '' ? $documentId : null,
            mb_substr($message, 0, 180)
        );
        if ($conversation === null) {
            throw new InvalidArgumentException('Conversation is unavailable.');
        }

        $sources = $repository->retrieveKnowledge($message, 4);
        $history = $repository->findMessages((string) $conversation['id'], $userId);
        $documentContext = null;
        if (!empty($conversation['document_id'])) {
            $document = $repository->findDocument($userId, (string) $conversation['document_id']);
            if ($document !== null) {
                $fields = $repository->findExtractedFields((string) $document['id'], $userId);
                $documentContext = [];
                foreach ($fields as $field) {
                    $value = $field['user_confirmed_value'] ?: $field['extracted_value'];
                    $documentContext[(string) $field['field_name']] = [
                        'value' => $value,
                        'verification_status' => $field['verification_status'],
                    ];
                }
            }
        }

        $repository->addMessage((string) $conversation['id'], 'user', $message);
        $response = (new AiDrivingAssistantService())->respond(
            $message,
            $history,
            $sources,
            $documentContext
        );
        $repository->addMessage(
            (string) $conversation['id'],
            'assistant',
            $response['content'],
            $response['sources']
        );
        redirect('/ai-assistant?conversation=' . rawurlencode((string) $conversation['id']));
    } catch (Throwable $exception) {
        error_log('DAAN AI assistant failed: ' . $exception->getMessage());
        flash('error', 'DAAN AI could not answer this message. Please try again.');
        redirect('/ai-assistant');
    }
}

function handle_ai_clear(): void
{
    AuthMiddleware::requireRegisteredUser();
    if (!verify_csrf_token($_POST['_token'] ?? null)) {
        flash('error', 'Your form session expired. Please try again.');
        redirect('/ai-assistant');
    }
    $conversationId = is_string($_POST['conversation_id'] ?? null) ? $_POST['conversation_id'] : '';
    (new DriverAssistanceRepository(database_connection()))
        ->clearConversation($conversationId, require_assistance_user_id());
    redirect('/ai-assistant');
}
