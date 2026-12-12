@if($class = $video->chatClassFor(auth()->user()))
    <a @if($checkout ?? false) class="workspace-button demo-subscribe-link" @endif href="{{ route('student.class-chats.show', [$video->user_id, $class->id]) }}">
        Chat
    </a>
@endif
