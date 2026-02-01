<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\QuestionService;
use App\Services\QuizService;
use Illuminate\Support\Facades\Auth;

class QuestionController extends Controller
{
    protected QuestionService $questionService;
    protected QuizService $quizService;

    public function __construct(QuestionService $questionService, QuizService $quizService)
    {
        $this->questionService = $questionService;
        $this->quizService = $quizService;
    }

    public function create(string $quizId)
    {
        $quiz = $this->quizService->getQuizDetail($quizId);

        // Only owner can add questions
        if ($quiz->user_id !== Auth::id()) {
            abort(403);
        }

        return view('dashboard.questions.create', compact('quiz'));
    }

    public function store(Request $request, string $quizId)
    {
        $quiz = $this->quizService->getQuizDetail($quizId);

        // Only owner can add questions
        if ($quiz->user_id !== Auth::id()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        $validated = $request->validate([
            'type' => 'required|in:multiple_choice,true_false,short_answer',
            'question' => 'required|string',
            'order' => 'nullable|integer',
            'options' => 'nullable|array',
            'options.*.label' => 'required|string',
            'options.*.is_correct' => 'required|boolean',
        ]);

        // Handle true/false options if not provided
        if ($validated['type'] === 'true_false' && empty($validated['options'])) {
            $validated['options'] = [
                ['label' => 'True', 'is_correct' => false],
                ['label' => 'False', 'is_correct' => false],
            ];
        }

        $question = $this->questionService->createQuestion($validated, $quizId);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Question added successfully',
                'question' => $question->load('options')
            ]);
        }

        return redirect()
            ->route('quizzes.show', $quizId)
            ->with('success', 'Question added successfully.');
    }

    public function edit(string $id)
    {
        $question = \App\Models\Question::with('quiz', 'options')->findOrFail($id);

        // Only owner can edit
        if ($question->quiz->user_id !== Auth::id()) {
            abort(403);
        }

        return view('dashboard.questions.edit', compact('question'));
    }

    public function update(Request $request, string $id)
    {
        $question = \App\Models\Question::with('quiz')->findOrFail($id);

        // Only owner can update
        if ($question->quiz->user_id !== Auth::id()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        $validated = $request->validate([
            'question' => 'required|string',
            'type' => 'required|in:multiple_choice,true_false,short_answer',
            'order' => 'nullable|integer',
            'options' => 'nullable|array',
            'options.*.id' => 'nullable|string',
            'options.*.label' => 'required|string',
            'options.*.is_correct' => 'required|boolean',
        ]);

        $updatedQuestion = $this->questionService->updateQuestion($id, $validated);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Question updated successfully',
                'question' => $updatedQuestion
            ]);
        }

        return redirect()
            ->route('quizzes.show', $question->quiz_id)
            ->with('success', 'Question updated successfully.');
    }

    public function destroy(Request $request, string $id)
    {
        $question = \App\Models\Question::with('quiz')->findOrFail($id);

        // Only owner can delete
        if ($question->quiz->user_id !== Auth::id()) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthorized'], 403);
            }
            abort(403);
        }

        $quizId = $question->quiz_id;
        $this->questionService->deleteQuestion($id);

        if ($request->expectsJson()) {
            return response()->json(['message' => 'Question deleted successfully']);
        }

        return redirect()
            ->route('quizzes.show', $quizId)
            ->with('success', 'Question deleted successfully.');
    }
}

