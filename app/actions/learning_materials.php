<?php

declare(strict_types=1);

use Daan\Middleware\AuthMiddleware;
use Daan\Repositories\LearningMaterialRepository;
use Daan\Services\LearningMaterialService;

function require_learning_material_user_id(): string
{
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user) || !is_string($user['id'] ?? null)) {
        flash('error', 'Please sign in again to continue.');
        redirect('/login');
    }
    return $user['id'];
}

function handle_learning_material_action(): void
{
    AuthMiddleware::requireRegisteredUser();
    if (!verify_csrf_token($_POST['_token'] ?? null)) {
        flash('error', 'Your form session expired. Please try again.');
        redirect('/learning-materials');
    }

    $userId = require_learning_material_user_id();
    $returnSlug = is_string($_POST['slug'] ?? null) ? trim((string) $_POST['slug']) : '';
    $returnPath = $returnSlug !== '' && preg_match('/^[a-z0-9-]{1,220}$/', $returnSlug) === 1
        ? '/learning-material/view?slug=' . rawurlencode($returnSlug)
        : '/learning-materials';

    try {
        $service = new LearningMaterialService(new LearningMaterialRepository(database_connection()));
        $intent = is_string($_POST['intent'] ?? null) ? $_POST['intent'] : '';
        if ($intent === 'toggle_bookmark') {
            $service->toggleBookmark($userId, $_POST['material_id'] ?? null, $_POST['bookmarked'] ?? null);
            flash('success', ($_POST['bookmarked'] ?? '') === 'true'
                ? 'Learning material bookmarked.'
                : 'Bookmark removed.');
        } elseif ($intent === 'complete') {
            $service->complete($userId, $_POST['material_id'] ?? null);
            flash('success', 'Learning material marked as completed.');
        } else {
            throw new InvalidArgumentException('Choose a valid learning material action.');
        }
        redirect($returnPath);
    } catch (InvalidArgumentException | DomainException $exception) {
        flash('error', $exception->getMessage());
        redirect($returnPath);
    } catch (Throwable $exception) {
        error_log('DAAN learning material action failed: ' . $exception->getMessage());
        flash('error', 'The learning material action could not be completed. Please try again.');
        redirect($returnPath);
    }
}
