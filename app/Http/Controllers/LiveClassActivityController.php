<?php

namespace App\Http\Controllers;

use App\Models\LiveClass;
use App\Models\LiveClassActivity;
use App\Models\LiveClassActivityAnswer;
use App\Models\LiveClassAttendance;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LiveClassActivityController extends Controller
{
    public function store(Request $request, LiveClass $liveClass)
    {
        abort_unless((int) $liveClass->teacher_id === $request->user()->id && $liveClass->cancelled_at === null, 404);
        $data = $request->validate([
            'type' => ['required', Rule::in(['quiz', 'poll'])],
            'prompt' => ['required', 'string', 'max:500'],
            'options' => ['required', 'array', 'size:4'],
            'options.*' => ['required', 'string', 'max:200'],
            'correct_option' => ['nullable', 'integer', 'between:0,3', Rule::requiredIf($request->input('type') === 'quiz')],
        ]);
        LiveClassActivity::create([
            'live_class_id' => $liveClass->id,
            'type' => $data['type'],
            'prompt' => $data['prompt'],
            'options' => array_values($data['options']),
            'correct_option' => $data['type'] === 'quiz' ? (int) $data['correct_option'] : null,
        ]);

        return back()->with('success', ucfirst($data['type']).' added to the live class.');
    }

    public function answer(Request $request, LiveClassActivity $activity)
    {
        $user = $request->user();
        $session = $activity->liveClass;
        abort_unless($user->role === 'student' && $session->cancelled_at === null
            && now()->between($session->starts_at, $session->ends_at)
            && LiveClass::whereKey($session->id)->invitedStudent($user->id)->exists(), 404);
        $data = $request->validate(['selected_option' => ['required', 'integer', 'between:0,3']]);
        abort_unless(array_key_exists((int) $data['selected_option'], $activity->options), 422);
        LiveClassActivityAnswer::updateOrCreate(
            ['live_class_activity_id' => $activity->id, 'student_id' => $user->id],
            ['selected_option' => (int) $data['selected_option']],
        );

        return back()->with('success', 'Your answer was saved.');
    }

    public function checkIn(Request $request, LiveClass $liveClass, string $checkpoint)
    {
        abort_unless($request->user()->role === 'student' && in_array($checkpoint, ['first', 'second'], true)
            && $liveClass->cancelled_at === null
            && LiveClass::whereKey($liveClass->id)->invitedStudent($request->user()->id)->exists(), 404);
        $now = CarbonImmutable::now();
        $opens = $checkpoint === 'first' ? $liveClass->starts_at->addMinutes(5) : $liveClass->ends_at->subMinutes(5);
        $closes = $checkpoint === 'first' ? $liveClass->starts_at->addMinutes(10) : $liveClass->ends_at;
        if ($now->lt($opens) || $now->gt($closes)) {
            return back()->withErrors(['attendance' => $checkpoint === 'first'
                ? 'The first attendance check-in is open from 5 to 10 minutes after class starts.'
                : 'The final attendance check-in opens 5 minutes before class ends.']);
        }
        $column = $checkpoint === 'first' ? 'first_check_in_at' : 'second_check_in_at';
        LiveClassAttendance::firstOrCreate(
            ['live_class_id' => $liveClass->id, 'student_id' => $request->user()->id],
            [$column => $now],
        )->forceFill([$column => $now])->save();

        return back()->with('success', 'Attendance recorded.');
    }
}
