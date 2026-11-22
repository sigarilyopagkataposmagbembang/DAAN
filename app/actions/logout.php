<?php

declare(strict_types=1);

use Daan\Middleware\AuthMiddleware;

function handle_logout(): void
{
    if (!verify_csrf_token($_POST['_token'] ?? null)) {
        http_response_code(419);
        flash('error', 'Your form session expired. Please sign in again.');
        redirect('/login');
    }

    AuthMiddleware::logout();
    redirect('/');
}
