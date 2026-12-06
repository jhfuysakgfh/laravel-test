<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ClassChat extends Model
{
    protected $fillable = ['teacher_id', 'class_id'];

    public function messages(): HasMany
    {
        return $this->hasMany(ClassChatMessage::class);
    }

    public static function accessibleGroups(User $user): Builder
    {
        return DB::table('demo_video_subscriptions as subscriptions')
            ->join('users as students', 'students.id', '=', 'subscriptions.student_id')
            ->join('demo_videos as videos', 'videos.id', '=', 'subscriptions.demo_video_id')
            ->join('users as teachers', 'teachers.id', '=', 'videos.user_id')
            ->join('tbl_class_subjects as offerings', 'offerings.id', '=', 'videos.class_subject_id')
            ->join('tbl_classes as classes', 'classes.id', '=', 'offerings.class_id')
            ->leftJoin('boards', 'boards.id', '=', 'classes.board_id')
            ->where('videos.review_status', DemoVideo::APPROVED)
            ->where('teachers.role', 'teacher')
            ->where('students.role', 'student')
            ->when($user->role === 'teacher', fn (Builder $query) => $query->where('teachers.id', $user->id),
                fn (Builder $query) => $query->where('students.id', $user->id))
            ->select('teachers.id as teacher_id', 'teachers.name as teacher_name',
                'classes.id as class_id', 'classes.name as class_name', 'classes.grade_number', 'boards.name as board_name')
            ->distinct();
    }
}
