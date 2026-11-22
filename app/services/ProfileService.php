<?php

declare(strict_types=1);

namespace Daan\Services;

use DateTimeImmutable;
use DateTimeZone;
use Daan\Repositories\ProfileRepository;
use DomainException;
use InvalidArgumentException;
use PDOException;
use Throwable;

final class ProfileService
{
    private const NOTIFICATION_KEYS = [
        'course_announcements',
        'new_learning_materials',
        'examination_reminders',
        'platform_announcements',
    ];

    public function __construct(
        private readonly ProfileRepository $profiles,
        private readonly EmailVerificationService $emailVerification,
        private readonly string $applicationUrl
    ) {
    }

    public function pageData(string $userId): array
    {
        $profile = $this->profiles->findProfile($userId);
        if ($profile === null) {
            throw new DomainException('Your registered-user profile could not be found. Sign in again and retry.');
        }

        return [
            'user' => $profile,
            'classifications' => $this->profiles->findClassifications(),
            'learning_summary' => $this->profiles->findLearningSummary($userId),
            'notification_preferences' => $this->profiles->findNotificationPreferences($userId),
        ];
    }

    public function updatePersonalInformation(string $userId, array $input): string
    {
        $firstName = $this->validateName($input['first_name'] ?? null, 'First name', true);
        $middleName = $this->validateName($input['middle_name'] ?? null, 'Middle name', false);
        $lastName = $this->validateName($input['last_name'] ?? null, 'Last name', true);
        $fullName = implode(' ', array_values(array_filter(
            [$firstName, $middleName, $lastName],
            static fn (?string $part): bool => $part !== null && $part !== ''
        )));

        if (mb_strlen($fullName) > 120) {
            throw new InvalidArgumentException('The combined name must be 120 characters or fewer.');
        }

        $phone = $this->optionalString($input['phone'] ?? null, 'Contact number', 32);
        if ($phone !== null && !preg_match('/\A[0-9+(). -]{7,32}\z/', $phone)) {
            throw new InvalidArgumentException('Enter a valid contact number.');
        }

        $birthDate = $this->optionalDate($input['birth_date'] ?? null, 'Birthdate');
        if ($birthDate !== null) {
            $date = new DateTimeImmutable($birthDate);
            if ($date >= new DateTimeImmutable('today') || $date < new DateTimeImmutable('1900-01-01')) {
                throw new InvalidArgumentException('Enter a valid birthdate in the past.');
            }
        }

        $address = $this->optionalString($input['address'] ?? null, 'Address', 1000);
        if ($address !== null) {
            $address = str_replace(["\r\n", "\r"], "\n", $address);
            if (preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', $address)) {
                throw new InvalidArgumentException('Address contains unsupported characters.');
            }
        }

        $this->profiles->updatePersonalInformation($userId, [
            'first_name' => $firstName,
            'middle_name' => $middleName,
            'last_name' => $lastName,
            'name' => $fullName,
            'phone' => $phone,
            'birth_date' => $birthDate,
            'address' => $address,
        ]);

        return $fullName;
    }

    public function requestEmailChange(string $userId, array $input): void
    {
        $email = strtolower(trim($this->requiredString($input['new_email'] ?? null, 'New email')));
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Enter a valid email address.');
        }

        $currentPassword = $this->requiredString($input['current_password'] ?? null, 'Current password');
        if (strlen($currentPassword) > 4096) {
            throw new InvalidArgumentException('The current password is incorrect.');
        }

        $currentProfile = $this->profiles->findProfile($userId);
        if ($currentProfile === null) {
            throw new DomainException('Your registered-user profile could not be found.');
        }
        if (strtolower((string) $currentProfile['email']) === $email) {
            throw new InvalidArgumentException('That is already your current email address.');
        }

        $passwordHash = $this->profiles->passwordHashFor($userId);
        if ($passwordHash === null || !password_verify($currentPassword, $passwordHash)) {
            throw new InvalidArgumentException('The current password is incorrect.');
        }

        $this->profiles->clearExpiredEmailChangeRequests();
        if ($this->profiles->emailIsUnavailable($email, $userId)) {
            throw new InvalidArgumentException('That email address is already in use or pending verification.');
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiresAt = (new DateTimeImmutable('+1 hour'))->format('Y-m-d H:i:sP');

        try {
            if (!$this->profiles->storeEmailChangeRequest($userId, $email, $tokenHash, $expiresAt)) {
                throw new DomainException('An email change is already awaiting verification. Check your inbox before requesting another.');
            }
        } catch (PDOException $exception) {
            if ($exception->getCode() === '23505') {
                throw new InvalidArgumentException('That email address is already in use or pending verification.', 0, $exception);
            }
            throw $exception;
        }

        $verificationUrl = rtrim($this->applicationUrl, '/')
            . '/verify-email?token=' . rawurlencode($token);

        try {
            $this->emailVerification->sendEmailChangeConfirmation(
                $email,
                (string) $currentProfile['name'],
                $verificationUrl
            );
        } catch (Throwable $exception) {
            try {
                $this->profiles->clearEmailChangeRequest($userId, $tokenHash);
            } catch (Throwable $cleanupException) {
                error_log('DAAN failed to clear an unsent email verification: ' . $cleanupException->getMessage());
            }

            if ($exception instanceof DomainException) {
                throw $exception;
            }
            throw new DomainException('The verification email could not be sent. Check the server mail configuration and try again.', 0, $exception);
        }
    }

