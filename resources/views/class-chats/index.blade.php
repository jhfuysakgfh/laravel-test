@extends('layouts.workspace')

@section('title', $user->role === 'student' ? 'Chat' : 'Class chats')

@push('styles')
    <link rel="stylesheet" href="{{ asset('class-chat.css') }}">
@endpush

@section('content')
    <h1 class="chat-title">{{ $user->role === 'student' ? 'Chat' : 'Class chats' }}</h1>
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
                <h2>Conversations</h2>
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
                                    @if($message['isImage'])
                                        <a class="chat-photo-link" href="{{ $message['attachmentUrl'] }}" aria-label="Open shared image">
                                            <img class="chat-photo" src="{{ $message['attachmentUrl'] }}?preview=1" alt="Shared class image">
                                        </a>
                                    @endif
                                    @if($message['body'] !== '')
                                        <p>{{ $message['body'] }}</p>
                                    @endif
                                    @if($message['attachmentUrl'] && !$message['isImage'])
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

                    <dialog id="chat-viewer" aria-label="Shared image">
                        <div>
                            <a download>Download image</a>
                            <form method="dialog"><button autofocus>Close</button></form>
                        </div>
                        <img alt="Shared class image">
                    </dialog>

                    <form id="class-chat-compose" method="POST" enctype="multipart/form-data"
                          action="{{ route($user->role.'.class-chats.store', [$group->teacher_id, $group->class_id]) }}">
                        @csrf
                        <div class="chat-tools">
                            <label for="class-chat-message">{{ $user->role === 'teacher' ? 'Reply to the class' : 'Ask a question' }}</label>
                            @if(config('chat-attachments.scanner'))
                                <label class="chat-picker">Add TXT
                                    <input type="file" id="class-chat-document" name="document" accept=".txt,text/plain" aria-label="Attach text file up to 256 KB">
                                </label>
                            @endif
                        </div>
                        <div id="chat-preview" hidden>
                            <img alt="Selected image" hidden>
                            <span></span>
                            <button type="button">Remove</button>
                        </div>
                        <div class="class-chat-compose-row">
                            <label class="chat-picker chat-image-picker" title="Attach a JPG, PNG or WebP image">
                                <input type="file" id="class-chat-image" name="image" accept="image/jpeg,image/png,image/webp" aria-label="Attach image">
                                <svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="4"/><circle cx="9" cy="9" r="2"/><path d="m4 18 5-5 3 3 4-5 5 6"/></svg>
                            </label>
                            <textarea id="class-chat-message" name="message" rows="1" placeholder="Write a message..." maxlength="2000" aria-describedby="class-chat-policy">{{ old('message') }}</textarea>
                            <button type="submit" class="workspace-button">Send</button>
                        </div>
                        <p id="class-chat-policy">Keep contact details and external links out of class chat.</p>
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
