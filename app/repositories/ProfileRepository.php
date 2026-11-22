<?php

declare(strict_types=1);

namespace Daan\Repositories;

use PDO;
use RuntimeException;
use Throwable;

final class ProfileRepository
{
    public function __construct(private readonly PDO $database)
    {
    }

    public function findProfile(string $userId): ?array
    {
        $statement = $this->database->prepare(
            'SELECT u.id, u.name, u.first_name, u.middle_name, u.last_name, u.email,
                    CASE WHEN u.email_change_expires_at > now() THEN u.pending_email ELSE NULL END AS pending_email,
                    u.email_verified_at, u.created_at, u.is_active,
                    dp.phone, dp.birth_date, dp.address, dp.license_number, dp.license_expiry_date,
                    dc.code AS classification_code, dc.name AS classification_name
             FROM users AS u
             LEFT JOIN driver_profiles AS dp ON dp.user_id = u.id
             LEFT JOIN driver_classifications AS dc ON dc.id = dp.driver_classification_id
             WHERE u.id = :user_id AND u.role = \'registered_user\'
             LIMIT 1'
        );
        $statement->execute(['user_id' => $userId]);
        $profile = $statement->fetch();

        return is_array($profile) ? $profile : null;
    }

    public function findClassifications(): array
    {
        return $this->database
            ->query('SELECT code, name FROM driver_classifications ORDER BY name')
            ->fetchAll();
    }

    public function findLearningSummary(string $userId): array
    {
        $enrollmentStatement = $this->database->prepare(
            "SELECT
                COUNT(*) FILTER (WHERE status IN ('active', 'completed')) AS enrolled_courses,
                COUNT(*) FILTER (WHERE status = 'completed') AS completed_courses
             FROM course_enrollments
             WHERE user_id = :user_id"
        );
        $enrollmentStatement->execute(['user_id' => $userId]);
        $enrollments = $enrollmentStatement->fetch() ?: [];

        $attemptCount = $this->database->prepare(
            "SELECT COUNT(*)
             FROM assessment_attempts
             WHERE user_id = :user_id AND status IN ('submitted', 'graded')"
        );
        $attemptCount->execute(['user_id' => $userId]);

        $latestAssessment = $this->database->prepare(
            "SELECT a.title, aa.score, aa.submitted_at
             FROM assessment_attempts AS aa
             INNER JOIN assessments AS a ON a.id = aa.assessment_id
             WHERE aa.user_id = :user_id
               AND aa.status = 'graded'
               AND aa.score IS NOT NULL
               AND aa.submitted_at IS NOT NULL
             ORDER BY aa.submitted_at DESC
             LIMIT 1"
        );
        $latestAssessment->execute(['user_id' => $userId]);
        $latest = $latestAssessment->fetch();

        return [
            'enrolled_courses' => (int) ($enrollments['enrolled_courses'] ?? 0),
            'completed_courses' => (int) ($enrollments['completed_courses'] ?? 0),
            'practice_examinations_taken' => (int) $attemptCount->fetchColumn(),
            'latest_practice_exam' => is_array($latest) ? $latest : null,
        ];
    }

    public function findNotificationPreferences(string $userId): array
    {
        $statement = $this->database->prepare(
            'SELECT course_announcements::int AS course_announcements,
                    new_learning_materials::int AS new_learning_materials,
                    examination_reminders::int AS examination_reminders,
                    platform_announcements::int AS platform_announcements
             FROM notification_preferences
             WHERE user_id = :user_id'
        );
        $statement->execute(['user_id' => $userId]);
        $preferences = $statement->fetch();

        if (!is_array($preferences)) {
            return [
                'course_announcements' => true,
                'new_learning_materials' => true,
                'examination_reminders' => true,
                'platform_announcements' => true,
            ];
        }

        foreach ($preferences as $key => $value) {
            $preferences[$key] = (int) $value === 1;
        }

        return $preferences;
    }

