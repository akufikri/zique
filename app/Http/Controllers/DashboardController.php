<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if ($user->isAdmin()) {
            return $this->adminDashboard();
        }

        if ($user->isCreator()) {
            return $this->creatorDashboard();
        }

        return $this->memberDashboard();
    }

    protected function adminDashboard()
    {
        $stats = [
            'total_users' => \App\Models\User::count(),
            'total_quizzes' => \App\Models\Quiz::count(),
            'total_attempts' => \App\Models\QuizAttempt::count(),
            'total_questions' => \App\Models\Question::count(),
            'creators' => \App\Models\User::whereHas('roles', fn($q) => $q->where('name', 'creator'))->count(),
            'members' => \App\Models\User::whereHas('roles', fn($q) => $q->where('name', 'member'))->count(),
            'published_quizzes' => \App\Models\Quiz::where('is_published', true)->count(),
            'draft_quizzes' => \App\Models\Quiz::where('is_published', false)->count(),
            'completion_rate' => $this->calculateCompletionRate(),
        ];

        return view('dashboard.index-admin', compact('stats'));
    }

    protected function creatorDashboard()
    {
        $user = Auth::user();
        $quizzes = $user->quizzes()->with('questions', 'attempts')->latest()->paginate(10);

        $stats = [
            'total_quizzes' => $user->quizzes()->count(),
            'total_questions' => $user->quizzes()->withCount('questions')->get()->sum('questions_count'),
            'total_attempts' => $user->quizzes()->withCount('attempts')->get()->sum('attempts_count'),
            'published_quizzes' => $user->quizzes()->where('is_published', true)->count(),
            'draft_quizzes' => $user->quizzes()->where('is_published', false)->count(),
            'avg_questions' => $user->quizzes()->count() > 0
                ? round($user->quizzes()->withCount('questions')->get()->avg('questions_count'))
                : 0,
        ];

        return view('dashboard.index-creator', compact('quizzes', 'stats'));
    }

    protected function memberDashboard()
    {
        $user = Auth::user();
        $attempts = $user->attempts()
            ->with('quiz')
            ->latest()
            ->paginate(10);

        return view('dashboard.index-member', compact('attempts'));
    }

    protected function calculateCompletionRate()
    {
        $totalAttempts = \App\Models\QuizAttempt::count();
        $completedAttempts = \App\Models\QuizAttempt::whereNotNull('completed_at')->count();

        if ($totalAttempts === 0) {
            return 0;
        }

        return round(($completedAttempts / $totalAttempts) * 100);
    }
}
