<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DemoVideo extends Model
{
    public const PENDING = 'pending';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    public const REVIEW_FAILED = 'review_failed';
    public const REVIEW_LABELS = [
        self::APPROVED => 'Approved',
        self::PENDING => 'Pending review',
        self::REJECTED => 'Needs changes',
        self::REVIEW_FAILED => 'Review unavailable',
    ];

    protected $fillable = ['user_id', 'title', 'file_path', 'class_subject_id', 'topic'];

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('review_status', self::APPROVED);
    }

    public function scopeWithSubscriptionStatus(Builder $query, int $studentId): Builder
    {
        return $query->withExists(['subscriptions as is_subscribed' => fn ($subscriptions) => $subscriptions->where('student_id', $studentId)]);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(DemoVideoSubscription::class);
    }

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class);
    }

    protected function casts(): array
    {
        return ['user_id' => 'integer'];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
