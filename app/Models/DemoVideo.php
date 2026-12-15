<?php

namespace App\Models;

use App\Services\MarketplaceEarnings;
use App\Services\SubscriptionPeriod;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class DemoVideo extends Model
{
    public const PENDING = 'pending';
    public const MANUAL_REVIEW = 'manual_review';
    public const APPROVED = 'approved';
    public const REJECTED = 'rejected';
    public const REVIEW_FAILED = 'review_failed';
    public const CLASS_RANGES = [
        '1-5' => 'Classes 1–5',
        '6-8' => 'Classes 6–8',
        '9-10' => 'Classes 9 & 10',
        '11-12' => 'Classes 11 & 12',
    ];
    public const REVIEW_LABELS = [
        self::APPROVED => 'Approved',
        self::PENDING => 'Pending review',
        self::MANUAL_REVIEW => 'Needs admin approval',
        self::REJECTED => 'Needs changes',
        self::REVIEW_FAILED => 'Review unavailable',
    ];

    protected $fillable = ['user_id', 'title', 'file_path', 'class_subject_id', 'topic', 'monthly_teaching_fee'];

    public static function uploadClassRanges(Collection $classes): Collection
    {
        return collect(self::CLASS_RANGES)->map(function (string $label, string $range) use ($classes) {
            [$first, $last] = explode('-', $range);

            return $classes->filter(function ($offerings) use ($first, $last) {
                $grade = $offerings->first()->academicClass->grade_number;

                return $grade >= (int) $first && $grade <= (int) $last;
            });
        })->filter(fn (Collection $classes) => $classes->isNotEmpty());
    }

    public function qualifiesForAutomaticReview(): bool
    {
        return $this->monthly_teaching_fee !== null && config('demo-videos.ai_review');
    }

    public function scopeForStudentClass(Builder $query, User $student): Builder
    {
        $classId = $student->preferred_class_id;

        return $query->where(function (Builder $videos) use ($classId) {
            // Older demos without any assigned classes are general material.
            $videos->where(fn ($general) => $general->whereNull('class_subject_id')
                ->whereDoesntHave('additionalClassSubjects'));

            if ($classId !== null) {
                $matches = fn ($offering) => $offering->where('class_id', $classId);
                $videos->orWhereHas('classSubject', $matches)
                    ->orWhereHas('additionalClassSubjects', $matches);
            }
        });
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('review_status', self::APPROVED);
    }

    public function hasMedia(): bool
    {
        return Storage::disk('local')->fileExists($this->file_path);
    }

    public function scopeWithAvailableMedia(Builder $query): Builder
    {
        $missing = (clone $query)->select('id', 'file_path')->lazyById(100)
            ->reject(fn (DemoVideo $video) => $video->hasMedia())->pluck('id')->all();

        return $query->whereIntegerNotInRaw('demo_videos.id', $missing);
    }

    public function scopeApprovedWithFee(Builder $query): Builder
    {
        return $query->approved()->whereNotNull('monthly_teaching_fee');
    }

    public function scopeNotRejected(Builder $query): Builder
    {
        return $query->where('review_status', '!=', self::REJECTED);
    }

    public function scopeRejectedForTeacher(Builder $query, int $teacherId): Builder
    {
        return $query->where('user_id', $teacherId)->where('review_status', self::REJECTED);
    }

    public function scopeWithSubscriptionStatus(Builder $query, int $studentId): Builder
    {
        return $query->withExists([
            'subscriptions as is_subscribed' => fn ($subscriptions) => $subscriptions->active()->where('student_id', $studentId),
            'subscriptions as renewal_due' => fn ($subscriptions) => $subscriptions->where('student_id', $studentId)
                ->where('expires_at', '>', now())->where('expires_at', '<=', now()->addWeek()),
        ]);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(DemoVideoSubscription::class);
    }

    public function additionalClassSubjects(): BelongsToMany
    {
        return $this->belongsToMany(ClassSubject::class, 'demo_video_class_subject');
    }

    public function chatClassFor(User $student): ?AcademicClass
    {
        return $student->preferred_class_id === null
            ? $this->classSubject?->academicClass
            : $student->preferredClass;
    }

    public function listedPriceInPaise(): ?int
    {
        return $this->monthly_teaching_fee === null
            ? null
            : (int) str_replace('.', '', $this->monthly_teaching_fee);
    }

    public function studentPriceInPaise(): ?int
    {
        $teacherFee = $this->listedPriceInPaise();

        return $teacherFee === null ? null : MarketplaceEarnings::studentTotal($teacherFee);
    }

    public function subscribeStudent(int $studentId, ?int $listedPrice): DemoVideoSubscription
    {
        return $this->subscriptions()->firstOrCreate(['student_id' => $studentId], $this->subscriptionAmounts($listedPrice));
    }

    public function applyVerifiedSubscriptionPeriod(int $studentId, int $listedPrice, ?int $teacherFee): void
    {
        $subscription = $this->subscriptions()->firstOrNew(['student_id' => $studentId]);
        $amounts = $this->subscriptionAmounts($listedPrice, $teacherFee);
        $start = SubscriptionPeriod::start($this->uploader?->class_start_date?->toDateString());
        $renewFrom = $subscription->expires_at?->gt($start) ? $subscription->expires_at : $start;

        $subscription->forceFill([
            'listed_price_paise' => $listedPrice,
            'charged_paise' => $subscription->charged_paise ?? 0,
            'platform_share_paise' => (int) $subscription->platform_share_paise + $amounts['platform_share_paise'],
            'teacher_net_paise' => (int) $subscription->teacher_net_paise + $amounts['teacher_net_paise'],
            'expires_at' => SubscriptionPeriod::end($renewFrom),
        ])->save();
    }

    private function subscriptionAmounts(?int $listedPrice, ?int $teacherFee = null): array
    {
        // Older orders used a 20% deduction from the recorded total and have no teacher-fee snapshot.
        $platformShare = $teacherFee === null ? intdiv(($listedPrice ?? 0) + 2, 5) : 2 * ($listedPrice - $teacherFee);
        $fees = MarketplaceEarnings::estimateFees($listedPrice ?? 0, MarketplaceEarnings::settings());

        return [
            'listed_price_paise' => $listedPrice,
            'charged_paise' => 0,
            'platform_share_paise' => $platformShare,
            'teacher_net_paise' => ($listedPrice ?? 0) - $platformShare
                - $fees['gateway_fee_paise'] - $fees['gateway_gst_paise'] - $fees['other_fee_paise'],
        ];
    }

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class);
    }

    protected function casts(): array
    {
        return ['user_id' => 'integer', 'monthly_teaching_fee' => 'decimal:2'];
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
