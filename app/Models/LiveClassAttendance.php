<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveClassAttendance extends Model
{
    protected $table = 'live_class_attendance';

    protected $fillable = ['live_class_id', 'student_id', 'first_check_in_at', 'second_check_in_at'];
    protected function casts(): array { return ['first_check_in_at' => 'immutable_datetime', 'second_check_in_at' => 'immutable_datetime']; }
    public function student(): BelongsTo { return $this->belongsTo(User::class, 'student_id'); }
}
