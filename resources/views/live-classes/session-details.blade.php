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
@if($user->role === 'teacher')
    @foreach($session->activities as $activity)
        <details class="live-class-roster">
            <summary>{{ strtoupper($activity->type) }} results: {{ $activity->prompt }} ({{ $activity->answers->count() }} responses)</summary>
            @foreach($activity->options as $optionIndex => $optionText)
                <p>{{ $optionText }} — {{ $activity->answers->where('selected_option', $optionIndex)->count() }} votes @if($activity->type === 'quiz' && $activity->correct_option === $optionIndex) · correct answer @endif</p>
            @endforeach
        </details>
    @endforeach
    <details class="live-class-roster">
        @php($roster = $session->demo_video_id ? $session->demoSubscribers->map(fn ($subscription) => $subscription->student)->filter() : $session->students)
        @php($attendanceByStudent = $session->attendance->keyBy('student_id'))
        <summary>Attendance roster ({{ $attendanceByStudent->filter(fn ($record) => $record->first_check_in_at || $record->second_check_in_at)->count() }}/{{ $roster->count() }} checked in)</summary>
        @forelse($roster as $student)
            @php($record = $attendanceByStudent->get($student->id))
            <p>{{ $student->name }} — first: {{ $record?->first_check_in_at ? $record->first_check_in_at->timezone(\App\Models\LiveClass::SCHEDULE_TIMEZONE)->format('g:i A') : 'not recorded' }}; final: {{ $record?->second_check_in_at ? $record->second_check_in_at->timezone(\App\Models\LiveClass::SCHEDULE_TIMEZONE)->format('g:i A') : 'not recorded' }}</p>
        @empty
            <p>No students are invited to this class.</p>
        @endforelse
    </details>
    <details class="live-class-roster">
        <summary>Add a quiz or poll</summary>
        <form method="POST" action="{{ route('teacher.live-classes.activities.store', $session) }}" class="note-form">
            @csrf
            <label>Activity type
                <select name="type"><option value="poll">Poll</option><option value="quiz">Quiz</option></select>
            </label>
            <label>Question or prompt<input name="prompt" maxlength="500" required></label>
            @for($option = 0; $option < 4; $option++)
                <label>Option {{ $option + 1 }}<input name="options[]" maxlength="200" required></label>
            @endfor
            <label>Correct answer (quiz only)
                <select name="correct_option"><option value="">Choose option</option>@for($option = 0; $option < 4; $option++)<option value="{{ $option }}">Option {{ $option + 1 }}</option>@endfor</select>
            </label>
            <button class="workspace-button" type="submit">Add activity</button>
        </form>
    </details>
@else
    @php($attendance = $session->attendance->firstWhere('student_id', $user->id))
    @php($firstOpen = $now->between($session->starts_at->addMinutes(5), $session->starts_at->addMinutes(10)))
    @php($secondOpen = $now->between($session->ends_at->subMinutes(5), $session->ends_at))
    <div class="live-attendance">
        <strong>Attendance</strong>
        @if($attendance?->first_check_in_at)<span>First check-in recorded</span>@elseif($firstOpen)<form method="POST" action="{{ route('student.live-classes.attendance', [$session, 'first']) }}">@csrf<button class="workspace-button" type="submit">Record first check-in</button></form>@else<span>First check-in opens 5 minutes after start</span>@endif
        @if($attendance?->second_check_in_at)<span>Final check-in recorded</span>@elseif($secondOpen)<form method="POST" action="{{ route('student.live-classes.attendance', [$session, 'second']) }}">@csrf<button class="workspace-button" type="submit">Record final check-in</button></form>@else<span>Final check-in opens 5 minutes before end</span>@endif
    </div>
    @foreach($session->activities as $activity)
        @php($answer = $activity->answers->firstWhere('student_id', $user->id))
        <div class="live-attendance"><strong>{{ strtoupper($activity->type) }}: {{ $activity->prompt }}</strong>
            @if($now->between($session->starts_at, $session->ends_at))
                <form method="POST" action="{{ route('student.live-classes.activities.answer', $activity) }}">@csrf
                    @foreach($activity->options as $optionIndex => $optionText)
                        <label><input type="radio" name="selected_option" value="{{ $optionIndex }}" @checked($answer?->selected_option === $optionIndex) required> {{ $optionText }}</label>
                    @endforeach
                    <button class="workspace-button" type="submit">{{ $answer ? 'Update answer' : 'Submit answer' }}</button>
                </form>
            @elseif($answer)
                <span>Answer submitted</span>
            @endif
        </div>
    @endforeach
    @error('attendance')<p class="teacher-field-error" role="alert">{{ $message }}</p>@enderror
@endif
<div class="note-actions">
    @if($user->role === 'teacher' || $session->starts_at->lte($now))
        <a href="{{ route($user->role.'.live-classes.join', $session) }}" target="_blank" rel="noopener noreferrer">{{ $user->role === 'teacher' ? 'Open meeting' : 'Join class' }} <span class="field-help">{{ $session->google_calendar_event_id ? '(Google Meet, new tab)' : '(new tab)' }}</span></a>
    @else
        <small>Join link opens at the scheduled time.</small>
        <a class="workspace-button live-class-refresh" href="{{ request()->fullUrl() }}">Refresh</a>
    @endif
</div>
