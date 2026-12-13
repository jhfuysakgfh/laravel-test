@extends($user->role === 'admin' ? 'layouts.admin' : 'layouts.workspace')
@section('title', 'Notifications')
@section('content')
@php($base = $user->role.'.notifications.')
<div class="notice-center">
    <h1>Notifications</h1>
    @if($user->role === 'admin')
        <details class="notice-panel" @if($errors->any()) open @endif>
            <summary>New announcement</summary>
            <form method="post" action="{{ route('admin.notifications.announce') }}">
                @csrf
                <label>Send to
                    <select name="audience" required>
                        <option value="">Choose recipients</option>
                        @foreach(['teacher'=>'Teachers','student'=>'Students','class'=>'Students in one class','all'=>'Teachers and students'] as $value=>$label)
                            <option value="{{ $value }}" @selected(old('audience') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="notice-class">Class
                    <select name="class_id">
                        <option value="">Choose a class</option>
                        @foreach($classes as $class)
                            <option value="{{ $class->id }}" @selected(old('class_id') == $class->id)>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>Title<input name="title" required maxlength="120" value="{{ old('title') }}"></label>
                <label>Message<textarea name="body" required rows="4" maxlength="1500">{{ old('body') }}</textarea></label>
                <button type="submit">Send announcement</button>
            </form>
        </details>
    @endif
    <nav class="notice-tools" aria-label="Notification filters">
        <a href="{{ route($base.'index') }}" @if(!$unread) aria-current="page" @endif>All</a>
        <a href="{{ route($base.'index', ['unread'=>1]) }}" @if($unread) aria-current="page" @endif>Unread</a>
        <form method="post" action="{{ route($base.'read-all') }}">
            @csrf @method('PATCH')
            <button>Mark all as read</button>
        </form>
    </nav>
    @forelse($items as $item)
        <article class="notice-panel {{ $item->read_at ? '' : 'notice-new' }}">
            <small>{{ $item->read_at ? 'Read' : 'Unread' }} &middot; {{ $item->created_at->timezone('Asia/Kolkata')->format('j M Y, g:i a') }} IST</small>
            <h2>{{ $item->title }}</h2>
            <p>{{ $item->body }}</p>
            <div class="notice-tools">
                @if($item->route_name)<a href="{{ route($item->route_name) }}">View details &rarr;</a>@endif
                <form method="post" action="{{ route($base.'update', $item) }}">
                    @csrf @method('PATCH')
                    <button name="read" value="{{ $item->read_at ? 0 : 1 }}">Mark as {{ $item->read_at ? 'unread' : 'read' }}</button>
                </form>
                <form method="post" action="{{ route($base.'destroy', $item) }}" onsubmit="return confirm('Delete this notification?')">
                    @csrf @method('DELETE')
                    <button>Delete</button>
                </form>
            </div>
        </article>
    @empty
        <div class="notice-panel">{{ $unread ? 'No unread notifications.' : 'No notifications here yet.' }}</div>
    @endforelse
    <div class="notice-tools">
        @if($items->previousPageUrl())<a href="{{ $items->previousPageUrl() }}">Newer</a>@endif
        @if($items->nextPageUrl())<a href="{{ $items->nextPageUrl() }}">Older</a>@endif
    </div>
</div>
@endsection
