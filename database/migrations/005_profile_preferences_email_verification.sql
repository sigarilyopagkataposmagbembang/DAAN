ALTER TABLE users
    ADD COLUMN first_name varchar(120),
    ADD COLUMN middle_name varchar(120),
    ADD COLUMN last_name varchar(120),
    ADD COLUMN pending_email varchar(254),
    ADD COLUMN email_change_token_hash char(64),
    ADD COLUMN email_change_expires_at timestamptz;

WITH name_parts AS (
    SELECT id, regexp_split_to_array(btrim(name), '[[:space:]]+') AS parts
    FROM users
)
UPDATE users AS account
SET first_name = name_parts.parts[1],
    middle_name = CASE
        WHEN cardinality(name_parts.parts) > 2
        THEN array_to_string(name_parts.parts[2:cardinality(name_parts.parts) - 1], ' ')
        ELSE NULL
    END,
    last_name = CASE
        WHEN cardinality(name_parts.parts) > 1
        THEN name_parts.parts[cardinality(name_parts.parts)]
        ELSE NULL
    END
FROM name_parts
WHERE account.id = name_parts.id;

ALTER TABLE users
    ADD CONSTRAINT users_email_change_fields_consistent CHECK (
        (pending_email IS NULL AND email_change_token_hash IS NULL AND email_change_expires_at IS NULL)
        OR
        (pending_email IS NOT NULL AND email_change_token_hash IS NOT NULL AND email_change_expires_at IS NOT NULL)
    );

CREATE UNIQUE INDEX users_pending_email_lower_unique
    ON users (lower(pending_email))
    WHERE pending_email IS NOT NULL;

CREATE INDEX users_email_change_expiry_idx
    ON users (email_change_expires_at)
    WHERE email_change_expires_at IS NOT NULL;

ALTER TABLE driver_profiles
    ADD COLUMN license_number varchar(40),
    ADD COLUMN license_expiry_date date;

CREATE TABLE notification_preferences (
    user_id uuid PRIMARY KEY REFERENCES users(id) ON DELETE CASCADE,
    course_announcements boolean NOT NULL DEFAULT true,
    new_learning_materials boolean NOT NULL DEFAULT true,
    examination_reminders boolean NOT NULL DEFAULT true,
    platform_announcements boolean NOT NULL DEFAULT true,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);
