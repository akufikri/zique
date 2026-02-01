<?php

namespace App\Services;

use App\Models\Quiz;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class QuizService
{
    public function createQuiz(array $data, int $userId): Quiz
    {
        $slug = $data['slug'] ?? Str::slug($data['title']);

        // Ensure unique slug
        $originalSlug = $slug;
        $counter = 1;
        while (Quiz::where('slug', $slug)->exists()) {
            $slug = $originalSlug . '-' . $counter++;
        }

        return Quiz::create([
            'id' => Str::uuid(),
            'user_id' => $userId,
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'slug' => $slug,
            'is_published' => $data['is_published'] ?? false,
        ]);
    }

    public function updateQuiz(string $quizId, array $data): Quiz
    {
        $quiz = Quiz::findOrFail($quizId);

        if (isset($data['title'])) {
            $quiz->title = $data['title'];
        }

        if (isset($data['description'])) {
            $quiz->description = $data['description'];
        }

        if (isset($data['is_published'])) {
            $quiz->is_published = $data['is_published'];
        }

        $quiz->save();

        // Clear cache
        Cache::forget("quiz:detail:{$quizId}");

        return $quiz->fresh();
    }

    public function deleteQuiz(string $quizId): void
    {
        $quiz = Quiz::findOrFail($quizId);
        $quiz->delete();

        // Clear cache
        Cache::forget("quiz:detail:{$quizId}");
    }

    public function getQuizDetail(string $quizId): Quiz
    {
        return Cache::remember(
            "quiz:detail:{$quizId}",
            now()->addMinutes(10),
            fn () => Quiz::with('questions.options')->findOrFail($quizId)
        );
    }

    public function getQuizBySlug(string $slug): Quiz
    {
        return Cache::remember(
            "quiz:slug:{$slug}",
            now()->addMinutes(10),
            fn () => Quiz::with('questions.options', 'user')->where('slug', $slug)->firstOrFail()
        );
    }

    public function getQuizzesByUser(int $userId, int $perPage = 10, ?string $search = null)
    {
        $query = Quiz::where('user_id', $userId)
            ->with(['questions', 'attempts']);

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        return $query->orderBy('created_at', 'desc')->paginate($perPage);
    }

    public function getPublishedQuizzes(int $perPage = 10)
    {
        return Quiz::where('is_published', true)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }
}
