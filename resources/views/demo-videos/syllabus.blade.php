@if($user->role === 'teacher')
    <details>
        <summary>{{ $video->syllabus_path ? 'Manage syllabus' : 'Add an optional syllabus' }}</summary>
        @if($video->syllabus_path)
            <a href="{{ route('teacher.demo-videos.syllabus', $video) }}">Download current syllabus</a>
        @endif
        <form class="note-form" method="POST" enctype="multipart/form-data" action="{{ route('teacher.demo-videos.syllabus.store', $video) }}">
            @csrf
            @method('PUT')
            <label for="demo-syllabus-{{ $video->id }}">Syllabus PDF (up to 10 MB)</label>
            <input id="demo-syllabus-{{ $video->id }}" type="file" name="syllabus" accept=".pdf,application/pdf" required>
            <button class="workspace-button" type="submit">{{ $video->syllabus_path ? 'Replace syllabus' : 'Upload syllabus' }}</button>
        </form>
        @if($video->syllabus_path)
            <form method="POST" action="{{ route('teacher.demo-videos.syllabus.remove', $video) }}">
                @csrf
                @method('DELETE')
                <button type="submit">Remove syllabus</button>
            </form>
        @endif
    </details>
@elseif($user->role === 'student' && $video->syllabus_path)
    <p><a href="{{ route('student.demo-videos.syllabus', $video) }}">Download syllabus</a></p>
@endif
