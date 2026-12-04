@extends('layouts.app', ['title' => 'Kesehatan Sistem'])

@section('content')
<div class="workspace-system-health-page">
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4 workspace-system-health-heading">
    <div>
        <div class="text-uppercase text-secondary small fw-semibold mb-2">Core · Pengaturan</div>
        <h1 class="h3 mb-1">Kesehatan Sistem</h1>
        <p class="text-secondary mb-0">Uji koneksi layanan dan pastikan worker serta scheduler aktif.</p>
    </div>
</div>

<div data-system-health-feedback aria-live="polite"></div>
@if (auth()->user()?->hasRole('super_admin') || auth()->user()?->can('test_system_connections'))
    <section class="card border-0 shadow-sm mb-3 workspace-system-health-push-card">
        <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
            <span class="workspace-system-health-push-icon" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4"/><path d="M20 4v4M18 6h4"/></svg></span>
            <div>
                <span class="workspace-system-health-eyebrow">PENGUJIAN NOTIFIKASI</span>
                <h2 class="h6 mb-1">Uji Web Push Notifikasi</h2>
                <p class="small text-secondary mb-0">Kirim “Pesan test notifikasi” ke akun admin@basilindo.co.id dan perangkat yang sudah berlangganan.</p>
            </div>
            <form method="POST" action="{{ route('workspace.core.system-health.web-push-test') }}" data-workspace-system-health-ajax="push">
                @csrf
                <button class="btn btn-sm workspace-system-health-button workspace-system-health-button--push" type="submit">
                    <svg class="me-1" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 12v-2a8 8 0 0 1 16 0v2"/><path d="M4 12h3v7H5a2 2 0 0 1-2-2v-3a2 2 0 0 1 1-2Zm16 0h-3v7h2a2 2 0 0 0 2-2v-3a2 2 0 0 0-1-2Z"/><path d="M17 19c-.7 1.2-2 2-4 2h-1"/></svg>
                    Kirim notifikasi uji
                </button>
            </form>
            <div class="workspace-system-health-push-result" data-system-health-push-result>
                @if ($testResult = session('web_push_test_result'))
                    @include('modules.core.partials.system-health-push-result', ['testResult' => $testResult])
                @endif
            </div>
        </div>
    </section>
@endif

@if (auth()->user()?->hasRole('super_admin') || auth()->user()?->can('test_system_connections'))
    <div class="workspace-system-health-run-action">
        <form method="POST" action="{{ route('workspace.core.system-health.run') }}" data-workspace-system-health-ajax="run">
            @csrf
            <button class="btn btn-sm workspace-system-health-button workspace-system-health-button--run" type="submit">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12a8 8 0 1 0 2.35-5.65L4 8.7"/><path d="M4 4v4.7h4.7M12 8v4l2.6 1.6"/></svg>
                Uji Semua Koneksi
            </button>
        </form>
    </div>
@endif

<div data-system-health-report>
@if (is_array($report))
    <div class="alert {{ $report['status'] === 'ready' ? 'alert-success' : 'alert-warning' }}" role="status">
        {{ $report['status'] === 'ready' ? 'Semua komponen siap digunakan.' : 'Ada komponen yang perlu diperiksa.' }}
        <span class="ms-1">Pemeriksaan: {{ \Illuminate\Support\Carbon::parse($report['checked_at'])->format('d M Y H:i:s') }}</span>
    </div>

    @php
        $labels = ['database' => 'Database', 'redis' => 'Redis', 'minio' => 'MinIO', 'workers' => 'Queue worker', 'scheduler' => 'Scheduler'];
        $statusLabel = fn ($status) => $status === 'ready' ? 'Siap' : 'Tidak siap';
    @endphp
    <div class="row g-3">
        @foreach ($labels as $key => $label)
            @php($check = $report['checks'][$key])
            <div class="col-md-6 col-xl-4">
                <section class="card h-100 border-0 shadow-sm workspace-system-health-card workspace-system-health-card--{{ $check['status'] }}">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h2 class="h6 mb-0">{{ $label }}</h2>
                            <span class="badge {{ $check['status'] === 'ready' ? 'text-bg-success' : 'text-bg-danger' }}">{{ $statusLabel($check['status']) }}</span>
                        </div>
                        @if ($key === 'workers')
                            <ul class="list-unstyled small text-secondary mb-0">
                                @foreach ($check['groups'] as $group => $groupCheck)
                                    <li class="d-flex justify-content-between gap-3 py-1"><span>{{ ucfirst($group) }}</span><span>{{ $statusLabel($groupCheck['status']) }}@if($groupCheck['last_seen']) · {{ \Illuminate\Support\Carbon::parse($groupCheck['last_seen'])->format('H:i:s') }}@endif</span></li>
                                @endforeach
                            </ul>
                        @elseif (in_array($key, ['scheduler'], true) && isset($check['last_seen']) && $check['last_seen'])
                            <p class="small text-secondary mb-0">Heartbeat terakhir {{ \Illuminate\Support\Carbon::parse($check['last_seen'])->format('d M Y H:i:s') }}.</p>
                        @elseif ($key === 'minio')
                            <p class="small text-secondary mb-0">Upload, baca, dan hapus objek sementara.</p>
                            @if (($check['cleanup'] ?? null) === 'failed')
                                <p class="small text-danger mb-0 mt-2">Objek sementara perlu dibersihkan.</p>
                            @endif
                        @else
                            <p class="small text-secondary mb-0">{{ $key === 'redis' ? 'Koneksi Redis berhasil merespons.' : ($key === 'database' ? 'Koneksi database berhasil merespons.' : 'Heartbeat scheduler diperbarui maksimal setiap menit.') }}</p>
                        @endif
                    </div>
                </section>
            </div>
        @endforeach
    </div>
@else
    <div class="alert alert-info" role="status">Belum ada hasil pemeriksaan. Jalankan pengujian untuk memeriksa database, Redis, MinIO, worker, dan scheduler.</div>
@endif
</div>

<p class="form-text mt-3">Heartbeat worker dan scheduler dianggap aktif jika diperbarui dalam 3 menit terakhir. Pemeriksaan MinIO membuat objek kecil sementara dan langsung menghapusnya.</p>
</div>
@endsection
