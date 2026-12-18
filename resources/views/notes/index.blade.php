@extends($user->role === 'admin' ? 'layouts.admin' : 'layouts.workspace')

@section('title', 'Notes')

@section('content')
    <h1>Notes library</h1>

    @if($user->role === 'admin')
        <section class="card" aria-labelledby="admin-note-upload-heading">
            <h2 id="admin-note-upload-heading">Upload a note</h2>
            <p>This note will be marked as uploaded by admin and appear in the matching students’ notes library.</p>
            <form method="POST" action="{{ route('admin.notes.store') }}" enctype="multipart/form-data" class="note-form">
                @csrf
                <label for="admin-note-title">Title</label>
                <input id="admin-note-title" name="title" value="{{ old('title') }}" maxlength="150" required>
                <label for="admin-note-class">Class</label>
                <select id="admin-note-class" name="class_id" required>
                    <option value="">Select a class</option>
                    @foreach($classes as $classId => $offerings)
                        @php($class = $offerings->first()->academicClass)
                        <option value="{{ $classId }}" @selected((string) old('class_id') === (string) $classId)>{{ $class->name }}{{ $class->board ? ' · '.$class->board->name : '' }}</option>
                    @endforeach
                </select>
                <label for="admin-note-subject">Subject</label>
                <select id="admin-note-subject" name="class_subject_id" required>
                    <option value="">Select a subject</option>
                    @foreach($classes as $classId => $offerings)
                        @foreach($offerings->sortBy('subject.name') as $offering)
                            <option value="{{ $offering->id }}" data-class-id="{{ $classId }}" @selected((string) old('class_subject_id') === (string) $offering->id)>{{ $offering->subject->name }}</option>
                        @endforeach
                    @endforeach
                </select>
                <label for="admin-note-topic">Topic</label>
                <input id="admin-note-topic" name="topic" value="{{ old('topic') }}" maxlength="150" required>
                <label for="admin-note-file">PDF file</label>
                <input id="admin-note-file" type="file" name="note" accept=".pdf,application/pdf" required>
                <p class="field-help">Maximum file size is 10 MB.</p>
                <button type="submit" class="desk-button" @disabled($classes->isEmpty())>Upload note</button>
            </form>
            <script>
                (() => {
                    const classSelect = document.getElementById('admin-note-class');
                    const subjectSelect = document.getElementById('admin-note-subject');
                    const options = Array.from(subjectSelect.options).slice(1);
                    const update = () => {
                        const selected = subjectSelect.value;
                        const matching = options.filter(option => option.dataset.classId === classSelect.value);
                        subjectSelect.replaceChildren(subjectSelect.options[0], ...matching);
                        subjectSelect.value = matching.some(option => option.value === selected) ? selected : '';
                        subjectSelect.disabled = !classSelect.value;
                    };
                    classSelect.addEventListener('change', update);
                    update();
                })();
            </script>
        </section>
    @endif

    <section class="{{ $user->role === 'admin' ? 'card' : 'workspace-card' }}">
        <h2>Available notes</h2>
        @include('notes.search')
        @include('notes.rows', ['emptyMessage' => $search !== '' ? 'No notes match your search.' : 'No notes uploaded yet.'])
        @if($notes->hasPages())
            {{ $notes->links('pagination::simple-bootstrap-5') }}
        @endif
    </section>
@endsection
