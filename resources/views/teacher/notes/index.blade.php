@extends('layouts.workspace')

@section('title', 'Notes and folders')

@push('styles')
    <link rel="stylesheet" href="{{ asset('teacher-notes.css') }}">
@endpush

@section('content')
    <header class="note-manager-header" id="file-manager">
        <div>
            <p class="note-manager-eyebrow">TEACHING LIBRARY</p>
            <h1>Notes and folders</h1>
            <p>Keep your class PDFs organized and easy to find.</p>
        </div>
        <a class="workspace-button" href="#upload-note">Upload a note</a>
    </header>

    <section class="workspace-card note-manager-upload" id="upload-note" aria-labelledby="upload-note-heading">
        <div class="section-heading">
            <div>
                <h2 id="upload-note-heading">Upload a PDF</h2>
                <p class="field-help">Choose a folder and share the note with its class and subject.</p>
            </div>
            @if($selectedFolderId)
                <span class="note-manager-current-folder">Uploading to {{ $folders->firstWhere('id', (int) $selectedFolderId)?->name ?? 'selected folder' }}</span>
            @endif
        </div>
        <form method="POST" action="{{ route('teacher.notes.store') }}" enctype="multipart/form-data" class="note-form note-manager-form">
            @csrf
            <input type="hidden" name="_upload_form" value="note">
            <div class="note-manager-field note-manager-wide">
                <label for="note-title-input">File title</label>
                <input id="note-title-input" name="title" value="{{ old('_upload_form') === 'note' ? old('title') : '' }}" placeholder="e.g. Fractions practice" maxlength="150" required>
            </div>
            <div class="note-manager-field">
                <label for="note-class">Class</label>
                <select id="note-class" name="class_id" required @disabled($classes->isEmpty())>
                    <option value="">{{ $classes->isEmpty() ? 'No classes available' : 'Select a class' }}</option>
                    @foreach($classes as $classId => $offerings)
                        @php($class = $offerings->first()->academicClass)
                        <option value="{{ $classId }}" @selected((string) old('class_id') === (string) $classId)>{{ $class->name }}{{ $class->board ? ' · '.$class->board->name : '' }}</option>
                    @endforeach
                </select>
            </div>
            <div class="note-manager-field">
                <label for="note-subject">Subject</label>
                <select id="note-subject" name="class_subject_id" required @disabled($classes->isEmpty())>
                    <option value="">Select a class first</option>
                    @foreach($classes as $classId => $offerings)
                        @foreach($offerings->sortBy('subject.name') as $offering)
                            <option value="{{ $offering->id }}" data-class-id="{{ $classId }}" @selected((string) old('class_subject_id') === (string) $offering->id)>{{ $offering->subject->name }}</option>
                        @endforeach
                    @endforeach
                </select>
            </div>
            <div class="note-manager-field">
                <label for="note-topic">Topic</label>
                <input id="note-topic" name="topic" value="{{ old('topic') }}" maxlength="150" required>
            </div>
            <div class="note-manager-field">
                <label for="note-folder">Folder</label>
                <select id="note-folder" name="folder_id">
                    <option value="">Unfiled</option>
                    @foreach($folders as $folder)
                        <option value="{{ $folder->id }}" @selected((string) old('folder_id', $selectedFolderId) === (string) $folder->id)>{{ $folder->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="note-manager-field note-manager-wide">
                <label for="note-file">PDF file <span>Maximum 10 MB</span></label>
                <input id="note-file" type="file" name="note" accept=".pdf,application/pdf" required>
            </div>
            <div class="note-manager-submit note-manager-wide">
                <button class="workspace-button" type="submit" @disabled($classes->isEmpty())>Upload note</button>
            </div>
        </form>
    </section>

    <div class="note-manager-layout">
        <aside class="workspace-card note-manager-sidebar" aria-label="Note folders">
            <div class="note-manager-sidebar-heading"><h2>Folders</h2><span>{{ $folders->count() }}</span></div>
            <nav class="note-manager-folder-list">
                <a href="{{ route('teacher.notes.index') }}" @if(!$selectedFolderId) aria-current="page" @endif>
                    <span><span aria-hidden="true">▤</span> All notes</span><span>{{ $uploadCount }}</span>
                </a>
                @foreach($folders as $folder)
                    <a href="{{ route('teacher.notes.index', ['folder_id' => $folder->id]) }}" @if((int) $selectedFolderId === $folder->id) aria-current="page" @endif>
                        <span><span aria-hidden="true">▰</span> {{ $folder->name }}</span><span>{{ $folder->notes_count }}</span>
                    </a>
                @endforeach
            </nav>
            <form method="POST" action="{{ route('teacher.note-folders.store') }}" class="note-manager-create-folder">
                @csrf
                <label for="new-note-folder">New folder</label>
                <div><input id="new-note-folder" name="name" maxlength="100" placeholder="Folder name" required><button type="submit" aria-label="Create folder">+</button></div>
            </form>
        </aside>

        <section class="workspace-card note-manager-files" id="folder-files" aria-labelledby="folder-files-heading">
            <div class="section-heading">
                <div><p class="note-manager-eyebrow">YOUR LIBRARY</p><h2 id="folder-files-heading">{{ $selectedFolderId ? ($folders->firstWhere('id', (int) $selectedFolderId)?->name ?? 'Folder') : 'All notes' }}</h2></div>
                <span class="note-manager-file-count">{{ $notes->total() }} {{ Str::plural('file', $notes->total()) }}</span>
            </div>
            @include('notes.search')
            <div class="teacher-note-list note-manager-list">
                @include('notes.rows', ['emptyMessage' => $search !== '' ? 'No notes match your search.' : 'This folder is empty. Upload a PDF to add the first note.'])
            </div>
            @if($notes->hasPages()){{ $notes->links('pagination::simple-bootstrap-5') }}@endif
        </section>
    </div>

    <script>
        (() => {
            const classSelect = document.getElementById('note-class');
            const subjectSelect = document.getElementById('note-subject');
            const allOptions = Array.from(subjectSelect.options).slice(1);
            const updateSubjects = () => {
                const current = subjectSelect.value;
                const matching = allOptions.filter(option => option.dataset.classId === classSelect.value);
                subjectSelect.replaceChildren(subjectSelect.options[0], ...matching);
                subjectSelect.options[0].textContent = classSelect.value ? 'Select a subject' : 'Select a class first';
                subjectSelect.value = matching.some(option => option.value === current) ? current : '';
                subjectSelect.disabled = !classSelect.value;
            };
            classSelect.addEventListener('change', updateSubjects);
            updateSubjects();
        })();
    </script>
@endsection
