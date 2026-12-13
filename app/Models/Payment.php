<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Payment extends Model
{
    protected $fillable = [
        'user_id',
        'razorpay_order_id',
        'razorpay_payment_id',
        'amount',
        'status',
        'method',
    ];

    public function scopeForMarketplace(Builder $query): Builder
    {
        return $query->where('payments.is_live', \App\Services\RazorpayMode::live())
            ->join('course_batches', 'course_batches.id', '=', 'payments.batch_id')
            ->join('marketplace_courses', 'marketplace_courses.id', '=', 'course_batches.course_id')
            ->select('payments.*', 'marketplace_courses.title as course_title', 'course_batches.name as batch_name');
    }

    public function teacherNetPaise(): int
    {
        return (int) $this->teacher_paise - (int) $this->gateway_fee_paise
            - (int) $this->gateway_gst_paise - (int) $this->other_fee_paise;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
    public function enrollment(): HasOne
    {
        return $this->hasOne(Enrollment::class);
    }
}
