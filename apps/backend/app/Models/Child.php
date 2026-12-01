<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Child extends Model
{
    use HasFactory;

    protected $table = 'children';

    protected $fillable = [
        'account_id',
        'name',
        'date_of_birth',
        'gender',
        'status',
        'pre_parent_deactivation_status',
        'badges_count',
        'last_activity_at',
    ];

    protected $appends = ['age', 'age_group', 'is_active'];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date:Y-m-d',
            'last_activity_at' => 'datetime',
        ];
    }

    public function getIsActiveAttribute(): bool
    {
        return $this->status === 'active';
    }

    public function getAgeAttribute(): ?int
    {
        return $this->date_of_birth?->age;
    }

    public function getAgeGroupAttribute(): ?string
    {
        $age = $this->age;
        if ($age === null) {
            return null;
        }

        if ($age <= 9) {
            return '5-9';
        }

        if ($age <= 12) {
            return '10-12';
        }

        return '13-15';
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(Account::class, 'account_id');
    }
}
