<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LiveClass extends Model
{
    public const SCHEDULE_TIMEZONE = 'Asia/Kolkata';

    protected $fillable = ['teacher_id', 'class_subject_id', 'demo_video_id', 'topic', 'meeting_url', 'starts_at', 'ends_at', 'google_calendar_event_id'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'cancelled_at' => 'immutable_datetime',
            'rescheduled_at' => 'immutable_datetime',
        ];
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
        return $query->where(fn (Builder $audience) => $audience
            ->whereHas('demoSubscribers', fn (Builder $subscriptions) => $subscriptions->where('student_id', $studentId))
            ->orWhere(fn (Builder $legacy) => $legacy->whereNull('demo_video_id')
                ->whereHas('students', fn (Builder $students) => $students->whereKey($studentId))));
    }

    public function demoSubscribers(): HasMany
    {
        return $this->hasMany(DemoVideoSubscription::class, 'demo_video_id', 'demo_video_id')
            ->active()
            ->whereHas('student', fn (Builder $student) => $student->where('role', 'student'));
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LiveClassActivity::class);
    }

    public function attendance(): HasMany
    {
        return $this->hasMany(LiveClassAttendance::class);
    }

    public function audienceCount(): int
    {
        return (int) ($this->demo_video_id ? $this->demo_subscribers_count : $this->students_count);
    }

    public function scopeScheduled(Builder $query, \DateTimeInterface $now): Builder
    {
        return $query->whereNull('cancelled_at')->where('ends_at', '>', $now);
    }

    public function scopeForPublishedDemosOrLegacy(Builder $query, Builder $availableDemos): Builder
    {
        return $query->where(fn (Builder $sessions) => $sessions->whereNull('demo_video_id')
            ->orWhereIn('demo_video_id', (clone $availableDemos)->approved()->select('demo_videos.id')));
    }
}
