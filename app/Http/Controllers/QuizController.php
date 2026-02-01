<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\QuizService;
use App\Services\QuestionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class QuizController extends Controller
{
    protected QuizService $quizService;
    protected QuestionService $questionService;

    public function __construct(QuizService $quizService, QuestionService $questionService)
    {
        $this->quizService = $quizService;
        $this->questionService = $questionService;
    }

    /**
     * List all published quizzes (for browsing)
     */
    public function index()
    {
        $quizzes = $this->quizService->getPublishedQuizzes();

        return view('dashboard.quizzes.index', compact('quizzes'));
    }

    /**
     * Show quiz by slug (public URL for members)
     */
    public function showBySlug(string $slug)
    {
        $quiz = $this->quizService->getQuizBySlug($slug);

        // Only published quizzes can be viewed via public URL
        if (!$quiz->is_published) {
            abort(404);
        }

        return view('general.quizzes.public', compact('quiz'));
    }

    /**
     * Show quiz detail (dashboard view for creators)
     */
    public function show(string $id)
    {
        $quiz = $this->quizService->getQuizDetail($id);

        // Check if user is owner
        if ($quiz->user_id !== Auth::id()) {
            abort(403);
        }

        return view('dashboard.quizzes.show', compact('quiz'));
    }

    /**
     * Show create quiz form
     */
    public function create()
    {
        return view('dashboard.quizzes.create');
    }

    /**
     * Store new quiz
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'slug' => 'nullable|string|max:255|unique:quizzes,slug',
            'is_published' => 'nullable|boolean',
            'questions' => 'nullable|array',
            'questions.*.type' => 'required_with:questions|string|in:multiple_choice,true_false,short_answer',
            'questions.*.question' => 'required_with:questions|string',
            'questions.*.options' => 'nullable|array',
            'questions.*.correct' => 'nullable|integer',
        ]);

        $quiz = $this->quizService->createQuiz($validated, Auth::id());

        // Create questions if provided
        if (!empty($validated['questions'])) {
            foreach ($validated['questions'] as $index => $questionData) {
                $this->createQuestionWithOptions($quiz->id, $questionData, $index);
            }
        }

        return redirect()
            ->route('quizzes.my')
            ->with('success', 'Quiz created successfully.');
    }

    /**
     * Create question with options
     */
    protected function createQuestionWithOptions(string $quizId, array $data, int $order): void
    {
        // Create question
        $question = \App\Models\Question::create([
            'id' => Str::uuid(),
            'quiz_id' => $quizId,
            'type' => $data['type'],
            'question' => $data['question'],
            'order' => $order + 1,
        ]);

        // Create options for multiple choice or true/false
        if (isset($data['options']) && is_array($data['options'])) {
            $correctIndex = $data['correct'] ?? 0;

            foreach ($data['options'] as $index => $optionLabel) {
                \App\Models\Option::create([
                    'id' => Str::uuid(),
                    'question_id' => $question->id,
                    'label' => $optionLabel,
                    'is_correct' => $index == $correctIndex,
                ]);
            }
        }
    }

    /**
     * Show edit quiz form
     */
    public function edit(string $id)
    {
        $quiz = $this->quizService->getQuizDetail($id);

        // Only owner can edit
        if ($quiz->user_id !== Auth::id()) {
            abort(403);
        }

        return view('dashboard.quizzes.edit', compact('quiz'));
    }

    /**
     * Update quiz
     */
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_published' => 'nullable|boolean',
        ]);

        $quiz = $this->quizService->getQuizDetail($id);

        // Only owner can update
        if ($quiz->user_id !== Auth::id()) {
            abort(403);
        }

        $this->quizService->updateQuiz($id, $validated);

        return redirect()
            ->route('quizzes.show', $id)
            ->with('success', 'Quiz updated successfully.');
    }

    /**
     * Delete quiz
     */
    public function destroy(string $id)
    {
        $quiz = $this->quizService->getQuizDetail($id);

        // Only owner can delete
        if ($quiz->user_id !== Auth::id()) {
            abort(403);
        }

        $this->quizService->deleteQuiz($id);

        return redirect()
            ->route('quizzes.my')
            ->with('success', 'Quiz deleted successfully.');
    }

    /**
     * List user's own quizzes
     */
    public function myQuizzes(Request $request)
    {
        $search = $request->query('search');
        $quizzes = $this->quizService->getQuizzesByUser(Auth::id(), 10, $search);

        return view('dashboard.quizzes.my', compact('quizzes', 'search'));
    }

    /**
     * Publish quiz
     */
    public function publish(string $id)
    {
        $quiz = $this->quizService->getQuizDetail($id);

        if ($quiz->user_id !== Auth::id()) {
            abort(403);
        }

        $this->quizService->updateQuiz($id, ['is_published' => true]);

        return redirect()
            ->route('quizzes.show', $id)
            ->with('success', 'Quiz published successfully.');
    }

    /**
     * Unpublish quiz
     */
    public function unpublish(string $id)
    {
        $quiz = $this->quizService->getQuizDetail($id);

        if ($quiz->user_id !== Auth::id()) {
            abort(403);
        }

        $this->quizService->updateQuiz($id, ['is_published' => false]);

        return redirect()
            ->route('quizzes.show', $id)
            ->with('success', 'Quiz unpublished successfully.');
    }
}
