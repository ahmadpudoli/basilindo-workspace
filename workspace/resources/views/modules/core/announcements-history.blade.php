@extends('layouts.app', ['title' => 'Riwayat Pengumuman'])
@section('content')
<main class="workspace-announcement-history-page" data-announcement-history>
<header class="workspace-announcement-history-header"><div class="workspace-announcement-history-heading"><div class="workspace-announcement-history-eyebrow">Informasi Workspace</div><h1 class="h3 mb-1">Riwayat pengumuman</h1><p>Pengumuman yang pernah ditayangkan kepada Anda tersimpan di sini.</p></div><a href="{{ route('dashboard') }}" class="btn btn-sm workspace-announcement-history-back"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18 9 12l6-6M9 12h11"/></svg><span>Kembali ke dashboard</span></a></header>
<form method="GET" action="{{ route('workspace.announcements.history') }}" class="workspace-announcement-history-toolbar" data-announcement-history-filter><div class="workspace-announcement-history-count"><span class="workspace-announcement-history-count-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 5.5A2.5 2.5 0 0 1 7.5 3H20v16H7.5A2.5 2.5 0 0 0 5 21V5.5Z"/><path d="M5 6h12M9 9h7M9 12h7"/></svg></span><span><strong data-announcement-history-count>{{ $announcements->total() }}</strong><small>catatan pengumuman</small></span></div><div class="workspace-announcement-history-limit-control"><label for="announcement-history-limit">Tampilkan</label><select id="announcement-history-limit" name="per_page" class="form-select form-select-sm workspace-announcement-history-limit">@foreach([10,25,50,100] as $count)<option value="{{ $count }}" @selected($perPage===$count)>{{ $count }} per halaman</option>@endforeach</select><button class="btn btn-sm workspace-announcement-history-apply" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16M7 12h10m-7 5h4"/></svg><span>Terapkan</span></button></div></form>
<div class="workspace-announcement-history-loading d-none" data-announcement-history-loading role="status" aria-live="polite"><span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span data-announcement-history-loading-label>Memuat riwayat...</span></div>
<div class="workspace-announcement-history-status alert d-none" data-announcement-history-status role="status" aria-live="polite"></div>
<div class="alert alert-danger d-none" data-announcement-history-error role="alert"></div>
<div class="workspace-announcement-history-list">
@forelse($announcements as $announcement)
    @php($state=$announcement->userStates->first())
    @php($moduleTargets=$announcement->targets->where('audience_type','module')->pluck('audience_value'))
    @if($moduleTargets->isEmpty()&&$announcement->location_scope==='modules'&&$announcement->audience_type==='module')@php($moduleTargets=collect([$announcement->audience_value]))@endif
    @php($context=$announcement->location_scope==='modules'?$moduleTargets->first(fn($module)=>in_array($module,$accessibleModules,true)):null)
    <article class="workspace-announcement-card workspace-announcement-card--{{ $announcement->priority }}">
        <div class="workspace-announcement-card-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M4 13v-2a2 2 0 0 1 2-2h2l8-4v14l-8-4H6a2 2 0 0 1-2-2Z"/><path d="m8 15 1.5 5h3L11 16.5M19 9a5 5 0 0 1 0 6"/></svg></div>
        <div class="workspace-announcement-card-content">
            <div class="workspace-announcement-card-meta">
                <span class="workspace-announcement-card-kicker">{{ $announcement->priority==='important'?'Penting':'Pengumuman' }}</span>
                <span class="workspace-announcement-read">{{ $announcement->status==='archived'?'Diarsipkan':($announcement->ends_at&&$announcement->ends_at<=now()?'Masa tayang berakhir':($state?->dismissed_at?'Disembunyikan':($state?->read_at?'Sudah dibaca':'Pernah ditayangkan'))) }}</span>
                @if($state?->dismissed_at&&$announcement->status==='published'&&(!$announcement->ends_at||$announcement->ends_at>now()))
                    <form class="workspace-announcement-history-restore-form" method="POST" action="{{ route('workspace.announcements.state',array_filter([$announcement->id,$context],fn($value)=>$value!==null)) }}">@csrf<input type="hidden" name="action" value="restore"><button class="btn btn-sm workspace-announcement-history-restore" type="submit"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 0 2.6-6.4L3 8"/><path d="M3 3v5h5m4-1v5l3 2"/></svg>Tampilkan kembali</button></form>
                @endif
                <time datetime="{{ $announcement->starts_at->toIso8601String() }}"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3.5" y="5" width="17" height="16" rx="2"/><path d="M7.5 3v4M16.5 3v4M3.5 10h17"/></svg>{{ $announcement->starts_at->timezone(config('app.timezone'))->translatedFormat('d M Y, H:i') }}</time>
            </div>
            <h2>{{ $announcement->title }}</h2>
            <div class="workspace-announcement-richtext">{!! $announcement->safe_body !!}</div>
        </div>
    </article>
@empty
    <div class="workspace-table-card"><div class="workspace-table-empty"><strong>Belum ada riwayat pengumuman.</strong><span>Pengumuman yang pernah ditayangkan kepada Anda akan muncul di sini.</span></div></div>
@endforelse
</div>
<div class="workspace-list-pagination"><div class="small text-secondary">Menampilkan {{ $announcements->firstItem() ?? 0 }}–{{ $announcements->lastItem() ?? 0 }} dari {{ $announcements->total() }} pengumuman</div>{{ $announcements->links() }}</div>
</main>
@endsection
