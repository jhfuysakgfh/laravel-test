@extends('layouts.workspace')

@section('title', 'Live classes')

@section('content')
    <section class="workspace-hero" aria-labelledby="live-classes-heading">
        <div>
            <h1 id="live-classes-heading">Live classes</h1>
            <p>{{ $user->role === 'teacher' ? 'Schedule a class and share the meeting with students.' : 'See upcoming classes and join when they start.' }}</p>
        </div>
    </section>

    @if($user->role === 'teacher')
        <section class="workspace-card" aria-labelledby="schedule-class-heading">
            <h2 id="schedule-class-heading">Schedule a live class</h2>
            <form method="POST" action="{{ route('teacher.live-classes.store') }}" class="note-form live-class-form">
                @csrf
                <input type="hidden" name="_upload_form" value="live-class">
                @include('layouts.curriculum-fields', ['form' => 'live-class'])

                <label for="live-class-start">Start time (IST)</label>
                <input id="live-class-start" type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" required>

                <label for="live-class-duration">Duration in minutes</label>
                <input id="live-class-duration" type="number" name="duration" value="{{ old('duration', 60) }}" min="15" max="180" required>

                <label for="live-class-link">Meeting link</label>
                <input id="live-class-link" type="url" name="meeting_url" value="{{ old('meeting_url') }}" maxlength="2048" aria-describedby="live-class-link-help" required>
                <p id="live-class-link-help" class="field-help">Paste the HTTPS participant link. For Google Meet, invite the same students in Calendar, set Meeting access to Restricted, and turn off requests to join if available. If your account offers a waiting room instead, admit only students you recognize. These settings control who can enter with a forwarded meeting link.</p>

                <label for="live-class-invitations">Invite students (optional)</label>
                <textarea id="live-class-invitations" name="invite_emails" rows="4" maxlength="25000" aria-describedby="live-class-invitations-help">{{ old('invite_emails') }}</textarea>
                <p id="live-class-invitations-help" class="field-help">Enter one student portal email per line. Invitations appear in the student portal. Leave this blank to keep the class private until you add students.</p>
                @include('live-classes.invite-subscribers')

                <button class="workspace-button" type="submit" @disabled($classes->isEmpty())>Schedule class</button>
            </form>
        </section>
    @endif

    <section class="workspace-card" aria-labelledby="scheduled-classes-heading">
        <h2 id="scheduled-classes-heading">{{ $user->role === 'teacher' ? 'My upcoming and live classes' : 'Upcoming and live classes' }}</h2>
        @forelse($sessions as $session)
            <article class="note">
                @include('live-classes.session-details')
                @if($user->role === 'teacher')
                    @php($rosterErrors = $errors->getBag('liveClass'.$session->id))
                    <details class="live-class-roster" @if($session->students->isEmpty() || $rosterErrors->any()) open @endif>
                        <summary>Manage student access ({{ $session->students->count() }} invited)</summary>
                        <form method="POST" action="{{ route('teacher.live-classes.students.update', $session) }}" class="note-form">
                            @csrf
                            @method('PATCH')
                            <label for="roster-{{ $session->id }}">Student portal email addresses</label>
                            <textarea id="roster-{{ $session->id }}" name="student_emails" rows="4" maxlength="25000" aria-describedby="roster-help-{{ $session->id }}">{{ $rosterErrors->any() ? old('student_emails') : $session->students->pluck('email')->sort()->implode("\n") }}</textarea>
                            <p id="roster-help-{{ $session->id }}" class="field-help">Enter one email per line. Remove an address and save to revoke portal access.</p>
                            @if($rosterErrors->has('student_emails'))
                                <p class="teacher-field-error" role="alert">{{ $rosterErrors->first('student_emails') }}</p>
                            @endif
                            <button class="workspace-button" type="submit">Save student access</button>
                        </form>
                    </details>
                    @php($scheduleErrors = $errors->getBag('reschedule'.$session->id))
                    <details class="live-class-roster" @if($scheduleErrors->any()) open @endif>
                        <summary>Reschedule</summary>
                        <form method="POST" action="{{ route('teacher.live-classes.reschedule', $session) }}" class="note-form">
                            @csrf
                            @method('PATCH')
                            <label for="reschedule-start-{{ $session->id }}">New start time (IST)</label>
                            <input id="reschedule-start-{{ $session->id }}" type="datetime-local" name="new_start" value="{{ $scheduleErrors->any() ? old('new_start') : $session->starts_at->timezone(\App\Models\LiveClass::SCHEDULE_TIMEZONE)->format('Y-m-d\TH:i') }}" required>
                            <label for="reschedule-duration-{{ $session->id }}">Duration in minutes</label>
                            <input id="reschedule-duration-{{ $session->id }}" type="number" name="new_duration" min="15" max="180" value="{{ $scheduleErrors->any() ? old('new_duration') : (int) $session->starts_at->diffInMinutes($session->ends_at) }}" required>
                            @foreach($scheduleErrors->all() as $error)
                                <p class="teacher-field-error" role="alert">{{ $error }}</p>
                            @endforeach
                            <button class="workspace-button" type="submit">Save new time</button>
                        </form>
                    </details>
                    <details class="live-class-roster">
                        <summary>Cancel class</summary>
                        <p class="field-help">This removes the class from students’ schedules and closes the portal join link. Also cancel the meeting in your video service.</p>
                        <form method="POST" action="{{ route('teacher.live-classes.cancel', $session) }}">
                            @csrf
                            @method('PATCH')
                            <button class="workspace-button" type="submit">Confirm cancellation</button>
                        </form>
                    </details>
                @endif
            </article>
        @empty
            <p class="empty">{{ $user->role === 'teacher' ? 'No live classes are scheduled.' : 'You have no upcoming live class invitations.' }}</p>
        @endforelse
        @if($sessions->hasPages())
            {{ $sessions->links('pagination::simple-bootstrap-5') }}
        @endif
    </section>
@endsection
