<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class ClassSubject extends Model
{
    protected $table = 'tbl_class_subjects';

    protected $fillable = [
        'class_id',
        'subject_id',
    ];

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->whereHas('academicClass', fn ($class) => $class->where('is_active', true))
            ->whereHas('subject', fn ($subject) => $subject->where('is_active', true));
    }

    public static function uploadOptions()
    {
        return static::available()->with('academicClass.board', 'subject')->get()
            ->sortBy([['academicClass.grade_number', 'asc'], ['class_id', 'asc']])->groupBy('class_id');
    }

    public static function forUpload(int $classId, int $classSubjectId): self
    {
        return static::available()->where('class_id', $classId)->find($classSubjectId)
            ?? throw ValidationException::withMessages([
                'class_subject_id' => 'Choose a subject offered for the selected class.',
            ]);
    }

    public function academicClass(): BelongsTo
    {
        return $this->belongsTo(AcademicClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class, 'subject_id');
    }

    public function chapters(): HasMany
    {
        return $this->hasMany(Chapter::class, 'class_subject_id');
    }
    public function books(): HasMany
{
    return $this->hasMany(Book::class, 'class_subject_id');
}
}
