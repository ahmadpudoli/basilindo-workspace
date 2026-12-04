@if (($announcements ?? collect())->isNotEmpty())
<section class="workspace-announcement-list" aria-label="Pengumuman aktif">
@foreach ($announcements as $announcement)
    @php($state = $announcement->userStates->first())
    <article class="workspace-announcement-card workspace-announcement-card--{{ $announcement->priority }}">
        <div class="workspace-announcement-card-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 13v-2a2 2 0 0 1 2-2h2l8-4v14l-8-4H6a2 2 0 0 1-2-2Z"/><path d="m8 15 1.5 5h3L11 16.5M19 9a5 5 0 0 1 0 6"/></svg></div>
        <div class="workspace-announcement-card-content">
            <div class="workspace-announcement-card-meta"><span class="workspace-announcement-card-kicker">{{ $announcement->priority === 'important' ? 'Pengumuman penting' : 'Pengumuman' }}</span><span class="workspace-announcement-read {{ $state?->read_at ? 'is-read' : 'is-unread' }}">{{ $state?->read_at ? 'Sudah dibaca' : 'Belum dibaca' }}</span><form class="workspace-announcement-dismiss-form" method="POST" action="{{ route('workspace.announcements.state',array_filter([$announcement->id,$context ?? null],fn($value)=>$value!==null)) }}">@csrf<input type="hidden" name="action" value="dismiss"><button class="btn btn-sm workspace-announcement-action-quiet" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.4-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.4 6.5-9.5 6.5S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.5"/><path d="m4 4 16 16"/></svg>Sembunyikan</button></form><time datetime="{{ $announcement->starts_at->toIso8601String() }}"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="16" rx="2"/><path d="M7.5 3v4M16.5 3v4M3.5 10h17"/></svg>{{ $announcement->starts_at->timezone(config('app.timezone'))->translatedFormat('d M Y, H:i') }}</time></div>
            <h2>{{ $announcement->title }}</h2>
            <div class="workspace-announcement-richtext">{!! $announcement->safe_body !!}</div>
            <div class="workspace-announcement-card-actions">
                @if($announcement->action_url)<a href="{{ $announcement->action_url }}" class="btn btn-sm workspace-announcement-action-primary" @if(!str_starts_with($announcement->action_url,url('/'))) target="_blank" rel="noopener noreferrer" @endif><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 17 17 7M7 7h10v10"/></svg>{{ $announcement->action_label }}</a>@endif
                @if(!$state?->read_at)<form method="POST" action="{{ route('workspace.announcements.state',array_filter([$announcement->id,$context ?? null],fn($value)=>$value!==null)) }}">@csrf<input type="hidden" name="action" value="read"><button class="btn btn-sm workspace-announcement-action-quiet" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>Tandai dibaca</button></form>@endif
            </div>
        </div>
    </article>
@endforeach
</section>
@endif
