@forelse($notifications as $notification)
    <a href="{{ route('workspace.notifications.show', $notification) }}" class="list-group-item list-group-item-action p-4 {{ is_null($notification->read_at) ? 'workspace-notification-unread' : '' }}">
        <div class="d-flex justify-content-between gap-3">
            <div>
                <div class="d-flex align-items-center gap-2">
                    <strong>{{ $notification->title }}</strong>
                    @if(is_null($notification->read_at))<span class="badge text-bg-primary">Baru</span>@endif
                </div>
                <div class="text-secondary mt-1">{{ $notification->message }}</div>
                <div class="small text-secondary mt-2">{{ $notification->created_at?->format('d/m/Y H:i') }} · {{ $notification->type }}</div>
            </div>
            <span aria-hidden="true">&rarr;</span>
        </div>
    </a>
@empty
    <div class="text-center text-secondary py-5">Belum ada notifikasi.</div>
@endforelse
