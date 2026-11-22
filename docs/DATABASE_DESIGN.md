# DAAN Database Design

The schema targets Supabase PostgreSQL. UUID primary keys use PostgreSQL `gen_random_uuid()`; timestamps use `timestamptz` and UTC database defaults. Apply the numbered files in `database/migrations/` in order with `composer db:migrate`. Applied migration checksums are recorded in `schema_migrations`; edit an unapplied migration freely, but add a new migration after one has been applied.

## Tables

| Table | Purpose and key relationships |
| --- | --- |
| `users` | Credentials, structured name, verified/current and pending email, account status, unique case-insensitive email index, and constrained system role. |
| `driver_classifications` | Independent reference values: `student_permit`, `non_professional`, `professional`. |
| `driver_profiles` | Optional per-user contact, birthdate, address, license details, and classification reference. |
| `courses` | Course metadata, dynamic category, objectives, requirements, duration, publication state, and enrollment availability. |
| `course_driver_classifications` | Optional course eligibility mappings; no mappings means the course is open to any registered user's classification. |
| `course_modules` | Ordered course modules. |
| `course_lessons` | Ordered, text-based lessons within modules. Existing non-empty module content is migrated into a lesson. |
| `course_enrollments` | Unique user/course enrollment and completion state. |
| `lesson_progress` | Unique per-user lesson record with last-accessed and completed timestamps. |
| `assessments` | Assessment settings and optional course relationship. |
| `questions` | Ordered questions for an assessment. |
| `answer_choices` | Ordered options and correctness marker. |
| `assessment_attempts` | User attempt state, score, and result. |
| `assessment_answers` | A user's selected choice per question and attempt. |
| `documents` | Private-storage metadata only; no upload or OCR workflow is active. |
| `knowledge_base_articles` | Curated article and source metadata. |
| `notifications` | Per-user messages and read state. |
| `notification_preferences` | Per-user choices for course, learning-material, examination, and platform announcements. |
| `audit_logs` | Administrative action, actor, entity, structured metadata, and timestamp. |

Foreign keys define deletion behavior; checks constrain role/state/value ranges; unique constraints prevent duplicate enrollments and repeated question positions/answers. Relevant lookup and timeline indexes are included in each migration.

## Authentication and authorization separation

`users.role` is authorization and is restricted to `registered_user` and `administrator`. `driver_profiles.driver_classification_id` is a distinct optional driver attribute. Guest access does not create database rows. Email changes retain the current address until a one-hour, single-use verification token is confirmed; only its SHA-256 hash is stored.

Course lesson content and progress are queried by the authenticated user ID and require an active or completed enrollment. Enrollment creation rechecks publication, availability, account role/status, and course classification eligibility in the database statement.

## Migrations and reference data

- Migrations are ordered SQL files in `database/migrations/`.
- Migration `005_profile_preferences_email_verification.sql` adds the profile fields, pending-email verification state, and notification preferences.
- Migration `006_course_learning_progress.sql` adds course discovery metadata, classification eligibility, lessons, and per-user lesson progress.
- Course progress is derived from completed published lessons divided by published lessons. Opening a lesson records access only; completion is an explicit action. The catalog is not seeded with sample courses.
- The CLI runner applies each migration transactionally and rejects checksum drift.
- `database/seeds/001_driver_classifications.sql` is safe to re-run.
- No default administrator or sample credentials are seeded.

For detailed setup and private administrator promotion, see [SETUP_GUIDE.md](SETUP_GUIDE.md).
