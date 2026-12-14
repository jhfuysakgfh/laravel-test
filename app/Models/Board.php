<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Board extends Model
{
    protected $fillable = [
        'name',
        'code',
        'board_type',
        'state_name',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public static function signupOptions(): array
    {
        return static::where('is_active', true)->orderBy('name')->pluck('name')
            ->merge(['UP Board', 'UPSC Board', 'CBSE', 'ICSE', 'Other'])
            ->unique(fn ($name) => strtolower($name))->values()->all();
    }

    public function academicClasses(): HasMany
    {
        return $this->hasMany(AcademicClass::class, 'board_id');
    }
}
