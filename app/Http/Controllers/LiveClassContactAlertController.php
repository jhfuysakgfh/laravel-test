<?php

namespace App\Http\Controllers;

use App\Models\LiveClass;
use App\Services\ContactSharing;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LiveClassContactAlertController extends Controller
{
    public function ingest(Request $request, string $provider, int $liveClass, ContactSharing $contactSharing)
    {
        $token = config('class-moderation.tokens.'.$provider);
        abort_unless(is_string($token) && $token !== '', 404);
        abort_unless(hash_equals($token, (string) $request->bearerToken()), 401);

        $data = $request->validate([
            'segment_id' => ['required', 'string', 'max:255'],
            'teacher_id' => ['required', 'integer'],
            'text' => ['required', 'string', 'max:4000'],
        ]);
        $session = LiveClass::whereKey($liveClass)->where('teacher_id', $data['teacher_id'])->firstOrFail();
        $host = strtolower((string) parse_url($session->meeting_url, PHP_URL_HOST));
        $expectedHost = match ($provider) {
            'google-meet' => 'meet.google.com',
            'teams' => 'teams.microsoft.com',
            'zoom' => 'zoom.us',
        };
        abort_unless($host === $expectedHost || ($provider === 'zoom' && str_ends_with($host, '.'.$expectedHost)), 404);
        $now = now();
        abort_unless($session->cancelled_at === null && $now->gte($session->starts_at) && $now->lt($session->ends_at), 404);

        $category = $contactSharing->detectCaption($data['text']);
        if ($category !== null) {
            DB::table('live_class_contact_alerts')->insertOrIgnore([
                'live_class_id' => $session->id,
                'provider' => $provider,
                'segment_id' => hash('sha256', $data['segment_id']),
                'category' => $category,
                'created_at' => $now,
            ]);
        }

        return response()->noContent();
    }

    public function index(Request $request)
    {
        $user = $request->user();
        $alerts = DB::table('live_class_contact_alerts as alerts')
            ->join('live_classes as sessions', 'sessions.id', '=', 'alerts.live_class_id')
            ->join('users as teachers', 'teachers.id', '=', 'sessions.teacher_id')
            ->when(!$user->isAdmin(), fn ($query) => $query->where('sessions.teacher_id', $user->id))
            ->select('alerts.id', 'alerts.category', 'alerts.created_at', 'sessions.topic', 'teachers.name as teacher')
            ->orderByDesc('alerts.id')->limit(30)->get();

        return response()->json(['alerts' => $alerts], headers: ['Cache-Control' => 'private, no-store']);
    }
}
