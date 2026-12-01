<?php

namespace Database\Seeders;

use App\Models\Story;
use App\Models\StoryBlock;
use Illuminate\Database\Seeder;

class StorySeeder extends Seeder
{
    public function run(): void
    {
        $stories = [
            [
                'code' => 'STORY-0001',
                'title' => 'العصفور والغيمة البيضاء',
                'thumbnail_key' => 'stories/0001/thumb.jpg',
                'cover_photo_key' => 'stories/0001/cover.jpg',
                'pdf_key' => 'stories/0001/story.pdf',
                'access_type' => 'free',
                'age_group' => '5-9',
                'level_name' => 'المستوى 1',
                'outcome_name' => 'المفردات الأساسية',
                'indicator_name' => 'فهم المعنى السياقي',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'code' => 'STORY-0002',
                'title' => 'رحلة إلى عالم النجوم',
                'thumbnail_key' => 'stories/0002/thumb.jpg',
                'cover_photo_key' => 'stories/0002/cover.jpg',
                'pdf_key' => 'stories/0002/story.pdf',
                'access_type' => 'paid',
                'age_group' => '5-9',
                'level_name' => 'المستوى 1',
                'outcome_name' => 'الفهم القرائي',
                'indicator_name' => 'استنتاج الفكرة الرئيسة',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'code' => 'STORY-0003',
                'title' => 'مغامرة في المكتبة القديمة',
                'thumbnail_key' => 'stories/0003/thumb.jpg',
                'cover_photo_key' => 'stories/0003/cover.jpg',
                'pdf_key' => 'stories/0003/story.pdf',
                'access_type' => 'paid',
                'age_group' => '10-12',
                'level_name' => 'المستوى 2',
                'outcome_name' => 'التحليل والاستنتاج',
                'indicator_name' => 'ربط الأحداث بالشخصيات',
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        foreach ($stories as $data) {
            $story = Story::query()->updateOrCreate(['code' => $data['code']], $data);
            if ($story->blocks()->count() === 0) {
                StoryBlock::create([
                    'story_id' => $story->id,
                    'block_type' => 'text',
                    'content' => "نص تمهيدي لقصة {$story->title}.",
                    'sort_order' => 1,
                ]);
            }
        }
    }
}
