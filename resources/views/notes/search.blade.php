<form method="GET" action="{{ url()->current() }}" class="notes-search" role="search">
    <label for="note-search">Search by title</label>
    <input id="note-search" type="search" name="q" value="{{ $search }}" maxlength="150">
    @if($user->role === 'teacher' && $selectedFolderId)<input type="hidden" name="folder_id" value="{{ $selectedFolderId }}">@endif
    <button type="submit">Search</button>
    @if($search !== '')
        <a href="{{ url()->current() }}">Clear search</a>
    @endif
</form>
