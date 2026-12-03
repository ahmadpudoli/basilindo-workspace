<div class="claim-list-reimbursement-kpis workspace-mobile-kpi-panel-grid" aria-label="KPI reimbursement">
    <div class="workspace-overtime-summary-card"><span>Total pengajuan</span><strong>{{ number_format($claimListMetrics['total'], 0, ',', '.') }}</strong><small>pengajuan pada hasil filter</small></div>
    <div class="workspace-overtime-summary-card is-approved"><span>Disetujui</span><strong>{{ number_format($claimListMetrics['approved'], 0, ',', '.') }}</strong><small>@forelse($claimListMetrics['approved_amounts'] as $amount){{ $amount->currency }} {{ number_format((float) $amount->total, 2, ',', '.') }}@if(! $loop->last) · @endif @empty Belum ada nominal disetujui @endforelse</small></div>
    <div class="workspace-overtime-summary-card is-pending"><span>Dalam proses</span><strong>{{ number_format($claimListMetrics['in_progress'], 0, ',', '.') }}</strong><small>pengajuan menunggu proses</small></div>
    <div class="workspace-overtime-summary-card is-rejected"><span>Ditolak</span><strong>{{ number_format($claimListMetrics['rejected'], 0, ',', '.') }}</strong><small>pengajuan ditolak</small></div>
    <div class="workspace-overtime-summary-card is-draft"><span>Draft</span><strong>{{ number_format($claimListMetrics['draft'], 0, ',', '.') }}</strong><small>belum dikirim</small></div>
</div>
