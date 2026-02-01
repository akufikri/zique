<?php

namespace App\Services;

use App\Models\Question;
use App\Models\Option;
use Illuminate\Support\Str;

class QuestionService
{
    public function createQuestion(array $data, string $quizId): Question
    {
        // Get next order number or use provided order
        $maxOrder = Question::where('quiz_id', $quizId)->max('order') ?? 0;
        $order = $data['order'] ?? $maxOrder + 1;

        $question = Question::create([
            'id' => Str::uuid(),
            'quiz_id' => $quizId,
            'type' => $data['type'],
            'question' => $data['question'],
            'order' => $order,
        ]);

        // Create options if multiple choice or true/false
        if (($data['type'] === 'multiple_choice' || $data['type'] === 'true_false') && isset($data['options'])) {
            $this->createOptions($question->id, $data['options']);
        }

        return $question->load('options');
    }

    public function updateQuestion(string $questionId, array $data): Question
    {
        $question = Question::findOrFail($questionId);

        if (isset($data['question'])) {
            $question->question = $data['question'];
        }

        if (isset($data['type'])) {
            $question->type = $data['type'];
        }

        if (isset($data['order'])) {
            $question->order = $data['order'];
        }

        $question->save();

        // Handle options update
        if (isset($data['options']) && is_array($data['options']) && $data['type'] !== 'short_answer') {
            $this->syncOptions($question->id, $data['options']);
        }

        return $question->fresh()->load('options');
    }

    public function syncOptions(string $questionId, array $optionsData): void
    {
        $question = Question::findOrFail($questionId);

        // Get existing option IDs
        $existingOptionIds = $question->options->pluck('id')->toArray();
        $incomingOptionIds = [];

        foreach ($optionsData as $optionData) {
            if (!empty($optionData['id'])) {
                // Update existing option
                $option = Option::findOrFail($optionData['id']);
                $option->label = $optionData['label'];
                $option->is_correct = $optionData['is_correct'] ?? false;
                $option->save();
                $incomingOptionIds[] = $option->id;
            } else {
                // Create new option
                $newOption = Option::create([
                    'id' => Str::uuid(),
                    'question_id' => $questionId,
                    'label' => $optionData['label'],
                    'is_correct' => $optionData['is_correct'] ?? false,
                ]);
                $incomingOptionIds[] = $newOption->id;
            }
        }

        // Delete options that are not in the incoming data
        $toDelete = array_diff($existingOptionIds, $incomingOptionIds);
        if (!empty($toDelete)) {
            Option::whereIn('id', $toDelete)->delete();
        }
    }

    public function deleteQuestion(string $questionId): void
    {
        $question = Question::findOrFail($questionId);
        $question->delete();
    }

    public function createOptions(string $questionId, array $optionsData): void
    {
        foreach ($optionsData as $optionData) {
            Option::create([
                'id' => Str::uuid(),
                'question_id' => $questionId,
                'label' => $optionData['label'],
                'is_correct' => $optionData['is_correct'] ?? false,
            ]);
        }
    }

    public function updateOption(string $optionId, array $data): Option
    {
        $option = Option::findOrFail($optionId);

        if (isset($data['label'])) {
            $option->label = $data['label'];
        }

        if (isset($data['is_correct'])) {
            $option->is_correct = $data['is_correct'];
        }

        $option->save();

        return $option->fresh();
    }

    public function deleteOption(string $optionId): void
    {
        $option = Option::findOrFail($optionId);
        $option->delete();
    }

    public function reorderQuestions(string $quizId, array $questionIds): void
    {
        foreach ($questionIds as $index => $questionId) {
            Question::where('id', $questionId)
                ->where('quiz_id', $quizId)
                ->update(['order' => $index + 1]);
        }
    }
}
