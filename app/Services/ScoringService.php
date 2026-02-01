<?php

namespace App\Services;

use App\Models\QuizAttempt;
use App\Models\Question;
use App\Models\Option;
use App\Models\Answer;

class ScoringService
{
    public function calculateScore(QuizAttempt $attempt): int
    {
        $quiz = $attempt->quiz;
        $questions = $quiz->questions;
        $answers = $attempt->answers;

        $correctCount = 0;
        $totalQuestions = $questions->count();

        foreach ($questions as $question) {
            $userAnswer = $answers->firstWhere('question_id', $question->id);

            if (!$userAnswer) {
                continue;
            }

            if ($this->isAnswerCorrect($question, $userAnswer)) {
                $correctCount++;
            }
        }

        // Return score as percentage
        return $totalQuestions > 0
            ? (int) round(($correctCount / $totalQuestions) * 100)
            : 0;
    }

    protected function isAnswerCorrect(Question $question, Answer $answer): bool
    {
        return match ($question->type) {
            'multiple_choice' => $this->checkMultipleChoice($answer),
            'true_false' => $this->checkTrueFalse($answer),
            'short_answer' => $this->checkShortAnswer($question, $answer),
            default => false,
        };
    }

    protected function checkMultipleChoice(Answer $answer): bool
    {
        if (!$answer->option_id) {
            return false;
        }

        $option = Option::find($answer->option_id);

        return $option && $option->is_correct;
    }

    protected function checkTrueFalse(Answer $answer): bool
    {
        // True/false uses options table with is_correct flag
        return $this->checkMultipleChoice($answer);
    }

    protected function checkShortAnswer(Question $question, Answer $answer): bool
    {
        // For short answers, we need manual grading
        // Return false for now - this can be extended later
        return false;
    }

    public function getAttemptDetails(QuizAttempt $attempt): array
    {
        $quiz = $attempt->quiz;
        $questions = $quiz->questions;
        $answers = $attempt->answers;

        $details = [];

        foreach ($questions as $question) {
            $userAnswer = $answers->firstWhere('question_id', $question->id);

            $details[] = [
                'question' => $question->question,
                'type' => $question->type,
                'user_answer' => $userAnswer?->value ?? $userAnswer?->option?->label,
                'is_correct' => $userAnswer ? $this->isAnswerCorrect($question, $userAnswer) : false,
                'correct_answer' => $this->getCorrectAnswer($question),
            ];
        }

        return $details;
    }

    protected function getCorrectAnswer(Question $question): ?string
    {
        if ($question->type === 'short_answer') {
            return null; // Manual grading
        }

        $correctOption = $question->options()->where('is_correct', true)->first();

        return $correctOption?->label;
    }
}
