<?php

namespace Database\Seeders;

use App\Models\Badge;
use Illuminate\Database\Seeder;

class BadgeSeeder extends Seeder
{
    public function run(): void
    {
        $badges = [
            [
                'name' => 'القارئ المبتدئ',
                'description' => 'إتمام اختبار قصة واحدة بنجاح.',
                'icon_key' => 'medal-bronze',
                'required_quizzes_count' => 1,
                'is_active' => true,
            ],
            [
                'name' => 'القارئ المثابر',
                'description' => 'إتمام 3 اختبارات قصص بنجاح.',
                'icon_key' => 'medal-silver',
                'required_quizzes_count' => 3,
                'is_active' => true,
            ],
            [
                'name' => 'نجم القراءة',
                'description' => 'إتمام 5 اختبارات قصص بنجاح.',
                'icon_key' => 'medal-gold',
                'required_quizzes_count' => 5,
                'is_active' => true,
            ],
        ];

        foreach ($badges as $badge) {
            Badge::query()->updateOrCreate(['name' => $badge['name']], $badge);
        }
    }
}