    public function updateDriverInformation(string $userId, array $input): void
    {
        $code = $this->optionalString($input['classification_code'] ?? null, 'Driver classification', 40);
        if ($code !== null && !in_array($code, ['student_permit', 'non_professional', 'professional'], true)) {
            throw new InvalidArgumentException('Select a valid driver classification.');
        }

        $licenseNumber = $this->optionalString($input['license_number'] ?? null, 'License number', 40);
        if ($licenseNumber !== null && !preg_match('/\A[A-Za-z0-9][A-Za-z0-9 -]{0,39}\z/', $licenseNumber)) {
            throw new InvalidArgumentException('Use letters, numbers, spaces, and hyphens for the license number.');
        }

        $licenseExpiryDate = $this->optionalDate($input['license_expiry_date'] ?? null, 'License expiry date');
        if ($licenseExpiryDate !== null && $licenseExpiryDate < '1900-01-01') {
            throw new InvalidArgumentException('Enter a valid license expiry date.');
        }

        $this->profiles->updateDriverInformation(
            $userId,
            $code,
            $licenseNumber,
            $licenseExpiryDate
        );
    }

    public function changePassword(string $userId, array $input): void
    {
        $currentPassword = $this->requiredString($input['current_password'] ?? null, 'Current password');
        $newPassword = $this->requiredString($input['new_password'] ?? null, 'New password');
        $confirmation = $this->requiredString($input['confirm_password'] ?? null, 'Confirm password');

        if (strlen($currentPassword) > 4096 || strlen($newPassword) < 10 || strlen($newPassword) > 4096) {
            throw new InvalidArgumentException('The new password must be at least 10 characters long.');
        }
        if (!hash_equals($newPassword, $confirmation)) {
            throw new InvalidArgumentException('The new password and confirmation do not match.');
        }

        $passwordHash = $this->profiles->passwordHashFor($userId);
        if ($passwordHash === null || !password_verify($currentPassword, $passwordHash)) {
            throw new InvalidArgumentException('The current password is incorrect.');
        }
        if (password_verify($newPassword, $passwordHash)) {
            throw new InvalidArgumentException('Choose a new password different from your current password.');
        }

        $this->profiles->updatePasswordHash($userId, password_hash($newPassword, PASSWORD_DEFAULT));
    }

    public function updateNotificationPreferences(string $userId, array $input): void
    {
        $preferences = [];
        foreach (self::NOTIFICATION_KEYS as $key) {
            $value = $input[$key] ?? null;
            if (!is_string($value) || !in_array($value, ['0', '1'], true)) {
                throw new InvalidArgumentException('Submit a valid value for each notification preference.');
            }
            $preferences[$key] = $value === '1';
        }

        $this->profiles->updateNotificationPreferences($userId, $preferences);
    }

    public function verifyEmailChange(string $token): array
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $token)) {
            throw new DomainException('This email verification link is invalid or has expired.');
        }

        $user = $this->profiles->verifyEmailChange(hash('sha256', $token));
        if ($user === null) {
            throw new DomainException('This email verification link is invalid or has expired.');
        }

        return $user;
    }

    private function validateName(mixed $value, string $label, bool $required): ?string
    {
        $name = $this->optionalString($value, $label, 120);
        if ($required && $name === null) {
            throw new InvalidArgumentException($label . ' is required.');
        }
        if ($name !== null && preg_match('/[\p{C}]/u', $name)) {
            throw new InvalidArgumentException($label . ' contains unsupported characters.');
        }

        return $name;
    }

    private function optionalString(mixed $value, string $label, int $maxLength): ?string
    {
        if (!is_string($value)) {
            throw new InvalidArgumentException('Enter a valid value for ' . strtolower($label) . '.');
        }
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        if (!mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > $maxLength) {
            throw new InvalidArgumentException($label . ' is too long or contains invalid text.');
        }

        return $value;
    }

    private function requiredString(mixed $value, string $label): string
    {
        if (!is_string($value) || trim($value) === '') {
            throw new InvalidArgumentException($label . ' is required.');
        }

        return $value;
    }

    private function optionalDate(mixed $value, string $label): ?string
    {
        $dateString = $this->optionalString($value, $label, 10);
        if ($dateString === null) {
            return null;
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $dateString, new DateTimeZone('UTC'));
        $errors = DateTimeImmutable::getLastErrors();
        if (
            $date === false
            || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))
            || $date->format('Y-m-d') !== $dateString
        ) {
            throw new InvalidArgumentException('Enter a valid ' . strtolower($label) . '.');
        }

        return $dateString;
    }
}
