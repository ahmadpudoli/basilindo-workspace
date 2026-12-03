<section class="overtime-summary-overview" aria-label="Ringkasan pengajuan lembur">
    <div class="overtime-summary-overview-head">
        <div class="overtime-summary-kicker">Ikhtisar pengajuan · {{ \Illuminate\Support\Carbon::parse($periodFrom)->format('d M Y') }} – {{ \Illuminate\Support\Carbon::parse($periodTo)->format('d M Y') }}</div>
        <h2>Aktivitas lembur</h2>
        <p>Ringkasan mengikuti filter tanggal, perusahaan, status, dan kata kunci yang dipilih.</p>
    </div>
    <div class="overtime-summary-metrics">
        <div class="overtime-summary-metric"><span>Total pengajuan</span><strong>{{ number_format($metrics['total'], 0, ',', '.') }}</strong><small>Durasi total {{ intdiv($metrics['total_minutes'], 60) }}j {{ $metrics['total_minutes'] % 60 }}m</small></div>
        <div class="overtime-summary-metric is-pending"><span>Masih diproses</span><strong>{{ number_format($metrics['pending'], 0, ',', '.') }}</strong><small>Durasi diproses {{ intdiv($metrics['pending_minutes'], 60) }}j {{ $metrics['pending_minutes'] % 60 }}m</small></div>
        <div class="overtime-summary-metric is-approved"><span>Pengajuan disetujui</span><strong>{{ number_format($metrics['approved'], 0, ',', '.') }}</strong><small>Durasi disetujui {{ intdiv($metrics['approved_minutes'], 60) }}j {{ $metrics['approved_minutes'] % 60 }}m</small></div>
        <div class="overtime-summary-metric is-rejected"><span>Pengajuan ditolak</span><strong>{{ number_format($metrics['rejected'], 0, ',', '.') }}</strong><small>Durasi ditolak {{ intdiv($metrics['rejected_minutes'], 60) }}j {{ $metrics['rejected_minutes'] % 60 }}m</small></div>
    </div>
</section>
