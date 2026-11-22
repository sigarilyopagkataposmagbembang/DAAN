<?php

declare(strict_types=1);

namespace Daan\Repositories;

use PDO;

final class TdcExaminationRepository
{
    public function __construct(private readonly PDO $database)
    {
    }

    public function activeAssessment(): ?array
    {
        $statement = $this->database->query(
            "SELECT * FROM assessments
             WHERE status = 'published'
             ORDER BY updated_at DESC
             LIMIT 1"
        );
        $assessment = $statement->fetch();
        return is_array($assessment) ? $assessment : null;
    }

    public function dashboardData(string $userId): array
    {
        $assessment = $this->activeAssessment();
        $attempts = $this->database->prepare(
            "SELECT COUNT(*)::int FROM assessment_attempts
             WHERE user_id = :user_id AND status IN ('submitted', 'graded')"
        );
        $attempts->execute(['user_id' => $userId]);
        $attemptCount = (int) $attempts->fetchColumn();

        $summary = $this->database->prepare(
            "SELECT
                COALESCE(MAX(score), 0)::float AS best_score,
                COALESCE(AVG(score), 0)::float AS average_score,
                COALESCE(100.0 * COUNT(*) FILTER (WHERE passed) / NULLIF(COUNT(*), 0), 0)::float AS passing_rate
             FROM assessment_attempts
             WHERE user_id = :user_id AND status IN ('submitted', 'graded')"
        );
        $summary->execute(['user_id' => $userId]);
        $summaryRow = $summary->fetch();

        $latest = $this->database->prepare(
            "SELECT aa.*, a.title
             FROM assessment_attempts aa
             INNER JOIN assessments a ON a.id = aa.assessment_id
             WHERE aa.user_id = :user_id AND aa.status IN ('submitted', 'graded')
             ORDER BY aa.submitted_at DESC NULLS LAST
             LIMIT 1"
        );
        $latest->execute(['user_id' => $userId]);
        $latestRow = $latest->fetch();

        $history = $this->database->prepare(
            "SELECT aa.*, a.title
             FROM assessment_attempts aa
             INNER JOIN assessments a ON a.id = aa.assessment_id
             WHERE aa.user_id = :user_id AND aa.status IN ('submitted', 'graded')
             ORDER BY aa.submitted_at DESC NULLS LAST"
        );
        $history->execute(['user_id' => $userId]);

        $categories = $this->database->query(
            "SELECT id, name, name_fil FROM assessment_categories ORDER BY name"
        )->fetchAll();

        return [
            'assessment' => $assessment,
            'attempt_count' => $attemptCount,
            'summary' => is_array($summaryRow) ? $summaryRow : [],
            'latest' => is_array($latestRow) ? $latestRow : null,
            'history' => $history->fetchAll(),
            'categories' => $categories,
        ];
    }

