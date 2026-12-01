<?php

namespace Database\Seeders;

use App\Models\Quiz;
use App\Models\QuizQuestion;
use App\Models\Story;
use Illuminate\Database\Seeder;

class QuizSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Story::all() as $story) {
            $quiz = Quiz::query()->updateOrCreate(
                ['story_id' => $story->id],
                ['is_active' => true, 'max_score' => 2]
            );

            if ($quiz->questions()->count() === 0) {
                QuizQuestion::create([
                    'quiz_id' => $quiz->id,
                    'question_type' => 'mcq',
                    'question_text' => "ما الفكرة الرئيسة في قصة {$story->title}؟",
                    'options' => ['التعاون والمثابرة', 'الكسل', 'التسرع', 'الإهمال'],
                    'correct_answer' => 'التعاون والمثابرة',
                    'sort_order' => 1,
                ]);
                QuizQuestion::create([
                    'quiz_id' => $quiz->id,
                    'question_type' => 'tf',
                    'question_text' => 'تعلم البطل درساً مفيداً في نهاية القصة.',
                    'options' => ['صح', 'خطأ'],
                    'correct_answer' => 'صح',
                    'sort_order' => 2,
                ]);
            }
        }
    }
}
