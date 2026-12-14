<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentCurriculumRequest extends Model
{
    public const MAX_ITEMS = 10;

    public const STATUSES = [
        'pending' => 'Pending',
        'in_progress' => 'In progress',
        'fulfilled' => 'Fulfilled',
    ];

    protected $fillable = ['student_id', 'curriculum', 'subject', 'chapter', 'details'];

    public function scopeForTeachers(Builder $query): Builder
    {
        return $query->select('curriculum', 'subject', 'chapter', 'details', 'status', 'created_at')
            ->latest('id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
