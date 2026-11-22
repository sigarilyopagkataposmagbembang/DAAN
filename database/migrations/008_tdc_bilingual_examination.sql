CREATE TABLE IF NOT EXISTS assessment_categories (
    id uuid PRIMARY KEY DEFAULT gen_random_uuid(),
    name varchar(180) NOT NULL UNIQUE,
    name_fil varchar(180) NOT NULL,
    description text,
    description_fil text,
    created_at timestamptz NOT NULL DEFAULT now()
);

ALTER TABLE assessments
    ADD COLUMN IF NOT EXISTS question_count integer,
    ADD COLUMN IF NOT EXISTS passing_percentage numeric(5,2),
    ADD COLUMN IF NOT EXISTS randomize_questions boolean NOT NULL DEFAULT true,
    ADD COLUMN IF NOT EXISTS randomize_choices boolean NOT NULL DEFAULT true,
    ADD COLUMN IF NOT EXISTS default_language varchar(5) NOT NULL DEFAULT 'en'
        CHECK (default_language IN ('en', 'fil'));

UPDATE assessments
SET question_count = COALESCE(question_count, 30),
    passing_percentage = COALESCE(passing_percentage, 80)
WHERE true;

ALTER TABLE assessments
    ALTER COLUMN question_count SET DEFAULT 30,
    ALTER COLUMN passing_percentage SET DEFAULT 80;

ALTER TABLE questions
    ADD COLUMN IF NOT EXISTS category_id uuid REFERENCES assessment_categories(id) ON DELETE RESTRICT,
    ADD COLUMN IF NOT EXISTS prompt_fil text,
    ADD COLUMN IF NOT EXISTS question_image text,
    ADD COLUMN IF NOT EXISTS explanation_fil text,
    ADD COLUMN IF NOT EXISTS difficulty varchar(20) NOT NULL DEFAULT 'beginner'
        CHECK (difficulty IN ('beginner', 'intermediate', 'advanced')),
    ADD COLUMN IF NOT EXISTS is_active boolean NOT NULL DEFAULT true;

ALTER TABLE answer_choices
    ADD COLUMN IF NOT EXISTS choice_text_fil text;

ALTER TABLE assessment_attempts
    ADD COLUMN IF NOT EXISTS attempt_number integer,
    ADD COLUMN IF NOT EXISTS expires_at timestamptz,
    ADD COLUMN IF NOT EXISTS total_questions integer,
    ADD COLUMN IF NOT EXISTS correct_answers integer,
    ADD COLUMN IF NOT EXISTS incorrect_answers integer,
    ADD COLUMN IF NOT EXISTS unanswered_questions integer,
    ADD COLUMN IF NOT EXISTS passing_percentage numeric(5,2),
    ADD COLUMN IF NOT EXISTS result_status varchar(10)
        CHECK (result_status IS NULL OR result_status IN ('passed', 'failed')),
    ADD COLUMN IF NOT EXISTS language varchar(5) NOT NULL DEFAULT 'en'
        CHECK (language IN ('en', 'fil')),
    ADD COLUMN IF NOT EXISTS updated_at timestamptz NOT NULL DEFAULT now();

CREATE INDEX IF NOT EXISTS questions_assessment_active_category_idx
    ON questions (assessment_id, is_active, category_id);
CREATE INDEX IF NOT EXISTS assessment_attempts_user_status_idx
    ON assessment_attempts (user_id, status, started_at DESC);

CREATE TABLE IF NOT EXISTS assessment_attempt_questions (
    attempt_id uuid NOT NULL REFERENCES assessment_attempts(id) ON DELETE CASCADE,
    question_id uuid NOT NULL REFERENCES questions(id) ON DELETE RESTRICT,
    position integer NOT NULL CHECK (position >= 0),
    PRIMARY KEY (attempt_id, question_id),
    UNIQUE (attempt_id, position)
);

CREATE INDEX IF NOT EXISTS assessment_attempt_questions_question_idx
    ON assessment_attempt_questions (question_id);

INSERT INTO assessment_categories (name, name_fil, description, description_fil)
VALUES
    ('Traffic Rules and Regulations', 'Mga Tuntunin at Regulasyon sa Trapiko',
     'Philippine traffic laws, right-of-way, and road regulations.',
     'Mga batas sa trapiko sa Pilipinas, right-of-way, at regulasyon sa daan.'),
    ('Road Signs and Pavement Markings', 'Mga Bantas at Marka sa Kalsada',
     'Traffic signs, signals, and pavement markings.',
     'Mga senyas sa trapiko, ilaw trapiko, at marka sa daanan.'),
    ('Safe and Defensive Driving', 'Ligtas at Defensive na Pagmamaneho',
     'Defensive techniques, hazard awareness, and safe driving.',
     'Mga defensive na teknik, pagkilala sa panganib, at ligtas na pagmamaneho.'),
    ('Basic Vehicle Knowledge', 'Batayang Kaalaman sa Sasakyan',
     'Vehicle components, maintenance, and pre-driving checks.',
     'Mga bahagi ng sasakyan, maintenance, at pagsusuri bago umandar.'),
    ('Driver Responsibility and Road Safety', 'Pananagutan ng Driver at Kaligtasan sa Kalsada',
     'Pedestrians, protective equipment, emergencies, and responsible behavior.',
     'Mga pedestrian, proteksiyon, emerhensiya, at responsableng asal.')
ON CONFLICT (name) DO UPDATE SET
    name_fil = EXCLUDED.name_fil,
    description = EXCLUDED.description,
    description_fil = EXCLUDED.description_fil;

INSERT INTO assessments (
    title, description, status, passing_score, passing_percentage,
    time_limit_minutes, question_count, randomize_questions,
    randomize_choices, default_language
)
SELECT 'DAAN TDC Practice Examination',
       'A Philippine driver education practice assessment.',
       'published', 80, 80, 30, 30, true, true, 'en'
WHERE NOT EXISTS (
    SELECT 1 FROM assessments WHERE title = 'DAAN TDC Practice Examination'
);
