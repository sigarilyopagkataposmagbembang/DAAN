<?php

declare(strict_types=1);

use Daan\Repositories\UserRepository;
use Daan\Services\AuthService;

function handle_login(): void
{
    if (!verify_csrf_token($_POST['_token'] ?? null)) {
        http_response_code(419);
        flash('error', 'Your form session expired. Please try again.');
        redirect('/login');
    }

    try {
        $service = new AuthService(new UserRepository(database_connection()));
        $user = $service->authenticate(
            is_string($_POST['email'] ?? null) ? $_POST['email'] : '',
            is_string($_POST['password'] ?? null) ? $_POST['password'] : ''
        );
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'],
        ];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        $_SESSION['session_started'] = time();
        $_SESSION['last_activity'] = time();

        $roleRedirects = [
            'administrator' => '/admin',
            'course_manager' => '/course-dashboard',
            'driving_instructor' => '/driving-dashboard',
            'mentor' => '/mentor-dashboard',
            'registered_user' => '/dashboard',
        ];
        redirect($roleRedirects[$user['role']] ?? '/dashboard');
    } catch (InvalidArgumentException $exception) {
        flash('error', $exception->getMessage());
        redirect('/login');
    } catch (Throwable $exception) {
        error_log('DAAN login failed: ' . $exception->getMessage());
        flash('error', 'Sign-in is temporarily unavailable. Please try again later.');
        redirect('/login');
    }
}
