<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoryBlock extends Model
{
    use HasFactory;

    protected $table = 'story_blocks';

    protected $fillable = [
        'story_id',
        'block_type',
        'content',
        'media_key',
        'sort_order',
    ];

    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class, 'story_id');
    }
}
