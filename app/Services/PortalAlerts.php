<?php

namespace App\Services;

use App\Models\DemoVideo;
use App\Models\LiveClass;
use App\Models\PortalNotification;
use App\Models\User;

class PortalAlerts
{
    public static function reviewNeeded(DemoVideo $video): void
    {
        PortalNotification::deliver(User::where('role', 'admin'), 'Demo awaiting review',
            $video->title, 'admin.demo-videos.index');
    }

    public static function reviewed(DemoVideo $video): void
    {
        $status = $video->review_status;
        if ($status === DemoVideo::REJECTED) {
            CurriculumFulfilment::withdrawn($video);
        }
        PortalNotification::deliver(User::where('role', 'teacher')->whereKey($video->user_id),
            'Demo review - '.DemoVideo::REVIEW_LABELS[$status],
            trim($video->title."\n".$video->review_message), 'teacher.demo-videos.index');

        if (in_array($status, [DemoVideo::MANUAL_REVIEW, DemoVideo::REVIEW_FAILED], true)) {
            self::reviewNeeded($video);
        } elseif ($status === DemoVideo::APPROVED) {
            $classes = $video->additionalClassSubjects()->pluck('class_id')->push($video->classSubject?->class_id)->filter();
            PortalNotification::deliver(User::where('role', 'student')->whereIn('preferred_class_id', $classes),
                'New demo for your class', $video->title, 'student.demo-videos.index');
        }
    }

    public static function schedule(LiveClass $session, string $action): void
    {
        $ids = $session->demo_video_id
            ? $session->demoSubscribers()->select('student_id')
            : $session->students()->select('users.id');
        $time = $session->starts_at->timezone(LiveClass::SCHEDULE_TIMEZONE)->format('j M Y, g:i a');
        PortalNotification::deliver(User::where('role', 'student')->whereIn('id', $ids),
            "Live class $action", "$session->topic - $time IST", 'student.live-classes.index');
    }
}
