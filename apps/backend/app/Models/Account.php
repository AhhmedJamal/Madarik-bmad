<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

class Account extends Authenticatable
{
    use HasApiTokens, HasFactory;

    public function children(): HasMany
    {
        return $this->hasMany(Child::class, 'account_id');
    }

    protected $table = 'accounts';

    protected $fillable = [
        'username',
        'phone',
        'password',
        'role',
        'status',
        'phone_verified_at',
        'last_active_child_id',
        'school_age_group',
        'badges_count',
    ];

    protected $hidden = [
        'password',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'phone_verified_at' => 'datetime',
        ];
    }
}
