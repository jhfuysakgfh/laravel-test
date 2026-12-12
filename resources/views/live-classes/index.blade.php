@extends('layouts.workspace')

@section('title', 'Live classes')

@section('content')
    <section class="workspace-hero" aria-labelledby="live-classes-heading">
        <div>
            <h1 id="live-classes-heading">Live classes</h1>
            @if($hasApprovedTeachingDemo)
                <p>Schedule a class and share the meeting with students.</p>
            @elseif($user->role === 'teacher')
                <p>You can schedule a class once your <a href="{{ route('teacher.demo-videos.index') }}">demo video</a> and monthly teaching fee are approved.</p>
            @else
                <p>See upcoming classes and join when they start.</p>
            @endif
        </div>
    </section>

    @if($user->role === 'teacher')
        @include('live-classes.contact-alerts', ['role' => 'teacher'])
    @endif

    @if($hasApprovedTeachingDemo)
        <section class="workspace-card" aria-labelledby="schedule-class-heading">
            <h2 id="schedule-class-heading">Schedule a live class</h2>
            <form method="POST" action="{{ route('teacher.live-classes.store') }}" class="note-form live-class-form">
                @csrf
                <label for="schedule-demo-video">Demo video</label>
                <select id="schedule-demo-video" name="demo_video_id" aria-describedby="schedule-demo-help"
                        @error('demo_video_id') aria-invalid="true" @enderror required>
                    <option value="">Select a demo video</option>
                    @foreach($demos as $demo)
                        <option value="{{ $demo->id }}"
                                @selected((string) old('demo_video_id') === (string) $demo->id)>
                            {{ $demo->title }} &middot; {{ $demo->classSubject->academicClass->name }} &middot; {{ $demo->classSubject->subject->name }}
                        </option>
                    @endforeach
                </select>
                <p id="schedule-demo-help" class="field-help">{{ $demos->isEmpty()
                    ? 'An approved demo video linked to an active class and subject is required.'
                    : 'Choose a class offered by the selected demo video.' }}</p>
                <label for="schedule-class-subject">Class and subject</label>
                <select id="schedule-class-subject" name="class_subject_id" required @error('class_subject_id') aria-invalid="true" @enderror>
                    <option value="">Select a demo video first</option>
                    @foreach($demos as $demo)
                        @foreach($demo->additionalClassSubjects->prepend($demo->classSubject) as $offering)
                            @continue(!$offering?->academicClass?->is_active || !$offering->subject?->is_active)
                            <option value="{{ $offering->id }}" data-demo="{{ $demo->id }}" @selected((string) old('demo_video_id') === (string) $demo->id && (string) old('class_subject_id') === (string) $offering->id)>
                                {{ $offering->academicClass->name }} &middot; {{ $offering->subject->name }}
                            </option>
                        @endforeach
                    @endforeach
                </select>
                @error('class_subject_id')<p class="teacher-field-error">{{ $message }}</p>@enderror
                <script>
                    (() => {
                        const demos = document.getElementById('schedule-demo-video');
                        const classes = document.getElementById('schedule-class-subject');
                        const [placeholder, ...options] = classes.options;
                        function updateClasses() {
                            const selected = classes.selectedOptions[0];
                            const available = options.filter(option => option.dataset.demo === demos.value);
                            placeholder.textContent = demos.value ? 'Select a class' : 'Select a demo video first';
                            classes.replaceChildren(placeholder, ...available);
                            classes.value = available.includes(selected) ? selected.value : (available.length === 1 ? available[0].value : '');
                        }
                        demos.addEventListener('change', updateClasses);
                        updateClasses();
                    })();
                </script>

                <label for="live-class-topic">Topic</label>
                <input id="live-class-topic" name="topic" value="{{ old('topic') }}" maxlength="150" @error('topic') aria-invalid="true" @enderror required>

                <label for="live-class-start">Start time (IST)</label>
                <input id="live-class-start" type="datetime-local" name="starts_at" value="{{ old('starts_at') }}" required>

                <label for="live-class-duration">Duration in minutes</label>
                <input id="live-class-duration" type="number" name="duration" value="{{ old('duration', 60) }}" min="15" max="180" required>

                <label for="live-class-link">Meeting link</label>
                <input id="live-class-link" type="url" name="meeting_url" value="{{ old('meeting_url') }}" maxlength="2048" aria-describedby="live-class-link-help" required>
                <p id="live-class-link-help" class="field-help">Paste the HTTPS participant link. For Google Meet, invite the same students in Calendar, set Meeting access to Restricted, and turn off requests to join if available. If your account offers a waiting room instead, admit only students you recognize. These settings control who can enter with a forwarded meeting link.</p>

                <p class="field-help">All subscribers to the selected demo will see this class and schedule changes in their portal.</p>

                <button class="workspace-button" type="submit" @disabled($demos->isEmpty())>Schedule class</button>
            </form>
        </section>
    @endif

    <section class="workspace-card" aria-labelledby="scheduled-classes-heading">
        <h2 id="scheduled-classes-heading">{{ $user->role === 'teacher' ? 'My upcoming and live classes' : 'Upcoming and live classes' }}</h2>
        @forelse($sessions as $session)
            <article class="note">
                @include('live-classes.session-details')
                @if($user->role === 'teacher')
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
            <p class="empty">{{ $user->role === 'teacher' ? 'No live classes are scheduled.' : 'You have no upcoming live classes.' }}</p>
        @endforelse
        @if($sessions->hasPages())
            {{ $sessions->links('pagination::simple-bootstrap-5') }}
        @endif
    </section>
@endsection
