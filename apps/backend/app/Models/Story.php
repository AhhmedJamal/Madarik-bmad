<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Story extends Model
{
    use HasFactory;

    protected $table = 'stories';

    protected $fillable = [
        'code',
        'title',
        'thumbnail_key',
        'cover_photo_key',
        'pdf_key',
        'access_type',
        'age_group',
        'level_name',
        'outcome_name',
        'indicator_name',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function blocks(): HasMany
    {
        return $this->hasMany(StoryBlock::class, 'story_id')->orderBy('sort_order');
    }
}
