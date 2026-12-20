@forelse($notes as $note)
    <div class="note">
        <div>
            <strong>{{ $note->title }}</strong>
            @if($note->classSubject || $note->topic)
                <small>{{ implode(' · ', array_filter([
                    $note->classSubject?->academicClass?->name,
                    $note->classSubject?->subject?->name,
                    $note->topic,
                ], fn ($value) => $value !== null)) }}</small>
            @endif
            <small>
                @if($note->folder)
                    Folder: {{ $note->folder->name }} Â·
                @endif
                @if($user->role !== 'teacher')
                    {{ $note->uploader?->role === 'admin' ? 'Admin' : ($note->uploader?->name ?? config('app.name')) }} ·
                @endif
                {{ $note->created_at->format('d M Y') }}
            </small>
        </div>
        <div class="note-actions">
            <a href="{{ route($user->role.'.notes.preview', $note) }}" target="_blank" rel="noopener" aria-label="Preview {{ $note->title }} (PDF, opens in a new tab)">Preview PDF</a>
            <a href="{{ route($user->role.'.notes.download', $note) }}" aria-label="Download {{ $note->title }} (PDF)">Download PDF</a>
        </div>
    </div>
@empty
    <p class="empty">{{ $emptyMessage ?? 'No notes uploaded yet.' }}</p>
@endforelse
