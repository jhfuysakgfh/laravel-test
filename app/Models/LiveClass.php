<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class LiveClass extends Model
{
    public const SCHEDULE_TIMEZONE = 'Asia/Kolkata';

    protected $fillable = ['teacher_id', 'class_subject_id', 'topic', 'meeting_url', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['starts_at' => 'immutable_datetime', 'ends_at' => 'immutable_datetime', 'cancelled_at' => 'immutable_datetime'];
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'live_class_students', 'live_class_id', 'student_id')
            ->where('users.role', 'student');
    }

    public function scopeInvitedStudent(Builder $query, int $studentId): Builder
    {
        return $query->whereHas('students', fn ($students) => $students->whereKey($studentId));
    }

    public function scopeScheduled(Builder $query, \DateTimeInterface $now): Builder
    {
        return $query->whereNull('cancelled_at')->where('ends_at', '>', $now);
    }
}
