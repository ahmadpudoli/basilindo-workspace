@extends('layouts.app', ['title' => 'Kesehatan Sistem'])

@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
    <div>
        <div class="text-uppercase text-secondary small fw-semibold mb-2">Core · Pengaturan</div>
        <h1 class="h3 mb-1">Kesehatan Sistem</h1>
        <p class="text-secondary mb-0">Uji koneksi layanan dan pastikan worker serta scheduler aktif.</p>
    </div>
    @can('test_system_connections')
        <form method="POST" action="{{ route('workspace.core.system-health.run') }}">
            @csrf
            <button class="btn btn-primary" type="submit">Uji semua koneksi</button>
        </form>
    @endcan
</div>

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
                <section class="card h-100 border-0 shadow-sm">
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

<p class="form-text mt-3">Heartbeat worker dan scheduler dianggap aktif jika diperbarui dalam 3 menit terakhir. Pemeriksaan MinIO membuat objek kecil sementara dan langsung menghapusnya.</p>
@endsection
