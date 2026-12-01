<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Package extends Model
{
    use HasFactory;

    protected $table = 'packages';

    protected $fillable = [
        'name',
        'description',
        'audience',
        'duration_type',
        'duration_value',
        'age_groups',
        'price',
        'currency',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'age_groups' => 'array',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
