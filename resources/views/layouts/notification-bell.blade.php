@php($unseen = \App\Models\PortalNotification::forUser(auth()->user())->whereNull('read_at')->count())
<a class="notice-bell" href="{{ route(auth()->user()->role.'.notifications.index') }}" aria-label="Notifications, {{ $unseen }} unread" title="Notifications">
    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M6 9a6 6 0 0 1 12 0c0 5 2.5 6 2.5 8H3.5C3.5 15 6 14 6 9ZM10 20a2.5 2.5 0 0 0 4 0M12 2v1"/>
    </svg>
    @if($unseen)<b>{{ $unseen > 99 ? '99+' : $unseen }}</b>@endif
</a>
