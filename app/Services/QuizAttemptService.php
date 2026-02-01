<?php

namespace App\Services;

use App\Models\QuizAttempt;
use App\Models\Answer;
use App\Services\ScoringService;
use Illuminate\Support\Str;

class QuizAttemptService
{
    protected ScoringService $scoringService;

    public function __construct(ScoringService $scoringService)
    {
        $this->scoringService = $scoringService;
    }

    public function startAttempt(string $quizId, ?int $userId): QuizAttempt
    {
        return QuizAttempt::create([
            'id' => Str::uuid(),
            'quiz_id' => $quizId,
            'user_id' => $userId,
            'score' => null,
            'completed_at' => null,
        ]);
    }

    public function submitAttempt(string $attemptId, array $answers): QuizAttempt
    {
        $attempt = QuizAttempt::findOrFail($attemptId);

        // Save all answers
        foreach ($answers as $answerData) {
            Answer::create([
                'id' => Str::uuid(),
                'attempt_id' => $attemptId,
                'question_id' => $answerData['question_id'],
                'option_id' => $answerData['option_id'] ?? null,
                'value' => $answerData['value'] ?? null,
            ]);
        }

        // Calculate score
        $score = $this->scoringService->calculateScore($attempt);

        // Mark as completed
        $attempt->update([
            'score' => $score,
            'completed_at' => now(),
        ]);

        return $attempt->fresh();
    }

    public function getAttempt(string $attemptId): QuizAttempt
    {
        return QuizAttempt::with(['quiz', 'answers.question', 'answers.option'])
            ->findOrFail($attemptId);
    }

    public function getUserAttempts(int $userId, int $perPage = 10)
    {
        return QuizAttempt::where('user_id', $userId)
            ->with('quiz')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function getQuizAttempts(string $quizId, int $perPage = 10)
    {
        return QuizAttempt::where('quiz_id', $quizId)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }
}
