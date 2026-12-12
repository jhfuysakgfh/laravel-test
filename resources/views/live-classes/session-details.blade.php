<div>
    <strong>{{ $session->topic }}</strong>
    <small>{{ $session->classSubject->academicClass->name }} · {{ $session->classSubject->subject->name }}@if($user->role === 'student') · {{ $session->teacher->name }}@endif</small>
    <small>
        <time datetime="{{ $session->starts_at->toIso8601String() }}">{{ $session->starts_at->timezone(\App\Models\LiveClass::SCHEDULE_TIMEZONE)->format('d M Y, g:i A') }} IST</time>
        · {{ (int) $session->starts_at->diffInMinutes($session->ends_at) }} minutes
    </small>
    <small>{{ $session->starts_at->lte($now) ? 'Join window open' : 'Upcoming' }}</small>
    @isset($session->students_count)
        <small>
            @if($session->demo_video_id)
                {{ $session->audienceCount() }} {{ Str::plural('subscriber', $session->audienceCount()) }}
            @else
                {{ $session->audienceCount() }} {{ Str::plural('student', $session->audienceCount()) }} invited
            @endif
        </small>
    @endisset
</div>
<div class="note-actions">
    @if($user->role === 'teacher' || $session->starts_at->lte($now))
        <a href="{{ route($user->role.'.live-classes.join', $session) }}" target="_blank" rel="noopener noreferrer">{{ $user->role === 'teacher' ? 'Open meeting' : 'Join class' }} <span class="field-help">{{ $session->google_calendar_event_id ? '(Google Meet, new tab)' : '(new tab)' }}</span></a>
    @else
        <small>Join link opens at the scheduled time.</small>
        <a class="workspace-button live-class-refresh" href="{{ request()->fullUrl() }}">Refresh</a>
    @endif
</div>
