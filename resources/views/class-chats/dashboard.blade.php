@if($chatGroups->isNotEmpty())
    <section class="workspace-card" aria-labelledby="dashboard-class-chats">
        <div class="section-heading">
            <h2 id="dashboard-class-chats">{{ $user->role === 'student' ? 'Chat' : 'Class chats' }}</h2>
            <a href="{{ route($user->role.'.class-chats.index') }}">View all chats</a>
        </div>
        <nav class="class-picker" aria-labelledby="dashboard-class-chats">
            @foreach($chatGroups as $chatGroup)
                <a href="{{ route($user->role.'.class-chats.show', [$chatGroup->teacher_id, $chatGroup->class_id]) }}">
                    {{ $user->role === 'student' ? $chatGroup->teacher_name : implode(' · ', array_filter([$chatGroup->class_name, $chatGroup->board_name])) }}
                </a>
            @endforeach
        </nav>
    </section>
@endif