    public function startAttempt(string $userId, string $assessmentId, string $language): ?array
    {
        $this->database->beginTransaction();
        try {
            $assessmentStatement = $this->database->prepare(
                "SELECT * FROM assessments
                 WHERE id = :id AND status = 'published'
                 LIMIT 1"
            );
            $assessmentStatement->execute(['id' => $assessmentId]);
            $assessment = $assessmentStatement->fetch();
            if (!is_array($assessment)) {
                $this->database->rollBack();
                return null;
            }

            $activeStatement = $this->database->prepare(
                "SELECT id FROM assessment_attempts
                 WHERE user_id = :user_id AND assessment_id = :assessment_id
                   AND status = 'in_progress'
                 ORDER BY started_at DESC
                 LIMIT 1"
            );
            $activeStatement->execute(['user_id' => $userId, 'assessment_id' => $assessmentId]);
            $activeId = $activeStatement->fetchColumn();
            if (is_string($activeId)) {
                $this->database->commit();
                return $this->findAttempt($userId, $activeId);
            }

            $questionCount = max(1, (int) ($assessment['question_count'] ?? 30));
            $questionCount = min($questionCount, 30);
            $questions = $this->database->prepare(
                "SELECT id FROM questions
                 WHERE assessment_id = :assessment_id AND is_active = true
                 ORDER BY random()
                 LIMIT :question_count"
            );
            $questions->bindValue('assessment_id', $assessmentId);
            $questions->bindValue('question_count', $questionCount, PDO::PARAM_INT);
            $questions->execute();
            $questionIds = $questions->fetchAll(PDO::FETCH_COLUMN);
            if (count($questionIds) < $questionCount) {
                $this->database->rollBack();
                return null;
            }

            $attemptNumber = $this->database->prepare(
                "SELECT COALESCE(MAX(attempt_number), 0) + 1
                 FROM assessment_attempts
                 WHERE user_id = :user_id AND assessment_id = :assessment_id"
            );
            $attemptNumber->execute(['user_id' => $userId, 'assessment_id' => $assessmentId]);
            $nextAttempt = (int) $attemptNumber->fetchColumn();
            $minutes = max(1, (int) ($assessment['time_limit_minutes'] ?? 30));
            $passing = (float) ($assessment['passing_percentage'] ?? $assessment['passing_score'] ?? 80);

            $insert = $this->database->prepare(
                "INSERT INTO assessment_attempts (
                    assessment_id, user_id, status, attempt_number, started_at, expires_at,
                    total_questions, passing_percentage, language
                 ) VALUES (
                    :assessment_id, :user_id, 'in_progress', :attempt_number, now(),
                    now() + (:minutes * interval '1 minute'), :total_questions,
                    :passing_percentage, :language
                 ) RETURNING id"
            );
            $insert->execute([
                'assessment_id' => $assessmentId,
                'user_id' => $userId,
                'attempt_number' => $nextAttempt,
                'minutes' => $minutes,
                'total_questions' => $questionCount,
                'passing_percentage' => $passing,
                'language' => $language,
            ]);
            $attemptId = $insert->fetchColumn();

            $link = $this->database->prepare(
                "INSERT INTO assessment_attempt_questions (attempt_id, question_id, position)
                 VALUES (:attempt_id, :question_id, :position)"
            );
            foreach ($questionIds as $position => $questionId) {
                $link->execute([
                    'attempt_id' => $attemptId,
                    'question_id' => $questionId,
                    'position' => $position,
                ]);
            }
            $this->database->commit();
            return $this->findAttempt($userId, (string) $attemptId);
        } catch (\Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    public function findAttempt(string $userId, string $attemptId): ?array
    {
        $statement = $this->database->prepare(
            "SELECT aa.*, a.title, a.description, a.randomize_choices
             FROM assessment_attempts aa
             INNER JOIN assessments a ON a.id = aa.assessment_id
             WHERE aa.id = :attempt_id AND aa.user_id = :user_id
             LIMIT 1"
        );
        $statement->execute(['attempt_id' => $attemptId, 'user_id' => $userId]);
        $attempt = $statement->fetch();
        return is_array($attempt) ? $attempt : null;
    }

    public function findAttemptQuestions(string $attemptId): array
    {
        $statement = $this->database->prepare(
            "SELECT q.id, q.prompt, q.prompt_fil, q.explanation, q.explanation_fil,
                    q.question_image, q.position, atq.position AS attempt_position,
                    ac.id AS choice_id, ac.choice_text, ac.choice_text_fil
             FROM assessment_attempt_questions atq
             INNER JOIN questions q ON q.id = atq.question_id
             INNER JOIN answer_choices ac ON ac.question_id = q.id
             WHERE atq.attempt_id = :attempt_id
             ORDER BY atq.position, ac.position"
        );
        $statement->execute(['attempt_id' => $attemptId]);
        return $statement->fetchAll();
    }

    public function findAttemptAnswers(string $attemptId): array
    {
        $statement = $this->database->prepare(
            "SELECT question_id, answer_choice_id
             FROM assessment_answers
             WHERE attempt_id = :attempt_id"
        );
        $statement->execute(['attempt_id' => $attemptId]);
        $answers = [];
        foreach ($statement->fetchAll() as $answer) {
            $answers[(string) $answer['question_id']] = (string) $answer['answer_choice_id'];
        }
        return $answers;
    }

    public function saveAnswer(string $attemptId, string $questionId, string $choiceId): bool
    {
        $statement = $this->database->prepare(
            "INSERT INTO assessment_answers (attempt_id, question_id, answer_choice_id, answered_at)
             SELECT :attempt_id, :question_id, :choice_id, now()
             WHERE EXISTS (
                 SELECT 1
                 FROM assessment_attempt_questions atq
                 INNER JOIN assessment_attempts aa ON aa.id = atq.attempt_id
                 WHERE atq.attempt_id = :existing_attempt
                   AND atq.question_id = :existing_question
                   AND aa.status = 'in_progress'
                   AND aa.expires_at > now()
             )
             AND EXISTS (
                 SELECT 1 FROM answer_choices ac
                 WHERE ac.id = :existing_choice AND ac.question_id = :choice_question
             )
             ON CONFLICT (attempt_id, question_id) DO UPDATE
             SET answer_choice_id = EXCLUDED.answer_choice_id,
                 answered_at = now()
             WHERE assessment_answers.answer_choice_id IS DISTINCT FROM EXCLUDED.answer_choice_id
             RETURNING id"
        );
        $statement->execute([
            'attempt_id' => $attemptId,
            'question_id' => $questionId,
            'choice_id' => $choiceId,
            'existing_attempt' => $attemptId,
            'existing_question' => $questionId,
            'existing_choice' => $choiceId,
            'choice_question' => $questionId,
        ]);
        return is_string($statement->fetchColumn());
    }

    public function submitAttempt(string $attemptId, string $userId): ?array
    {
        $this->database->beginTransaction();
        try {
            $attempt = $this->findAttempt($userId, $attemptId);
            if ($attempt === null || in_array($attempt['status'], ['submitted', 'graded'], true)) {
                $this->database->rollBack();
                return null;
            }

            $locked = $this->database->prepare(
                "SELECT * FROM assessment_attempts
                 WHERE id = :id AND user_id = :user_id
                 FOR UPDATE"
            );
            $locked->execute(['id' => $attemptId, 'user_id' => $userId]);
            $lockedAttempt = $locked->fetch();
            if (!is_array($lockedAttempt)) {
                $this->database->rollBack();
                return null;
            }

            $scoring = $this->database->prepare(
                "WITH selected AS (
                    SELECT atq.question_id, aa.answer_choice_id
                    FROM assessment_attempt_questions atq
                    LEFT JOIN assessment_answers aa
                        ON aa.attempt_id = atq.attempt_id
                       AND aa.question_id = atq.question_id
                    WHERE atq.attempt_id = :attempt_id
                 )
                 SELECT
                    count(*)::int AS total_questions,
                    count(ac.id) FILTER (WHERE ac.is_correct = true)::int AS correct_answers,
                    count(ac.id) FILTER (WHERE ac.id IS NOT NULL AND ac.is_correct = false)::int AS incorrect_answers,
                    count(*) FILTER (WHERE s.answer_choice_id IS NULL)::int AS unanswered_questions
                 FROM selected s
                 LEFT JOIN answer_choices ac ON ac.id = s.answer_choice_id"
            );
            $scoring->execute(['attempt_id' => $attemptId]);
            $scoreRow = $scoring->fetch();
            $total = max(1, (int) ($scoreRow['total_questions'] ?? 0));
            $correct = (int) ($scoreRow['correct_answers'] ?? 0);
            $incorrect = (int) ($scoreRow['incorrect_answers'] ?? 0);
            $unanswered = (int) ($scoreRow['unanswered_questions'] ?? 0);
            $percentage = round(($correct / $total) * 100, 2);
            $passing = (float) ($lockedAttempt['passing_percentage'] ?? 80);
            $passed = $percentage >= $passing;
            $submittedAt = $passed ? 'graded' : 'graded';

            $update = $this->database->prepare(
                "UPDATE assessment_attempts
                 SET status = 'graded',
                     submitted_at = now(),
                     score = :score,
                     passed = :passed,
                     total_questions = :total,
                     correct_answers = :correct,
                     incorrect_answers = :incorrect,
                     unanswered_questions = :unanswered,
                     result_status = :result_status,
                     updated_at = now()
                 WHERE id = :attempt_id
                 RETURNING id"
            );
            $update->execute([
                'score' => $percentage,
                'passed' => $passed,
                'total' => $total,
                'correct' => $correct,
                'incorrect' => $incorrect,
                'unanswered' => $unanswered,
                'result_status' => $passed ? 'passed' : 'failed',
                'attempt_id' => $attemptId,
            ]);
            $this->database->commit();
            return $this->findAttempt($userId, $attemptId);
        } catch (\Throwable $exception) {
            if ($this->database->inTransaction()) {
                $this->database->rollBack();
            }
            throw $exception;
        }
    }

