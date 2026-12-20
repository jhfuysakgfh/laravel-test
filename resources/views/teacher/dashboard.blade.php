@extends('layouts.workspace')

@section('title', 'Teacher dashboard')

@push('styles')
    <link rel="stylesheet" href="{{ asset('teacher-dashboard.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('teacher-dashboard.js') }}" defer></script>
@endpush

@section('content')
    <header class="desk-heading">
        <div>
            <h1 id="teacher-heading">Teacher dashboard</h1>
            <p>Upload and manage PDF notes and demo videos for students.</p>
            <div class="teacher-actions">
                <a class="teacher-primary-action" href="#upload-heading">Upload a note</a>
                <a class="teacher-secondary-action" href="{{ route('teacher.syllabi.index') }}">View student syllabus requests</a>
                @isset($recentDemoVideos)
                    <a class="teacher-secondary-action" href="#video-title">Upload a demo video</a>
                    @if($hasApprovedTeachingDemo)
                        <a class="teacher-secondary-action" href="{{ route('teacher.live-classes.index') }}#schedule-class-heading">Schedule a live class</a>
                        <a class="teacher-secondary-action" href="#video-subscriptions-heading">View subscribers</a>
                    @endif
                @else
                    <a class="teacher-secondary-action" href="{{ route('teacher.demo-videos.index') }}">Manage demo videos</a>
                @endisset
            </div>
        </div>
    </header>

    @isset($recentRequests)
        <section class="workspace-card" aria-labelledby="student-requests">
            <div class="section-heading">
                <h2 id="student-requests">Latest student requests</h2>
                <a href="{{ route('teacher.student-curriculum-requests.index') }}">View all requests</a>
            </div>
            @forelse ($recentRequests as $item)
                <p><strong>{{ $item->chapter }}</strong> &middot; {{ $item->curriculum }} &middot; {{ $item->subject }}</p>
            @empty
                <p class="empty">No open curriculum requests.</p>
            @endforelse
        </section>
    @endisset

    <div class="teacher-uploads" data-active-upload="{{ $errors->any() ? old('_upload_form') : '' }}">
        @isset($recentDemoVideos)
            @include('demo-videos.upload')
        @endisset
        <section id="note-title" class="workspace-card teacher-upload" aria-labelledby="upload-heading">
            <h2 id="upload-heading">Upload a note</h2>
            <p class="teacher-card-description">Uploaded notes appear in the student library.</p>
            <form method="POST" action="{{ route('teacher.notes.store') }}" enctype="multipart/form-data" class="note-form">
                @csrf
                <input type="hidden" name="_upload_form" value="note">
                <label for="note-title-input">Title</label>
                <input id="note-title-input" name="title" value="{{ old('_upload_form') === 'note' ? old('title') : '' }}" placeholder="e.g. Fractions practice" maxlength="150" @if(old('_upload_form') === 'note' && $errors->has('title')) aria-invalid="true" aria-describedby="note-title-error" @endif required>
                @if(old('_upload_form') === 'note')
                    @error('title')
                        <p id="note-title-error" class="teacher-field-error">{{ $message }}</p>
                    @enderror
                @endif

                @include('layouts.curriculum-fields', ['form' => 'note'])

                <label for="note-folder">Folder</label>
                <select id="note-folder" name="folder_id">
                    <option value="">Unfiled</option>
                    @foreach($folders as $folder)
                        <option value="{{ $folder->id }}" @selected((string) (old('folder_id', $selectedFolderId) ?? '') === (string) $folder->id)>{{ $folder->name }}</option>
                    @endforeach
                </select>

                <label for="note-file">Choose a PDF</label>
                <input id="note-file" type="file" name="note" accept=".pdf,application/pdf" aria-describedby="note-file-help{{ $errors->has('note') ? ' note-file-error' : '' }}" @if($errors->has('note')) aria-invalid="true" @endif required>
                <p id="note-file-help" class="field-help">Maximum file size is 10 MB.</p>
                <a id="note-file-preview" target="_blank" rel="noopener" hidden>Preview selected PDF (opens in a new tab)</a>
                @error('note')
                    <p id="note-file-error" class="teacher-field-error">{{ $message }}</p>
                @enderror
                <button class="workspace-button" type="submit" @disabled($classes->isEmpty())>Upload note</button>
            </form>
            <script>
                (() => {
                    const fileInput = document.getElementById('note-file');
                    const preview = document.getElementById('note-file-preview');
                    let previewUrl;

                    function updatePreview() {
                        if (previewUrl) URL.revokeObjectURL(previewUrl);
                        const file = fileInput.files[0];
                        previewUrl = file && /\.pdf$/i.test(file.name)
                            ? URL.createObjectURL(file.slice(0, file.size, 'application/pdf'))
                            : null;
                        preview.hidden = !previewUrl;
                        if (previewUrl) {
                            preview.href = previewUrl;
                        } else {
                            preview.removeAttribute('href');
                        }
                    }

                    fileInput.addEventListener('change', updatePreview);
                    updatePreview();
                })();
            </script>
        </section>
    </div>

    @php
        $metrics = [['Notes uploaded', $uploadCount, 'View my notes', '#uploads-heading', '▤']];
        $metrics[] = ['Students', $studentCount.'+', 'View subscribers', '#video-subscriptions-heading', '◉'];
        if (isset($sessions) && ($hasApprovedTeachingDemo || $sessions->isNotEmpty())) {
            $metrics[] = ['Live class previews', $sessions->count(), 'View full schedule', route('teacher.live-classes.index'), '◷'];
        }
        if (isset($recentDemoVideos)) {
            $metrics[] = ['Recent demo videos', $recentDemoVideos->count(), 'View all demo videos', route('teacher.demo-videos.index'), '▷'];
        }
        if (isset($subscriptions)) {
            $metrics[] = ['Subscribers on this page', $subscriptions->count(), 'View subscribers', '#video-subscriptions-heading', '◎'];
        }
    @endphp
    @include('layouts.dashboard-summary')

    @isset($chatGroups)
        @include('class-chats.dashboard')
    @endisset

    @if(isset($sessions) && ($hasApprovedTeachingDemo || $sessions->isNotEmpty()))
        <section class="workspace-card" aria-labelledby="teacher-live-classes-heading">
            <div class="section-heading">
                <h2 id="teacher-live-classes-heading">My live classes</h2>
                <a href="{{ route('teacher.live-classes.index') }}#scheduled-classes-heading">View schedule and manage access</a>
            </div>
            @forelse($sessions as $session)
                <article class="note">
                    @include('live-classes.session-details')
                </article>
            @empty
                <p class="empty">You have no upcoming live classes.</p>
            @endforelse
        </section>
    @endif

    @isset($recentDemoVideos)
        @unless($hasApprovedTeachingDemo)
            <p class="field-help teacher-approval">Live-class scheduling and the subscriber list become available when your demo video and monthly teaching fee are approved.</p>
        @endunless
        @include('demo-videos.review-notices')
    @endisset

    <div class="teacher-materials">
        @isset($recentDemoVideos)
            <section class="workspace-card teacher-recent-videos" aria-labelledby="recent-videos-heading">
                <div class="section-heading">
                    <h2 id="recent-videos-heading">Recent demo videos</h2>
                    <a href="{{ route('teacher.demo-videos.index') }}">View all demo videos</a>
                </div>
                @if($recentDemoVideos->isEmpty())
                    <p class="teacher-card-description empty">Your uploaded demo videos will appear here.</p>
                @else
                    <div class="demo-video-grid">
                        @foreach($recentDemoVideos as $video)
                            @include('demo-videos.card')
                        @endforeach
                    </div>
                @endif
            </section>
        @endisset

        <section class="workspace-card teacher-library" aria-labelledby="uploads-heading">
            <h2 id="uploads-heading">My notes</h2>
            <form method="POST" action="{{ route('teacher.note-folders.store') }}" class="notes-search">
                @csrf
                <label for="new-note-folder">Create folder</label>
                <input id="new-note-folder" name="name" maxlength="100" placeholder="e.g. Algebra worksheets" required>
                <button type="submit">Add folder</button>
            </form>
            <nav class="notes-folders" aria-label="Note folders">
                <a href="{{ route('teacher.dashboard') }}#uploads-heading" @if(!$selectedFolderId) aria-current="page" @endif>All notes ({{ $uploadCount }})</a>
                @foreach($folders as $folder)
                    <a href="{{ route('teacher.dashboard', ['folder_id' => $folder->id]) }}#uploads-heading" @if((int) $selectedFolderId === $folder->id) aria-current="page" @endif>{{ $folder->name }} ({{ $folder->notes_count }})</a>
                @endforeach
            </nav>
            @if($selectedFolderId)
                <a class="workspace-button" href="{{ route('teacher.dashboard', ['folder_id' => $selectedFolderId]) }}#upload-heading">Upload into this folder</a>
            @endif
            <p class="teacher-card-description">
                @if($notes->count())
                    Showing {{ $notes->firstItem() }}–{{ $notes->lastItem() }} of {{ number_format($notes->total()) }} {{ $search !== '' ? Str::plural('match', $notes->total()) : Str::plural('upload', $notes->total()) }}
                @elseif($notes->total())
                    This page has no uploads. Use the pagination links to go back.
                @else
                    Search and download notes you’ve shared.
                @endif
            </p>
            @include('notes.search')
            <div class="teacher-note-list">
                @include('notes.rows', ['emptyMessage' => $notes->total() ? 'No uploads on this page.' : ($search !== '' ? 'No uploads match your search.' : 'Your uploaded notes will appear here.')])
            </div>
            @if($notes->hasPages())
                {{ $notes->links('pagination::simple-bootstrap-5') }}
            @endif
        </section>
    </div>

    @isset($subscriptions)
        <section class="workspace-card" aria-labelledby="video-subscriptions-heading">
            <h2 id="video-subscriptions-heading">Demo video subscribers</h2>
            @forelse($subscriptions as $subscription)
                <div class="note">
                    <div>
                        <strong>{{ $subscription->student?->name ?? 'Former student' }}</strong>
                        @if($subscription->student?->email)
                            <small class="subscriber-email">{{ $subscription->student->email }}</small>
                        @endif
                        <small>{{ $subscription->demoVideo?->title }}</small>
                    </div>
                    <time datetime="{{ $subscription->created_at->toDateString() }}">{{ $subscription->created_at->format('d M Y') }}</time>
                </div>
            @empty
                <p class="empty">No subscribers on this page.</p>
            @endforelse
            @if($subscriptions->hasPages())
                {{ $subscriptions->links('pagination::simple-bootstrap-5') }}
            @endif
        </section>
    @endisset

@endsection
