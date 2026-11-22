<?php

declare(strict_types=1);

use Daan\Middleware\AuthMiddleware;
use Daan\Repositories\ProfileRepository;
use Daan\Services\EmailVerificationService;
use Daan\Services\ProfileService;

function create_profile_service(): ProfileService
{
    $appConfig = require DAAN_ROOT . '/app/config/app.php';

    return new ProfileService(
        new ProfileRepository(database_connection()),
        new EmailVerificationService(),
        $appConfig['url']
    );
}

function require_profile_user_id(): string
{
    $user = $_SESSION['user'] ?? null;
    if (!is_array($user) || !is_string($user['id'] ?? null)) {
        flash('error', 'Please sign in again to continue.');
        redirect('/login');
    }

    return $user['id'];
}

function handle_profile_action(): void
{
    AuthMiddleware::requireRegisteredUser();

    if (!verify_csrf_token($_POST['_token'] ?? null)) {
        flash('error', 'Your form session expired. Please try again.');
        redirect('/profile');
    }

    $userId = require_profile_user_id();

    try {
        $service = create_profile_service();
        $intent = is_string($_POST['intent'] ?? null) ? $_POST['intent'] : '';

        switch ($intent) {
            case 'update_personal':
                $_SESSION['user']['name'] = $service->updatePersonalInformation($userId, $_POST);
                flash('success', 'Your personal information has been updated.');
                break;

            case 'request_email_change':
                $service->requestEmailChange($userId, $_POST);
                flash('success', 'Check the new email address for a verification link. Your current email stays active until verification.');
                break;

            case 'update_driver':
                $service->updateDriverInformation($userId, $_POST);
                flash('success', 'Your driver information has been updated.');
                break;

            case 'change_password':
                $service->changePassword($userId, $_POST);
                session_regenerate_id(true);
                $_SESSION['session_started'] = time();
                $_SESSION['last_activity'] = time();
                flash('success', 'Your password has been changed.');
                break;

            case 'update_notifications':
                $service->updateNotificationPreferences($userId, $_POST);
                flash('success', 'Your notification preferences have been saved.');
                break;

            default:
                throw new InvalidArgumentException('Choose a valid profile action.');
        }

        redirect('/profile');
    } catch (InvalidArgumentException | DomainException $exception) {
        flash('error', $exception->getMessage());
        redirect('/profile');
    } catch (Throwable $exception) {
        error_log('DAAN profile update failed: ' . $exception->getMessage());
        flash('error', 'Your profile could not be updated. Please try again later.');
        redirect('/profile');
    }
}

function handle_email_verification(): void
{
    if (!verify_csrf_token($_POST['_token'] ?? null)) {
        flash('error', 'Your verification session expired. Reopen the link from your email and try again.');
        redirect('/login');
    }

    $token = is_string($_POST['token'] ?? null) ? $_POST['token'] : '';
    $sessionUser = $_SESSION['user'] ?? null;
    $failureRedirect = is_array($sessionUser) && ($sessionUser['role'] ?? null) === 'registered_user'
        ? '/profile'
        : '/login';

    try {
        $user = create_profile_service()->verifyEmailChange($token);
        if (is_array($sessionUser) && ($sessionUser['id'] ?? null) === $user['id']) {
            $_SESSION['user']['email'] = $user['email'];
            $_SESSION['user']['name'] = $user['name'];
            flash('success', 'Your new email address has been verified.');
            redirect('/profile');
        }

        flash('success', 'Your new email address has been verified. You can now sign in with it.');
        redirect('/login');
    } catch (DomainException $exception) {
        flash('error', $exception->getMessage());
        redirect($failureRedirect);
    } catch (Throwable $exception) {
        error_log('DAAN email verification failed: ' . $exception->getMessage());
        flash('error', 'The email address could not be verified. Please try again or request a new link.');
        redirect($failureRedirect);
    }
}
