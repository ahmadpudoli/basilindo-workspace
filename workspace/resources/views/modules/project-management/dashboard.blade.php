@extends('layouts.app', ['title' => 'Project Management'])

@section('content')
<section class="pm-dashboard-hero mb-3">
    <div class="pm-dashboard-hero-content"><div class="pm-dashboard-eyebrow">PROJECT MANAGEMENT</div><h1>Ruang kerja Project Management</h1><p>Pantau project, tugas, status, dan prioritas dalam satu tempat.</p></div>
    <div class="d-flex flex-wrap gap-2">@can('create', \App\Modules\ProjectManagement\Domain\Models\Project::class)<a href="{{ route('workspace.pm.create', 'projects') }}" class="btn pm-dashboard-btn-light">Tambah project</a>@endcan<a href="{{ route('workspace.pm.resource', 'projects') }}" class="btn pm-dashboard-btn-glass">Daftar project</a></div>
</section>
<div class="pm-dashboard-section-label">Ringkasan operasional</div>
<div class="row g-3 mb-4 pm-dashboard-metrics">
    @foreach($stats as $index => $stat)
        <div class="col-md-4"><article class="pm-dashboard-metric pm-dashboard-metric-{{ $index }}"><div class="pm-dashboard-metric-label">{{ $stat['label'] }}</div><div class="pm-dashboard-metric-value">{{ number_format($stat['value']) }}</div><div class="pm-dashboard-metric-caption">{{ $stat['caption'] }}</div></article></div>
    @endforeach
</div>
<section class="pm-dashboard-panel">
    <div class="pm-dashboard-panel-header"><div><div class="pm-dashboard-section-kicker">AKTIVITAS TERBARU</div><h2>Tugas terbaru</h2></div><a href="{{ route('workspace.pm.resource', 'tickets') }}" class="btn btn-sm pm-dashboard-btn-outline">Lihat semua tugas</a></div>
    <div class="table-responsive"><table class="table align-middle mb-0 pm-dashboard-table"><thead><tr><th>Tugas</th><th>Pembuat</th><th>Project</th><th>Status</th><th>Prioritas</th></tr></thead><tbody>
        @forelse($tickets as $ticket)
            @php($priorityColor = preg_match('/^#[0-9a-fA-F]{6}$/D', (string) $ticket->priority?->color) ? $ticket->priority->color : '#64748b')
            <tr><td data-label="Tugas" class="fw-semibold">{{ $ticket->name }}</td><td data-label="Pembuat">{{ $ticket->creator?->name ?: '—' }}</td><td data-label="Project">{{ $ticket->project?->name ?: '—' }}</td><td data-label="Status">@include('modules.project-management._ticket-status-badge', ['status' => $ticket->status])</td><td data-label="Prioritas"><span class="pm-dashboard-tag" style="--pm-tag-color: {{ $priorityColor }}">{{ $ticket->priority?->name ?: '—' }}</span></td></tr>
        @empty
            <tr><td colspan="5" class="text-center text-secondary py-5">Belum ada tugas untuk ditampilkan.</td></tr>
        @endforelse
    </tbody></table></div>
</section>
@endsection
