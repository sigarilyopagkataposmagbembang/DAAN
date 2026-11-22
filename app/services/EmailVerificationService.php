<?php

declare(strict_types=1);

namespace Daan\Services;

use DomainException;

final class EmailVerificationService
{
    public function sendEmailChangeConfirmation(string $email, string $name, string $verificationUrl): void
    {
        $fromAddress = $_ENV['MAIL_FROM_ADDRESS'] ?? $_SERVER['MAIL_FROM_ADDRESS'] ?? getenv('MAIL_FROM_ADDRESS');
        if (!is_string($fromAddress) || filter_var($fromAddress, FILTER_VALIDATE_EMAIL) === false) {
            throw new DomainException('Email verification is not configured. Contact the site administrator.');
        }

        $subject = 'Verify your DAAN email address';
        $body = sprintf(
            "Hello %s,\n\nUse the link below within one hour to confirm your new DAAN email address:\n%s\n\nIf you did not request this change, you can ignore this message.\n",
            $name,
            $verificationUrl
        );
        $headers = implode("\r\n", [
            'From: DAAN <' . $fromAddress . '>',
            'Content-Type: text/plain; charset=UTF-8',
        ]);

        if (!mail($email, $subject, $body, $headers)) {
            throw new DomainException('The verification email could not be sent. Check the server mail configuration and try again.');
        }
    }
}
