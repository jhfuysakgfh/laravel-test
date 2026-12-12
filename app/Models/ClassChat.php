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
        $demoOfferings = DB::table('demo_videos')->select('id as demo_video_id', 'class_subject_id')
            ->unionAll(DB::table('demo_video_class_subject')->select('demo_video_id', 'class_subject_id'));

        return DB::table('demo_video_subscriptions as subscriptions')
            ->join('users as students', 'students.id', '=', 'subscriptions.student_id')
            ->join('demo_videos as videos', 'videos.id', '=', 'subscriptions.demo_video_id')
            ->join('users as teachers', 'teachers.id', '=', 'videos.user_id')
            ->joinSub($demoOfferings, 'demo_offerings', 'demo_offerings.demo_video_id', '=', 'videos.id')
            ->join('tbl_class_subjects as offerings', 'offerings.id', '=', 'demo_offerings.class_subject_id')
            ->join('tbl_classes as classes', 'classes.id', '=', 'offerings.class_id')
            ->leftJoin('boards', 'boards.id', '=', 'classes.board_id')
            ->where('videos.review_status', DemoVideo::APPROVED)
            ->where(fn (Builder $period) => $period->whereNull('subscriptions.expires_at')->orWhere('subscriptions.expires_at', '>', now()))
            ->where('teachers.role', 'teacher')
            ->where('students.role', 'student')
            ->where(function (Builder $query) {
                $query->whereColumn('classes.id', 'students.preferred_class_id')
                    ->orWhere(function (Builder $legacy) {
                        $legacy->whereNull('students.preferred_class_id')
                            ->whereColumn('offerings.id', 'videos.class_subject_id');
                    });
            })
            ->when($user->role === 'teacher', fn (Builder $query) => $query->where('teachers.id', $user->id),
                fn (Builder $query) => $query->where('students.id', $user->id))
            ->select('teachers.id as teacher_id', 'teachers.name as teacher_name',
                'classes.id as class_id', 'classes.name as class_name', 'classes.grade_number', 'boards.name as board_name')
            ->distinct();
    }
}
