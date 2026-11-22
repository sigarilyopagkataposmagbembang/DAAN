ALTER TABLE courses
    ADD COLUMN category varchar(100),
    ADD COLUMN duration_minutes integer
        CHECK (duration_minutes IS NULL OR duration_minutes > 0),
    ADD COLUMN learning_objectives text,
    ADD COLUMN requirements text;

CREATE INDEX courses_published_category_idx
    ON courses (category)
    WHERE status = 'published';

CREATE TABLE course_driver_classifications (
    course_id uuid NOT NULL REFERENCES courses(id) ON DELETE CASCADE,
    driver_classification_id uuid NOT NULL REFERENCES driver_classifications(id) ON DELETE RESTRICT,
    PRIMARY KEY (course_id, driver_classification_id)
);

CREATE INDEX course_driver_classifications_classification_idx
    ON course_driver_classifications (driver_classification_id, course_id);

CREATE TABLE course_lessons (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    module_id uuid NOT NULL REFERENCES course_modules(id) ON DELETE CASCADE,
    title varchar(180) NOT NULL,
    summary text,
    content text NOT NULL DEFAULT '',
    position integer NOT NULL CHECK (position >= 0),
    is_published boolean NOT NULL DEFAULT false,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    UNIQUE (module_id, position)
);

CREATE INDEX course_lessons_module_published_position_idx
    ON course_lessons (module_id, is_published, position);

INSERT INTO course_lessons (module_id, title, content, position, is_published)
SELECT id, title, content, 0, is_published
FROM course_modules
WHERE content ~ '[^[:space:]]';

CREATE TABLE lesson_progress (
    user_id uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    lesson_id uuid NOT NULL REFERENCES course_lessons(id) ON DELETE CASCADE,
    last_accessed_at timestamptz NOT NULL DEFAULT now(),
    completed_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    PRIMARY KEY (user_id, lesson_id)
);

CREATE INDEX lesson_progress_user_access_idx
    ON lesson_progress (user_id, last_accessed_at DESC);

CREATE INDEX lesson_progress_user_completion_idx
    ON lesson_progress (user_id, completed_at DESC)
    WHERE completed_at IS NOT NULL;
