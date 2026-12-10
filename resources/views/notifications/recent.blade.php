<details class="notifications">
    @php($unread = auth()->user()->unreadNotifications()->count())
    <summary>Notifications <span class="notice-count">{{ $unread }} unread</span></summary>
    <section class="notice-panel" aria-label="Recent notifications">
    <div class="notice-heading">
        <strong>Recent notifications</strong>
        @if ($unread)
            <form method="post" action="{{ route('notifications.read-all') }}">@csrf<button>Mark all as read</button></form>
        @endif
    </div>
    <ul>
        @forelse (auth()->user()->notifications()->latest()->limit(8)->get() as $notice)
            <li>
                <a href="{{ route('tickets.show', $notice->data['ticket_id']) }}">{{ $notice->data['title'] }}</a>
                <p>{{ $notice->data['message'] }}</p>
                @if ($notice->data['rejection_reason'] ?? null)
                    <p>Reason: {{ $notice->data['rejection_reason'] }}</p>
                @endif
                @unless ($notice->read_at)
                    <form method="post" action="{{ route('notifications.read', $notice->id) }}">@csrf<button>Mark as read</button></form>
                @endunless
            </li>
        @empty
            <li>No notifications yet.</li>
        @endforelse
    </ul>
    </section>
</details>
