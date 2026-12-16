@extends('layouts.app', ['title' => 'Detail reimbursement'])
@section('content')
@php($canPrintClaim = auth()->user()->can('print', $claim) && $claim->type === 'reimbursement' && $claim->finance_approved_at && $claim->status === 'approved')
<main class="claim-detail-page">
    <header class="claim-detail-hero mb-3"><div class="d-flex flex-wrap justify-content-between align-items-center gap-3"><div class="d-flex align-items-start gap-3 claim-detail-heading"><span class="claim-detail-hero-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M7 3.75h8l3 3v13.5l-2-1.5-2 1.5-2-1.5-2 1.5-2-1.5-2 1.5V5.75A2 2 0 0 1 7 3.75Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M9 9h5M9 12.5h6M9 16h3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><div><div class="text-uppercase small fw-semibold claim-detail-kicker">Reimbursement</div><h1 class="h4 mb-1">Detail pengajuan</h1><div class="claim-detail-request-number">{{ $claim->request_number ?: 'Draft · belum memiliki nomor pengajuan' }}</div></div></div><div class="d-flex flex-wrap gap-2"><a href="{{ route('workspace.hris.claims') }}" class="btn btn-sm btn-outline-secondary">Kembali</a>@if($claim->status === 'needs_revision' && auth()->user()->can('update', $claim))<a href="{{ route('workspace.hris.claims.edit', $claim) }}" class="btn btn-sm btn-primary">Revisi pengajuan</a>@elseif($claim->status === 'draft')<a href="{{ route('workspace.hris.claims.edit', $claim) }}" class="btn btn-sm btn-primary">Edit draft</a><form method="POST" action="{{ route('workspace.hris.claims.destroy', $claim) }}" data-confirm="Hapus draft ini? Draft yang dihapus tidak dapat dipulihkan.">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Hapus draft</button></form>@endif</div></div></header>
    @if($canPrintClaim)<div class="d-flex justify-content-end mb-3"><a href="{{ route('workspace.hris.claims.print', $claim) }}" class="btn btn-sm btn-primary" target="_blank" rel="noopener">Cetak dokumen</a></div>@endif
    @if($claim->status === 'needs_revision')<div class="alert alert-warning workspace-alert mb-3"><strong>Revisi {{ $claim->revision_type === 'administrative' ? 'administrasi' : 'substansi' }} diminta oleh {{ ['manager' => 'Atasan', 'finance' => 'Finance', 'final' => 'Approver final'][$claim->revision_requested_role] ?? 'Atasan' }}.</strong><div class="mt-1">{{ $claim->revision_reason }}</div></div>@endif
    <section class="claim-detail-summary mb-3" aria-label="Ringkasan pengajuan"><div class="claim-detail-summary-item"><span>Status pengajuan</span><strong><span class="badge rounded-pill text-bg-{{ $claim->status === 'draft' ? 'secondary' : (in_array($claim->status, ['approved','completed'], true) ? 'success' : ($claim->status === 'rejected' ? 'danger' : 'warning')) }}">{{ $claim->status_label }}</span></strong></div><div class="claim-detail-summary-item"><span>Status pembayaran</span><strong>@if($claim->type === 'reimbursement')<span class="badge rounded-pill text-bg-{{ $claim->payment_status === 'paid' ? 'success' : ($claim->payment_status === 'pending_payment' ? 'warning' : 'secondary') }}">{{ $claim->payment_status_label ?? 'Belum ada' }}</span>@else<span class="text-secondary">—</span>@endif</strong></div><div class="claim-detail-summary-item"><span>Karyawan</span><strong>{{ $claim->employee?->full_name ?? '-' }}</strong></div><div class="claim-detail-summary-item"><span>Perusahaan</span><strong>{{ $claim->employee?->company?->name ?? '-' }}</strong></div><div class="claim-detail-summary-item claim-detail-total"><span>Total pengajuan</span><strong>{{ $claim->currency }} {{ number_format((float) $claim->amount, 2, ',', '.') }}</strong></div></section>
    @if($canViewPaymentDetails)
    <section class="card border-0 shadow-sm mb-3 claim-detail-context claim-payment-record" aria-label="Informasi pembayaran"><div class="card-header bg-white border-0 pb-0 d-flex flex-wrap justify-content-between align-items-center gap-2"><div><h2 class="h6 mb-1">Informasi pembayaran</h2><p class="small text-secondary mb-0">Pembayaran reimbursement telah dicatat.</p></div><span class="badge rounded-pill text-bg-success">Dibayar</span></div><div class="card-body pt-3"><div class="row g-3"><div class="col-sm-6 col-lg-3"><span class="claim-detail-field-label">Metode pembayaran</span><strong>{{ ['transfer' => 'Transfer bank', 'cash' => 'Tunai', 'petty_cash' => 'Kas kecil'][$claim->payment_method] ?? '—' }}</strong></div><div class="col-sm-6 col-lg-3"><span class="claim-detail-field-label">Dibayarkan kepada</span><strong>{{ $claim->paid_to ?: '—' }}</strong></div>@if($claim->payment_method === 'transfer')<div class="col-sm-6 col-lg-3"><span class="claim-detail-field-label">Nama bank</span><strong>{{ $claim->bank_name ?: '—' }}</strong></div><div class="col-sm-6 col-lg-3"><span class="claim-detail-field-label">Nomor rekening</span><strong class="font-monospace user-select-all">{{ $claim->bank_account ?: '—' }}</strong></div>@endif @if($claim->payment_method === 'petty_cash')<div class="col-sm-6 col-lg-3"><span class="claim-detail-field-label">Sumber kas kecil</span><strong>{{ $claim->petty_cash_source ?: '—' }}</strong></div>@endif<div class="col-sm-6 col-lg-3"><span class="claim-detail-field-label">Nominal dibayar</span><strong>{{ $claim->currency }} {{ number_format((float) $claim->paid_amount, 2, ',', '.') }}</strong></div><div class="col-sm-6 col-lg-3"><span class="claim-detail-field-label">Tanggal pembayaran</span><strong>{{ $claim->paid_at?->format('d/m/Y') ?: '—' }}</strong></div><div class="col-sm-6 col-lg-3"><span class="claim-detail-field-label">Nomor referensi</span><strong>{{ $claim->payment_reference ?: '—' }}</strong></div><div class="col-sm-6 col-lg-3"><span class="claim-detail-field-label">Bukti pembayaran</span>@if($claim->payment_proof_object_key)<div class="d-flex flex-wrap gap-2 mt-1"><button type="button" class="btn btn-sm btn-outline-primary claim-detail-preview-trigger" data-claim-payment-proof-preview="{{ route('workspace.hris.claims.payment-proof', $claim) }}"><span aria-hidden="true">⌕</span> Lihat bukti</button><a class="btn btn-sm btn-outline-secondary" href="{{ route('workspace.hris.claims.payment-proof', ['claim' => $claim, 'download' => 1]) }}" rel="noopener">Unduh bukti</a></div>@else<strong>{{ $claim->payment_proof_id ?: '—' }}</strong>@endif</div></div></div></section>
    @endif
    <div class="row g-3 align-items-start claim-detail-layout">
    <div class="col-lg-9">
    <section class="card border-0 shadow-sm mb-3 claim-detail-context"><div class="card-header bg-white border-0 pb-0"><h2 class="h6 mb-0">Konteks pengajuan</h2></div><div class="card-body pt-3"><div class="row g-3"><div class="col-sm-6 col-lg-4"><span class="claim-detail-field-label">Keperluan</span><strong>{{ $claim->expense_scope === 'external_project' ? 'Project atau client' : 'Operasional internal' }}</strong></div><div class="col-sm-6 col-lg-4"><span class="claim-detail-field-label">Project / opportunity</span><strong>{{ $claim->reference_name_snapshot ?: $claim->project?->name ?: $claim->opportunity?->name ?: '—' }}</strong></div><div class="col-sm-6 col-lg-4"><span class="claim-detail-field-label">Client</span><strong>{{ $claim->opportunity?->account?->name ?: $claim->project?->clients?->first()?->name ?: '—' }}</strong></div><div class="col-sm-6 col-lg-4"><span class="claim-detail-field-label">Kontak</span><strong>{{ $claim->opportunity?->contact?->name ?: $claim->opportunity?->email ?: '—' }}@if($claim->opportunity?->contact?->email)<small class="text-secondary fw-normal">{{ $claim->opportunity->contact->email }}</small>@endif</strong></div><div class="col-sm-6 col-lg-4"><span class="claim-detail-field-label">Nomor PO</span><strong>{{ $claim->po_number ?: '—' }}</strong></div><div class="col-sm-6 col-lg-4"><span class="claim-detail-field-label">Keterangan umum</span><strong class="claim-detail-wrap">{{ $claim->purpose ?: '—' }}</strong></div></div></div></section>
    <section class="card border-0 shadow-sm claim-detail-expenses"><div class="card-header bg-white border-0 d-flex flex-wrap justify-content-between align-items-center gap-2"><div><h2 class="h6 mb-1">Rincian biaya</h2><p class="small text-secondary mb-0">{{ $claim->expenseItems->count() }} rincian pengeluaran</p></div><span class="badge rounded-pill bg-primary-subtle text-primary">{{ $claim->currency }} {{ number_format((float) $claim->amount, 2, ',', '.') }}</span></div><div class="table-responsive"><table class="table align-middle mb-0 claim-detail-table"><thead><tr><th>#</th><th>Tanggal nota</th><th>Tanggal kegiatan</th><th>Kategori</th><th>Deskripsi</th><th class="text-end">Nominal</th><th class="text-center">Bukti</th></tr></thead><tbody>
    @foreach($claim->expenseItems as $item)
        @php($proofs = $item->attachments)
        @php($previewAttachments = $proofs->values()->map(fn ($proof, $index): array => ['label' => 'Lampiran '.($index + 1), 'name' => $proof->original_name ?: 'Lampiran bukti', 'mime' => $proof->mime_type, 'url' => route('workspace.hris.claims.expense-items.attachments.show', ['claim' => $claim, 'item' => $item, 'attachment' => $proof, 'preview' => 1]), 'downloadUrl' => route('workspace.hris.claims.expense-items.attachments.show', ['claim' => $claim, 'item' => $item, 'attachment' => $proof])])->all())
        <tr>
            <td><span class="claim-detail-line-number">{{ $item->line_number }}</span></td>
            <td class="text-nowrap">{{ $item->receipt_date?->format('d/m/Y') ?: '—' }}</td>
            <td class="text-nowrap">{{ $item->activity_date?->format('d/m/Y') ?: '—' }}</td>
            <td><span class="claim-detail-category">{{ $item->category }}</span></td>
            <td class="claim-detail-description">{{ $item->description }}</td>
            <td class="text-end text-nowrap fw-semibold">{{ $item->currency }} {{ number_format((float) $item->amount, 2, ',', '.') }}</td>
            <td class="text-center">
                @if($proofs->isNotEmpty())
                    <button type="button" class="btn btn-sm btn-outline-primary claim-detail-preview-trigger" data-claim-detail-preview='{{ json_encode($previewAttachments, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP) }}' data-receipt-date="{{ $item->receipt_date?->format('d/m/Y') ?: '—' }}" data-activity-date="{{ $item->activity_date?->format('d/m/Y') ?: '—' }}" data-category="{{ $item->category }}" data-currency="{{ $item->currency }}" data-amount="{{ number_format((float) $item->amount, 2, ',', '.') }}" data-reference="{{ $item->attachment_reference ?: '—' }}" data-description="{{ $item->description }}">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.7"/></svg><span>Preview</span>
                    </button>
                @else
                    <span class="small text-secondary">Belum ada</span>
                @endif
            </td>
        </tr>
    @endforeach
    </tbody><tfoot><tr><th colspan="5" class="text-end">Total pengajuan</th><th class="text-end text-nowrap">{{ $claim->currency }} {{ number_format((float) $claim->amount, 2, ',', '.') }}</th><th></th></tr></tfoot></table></div></section>
    </div>
        <aside class="col-lg-3 claim-detail-timeline-sidebar" aria-label="Timeline pengajuan">
            <section class="card border-0 shadow-sm claim-detail-history">
                <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center"><div><h2 class="h6 mb-1">Riwayat pengajuan</h2><small class="text-secondary">{{ $canViewAuditTrail ? 'Timeline lengkap persetujuan dan revisi' : 'Riwayat tahapan persetujuan dan revisi' }}</small></div><span class="badge rounded-pill text-bg-light">{{ $timelineEntries->count() }} aktivitas</span></div>
                <div class="card-body pt-2">
                    @if($timelineEntries->isNotEmpty())
                        <div class="workspace-detail-timeline">
                            @foreach($timelineEntries as $entry)
                                @if($entry['kind'] === 'event')
                                    @php($eventLabel = match($entry['action']) { 'submitted' => 'Pengajuan dikirim', 'request_revision' => 'Revisi diminta', 'resubmitted' => 'Revisi dikirim ulang', 'approve' => 'Pengajuan disetujui', 'reject' => 'Pengajuan ditolak', 'paid' => 'Pembayaran dicatat', default => ucfirst(str_replace('_', ' ', $entry['action'])) })
                                    @php($stepLabel = ['manager' => 'Atasan', 'finance' => 'Finance', 'final' => 'Approver final', 'payment' => 'Finance', 'requester' => 'Pemohon'][$entry['step']] ?? ucfirst($entry['step']))
                                    <div class="workspace-detail-timeline-item {{ $entry['action'] === 'reject' ? 'is-danger' : (in_array($entry['action'], ['request_revision', 'resubmitted'], true) ? 'is-warning' : 'is-done') }}"><span class="workspace-detail-timeline-dot">{{ in_array($entry['action'], ['approve', 'submitted', 'paid'], true) ? '✓' : ($entry['action'] === 'reject' ? '×' : '↻') }}</span><div><strong>{{ $eventLabel }} · {{ $stepLabel }}</strong><small>@if($canViewAuditTrail){{ $entry['actor'] }} · @else{{ $stepLabel }} · @endif{{ $entry['at']?->format('d/m/Y H:i') }} WIB</small>@if($canViewAuditTrail && $entry['comment'])<div class="claim-detail-history-note">{{ $entry['comment'] }}</div>@endif</div></div>
                                @else
                                    <div class="workspace-detail-timeline-item is-warning"><span class="workspace-detail-timeline-dot">↺</span><div><strong>Revisi ke-{{ $entry['revision_number'] }} · {{ $entry['revision_type'] === 'administrative' ? 'Administrasi' : 'Substansi' }}</strong><small>Diminta oleh {{ ['manager' => 'Atasan', 'finance' => 'Finance', 'final' => 'Approver final'][$entry['requested_role']] ?? 'Atasan' }} · {{ $entry['at']?->format('d/m/Y H:i') }} WIB · {{ $entry['item_count'] }} rincian tersimpan</small><div class="claim-detail-history-note">{{ $entry['reason'] }}</div></div></div>
                                @endif
                            @endforeach
                        </div>
                    @elseif($statusTimeline->isNotEmpty())
                        <div class="workspace-detail-timeline">
                            @foreach($statusTimeline as $stage)
                                <div class="workspace-detail-timeline-item {{ $stage['state'] === 'rejected' ? 'is-danger' : ($stage['state'] === 'revision' ? 'is-warning' : ($stage['state'] === 'done' ? 'is-done' : '')) }}">
                                    <span class="workspace-detail-timeline-dot">{{ $stage['state'] === 'done' ? '✓' : ($stage['state'] === 'rejected' ? '×' : ($stage['state'] === 'revision' ? '↻' : ($stage['state'] === 'current' ? '•' : ''))) }}</span>
                                    <div>
                                        <strong>{{ $stage['label'] }}</strong>
                                        <small>{{ $stage['state'] === 'done' ? 'Selesai' : ($stage['state'] === 'current' ? 'Sedang diproses' : ($stage['state'] === 'revision' ? 'Perlu diperbaiki' : ($stage['state'] === 'rejected' ? 'Ditolak' : 'Menunggu tahap sebelumnya'))) }}
                                            @if($stage['at'])
                                                · {{ $stage['at']->format('d/m/Y H:i') }} WIB
                                            @endif
                                        </small>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="claim-detail-timeline-empty"><span aria-hidden="true">◷</span><strong>Belum ada aktivitas</strong><small>Riwayat pengajuan akan tampil di sini.</small></div>
                    @endif
                </div>
            </section>
        </aside>
    </div>
