CREATE TABLE assessments (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    course_id uuid REFERENCES courses(id) ON DELETE SET NULL,
    title varchar(180) NOT NULL,
    description text,
    status varchar(20) NOT NULL DEFAULT 'draft'
        CHECK (status IN ('draft', 'published', 'archived')),
    passing_score numeric(5,2) NOT NULL DEFAULT 75
        CHECK (passing_score >= 0 AND passing_score <= 100),
    time_limit_minutes integer CHECK (time_limit_minutes IS NULL OR time_limit_minutes > 0),
    created_by uuid REFERENCES users(id) ON DELETE SET NULL,
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX assessments_course_status_idx ON assessments (course_id, status);

CREATE TABLE questions (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    assessment_id uuid NOT NULL REFERENCES assessments(id) ON DELETE CASCADE,
    prompt text NOT NULL,
    explanation text,
    position integer NOT NULL CHECK (position >= 0),
    points numeric(6,2) NOT NULL DEFAULT 1 CHECK (points > 0),
    created_at timestamptz NOT NULL DEFAULT now(),
    updated_at timestamptz NOT NULL DEFAULT now(),
    UNIQUE (assessment_id, position)
);

CREATE TABLE answer_choices (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    question_id uuid NOT NULL REFERENCES questions(id) ON DELETE CASCADE,
    choice_text text NOT NULL,
    is_correct boolean NOT NULL DEFAULT false,
    position integer NOT NULL CHECK (position >= 0),
    UNIQUE (question_id, position),
    UNIQUE (question_id, id)
);

CREATE TABLE assessment_attempts (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    assessment_id uuid NOT NULL REFERENCES assessments(id) ON DELETE RESTRICT,
    user_id uuid NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    status varchar(20) NOT NULL DEFAULT 'in_progress'
        CHECK (status IN ('in_progress', 'submitted', 'graded', 'abandoned')),
    score numeric(6,2) CHECK (score IS NULL OR (score >= 0 AND score <= 100)),
    passed boolean,
    started_at timestamptz NOT NULL DEFAULT now(),
    submitted_at timestamptz,
    created_at timestamptz NOT NULL DEFAULT now(),
    CHECK ((status IN ('submitted', 'graded')) = (submitted_at IS NOT NULL))
);

CREATE INDEX assessment_attempts_user_assessment_idx
    ON assessment_attempts (user_id, assessment_id, started_at DESC);

CREATE TABLE assessment_answers (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    attempt_id uuid NOT NULL REFERENCES assessment_attempts(id) ON DELETE CASCADE,
    question_id uuid NOT NULL REFERENCES questions(id) ON DELETE RESTRICT,
    answer_choice_id uuid,
    answered_at timestamptz NOT NULL DEFAULT now(),
    UNIQUE (attempt_id, question_id),
    FOREIGN KEY (question_id, answer_choice_id)
        REFERENCES answer_choices (question_id, id) ON DELETE RESTRICT
);

CREATE INDEX assessment_answers_choice_idx ON assessment_answers (answer_choice_id);
