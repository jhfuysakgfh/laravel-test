<?php

namespace App\Services;

use App\Models\DemoVideo;
use App\Models\PortalNotification;
use App\Models\StudentCurriculumRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CurriculumFulfilment
{
    private static function normalize(string $text): string
    {
        return Str::lower(Str::squish($text));
    }

    private static function subject(string $text): string
    {
        $name = self::normalize($text);

        return match ($name) {
            'math', 'maths' => 'mathematics',
            default => $name,
        };
    }

    // Called inside the upload transaction, after all class assignments are attached.
    public static function uploaded(DemoVideo $video, ?int $target): void
    {
        $offerings = $video->additionalClassSubjects()->get()->push($video->classSubject)
            ->load('academicClass.board', 'subject')->keyBy('class_id');
        $topics = array_map(self::normalize(...), [$video->title, $video->topic]);
        $matched = false;
        $requests = StudentCurriculumRequest::with('student:id,preferred_class_id,board,role')
            ->whereHas('student', fn ($q) => $q->where(fn ($user) => $user
                ->whereIn('preferred_class_id', $offerings->keys())->orWhere('role', 'admin')))
            ->where(fn ($q) => $q->where('status', '!=', 'fulfilled')->orWhereHas('demos'));

        foreach ($requests->lazyById() as $item) {
            $offering = $offerings->get($item->student?->preferred_class_id);
            if (!$offering && $item->student?->role === 'admin') {
                $offering = $offerings->first(function ($candidate) use ($item) {
                    $class = $candidate->academicClass;
                    $curricula = [$class->name, (string) $class->grade_number, 'Class '.$class->grade_number];
                    foreach (array_filter([$class->board?->name]) as $board) {
                        $curricula[] = $board.' '.$class->name;
                        $curricula[] = $board.' Class '.$class->grade_number;
                    }

                    return self::subject($item->subject) === self::subject($candidate->subject->name)
                        && in_array(self::normalize($item->curriculum), array_map(self::normalize(...), $curricula), true);
                });
            }
            if (!$offering || self::subject($item->subject) !== self::subject($offering->subject->name)) {
                continue;
            }
            $class = $offering->academicClass;
            $curricula = [$class->name, (string) $class->grade_number, 'Class '.$class->grade_number];
            foreach (array_filter([$class->board?->name, $item->student->board]) as $board) {
                $curricula[] = $board.' '.$class->name;
                $curricula[] = $board.' Class '.$class->grade_number;
            }
            if (!in_array(self::normalize($item->curriculum), array_map(self::normalize(...), $curricula), true)) {
                continue;
            }
            if ($item->id !== $target && !in_array(self::normalize($item->chapter), $topics, true)) {
                continue;
            }

            $request = StudentCurriculumRequest::lockForUpdate()->find($item->id);
            if (!$request || ($request->status === 'fulfilled' && !$request->demos()->exists())) {
                continue;
            }
            $request->demos()->attach($video->id);
            $matched = $matched || $item->id === $target;
            if ($request->status !== 'fulfilled') {
                $request->status = 'fulfilled';
                $request->save();
                $route = $request->student?->role === 'admin' ? 'admin.student-curriculum-requests.index' : 'student.curriculum-requests.index';
                PortalNotification::deliver(User::whereKey($request->student_id), 'Curriculum request - Fulfilled',
                    $request->chapter.' — A teacher uploaded a demo. It will be available after approval.', $route);
            }
        }
        if ($target && !$matched) {
            throw ValidationException::withMessages(['curriculum_request_id' => 'Choose the requested class and subject for an open request.']);
        }
    }

    public static function withdrawn(DemoVideo $video): void
    {
        DB::transaction(function () use ($video) {
            $requests = StudentCurriculumRequest::whereHas('demos', fn ($q) => $q->whereKey($video->id))
                ->orderBy('id')->lockForUpdate()->get();
            foreach ($requests as $item) {
                $item->demos()->detach($video->id);
                if ($item->status === 'fulfilled' && !$item->demos()->exists()) {
                    $item->status = 'pending';
                    $item->save();
                    $route = $item->student?->role === 'admin' ? 'admin.student-curriculum-requests.index' : 'student.curriculum-requests.index';
                    PortalNotification::deliver(User::whereKey($item->student_id), 'Curriculum request reopened',
                        $item->chapter, $route);
                }
            }
        });
    }
}
