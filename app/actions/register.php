<?php

declare(strict_types=1);

use Daan\Repositories\UserRepository;
use Daan\Services\AuthService;

function handle_registration(): void
{
    if (!verify_csrf_token($_POST['_token'] ?? null)) {
        http_response_code(419);
        flash('error', 'Your form session expired. Please try again.');
        redirect('/register');
    }

    try {
        $service = new AuthService(new UserRepository(database_connection()));
        $service->register(
            is_string($_POST['name'] ?? null) ? $_POST['name'] : '',
            is_string($_POST['email'] ?? null) ? $_POST['email'] : '',
            is_string($_POST['password'] ?? null) ? $_POST['password'] : ''
        );
        flash('success', 'Your account has been created. You can now sign in.');
        redirect('/login');
    } catch (InvalidArgumentException $exception) {
        flash('error', $exception->getMessage());
        redirect('/register');
    } catch (Throwable $exception) {
        error_log('DAAN registration failed: ' . $exception->getMessage());
        flash('error', 'Registration is temporarily unavailable. Please try again later.');
        redirect('/register');
    }
}