    public function resultReview(string $userId, string $attemptId): ?array
    {
        $attempt = $this->findAttempt($userId, $attemptId);
        if ($attempt === null || !in_array($attempt['status'], ['submitted', 'graded'], true)) {
            return null;
        }
        $statement = $this->database->prepare(
            "SELECT q.id AS question_id, q.prompt, q.prompt_fil, q.explanation, q.explanation_fil,
                    ac.id AS choice_id, ac.choice_text, ac.choice_text_fil, ac.is_correct,
                    selected.answer_choice_id,
                    c.name AS category_name, c.name_fil AS category_name_fil
             FROM assessment_attempt_questions atq
             INNER JOIN questions q ON q.id = atq.question_id
             LEFT JOIN assessment_categories c ON c.id = q.category_id
             LEFT JOIN answer_choices ac ON ac.question_id = q.id
             LEFT JOIN assessment_answers selected
                 ON selected.attempt_id = atq.attempt_id
                AND selected.question_id = atq.question_id
             WHERE atq.attempt_id = :attempt_id
             ORDER BY atq.position, ac.position"
        );
        $statement->execute(['attempt_id' => $attemptId]);
        return ['attempt' => $attempt, 'rows' => $statement->fetchAll()];
    }

    public function categoryPerformance(string $userId): array
    {
        $statement = $this->database->prepare(
            "WITH submitted AS (
                SELECT aa.id
                FROM assessment_attempts aa
                WHERE aa.user_id = :user_id
                  AND aa.status IN ('submitted', 'graded')
            )
            SELECT c.id, c.name, c.name_fil,
                   count(ac.id) FILTER (WHERE ac.is_correct = true) AS correct_answers,
                   count(aa.answer_choice_id) AS answered_questions
            FROM assessment_categories c
            JOIN questions q ON q.category_id = c.id
            JOIN assessment_attempt_questions atq ON atq.question_id = q.id
            JOIN submitted s ON s.id = atq.attempt_id
            LEFT JOIN assessment_answers aa
                ON aa.attempt_id = atq.attempt_id
               AND aa.question_id = atq.question_id
            LEFT JOIN answer_choices ac ON ac.id = aa.answer_choice_id
            GROUP BY c.id, c.name, c.name_fil
            HAVING count(aa.answer_choice_id) > 0
            ORDER BY c.name"
        );
        $statement->execute(['user_id' => $userId]);
        return $statement->fetchAll();
    }
}
