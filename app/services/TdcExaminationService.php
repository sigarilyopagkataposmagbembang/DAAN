<?php

declare(strict_types=1);

namespace Daan\Services;

use Daan\Repositories\TdcExaminationRepository;
use InvalidArgumentException;

final class TdcExaminationService
{
    public function __construct(private readonly TdcExaminationRepository $examinations)
    {
    }

    public function dashboard(string $userId, mixed $language): array
    {
        $data = $this->examinations->dashboardData($userId);
        $data['language'] = $this->normalizeLanguage($language);
        $data['category_performance'] = $this->examinations->categoryPerformance($userId);
        return $data;
    }

    public function start(string $userId, mixed $assessmentId, mixed $language): array
    {
        $assessmentId = $this->validateUuid($assessmentId, 'Assessment');
        $language = $this->normalizeLanguage($language);
        $attempt = $this->examinations->startAttempt($userId, $assessmentId, $language);
        if ($attempt === null) {
            throw new InvalidArgumentException('No examination is available or the question bank is incomplete.');
        }
        return $attempt;
    }

    public function examination(string $userId, string $attemptId, mixed $language): ?array
    {
        $attempt = $this->examinations->findAttempt($userId, $attemptId);
        if ($attempt === null) {
            return null;
        }
        if (in_array($attempt['status'], ['submitted', 'graded'], true)) {
            return $this->examinations->resultReview($userId, $attemptId);
        }

        $expiresAt = strtotime((string) $attempt['expires_at']);
        if ($expiresAt !== false && $expiresAt <= time()) {
            $attempt = $this->examinations->submitAttempt($attemptId, $userId);
            if ($attempt === null) {
                return null;
            }
            return $this->examinations->resultReview($userId, $attemptId);
        }

        $rows = $this->examinations->findAttemptQuestions($attemptId);
        $questions = [];
        foreach ($rows as $row) {
            $questionId = (string) $row['id'];
            if (!isset($questions[$questionId])) {
                $questions[$questionId] = [
                    'id' => $questionId,
                    'prompt' => $row['prompt'],
                    'prompt_fil' => $row['prompt_fil'],
                    'position' => (int) $row['attempt_position'],
                    'question_image' => $row['question_image'],
                    'choices' => [],
                ];
            }
            $questions[$questionId]['choices'][] = [
                'id' => $row['choice_id'],
                'choice_text' => $row['choice_text'],
                'choice_text_fil' => $row['choice_text_fil'],
            ];
        }
        $questions = array_values($questions);
        usort($questions, static fn (array $a, array $b): int => $a['position'] <=> $b['position']);

        return [
            'attempt' => $attempt,
            'questions' => $questions,
            'answers' => $this->examinations->findAttemptAnswers($attemptId),
            'language' => $this->normalizeLanguage($language ?: ($attempt['language'] ?? 'en')),
        ];
    }

    public function saveAnswer(string $userId, mixed $attemptId, mixed $questionId, mixed $choiceId): void
    {
        $attemptId = $this->validateUuid($attemptId, 'Attempt');
        $questionId = $this->validateUuid($questionId, 'Question');
        $choiceId = $this->validateUuid($choiceId, 'Choice');
        $attempt = $this->examinations->findAttempt($userId, $attemptId);
        if ($attempt === null || $attempt['status'] !== 'in_progress') {
            throw new InvalidArgumentException('This examination cannot accept answers.');
        }
        if (!$this->examinations->saveAnswer($attemptId, $questionId, $choiceId)) {
            throw new InvalidArgumentException('This answer is invalid or the examination has expired.');
        }
    }

    public function submit(string $userId, mixed $attemptId): array
    {
        $attemptId = $this->validateUuid($attemptId, 'Attempt');
        $result = $this->examinations->submitAttempt($attemptId, $userId);
        if ($result === null) {
            throw new InvalidArgumentException('This examination attempt is unavailable or already submitted.');
        }
        $review = $this->examinations->resultReview($userId, $attemptId);
        if ($review === null) {
            throw new InvalidArgumentException('The examination result is unavailable.');
        }
        return $review;
    }

    public function result(string $userId, mixed $attemptId, mixed $language): ?array
    {
        $attemptId = $this->validateUuid($attemptId, 'Attempt');
        $review = $this->examinations->resultReview($userId, $attemptId);
        if ($review !== null) {
            $review['language'] = $this->normalizeLanguage($language ?: ($review['attempt']['language'] ?? 'en'));
        }
        return $review;
    }

    private function normalizeLanguage(mixed $language): string
    {
        return is_string($language) && $language === 'fil' ? 'fil' : 'en';
    }

    private function validateUuid(mixed $value, string $label): string
    {
        if (
            !is_string($value)
            || preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $value) !== 1
        ) {
            throw new InvalidArgumentException($label . ' is invalid.');
        }
        return strtolower($value);
    }
}
