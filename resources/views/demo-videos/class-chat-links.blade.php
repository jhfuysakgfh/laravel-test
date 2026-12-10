@php($chatClasses = $video->chatClasses())
@foreach($chatClasses as $class)
    <a @if($checkout ?? false) class="workspace-button demo-subscribe-link" @endif href="{{ route('student.class-chats.show', [$video->user_id, $class->id]) }}">
        {{ $chatClasses->count() === 1 ? 'Open class chat' : $class->name.' chat' }}
    </a>
@endforeach
