<?php

namespace App\Http\Controllers;

use App\Models\GoogleCalendarConnection;
use App\Models\LiveClass;
use App\Models\User;
use App\Services\GoogleCalendar;
use App\Services\GoogleMeetUnavailable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GoogleCalendarConnectionController extends Controller
{
    public function connect(Request $request, GoogleCalendar $calendar)
    {
        abort_unless($calendar->configured(), 404);
        $state = Str::random(48);
        $verifier = Str::random(64);
        $request->session()->put('google_calendar_consent', [
            'state' => $state, 'verifier' => $verifier, 'teacher_id' => $request->user()->id,
            'expires_at' => now()->addMinutes(10)->timestamp,
        ]);

        return redirect()->away($calendar->consentUrl($state, $verifier));
    }

    public function callback(Request $request, GoogleCalendar $calendar)
    {
        abort_unless($calendar->configured(), 404);
        $teacherId = $request->user()->id;
        $consent = $request->session()->pull('google_calendar_consent');
        $query = $request->query();
        $state = $query['state'] ?? null;
        $code = $query['code'] ?? null;
        abort_unless($consent && $consent['teacher_id'] === $teacherId && $consent['expires_at'] > now()->timestamp
            && is_string($state) && hash_equals($consent['state'], $state), 403);

        if (!is_string($code) || $code === '' || strlen($code) > 2048) {
            return redirect()->route('teacher.live-classes.index')->withErrors(['google_calendar' => 'Google Calendar was not connected.']);
        }

        try {
            $identity = $calendar->exchangeCode($code, $consent['verifier']);
            DB::transaction(function () use ($teacherId, $identity): void {
                User::lockForUpdate()->findOrFail($teacherId);
                $connection = GoogleCalendarConnection::find($teacherId);
                $sameAccount = $connection && $connection->google_subject === $identity['subject'];
                if ($connection && !$sameAccount && LiveClass::where('teacher_id', $teacherId)
                    ->whereNotNull('google_calendar_event_id')->scheduled(now())->exists()) {
                    throw new GoogleMeetUnavailable('Reconnect the original Google account while you have upcoming Google Meet classes.');
                }

                $token = $identity['refresh_token'] ?? ($sameAccount ? $connection->refresh_token : null);
                if (!is_string($token) || $token === '') {
                    throw new GoogleMeetUnavailable('Google did not grant ongoing Calendar access. Connect again and allow Calendar access.');
                }

                $connection ??= new GoogleCalendarConnection;
                $connection->user_id = $teacherId;
                $connection->fill(['google_subject' => $identity['subject'], 'refresh_token' => $token])->save();
            });
        } catch (GoogleMeetUnavailable $exception) {
            return redirect()->route('teacher.live-classes.index')->withErrors(['google_calendar' => $exception->getMessage()]);
        }

        return redirect()->route('teacher.live-classes.index')->with('success', 'Google Calendar connected. You can now create a Google Meet when scheduling a class.');
    }
}