</main>
<div class="modal fade" id="claim-detail-preview-modal" tabindex="-1" aria-labelledby="claim-detail-preview-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl claim-verification-modal"><div class="modal-content">
        @include('modules.partials.workspace-modal-header', ['title' => 'Preview Bukti Nota', 'titleId' => 'claim-detail-preview-title', 'number' => $claim->request_number, 'icon' => 'document', 'titleClass' => 'h6'])
        <div class="modal-body">
            <div class="claim-verification-grid">
                <section class="claim-verification-details"><h3 class="h6 mb-3">Rincian biaya</h3><dl class="claim-verification-list" data-claim-detail-preview-fields></dl></section>
                <section class="claim-verification-document"><div class="claim-image-viewer" data-claim-image-viewer><ul class="nav nav-tabs mb-3" data-claim-detail-preview-tabs role="tablist" aria-label="Lampiran bukti"></ul><div class="claim-image-zoom-toolbar" data-claim-image-zoom-toolbar hidden><button type="button" class="btn btn-sm btn-outline-secondary" data-claim-zoom-out aria-label="Perkecil gambar">−</button><span data-claim-zoom-level aria-live="polite">100%</span><button type="button" class="btn btn-sm btn-outline-secondary" data-claim-zoom-in aria-label="Perbesar gambar">+</button><button type="button" class="btn btn-sm btn-outline-secondary" data-claim-zoom-reset>Sesuaikan</button></div><div class="claim-preview-frame-container" data-claim-preview-panel aria-busy="false"><iframe class="claim-attachment-preview-frame" data-claim-detail-preview-frame title="Preview Bukti Nota" referrerpolicy="no-referrer"></iframe><div data-claim-detail-pdf-host hidden></div><div class="claim-preview-loading" data-claim-preview-loading role="status" aria-live="polite" hidden><span class="spinner-border spinner-border-sm" aria-hidden="true"></span><span>Memuat lampiran…</span></div><div class="claim-preview-load-error" data-claim-preview-load-error role="alert" hidden>Lampiran membutuhkan waktu terlalu lama untuk dimuat. Pilih tab lagi untuk mencoba kembali.</div></div></div></section>
            </div>
        </div>
    </div></div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const backLink = [...document.querySelectorAll('.claim-detail-hero a')].find((link) => link.textContent.trim() === 'Kembali');
    if (backLink) backLink.href = @json($backUrl);
    const paymentProofButton = document.querySelector('[data-claim-payment-proof-preview]');
    if (paymentProofButton) {
        paymentProofButton.dataset.claimPaymentProofMime = @json(strtolower(pathinfo((string) $claim->payment_proof_object_key, PATHINFO_EXTENSION)) === 'pdf' ? 'application/pdf' : 'image/jpeg');
        paymentProofButton.dataset.claimPaymentProofDownload = @json(route('workspace.hris.claims.payment-proof', ['claim' => $claim, 'download' => 1]));
    }
    const modal = document.getElementById('claim-detail-preview-modal');
    const frame = modal?.querySelector('[data-claim-detail-preview-frame]');
    const pdfHost = modal?.querySelector('[data-claim-detail-pdf-host]');
    const fields = modal?.querySelector('[data-claim-detail-preview-fields]');
    const tabs = modal?.querySelector('[data-claim-detail-preview-tabs]');
    const previewPanel = modal?.querySelector('[data-claim-preview-panel]');
    const loadingIndicator = modal?.querySelector('[data-claim-preview-loading]');
    const loadError = modal?.querySelector('[data-claim-preview-load-error]');
    if (!modal || !frame || !pdfHost || !fields || !tabs || !previewPanel || !loadingIndicator || !loadError || !window.bootstrap?.Modal) return;
    let activeAttachments = [];
    let loadTimeout = null;
    const setPreviewLoading = (loading) => {
        window.clearTimeout(loadTimeout);
        previewPanel.setAttribute('aria-busy', String(loading));
        loadingIndicator.hidden = !loading;
        loadError.hidden = true;
        if (loading) {
            loadTimeout = window.setTimeout(() => {
                if (previewPanel.getAttribute('aria-busy') !== 'true') return;
                previewPanel.setAttribute('aria-busy', 'false');
                loadingIndicator.hidden = true;
                loadError.hidden = false;
            }, 30000);
        }
    };
    frame.addEventListener('load', () => setPreviewLoading(false));
    frame.addEventListener('error', () => { setPreviewLoading(false); loadError.hidden = false; });
    const selectAttachment = (index) => {
        const attachment = activeAttachments[index];
        if (!attachment) return;
        tabs.querySelectorAll('[data-claim-attachment-index]').forEach((button) => {
            const active = Number(button.dataset.claimAttachmentIndex) === index;
            button.classList.toggle('active', active);
            button.setAttribute('aria-selected', String(active));
            button.tabIndex = active ? 0 : -1;
        });
        const isImage = String(attachment.mime || '').toLowerCase().startsWith('image/');
        const isPdf = String(attachment.mime || '').toLowerCase() === 'application/pdf' || /\.pdf(?:$|[?#])/i.test(attachment.url || '');
        frame.title = `${isImage ? 'Preview gambar' : (isPdf ? 'Preview PDF' : 'Preview lampiran')} ${attachment.label}`;
        if (isPdf) {
            setPreviewLoading(false);
            frame.src = 'about:blank';
            frame.hidden = true;
            pdfHost.hidden = false;
            window.workspacePdfViewer.mount(pdfHost, attachment.url, attachment.downloadUrl || attachment.url);
        } else {
            window.workspacePdfViewer.destroy(pdfHost.firstElementChild);
            pdfHost.replaceChildren();
            pdfHost.hidden = true;
            frame.hidden = false;
            setPreviewLoading(true);
            frame.src = attachment.url;
        }
        const terms = [...fields.querySelectorAll('dt')];
        const nameTerm = terms.find((term) => term.textContent === 'Nama file');
        const nameValue = nameTerm?.nextElementSibling;
        if (nameValue) nameValue.textContent = attachment.name || 'Lampiran bukti';
    };
    document.addEventListener('click', (event) => {
        const paymentProofTrigger = event.target.closest('[data-claim-payment-proof-preview]');
        if (paymentProofTrigger) {
            modal.classList.add('is-payment-proof');
            document.getElementById('claim-detail-preview-title').textContent = 'Bukti pembayaran';
            modal.querySelector('.claim-verification-details').classList.add('d-none');
            tabs.replaceChildren();
            tabs.classList.add('d-none');
            frame.title = 'Preview bukti pembayaran';
            if (paymentProofTrigger.dataset.claimPaymentProofMime === 'application/pdf') {
                setPreviewLoading(false);
                frame.src = 'about:blank';
                frame.hidden = true;
                pdfHost.hidden = false;
                window.workspacePdfViewer.mount(pdfHost, paymentProofTrigger.dataset.claimPaymentProofPreview, paymentProofTrigger.dataset.claimPaymentProofDownload || paymentProofTrigger.dataset.claimPaymentProofPreview);
            } else {
                window.workspacePdfViewer.destroy(pdfHost.firstElementChild);
                pdfHost.replaceChildren();
                pdfHost.hidden = true;
                frame.hidden = false;
                setPreviewLoading(true);
                frame.src = paymentProofTrigger.dataset.claimPaymentProofPreview;
            }
            window.bootstrap.Modal.getOrCreateInstance(modal).show();
            return;
        }
        const trigger = event.target.closest('[data-claim-detail-preview]');
        if (!trigger) return;
        modal.classList.remove('is-payment-proof');
        document.getElementById('claim-detail-preview-title').textContent = 'Preview Bukti Nota';
        modal.querySelector('.claim-verification-details').classList.remove('d-none');
        let attachments = [];
        try { attachments = JSON.parse(trigger.dataset.claimDetailPreview || '[]'); } catch { attachments = []; }
        if (!attachments.length) return;
        activeAttachments = attachments;
        tabs.classList.remove('d-none');
        tabs.replaceChildren(...attachments.map((attachment, index) => {
            const item = document.createElement('li'); item.className = 'nav-item'; item.setAttribute('role', 'presentation');
            const isImage = String(attachment.mime || '').toLowerCase().startsWith('image/');
            const isPdf = String(attachment.mime || '').toLowerCase() === 'application/pdf' || /\.pdf(?:$|[?#])/i.test(attachment.url || '');
            const typeLabel = isImage ? 'gambar' : (isPdf ? 'PDF' : 'file');
            const icon = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            icon.setAttribute('viewBox', '0 0 24 24'); icon.setAttribute('aria-hidden', 'true'); icon.classList.add('claim-detail-preview-tab-icon');
            icon.innerHTML = isImage
                ? '<rect x="3.5" y="4.5" width="17" height="15" rx="2"/><circle cx="9" cy="10" r="1.6"/><path d="m5 17 5-4 3 2 3.2-3 3.8 3"/>'
                : '<path d="M7 3.5h7l4.5 4.7v12.3H7z"/><path d="M14 3.8v5h4.2"/><text x="8.2" y="16.8" stroke="none" fill="currentColor" font-size="5.2" font-weight="700">PDF</text>';
            const button = document.createElement('button'); button.type = 'button'; button.className = `nav-link d-inline-flex align-items-center gap-2${index === 0 ? ' active' : ''}`; button.setAttribute('role', 'tab'); button.setAttribute('aria-selected', String(index === 0)); button.setAttribute('aria-label', `${attachment.label || `Lampiran ${index + 1}`}, ${typeLabel}`); button.tabIndex = index === 0 ? 0 : -1; button.dataset.claimAttachmentIndex = String(index); button.append(icon, document.createTextNode(attachment.label || `Lampiran ${index + 1}`));
            item.append(button); return item;
        }));
        tabs.onclick = (tabEvent) => {
            const button = tabEvent.target.closest('[data-claim-attachment-index]');
            if (button) selectAttachment(Number(button.dataset.claimAttachmentIndex));
        };
        const detail = [['Tanggal nota', trigger.dataset.receiptDate], ['Tanggal kegiatan', trigger.dataset.activityDate], ['Kategori biaya', trigger.dataset.category], ['Nominal', `${trigger.dataset.currency} ${trigger.dataset.amount}`], ['Referensi nota', trigger.dataset.reference], ['Deskripsi', trigger.dataset.description], ['Nama file', attachments[0].name]];
        fields.replaceChildren(...detail.flatMap(([label, value]) => { const term = document.createElement('dt'); term.className = 'claim-verification-label'; term.textContent = label; const description = document.createElement('dd'); description.className = 'claim-verification-value'; description.textContent = value || '—'; return [term, description]; }));
        selectAttachment(0);
        window.bootstrap.Modal.getOrCreateInstance(modal).show();
    });
    modal.addEventListener('hidden.bs.modal', () => { setPreviewLoading(false); window.workspacePdfViewer.destroy(pdfHost.firstElementChild); pdfHost.replaceChildren(); pdfHost.hidden = true; frame.src = 'about:blank'; frame.hidden = false; modal.classList.remove('is-payment-proof'); modal.querySelector('.claim-verification-details').classList.remove('d-none'); tabs.classList.remove('d-none'); tabs.replaceChildren(); activeAttachments = []; document.getElementById('claim-detail-preview-title').textContent = 'Preview Bukti Nota'; frame.title = 'Preview Bukti Nota'; });
});
</script>
@endsection
