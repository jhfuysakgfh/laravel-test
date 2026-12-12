@extends('layouts.workspace')

@section('title', $user->role === 'student' ? 'Chat' : 'Class chats')

@push('styles')
    <link rel="stylesheet" href="{{ asset('class-chat.css') }}">
@endpush

@section('content')
    <h1>{{ $user->role === 'student' ? 'Chat' : 'Class chats' }}</h1>
    @if($groups->isEmpty())
        <section class="workspace-card">
            <p>{{ $user->role === 'teacher'
                ? 'A class chat opens for each student’s class when they subscribe to one of your approved demo videos.'
                : 'An active subscription opens a chat for your class with the teacher you subscribed to.' }}</p>
            <a href="{{ route($user->role.'.demo-videos.index') }}">Go to demo videos</a>
        </section>
    @else
        <div class="class-chat-layout">
            <nav class="workspace-card class-chat-groups" aria-label="Your chats">
                @foreach($groups as $item)
                    <a href="{{ route($user->role.'.class-chats.show', [$item->teacher_id, $item->class_id]) }}"
                       @if(isset($group) && $group->teacher_id === $item->teacher_id && $group->class_id === $item->class_id) aria-current="page" @endif>
                        @if($user->role === 'student')
                            <strong>{{ $item->teacher_name }}</strong>
                        @else
                            <strong>{{ $item->class_name }}</strong>
                            @if($item->board_name)<span>{{ $item->board_name }}</span>@endif
                        @endif
                    </a>
                @endforeach
            </nav>
            @isset($group)
                <section class="workspace-card class-chat-room" aria-labelledby="class-chat-heading"
                         @unless(request()->filled('history')) data-chat-updates="{{ route($user->role.'.class-chats.updates', [$group->teacher_id, $group->class_id]) }}" @endunless>
                    <header>
                        @if($user->role === 'student')
                            <h2 id="class-chat-heading">{{ $group->teacher_name }}</h2>
                        @else
                            <h2 id="class-chat-heading">{{ $group->class_name }}@if($group->board_name) &middot; {{ $group->board_name }}@endif</h2>
                            <p>{{ $group->teacher_name }}</p>
                        @endif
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
                                    @if($message['attachmentUrl'])
                                        <a href="{{ $message['attachmentUrl'] }}">Download attachment</a>
                                    @endif
                                    <time datetime="{{ $message['timestamp'] }}">{{ $message['time'] }}</time>
                                </article>
                            @endforeach
                        </div>
                        @if(request()->filled('history'))
                            <a class="class-chat-history-link" href="{{ route($user->role.'.class-chats.show', [$group->teacher_id, $group->class_id]) }}">Latest messages</a>
                        @endif
                    </div>

                    <form id="class-chat-compose" method="POST" enctype="multipart/form-data"
                          action="{{ route($user->role.'.class-chats.store', [$group->teacher_id, $group->class_id]) }}">
                        @csrf
                        <label for="class-chat-message">{{ $user->role === 'teacher' ? 'Reply to the class' : 'Ask a question' }}</label>
                        <p id="class-chat-policy">Keep contact details and external links out of class chat.</p>
                        <div class="class-chat-compose-row">
                            <textarea id="class-chat-message" name="message" rows="2" maxlength="2000" aria-describedby="class-chat-policy">{{ old('message') }}</textarea>
                            <button type="submit" class="workspace-button">Send</button>
                        </div>
                        <div>
                            @if(config('chat-attachments.scanner') && config('chat-attachments.ocr'))
                                <label for="class-chat-image">Photo (JPG or PNG, up to 4 MB)</label>
                                <input type="file" id="class-chat-image" name="image" accept="image/jpeg,image/png">
                            @endif
                            @if(config('chat-attachments.scanner'))
                                <label for="class-chat-document">Document (TXT, up to 256 KB)</label>
                                <input type="file" id="class-chat-document" name="document" accept=".txt,text/plain">
                            @endif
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
