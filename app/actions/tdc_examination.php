<?php

declare(strict_types=1);

use Daan\Middleware\AuthMiddleware;
use Daan\Repositories\TdcExaminationRepository;
use Daan\Services\TdcExaminationService;

function require_tdc_user_id(): string
{
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user) || !is_string($user['id'] ?? null)) {
        redirect('/login');
    }
    return $user['id'];
}

function handle_tdc_start(): void
{
    AuthMiddleware::requireRegisteredUser();
    if (!verify_csrf_token($_POST['_token'] ?? null)) {
        flash('error', 'Your form session expired. Please try again.');
        redirect('/practice-exam');
    }
    try {
        $service = new TdcExaminationService(new TdcExaminationRepository(database_connection()));
        $attempt = $service->start(
            require_tdc_user_id(),
            $_POST['assessment_id'] ?? null,
            $_POST['language'] ?? 'en'
        );
        redirect('/practice-exam/take?attempt=' . rawurlencode((string) $attempt['id']));
    } catch (InvalidArgumentException $exception) {
        flash('error', $exception->getMessage());
        redirect('/practice-exam');
    } catch (Throwable $exception) {
        error_log('DAAN TDC start failed: ' . $exception->getMessage());
        flash('error', 'The practice examination could not be started.');
        redirect('/practice-exam');
    }
}

function handle_tdc_answer(): void
{
    AuthMiddleware::requireRegisteredUser();
    if (!verify_csrf_token($_POST['_token'] ?? null)) {
        http_response_code(403);
        echo 'Invalid form session.';
        exit;
    }
    try {
        $service = new TdcExaminationService(new TdcExaminationRepository(database_connection()));
        $service->saveAnswer(
            require_tdc_user_id(),
            $_POST['attempt_id'] ?? null,
            $_POST['question_id'] ?? null,
            $_POST['choice_id'] ?? null
        );
        echo 'ok';
    } catch (Throwable $exception) {
        http_response_code(400);
        echo 'Unable to save answer.';
    }
}

function handle_tdc_submit(): void
{
    AuthMiddleware::requireRegisteredUser();
    if (!verify_csrf_token($_POST['_token'] ?? null)) {
        flash('error', 'Your form session expired. Please try again.');
        redirect('/practice-exam');
    }
    try {
        $service = new TdcExaminationService(new TdcExaminationRepository(database_connection()));
        $attemptId = is_string($_POST['attempt_id'] ?? null) ? $_POST['attempt_id'] : '';
        $service->submit(require_tdc_user_id(), $attemptId);
        redirect('/practice-exam/results?attempt=' . rawurlencode($attemptId));
    } catch (InvalidArgumentException $exception) {
        flash('error', $exception->getMessage());
        redirect('/practice-exam');
    } catch (Throwable $exception) {
        error_log('DAAN TDC submit failed: ' . $exception->getMessage());
        flash('error', 'The examination could not be submitted.');
        redirect('/practice-exam');
    }
}
