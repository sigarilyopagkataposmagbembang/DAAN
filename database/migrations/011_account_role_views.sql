ALTER TABLE users DROP CONSTRAINT IF EXISTS users_role_check;
ALTER TABLE users
    ADD CONSTRAINT users_role_check
    CHECK (role IN (
        'registered_user',
        'administrator',
        'course_manager',
        'driving_instructor',
        'mentor'
    ));

CREATE INDEX IF NOT EXISTS users_role_active_idx
    ON users (role, is_active);