    public function updatePersonalInformation(string $userId, array $data): void
    {
        $this->database->beginTransaction();

        try {
            $account = $this->database->prepare(
                'UPDATE users
                 SET first_name = :first_name,
                     middle_name = :middle_name,
                     last_name = :last_name,
                     name = :name,
                     updated_at = now()
                 WHERE id = :user_id AND role = \'registered_user\''
            );
            $account->execute([
                'first_name' => $data['first_name'],
                'middle_name' => $data['middle_name'],
                'last_name' => $data['last_name'],
                'name' => $data['name'],
                'user_id' => $userId,
            ]);

            if ($account->rowCount() !== 1) {
                throw new RuntimeException('The registered user profile could not be updated.');
            }

            $profile = $this->database->prepare(
                'INSERT INTO driver_profiles (user_id, phone, birth_date, address)
                 VALUES (:user_id, :phone, :birth_date, :address)
                 ON CONFLICT (user_id) DO UPDATE
                 SET phone = EXCLUDED.phone,
                     birth_date = EXCLUDED.birth_date,
                     address = EXCLUDED.address,
                     updated_at = now()'
            );
            $profile->execute([
                'user_id' => $userId,
                'phone' => $data['phone'],
                'birth_date' => $data['birth_date'],
                'address' => $data['address'],
            ]);

            $this->database->commit();
        } catch (Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    public function updateDriverInformation(
        string $userId,
        ?string $classificationCode,
        ?string $licenseNumber,
        ?string $licenseExpiryDate
    ): void {
        $classificationId = null;
        if ($classificationCode !== null) {
            $classification = $this->database->prepare(
                'SELECT id FROM driver_classifications WHERE code = :code LIMIT 1'
            );
            $classification->execute(['code' => $classificationCode]);
            $classificationId = $classification->fetchColumn();
            if (!is_string($classificationId)) {
                throw new \InvalidArgumentException('Select a valid driver classification.');
            }
        }

        $statement = $this->database->prepare(
            'INSERT INTO driver_profiles (user_id, driver_classification_id, license_number, license_expiry_date)
             VALUES (:user_id, :classification_id, :license_number, :license_expiry_date)
             ON CONFLICT (user_id) DO UPDATE
             SET driver_classification_id = EXCLUDED.driver_classification_id,
                 license_number = EXCLUDED.license_number,
                 license_expiry_date = EXCLUDED.license_expiry_date,
                 updated_at = now()'
        );
        $statement->execute([
            'user_id' => $userId,
            'classification_id' => $classificationId,
            'license_number' => $licenseNumber,
            'license_expiry_date' => $licenseExpiryDate,
        ]);
    }

    public function passwordHashFor(string $userId): ?string
    {
        $statement = $this->database->prepare(
            'SELECT password_hash FROM users WHERE id = :user_id AND role = \'registered_user\' LIMIT 1'
        );
        $statement->execute(['user_id' => $userId]);
        $hash = $statement->fetchColumn();

        return is_string($hash) ? $hash : null;
    }

    public function updatePasswordHash(string $userId, string $passwordHash): void
    {
        $statement = $this->database->prepare(
            'UPDATE users
             SET password_hash = :password_hash, updated_at = now()
             WHERE id = :user_id AND role = \'registered_user\''
        );
        $statement->execute(['password_hash' => $passwordHash, 'user_id' => $userId]);
        if ($statement->rowCount() !== 1) {
            throw new RuntimeException('The password could not be updated.');
        }
    }

    public function emailIsUnavailable(string $email, string $currentUserId): bool
    {
        $statement = $this->database->prepare(
            'SELECT EXISTS (
                SELECT 1 FROM users
                WHERE lower(email) = lower(:current_email) AND id <> :current_user
                UNION ALL
                SELECT 1 FROM users
                WHERE lower(pending_email) = lower(:pending_email) AND id <> :pending_user
            )'
        );
        $statement->execute([
            'current_email' => $email,
            'current_user' => $currentUserId,
            'pending_email' => $email,
            'pending_user' => $currentUserId,
        ]);

        return in_array($statement->fetchColumn(), [true, 1, '1', 't', 'true'], true);
    }

    public function clearExpiredEmailChangeRequests(): void
    {
        $this->database->exec(
            'UPDATE users
             SET pending_email = NULL,
                 email_change_token_hash = NULL,
                 email_change_expires_at = NULL,
                 updated_at = now()
             WHERE email_change_expires_at <= now()'
        );
    }

    public function storeEmailChangeRequest(string $userId, string $email, string $tokenHash, string $expiresAt): bool
    {
        $statement = $this->database->prepare(
            'UPDATE users
             SET pending_email = :pending_email,
                 email_change_token_hash = :token_hash,
                 email_change_expires_at = :expires_at,
                 updated_at = now()
             WHERE id = :user_id
               AND role = \'registered_user\'
               AND (pending_email IS NULL OR email_change_expires_at <= now())'
        );
        $statement->execute([
            'pending_email' => $email,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
            'user_id' => $userId,
        ]);

        return $statement->rowCount() === 1;
    }

    public function clearEmailChangeRequest(string $userId, string $tokenHash): void
    {
        $statement = $this->database->prepare(
            'UPDATE users
             SET pending_email = NULL,
                 email_change_token_hash = NULL,
                 email_change_expires_at = NULL,
                 updated_at = now()
             WHERE id = :user_id AND email_change_token_hash = :token_hash'
        );
        $statement->execute(['user_id' => $userId, 'token_hash' => $tokenHash]);
    }

    public function verifyEmailChange(string $tokenHash): ?array
    {
        $statement = $this->database->prepare(
            'UPDATE users
             SET email = pending_email,
                 email_verified_at = now(),
                 pending_email = NULL,
                 email_change_token_hash = NULL,
                 email_change_expires_at = NULL,
                 updated_at = now()
             WHERE email_change_token_hash = :token_hash
               AND email_change_expires_at > now()
               AND pending_email IS NOT NULL
             RETURNING id, name, email, role'
        );
        $statement->execute(['token_hash' => $tokenHash]);
        $user = $statement->fetch();

        return is_array($user) ? $user : null;
    }

    public function updateNotificationPreferences(string $userId, array $preferences): void
    {
        $statement = $this->database->prepare(
            'INSERT INTO notification_preferences (
                user_id, course_announcements, new_learning_materials,
                examination_reminders, platform_announcements
             ) VALUES (
                :user_id, :course_announcements, :new_learning_materials,
                :examination_reminders, :platform_announcements
             )
             ON CONFLICT (user_id) DO UPDATE
             SET course_announcements = EXCLUDED.course_announcements,
                 new_learning_materials = EXCLUDED.new_learning_materials,
                 examination_reminders = EXCLUDED.examination_reminders,
                 platform_announcements = EXCLUDED.platform_announcements,
                 updated_at = now()'
        );
        $statement->execute([
            'user_id' => $userId,
            'course_announcements' => $preferences['course_announcements'],
            'new_learning_materials' => $preferences['new_learning_materials'],
            'examination_reminders' => $preferences['examination_reminders'],
            'platform_announcements' => $preferences['platform_announcements'],
        ]);
    }
}
