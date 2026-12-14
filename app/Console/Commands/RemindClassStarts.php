<?php

namespace App\Console\Commands;

use App\Models\DemoVideoSubscription;
use App\Models\PortalNotification;
use App\Models\User;
use App\Notifications\ClassStartsInOneWeek;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class RemindClassStarts extends Command
{
    protected $signature = 'classes:remind-starts';
    protected $description = 'Remind subscribers about month-end class starts';

    public function handle(): int
    {
        $today = today('Asia/Kolkata');
        $failures = 0;
        foreach ([7, 1] as $days) {
            $date = $today->copy()->addDays($days);
            if ($date->day <= $date->daysInMonth - 7) {
                continue;
            }

            $teachers = User::where('role', 'teacher')->where('class_start_date', $date->toDateString());
            foreach ($teachers->lazyById() as $teacher) {
                $demos = DemoVideoSubscription::active()
                    ->whereHas('demoVideo', fn ($query) => $query->where('user_id', $teacher->id))
                    ->select('student_id');
                // Paid batches can be booked before the access period opens.
                $batches = DB::table('batch_subscriptions as s')
                    ->join('course_batches as b', 'b.id', '=', 's.batch_id')
                    ->join('marketplace_courses as c', 'c.id', '=', 'b.course_id')
                    ->where('c.teacher_id', $teacher->id)
                    ->where('s.expires_at', '>', now())
                    ->where('s.starts_at', '<', $date->copy()->addDay()->utc())
                    ->select('s.student_id');
                $students = User::where('role', 'student')->where(function ($query) use ($demos, $batches) {
                    $query->whereIn('id', $demos)->orWhereIn('id', $batches);
                });

                foreach ($students->lazyById() as $student) {
                    try {
                        $this->remind($teacher, $student, $days);
                    } catch (Throwable $error) {
                        report($error);
                        $failures++;
                    }
                }
            }
        }

        return $failures ? self::FAILURE : self::SUCCESS;
    }

    private function remind(User $teacher, User $student, int $days): void
    {
        $key = [
            'teacher_id' => $teacher->id,
            'student_id' => $student->id,
            'start_date' => $teacher->class_start_date->toDateString(),
            'days_before' => $days,
        ];
        $when = $days === 7 ? 'in one week' : 'tomorrow';
        $date = $teacher->class_start_date->format('j F Y');
        $body = "Your classes with {$teacher->name} start {$when} on {$date}.";

        // Keep the delivery record even when the student clears their inbox.
        DB::transaction(function () use ($key, $student, $when, $body) {
            if (DB::table('class_start_reminders')->insertOrIgnore($key)) {
                PortalNotification::deliver(User::whereKey($student->id), "Classes start {$when}", $body, 'student.dashboard');
            }
        });

        if ($days === 7) {
            DB::transaction(function () use ($key, $student, $body) {
                $pending = DB::table('class_start_reminders')->where($key)->whereNull('emailed_at');
                if ($pending->lockForUpdate()->first()) {
                    $student->notify(new ClassStartsInOneWeek($body));
                    $pending->update(['emailed_at' => now()]);
                }
            });
        }
    }
}
