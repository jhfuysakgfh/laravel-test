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
                                    @if($message['image'])
                                        <a class="class-chat-image" href="{{ $message['image'] }}" target="_blank" rel="noopener">
                                            <img src="{{ $message['image'] }}" alt="Image attached to this message" loading="lazy">
                                        </a>
                                    @endif
                                    @if($message['document'])
                                        <a class="class-chat-document" href="{{ $message['document']['url'] }}">
                                            <span aria-hidden="true">↓</span>
                                            <span>{{ $message['document']['name'] }}<small>Download document</small></span>
                                        </a>
                                    @endif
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

                    <form id="class-chat-compose" method="POST" enctype="multipart/form-data"
                          action="{{ route($user->role.'.class-chats.store', [$group->teacher_id, $group->class_id]) }}">
                        @csrf
                        <label for="class-chat-message">{{ $user->role === 'teacher' ? 'Reply to the class' : 'Ask a question' }}</label>
                        <div class="class-chat-file-preview" id="class-chat-file-preview" hidden>
                            <span id="class-chat-file-name"></span>
                            <button type="button" id="class-chat-remove-file" aria-label="Remove attachment">Remove</button>
                        </div>
                        <div class="class-chat-compose-row">
                            <details class="class-chat-attachments" id="class-chat-attachments">
                                <summary aria-label="Attach file" title="Attach file">
                                    <svg aria-hidden="true" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20.8 11.2 11 21a5 5 0 0 1-7-7L14.4 3.6a3.5 3.5 0 0 1 5 5L9 19a2 2 0 0 1-2.8-2.8l9.2-9.2"/>
                                    </svg>
                                </summary>
                                <div class="class-chat-attachment-options">
                                    <label class="class-chat-attachment-option">
                                        <strong>Photo</strong>
                                        <small>JPEG, PNG, WebP · 10 MB</small>
                                        <input id="class-chat-image" type="file" name="image" accept="image/jpeg,image/png,image/webp">
                                    </label>
                                    <label class="class-chat-attachment-option">
                                        <strong>Document</strong>
                                        <small>PDF, Word, Excel, PowerPoint, TXT · 20 MB</small>
                                        <input id="class-chat-document" type="file" name="document" accept=".pdf,.docx,.xlsx,.pptx,.txt">
                                    </label>
                                </div>
                            </details>
                            <textarea id="class-chat-message" name="message" rows="2" maxlength="2000">{{ old('message') }}</textarea>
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
