<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\QuizAttemptService;
use App\Services\QuizService;
use App\Services\ScoringService;
use Illuminate\Support\Facades\Auth;

class QuizAttemptController extends Controller
{
    protected QuizAttemptService $attemptService;
    protected QuizService $quizService;
    protected ScoringService $scoringService;

    public function __construct(
        QuizAttemptService $attemptService,
        QuizService $quizService,
        ScoringService $scoringService
    ) {
        $this->attemptService = $attemptService;
        $this->quizService = $quizService;
        $this->scoringService = $scoringService;
    }

    public function start(string $quizId)
    {
        $quiz = $this->quizService->getQuizDetail($quizId);

        if (!$quiz->is_published) {
            abort(404);
        }

        // Check if user has an incomplete attempt
        $existingAttempt = \App\Models\QuizAttempt::where('quiz_id', $quizId)
            ->where('user_id', Auth::id())
            ->whereNull('completed_at')
            ->first();

        if ($existingAttempt) {
            return redirect()->route('attempts.show', $existingAttempt->id);
        }

        // Create new attempt
        $attempt = $this->attemptService->startAttempt($quizId, Auth::id());

        return redirect()->route('attempts.show', $attempt->id);
    }

    public function startBySlug(string $slug)
    {
        $quiz = $this->quizService->getQuizBySlug($slug);

        if (!$quiz->is_published) {
            abort(404);
        }

        // Check if user has an incomplete attempt
        $existingAttempt = \App\Models\QuizAttempt::where('quiz_id', $quiz->id)
            ->where('user_id', Auth::id())
            ->whereNull('completed_at')
            ->first();

        if ($existingAttempt) {
            return redirect()->route('attempts.show', $existingAttempt->id);
        }

        // Create new attempt
        $attempt = $this->attemptService->startAttempt($quiz->id, Auth::id());

        return redirect()->route('attempts.show', $attempt->id);
    }

    public function show(string $id, int $question = 0)
    {
        $attempt = $this->attemptService->getAttempt($id);

        // Check ownership
        if ($attempt->user_id !== Auth::id()) {
            abort(403);
        }

        $quiz = $this->quizService->getQuizDetail($attempt->quiz_id);
        $questions = $quiz->questions->sortBy('order')->values();

        // Get existing answers
        $existingAnswers = [];
        $answers = \App\Models\Answer::where('attempt_id', $attempt->id)->get();
        foreach ($answers as $answer) {
            if ($answer->option_id) {
                $existingAnswers[$answer->question_id] = $answer->option_id;
            } else {
                $existingAnswers[$answer->question_id] = $answer->value;
            }
        }

        // Get current question
        $currentQuestionIndex = max(0, min($question, $questions->count() - 1));
        $currentQuestion = $questions->get($currentQuestionIndex);

        return view('dashboard.attempts.take', compact(
            'attempt',
            'quiz',
            'questions',
            'currentQuestion',
            'currentQuestionIndex',
            'existingAnswers'
        ));
    }

    public function update(Request $request, string $id)
    {
        $attempt = \App\Models\QuizAttempt::findOrFail($id);

        // Check ownership
        if ($attempt->user_id !== Auth::id()) {
            abort(403);
        }

        // Don't allow updating completed attempts
        if ($attempt->isCompleted()) {
            return redirect()->route('attempts.result', $id);
        }

        // Get navigation direction
        $navigation = $request->input('navigation', 'next');
        $currentQuestion = $request->input('current_question', 0);

        // Save answers
        $answers = $request->input('answers', []);
        foreach ($answers as $questionId => $answer) {
            // Check if answer already exists
            $existingAnswer = \App\Models\Answer::where('attempt_id', $attempt->id)
                ->where('question_id', $questionId)
                ->first();

            if ($existingAnswer) {
                // Update existing answer
                if (is_array($answer)) {
                    $existingAnswer->update([
                        'option_id' => $answer['label'] ?? null,
                        'value' => $answer['label'] ?? null,
                    ]);
                } else {
                    $existingAnswer->update([
                        'option_id' => is_numeric($answer) ? $answer : null,
                        'value' => is_numeric($answer) ? null : $answer,
                    ]);
                }
            } else {
                // Create new answer
                \App\Models\Answer::create([
                    'attempt_id' => $attempt->id,
                    'question_id' => $questionId,
                    'option_id' => is_numeric($answer) ? $answer : null,
                    'value' => is_numeric($answer) ? null : $answer,
                    'is_correct' => false, // Will be calculated on submit
                ]);
            }
        }

        // Get total questions count
        $totalQuestions = \App\Models\Question::where('quiz_id', $attempt->quiz_id)->count();

        // Handle navigation
        if ($navigation === 'submit') {
            return redirect()->route('attempts.submit', $id);
        } elseif ($navigation === 'previous') {
            $newQuestion = max(0, $currentQuestion - 1);
        } else {
            $newQuestion = min($totalQuestions - 1, $currentQuestion + 1);
        }

        return redirect()->route('attempts.show', ['id' => $id, 'question' => $newQuestion]);
    }

    public function submit(Request $request, string $id)
    {
        $attempt = \App\Models\QuizAttempt::findOrFail($id);

        // Check ownership
        if ($attempt->user_id !== Auth::id()) {
            abort(403);
        }

        // Validate answers
        $validated = $request->validate([
            'answers' => 'required|array',
            'answers.*.question_id' => 'required|string',
            'answers.*.option_id' => 'nullable|string',
            'answers.*.value' => 'nullable|string',
        ]);

        $this->attemptService->submitAttempt($id, $validated['answers']);

        return redirect()
            ->route('attempts.result', $id)
            ->with('success', 'Quiz submitted successfully.');
    }

    public function result(string $id)
    {
        $attempt = $this->attemptService->getAttempt($id);

        // Check ownership
        if ($attempt->user_id !== Auth::id()) {
            abort(403);
        }

        if (!$attempt->isCompleted()) {
            return redirect()->route('attempts.show', $id);
        }

        $details = $this->scoringService->getAttemptDetails($attempt);

        return view('dashboard.attempts.result', compact('attempt', 'details'));
    }

    public function myAttempts()
    {
        $attempts = $this->attemptService->getUserAttempts(Auth::id());

        return view('dashboard.attempts.my', compact('attempts'));
    }
}

