@if($tab === 'leave')
    <div class="workspace-overtime-summary-panel workspace-overtime-summary-panel--four workspace-mobile-kpi-panel-grid mb-3" aria-label="Ringkasan riwayat cuti dan sakit yang melibatkan Anda">
        <div class="workspace-overtime-summary-card"><span>Total pengajuan terlibat</span><strong>{{ number_format($metrics['total'], 0, ',', '.') }}</strong><small>Pengajuan dengan tugas atau keputusan Anda</small></div>
        <div class="workspace-overtime-summary-card is-pending"><span>Masih diproses</span><strong>{{ number_format($metrics['pending'], 0, ',', '.') }}</strong><small>Belum selesai dalam alur persetujuan</small></div>
        <div class="workspace-overtime-summary-card is-rejected"><span>Pengajuan ditolak</span><strong>{{ number_format($metrics['rejected'], 0, ',', '.') }}</strong></div>
        <div class="workspace-overtime-summary-card is-approved"><span>Pengajuan disetujui</span><strong>{{ number_format($metrics['approved'], 0, ',', '.') }}</strong><small>{{ number_format($metrics['approved_days'], 0, ',', '.') }} hari disetujui</small></div>
    </div>
@elseif($tab === 'overtime')
    <div class="workspace-overtime-summary-panel workspace-overtime-summary-panel--four workspace-mobile-kpi-panel-grid mb-3" aria-label="Ringkasan riwayat lembur yang melibatkan Anda">
        <div class="workspace-overtime-summary-card"><span>Total pengajuan terlibat</span><strong>{{ number_format($metrics['total'], 0, ',', '.') }}</strong></div>
        <div class="workspace-overtime-summary-card is-pending"><span>Masih diproses</span><strong>{{ number_format($metrics['pending'], 0, ',', '.') }}</strong><small>Durasi {{ intdiv($metrics['pending_minutes'], 60) }}j {{ $metrics['pending_minutes'] % 60 }}m</small></div>
        <div class="workspace-overtime-summary-card is-approved"><span>Pengajuan disetujui</span><strong>{{ number_format($metrics['approved'], 0, ',', '.') }}</strong><small>Durasi {{ intdiv($metrics['approved_minutes'], 60) }}j {{ $metrics['approved_minutes'] % 60 }}m</small></div>
        <div class="workspace-overtime-summary-card is-rejected"><span>Pengajuan ditolak</span><strong>{{ number_format($metrics['rejected'], 0, ',', '.') }}</strong><small>Durasi {{ intdiv($metrics['rejected_minutes'], 60) }}j {{ $metrics['rejected_minutes'] % 60 }}m</small></div>
    </div>
@else
    <div class="workspace-overtime-summary-panel workspace-overtime-summary-panel--claim-six workspace-mobile-kpi-panel-grid mb-3" aria-label="Ringkasan riwayat klaim yang melibatkan Anda">
        <div class="workspace-overtime-summary-card"><span>Total pengajuan terlibat</span><strong>{{ number_format($metrics['total'], 0, ',', '.') }}</strong><small>Termasuk tugas aktif dan riwayat keputusan</small></div>
        <div class="workspace-overtime-summary-card is-pending"><span>Dalam proses</span><strong>{{ number_format($metrics['in_progress'], 0, ',', '.') }}</strong><small>Nilai: @forelse($metrics['in_progress_amounts'] as $amount){{ $amount['currency'] }} {{ number_format($amount['amount'], 0, ',', '.') }}@if(! $loop->last) · @endif @empty—@endforelse</small></div>
        <div class="workspace-overtime-summary-card is-approved"><span>Disetujui / selesai</span><strong>{{ number_format($metrics['completed'], 0, ',', '.') }}</strong><small>Nilai: @forelse($metrics['completed_amounts'] as $amount){{ $amount['currency'] }} {{ number_format($amount['amount'], 0, ',', '.') }}@if(! $loop->last) · @endif @empty—@endforelse</small></div>
        <div class="workspace-overtime-summary-card is-rejected"><span>Ditolak</span><strong>{{ number_format($metrics['rejected'], 0, ',', '.') }}</strong><small>Nilai: @forelse($metrics['rejected_amounts'] as $amount){{ $amount['currency'] }} {{ number_format($amount['amount'], 0, ',', '.') }}@if(! $loop->last) · @endif @empty—@endforelse</small></div>
        <div class="workspace-overtime-summary-card is-pending"><span>Menunggu pembayaran</span><strong>{{ number_format($metrics['pending_payment'], 0, ',', '.') }}</strong><small>Nilai: @forelse($metrics['pending_payment_amounts'] as $amount){{ $amount['currency'] }} {{ number_format($amount['amount'], 0, ',', '.') }}@if(! $loop->last) · @endif @empty—@endforelse</small></div>
        <div class="workspace-overtime-summary-card is-approved"><span>Dibayar</span><strong>{{ number_format($metrics['paid'], 0, ',', '.') }}</strong><small>Nilai dibayar: @forelse($metrics['paid_amounts'] as $amount){{ $amount['currency'] }} {{ number_format($amount['amount'], 0, ',', '.') }}@if(! $loop->last) · @endif @empty—@endforelse</small></div>
    </div>
@endif
