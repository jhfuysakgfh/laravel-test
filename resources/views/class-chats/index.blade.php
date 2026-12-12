@extends('layouts.workspace')

@section('title', 'Class chats')

@push('styles')
    <link rel="stylesheet" href="{{ asset('class-chat.css') }}">
@endpush

@section('content')
    <h1>Class chats</h1>
    @if($groups->isEmpty())
        <section class="workspace-card">
            <p>{{ $user->role === 'teacher'
                ? 'A class chat opens when a student subscribes to one of your approved demo videos for that class.'
                : 'Subscribe to an approved demo video to open a chat with its teacher and other subscribers in that class.' }}</p>
            <a href="{{ route($user->role.'.demo-videos.index') }}">Go to demo videos</a>
        </section>
    @else
        <div class="class-chat-layout">
            <nav class="workspace-card class-chat-groups" aria-label="Your class chats">
                @foreach($groups as $item)
                    <a href="{{ route($user->role.'.class-chats.show', [$item->teacher_id, $item->class_id]) }}"
                       @if(isset($group) && $group->teacher_id === $item->teacher_id && $group->class_id === $item->class_id) aria-current="page" @endif>
                        <strong>{{ $item->class_name }}</strong>
                        <span>{{ implode(' · ', array_filter([$user->role === 'student' ? $item->teacher_name : null, $item->board_name])) }}</span>
                    </a>
                @endforeach
            </nav>
            @isset($group)
                <section class="workspace-card class-chat-room" aria-labelledby="class-chat-heading"
                         @unless(request()->filled('history')) data-chat-updates="{{ route($user->role.'.class-chats.updates', [$group->teacher_id, $group->class_id]) }}" @endunless>
                    <header>
                        <h2 id="class-chat-heading">{{ $group->class_name }}@if($group->board_name) &middot; {{ $group->board_name }}@endif</h2>
                        <p>{{ $group->teacher_name }}</p>
                        <p class="field-help">Messages are visible to the teacher and subscribed students in this class.</p>
                    </header>

                    <div class="class-chat-history" id="class-chat-history" tabindex="0" aria-label="Chat history">
                        @if($history?->nextPageUrl())
                            <a class="class-chat-history-link" href="{{ $history->nextPageUrl() }}">Older messages</a>
                        @endif
                        <p id="class-chat-empty" @if($messages->isNotEmpty()) hidden @endif>Ask your first question to start the conversation.</p>
                        <div id="class-chat-messages" role="log" aria-label="Messages" data-last-id="{{ $messages->last()['id'] ?? 0 }}">
                            @foreach($messages as $message)
                                <article class="class-chat-message @if($message['mine']) class-chat-message-own @endif">
                                    <strong>{{ $message['mine'] ? 'You' : $message['author'] }}{{ $message['isTeacher'] ? ' · Teacher' : '' }}</strong>
                                    @if($message['body'] !== '')
                                        <p>{{ $message['body'] }}</p>
                                    @endif
                                    <time datetime="{{ $message['timestamp'] }}">{{ $message['time'] }}</time>
                                </article>
                            @endforeach
                        </div>
                        @if(request()->filled('history'))
                            <a class="class-chat-history-link" href="{{ route($user->role.'.class-chats.show', [$group->teacher_id, $group->class_id]) }}">Latest messages</a>
                        @endif
                    </div>

                    <form id="class-chat-compose" method="POST"
                          action="{{ route($user->role.'.class-chats.store', [$group->teacher_id, $group->class_id]) }}">
                        @csrf
                        <label for="class-chat-message">{{ $user->role === 'teacher' ? 'Reply to the class' : 'Ask a question' }}</label>
                        <p id="class-chat-policy">Keep contact details and external links out of class chat. Attachments are disabled.</p>
                        <div class="class-chat-compose-row">
                            <textarea id="class-chat-message" name="message" rows="2" maxlength="2000" aria-describedby="class-chat-policy" required>{{ old('message') }}</textarea>
                            <button type="submit" class="workspace-button">Send</button>
                        </div>
                        <p id="class-chat-status" role="status" hidden></p>
                    </form>
                </section>
                @push('scripts')
                    <script src="{{ asset('class-chat.js') }}" defer></script>
                @endpush
            @else
                <div class="workspace-card"><p>Choose a class chat to ask a question or read replies.</p></div>
            @endisset
        </div>
    @endif
@endsection
