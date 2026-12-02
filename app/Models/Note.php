<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Note extends Model
{
    protected $fillable = ['user_id', 'title', 'file_path', 'class_subject_id', 'topic'];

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

    public function scopeByTeachers(Builder $query): Builder
    {
        return $query->whereHas('uploader', fn (Builder $uploader) => $uploader->where('role', 'teacher'));
    }
}
