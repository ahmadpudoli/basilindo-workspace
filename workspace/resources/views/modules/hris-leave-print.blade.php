<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $leaveRequest->request_number }} · Dokumen Cuti/Sakit</title>
    @vite('resources/js/claim-print.js')
    <style>
        @page { size: A4 portrait; margin: 15mm; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 32px; color: #172033; background: #eef3f9; font: 14px/1.55 Arial, sans-serif; }
        .toolbar { width: min(var(--paper-preview-width, 794px), calc(100vw - 64px)); display: flex; align-items: center; justify-content: flex-end; gap: 8px; margin: 0 auto 18px; }
        .paper-size-control { display: inline-flex; align-items: center; gap: 7px; padding: 5px 8px 5px 10px; border: 1px solid #d9e3ef; border-radius: 8px; background: linear-gradient(135deg,#fff,#f7faff); color: #526178; font-size: 12px; }
        .paper-size-control select { min-width: 142px; padding: 4px 24px 4px 8px; border: 1px solid #dce5f0; border-radius: 6px; background: #fff; color: #243b53; font: inherit; font-weight: 700; }
        button { padding: 9px 16px; border: 0; border-radius: 6px; background: #0875cf; color: white; font-weight: 700; cursor: pointer; }
        button:disabled { opacity: .65; cursor: wait; }
        .print-document-pages { display: block; }
        .paper { width: min(var(--paper-preview-width, 794px), calc(100vw - 64px)); height: var(--paper-preview-height, 1123px); min-height: 0; margin: 0 auto 24px; padding: var(--paper-preview-margin, 53px); border: 1px solid #dce5f0; border-radius: 14px; background: white; box-shadow: 0 14px 38px #1e3a5f12; }
        .letterhead { padding-bottom: 10px; border-bottom: 3px solid transparent; border-image: linear-gradient(90deg,#0875cf,#8b5cf6) 1; }
        .company { margin: 0; color: #0759a1; font-size: 22px; }
        .letterhead-brand { display: flex; align-items: center; gap: 16px; }
        .letterhead-logo { display: block; width: auto; max-width: 135px; height: auto; max-height: 50px; object-fit: contain; }
        .caption, .muted, .metadata, .field label { color: #65738a; }
        .caption { margin-top: 3px; font-size: 11px; letter-spacing: 1.2px; text-transform: uppercase; }
        h2 { margin: 11px 0 2px; font-size: 19px; }
        .metadata { margin-top: 3px; font-size: 10px; }
        .summary { display: grid; grid-template-columns: 1fr 1fr; gap: 7px 16px; margin-top: 8px; padding: 9px 11px; border: 1px solid #dbe3ee; border-radius: 9px; background: linear-gradient(135deg,#f7fbff,#faf8ff); }
        .field label { display: block; margin-bottom: 1px; font-size: 11px; }
        .field strong { overflow-wrap: anywhere; }
        .wide { grid-column: 1 / -1; }
        .status { display: inline-block; padding: 2px 8px; border-radius: 20px; background: #dcfce7; color: #166534; }
        .print-content-panel { margin: 8px 0 0; padding: 8px 10px; border: 1px solid #dce5f0; border-radius: 9px; background: linear-gradient(135deg,#f8fbff,#fff 65%,#faf9ff); }
        .print-content-panel > h3 { margin: 0 0 5px; color: #213d60; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 4px 6px; border: 1px solid #dbe3ee; text-align: left; }
        th { background: #f2f6fb; font-size: 10px; text-transform: uppercase; }
        .print-holiday-info { color: #a15c00; }
        .signatures { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 7px; margin-top: 6px; }
        .signature { display: grid; grid-template-rows: 16px 1fr auto auto; align-content: start; min-height: 105px; padding: 7px; border: 1px solid #dce5f0; border-radius: 8px; background: #fbfdff; }
        .signature-title { color: #66758c; font-size: 11px; font-weight: 700; line-height: 18px; text-transform: uppercase; letter-spacing: .4px; }
        .signature-mark-area { position: relative; display: grid; place-items: center start; min-height: 46px; }
        .approval-check { display: flex; align-items: center; gap: 6px; color: #15803d; font-size: 11px; font-weight: 700; }
        .check-icon { display: inline-grid; width: 19px; height: 19px; place-items: center; border-radius: 50%; background: #dcfce7; color: #15803d; font-size: 13px; }
        .signature-space { position: absolute; inset: 0; border-bottom: 1px solid #8793a5; }
        .signer { font-size: 12px; font-weight: 700; }
        .approval-time { margin-top: 2px; color: #65738a; font-size: 10px; }
        .attachment-page { break-before: page; page-break-before: always; }
        .attachment-heading { display: flex; justify-content: space-between; gap: 12px; padding-bottom: 10px; border-bottom: 2px solid #dce7f3; color: #526178; font-size: 12px; }
        .attachment-kicker { color: #0875cf; font-size: 11px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; }
        .attachment-title { margin: 4px 0 0; color: #172033; font-size: 20px; }
        .image-attachment { display: flex; align-items: flex-start; gap: 16px; margin-top: 18px; padding: 12px; border: 1px solid #dce5f0; border-radius: 10px; }
        .image-attachment img { display: block; width: auto; max-width: 65%; max-height: 220mm; object-fit: contain; }
        .image-attachment figcaption { color: #526178; font-size: 12px; }
        .image-attachment figcaption strong { display: block; margin-bottom: 5px; color: #172033; font-size: 14px; }
        .attachment-empty, .pdf-print-status { margin-top: 18px; padding: 12px; border-radius: 8px; background: #f4f7fb; color: #526178; }
        .pdf-page-error { color: #b42318; }
        .pdf-print-document, .pdf-pages { display: contents; }
        .pdf-page-sheet { break-before: page; page-break-before: always; display: flex; flex-direction: column; width: min(var(--paper-preview-width, 794px), calc(100vw - 64px)); height: var(--paper-preview-height, 1123px); margin: 0 auto 24px; padding: var(--paper-preview-margin, 53px); border: 1px solid #dce5f0; border-radius: 14px; background: #fff; box-shadow: 0 14px 38px #1e3a5f12; }
        .pdf-page-sheet.is-first-attachment-page { break-before: page; page-break-before: always; }
        .pdf-page-heading { display: flex; justify-content: space-between; gap: 12px; padding-bottom: 8px; border-bottom: 1px solid #dce5f0; color: #526178; font-size: 12px; }
        .pdf-page-image { display: block; align-self: center; max-width: 100%; max-height: min(250mm, calc(var(--paper-height, 297mm) - 47mm)); margin: auto; object-fit: contain; }
        @media print { body { padding: 0; background: #fff; font-size: 11px; line-height: 1.35; } .print-document-pages { display: contents; } .toolbar { display: none; } .paper, .pdf-page-sheet { width: auto; min-height: var(--paper-print-height, 269mm); height: var(--paper-print-height, 269mm); margin: 0; padding: 0; border: 0; border-radius: 0; box-shadow: none; } .letterhead { padding-bottom: 6px; } .company { font-size: 19px; } .letterhead-logo { max-width: 120px; max-height: 43px; } h2 { margin-top: 7px; font-size: 17px; } .summary { grid-template-columns: 1fr 1fr; gap: 4px 12px; margin-top: 6px; padding: 7px 9px; } .print-content-panel { margin-top: 6px; padding: 6px 8px; } .print-content-panel > h3 { margin-bottom: 4px; font-size: 12px; } th, td { padding: 3px 5px; } th { font-size: 9px; } .signatures { grid-template-columns: repeat(3,minmax(0,1fr)); gap: 5px; margin-top: 5px; } .signature { grid-template-rows: 14px 36px auto auto; min-height: 72px; padding: 5px; } .signature-mark-area { min-height: 36px; } .approval-time { font-size: 9px; } .status { padding: 2px 7px; } .image-attachment { gap: 10px; margin-top: 10px; padding: 8px; } .image-attachment img { max-height: 220mm; } tr { break-inside: avoid; } }
        @media (max-width: 600px) { body { padding: 12px; } .toolbar, .paper, .pdf-page-sheet { width: calc(100vw - 24px); } .toolbar { align-items: stretch; flex-wrap: wrap; } .paper-size-control { flex: 1 1 auto; justify-content: space-between; } .paper-size-control select { flex: 1 1 auto; } .paper { min-height: 0; padding: 24px; } .summary { grid-template-columns: 1fr 1fr; gap: 10px 12px; padding: 12px; } .wide { grid-column: 1/-1; } .signatures { grid-template-columns: 1fr; } .signature { min-height: 125px; } .image-attachment { flex-direction: column; } .image-attachment img { max-width: 100%; max-height: 100mm; } }
    </style>
</head>
<body>
    <div class="toolbar"><label class="paper-size-control" for="leave-paper-size"><span>Ukuran kertas</span><select id="leave-paper-size" data-paper-size><option value="a4">A4 · 210 × 297 mm</option><option value="letter">Letter · 216 × 279 mm</option><option value="legal">Legal · 216 × 356 mm</option><option value="a3">A3 · 297 × 420 mm</option></select></label><button type="button" data-print-document disabled>Memuat pratinjau…</button></div>
    <div class="print-document-pages" data-print-pages><main class="paper" data-print-first-page>
        <header class="letterhead"><div class="letterhead-brand">
            @if($leaveRequest->employee?->company?->logo_object_key)
                <img class="letterhead-logo" src="{{ route('workspace.company.logo', $leaveRequest->employee->company) }}" alt="Logo {{ $leaveRequest->employee->company->name }}">
            @endif
            <h1 class="company">{{ $leaveRequest->employee?->company?->name ?? 'Perusahaan' }}</h1>
        </div><div class="caption">Dokumen resmi pengajuan cuti dan sakit</div></header>
        <h2>Dokumen Pengajuan {{ $leaveRequest->type === 'leave' ? 'Cuti' : 'Sakit' }}</h2>
        <div class="muted">Nomor pengajuan: {{ $leaveRequest->request_number ?: '—' }}</div>
        <div class="metadata">Dicetak oleh <strong>{{ $printedBy }}</strong> · {{ $printedAt->format('d/m/Y H:i') }} WIB</div>
        <section class="summary" data-print-flow-block>
            <div class="field"><label>Status pengajuan</label><strong><span class="status">Disetujui</span></strong></div>
            <div class="field"><label>Jenis pengajuan</label><strong>{{ $leaveRequest->type === 'leave' ? 'Cuti' : 'Sakit' }}</strong></div>
            <div class="field"><label>Nama karyawan</label><strong>{{ $leaveRequest->employee?->full_name ?? '—' }}</strong></div>
            <div class="field"><label>NIP</label><strong>{{ $leaveRequest->employee?->employee_number ?? '—' }}</strong></div>
            <div class="field"><label>Tanggal pengajuan</label><strong>{{ $leaveRequest->effective_submission_date?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }} WIB</strong></div>
            <div class="field"><label>Total hari</label><strong>{{ $leaveRequest->total_days }} hari</strong></div>
            <div class="field"><label>Waktu persetujuan</label><strong>{{ $leaveRequest->approval_completed_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }} WIB</strong></div>
            <div class="field wide"><label>Alasan</label><strong>{{ $leaveRequest->reason ?: '—' }}</strong></div>
        </section>
        <section class="print-content-panel" data-print-flow-block><h3>Rincian tanggal {{ $leaveRequest->type === 'leave' ? 'cuti' : 'sakit' }}</h3>
            <table><thead><tr><th>No.</th><th>Tanggal</th><th>Keterangan</th></tr></thead><tbody>
                @foreach($leaveRequest->dates as $index => $date)@php($holidayInfo = $holidayDates->get($date->leave_date?->toDateString()))<tr><td>{{ $index + 1 }}</td><td>{{ $date->leave_date?->translatedFormat('d M Y') ?? '—' }}</td><td>{{ $leaveRequest->type === 'leave' ? 'Cuti' : 'Sakit' }}@if($holidayInfo)<br><span class="print-holiday-info">Hari libur: {{ $holidayInfo->name }}@if($leaveRequest->holiday_workday_exception) · Pemohon mengonfirmasi dijadwalkan bertugas.@endif</span>@endif</td></tr>@endforeach
            </tbody></table>
        </section>
        @php($managerApproval = $approvalEvents->where('step', 'manager')->last())
        @php($hrApproval = $approvalEvents->where('step', 'hr')->last())
        <section class="print-content-panel" data-print-flow-block><h3>Tanda tangan dan persetujuan</h3><div class="signatures">
            <section class="signature"><div class="signature-title">Pemohon</div><div class="signature-mark-area"><div class="approval-check"><span class="check-icon">✓</span><span>Dokumen diajukan</span></div><div class="signature-space"></div></div><div class="signer">{{ $leaveRequest->employee?->full_name ?? '—' }}</div><div class="approval-time">Diajukan {{ $leaveRequest->effective_submission_date?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }} WIB</div></section>
            <section class="signature"><div class="signature-title">Persetujuan Atasan</div><div class="signature-mark-area"><div class="approval-check"><span class="check-icon">✓</span><span>Disetujui</span></div><div class="signature-space"></div></div><div class="signer">{{ $managerApproval?->actor?->name ?? 'Atasan' }}</div><div class="approval-time">{{ $managerApproval?->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }} WIB</div></section>
            <section class="signature"><div class="signature-title">Persetujuan HR</div><div class="signature-mark-area"><div class="approval-check"><span class="check-icon">✓</span><span>Disetujui</span></div><div class="signature-space"></div></div><div class="signer">{{ $hrApproval?->actor?->name ?? 'HR' }}</div><div class="approval-time">{{ $hrApproval?->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }} WIB</div></section>
        </div></section>
    </main>
    @if($attachment && str_starts_with($attachment['mime_type'], 'image/'))
        <section class="paper attachment-page"><header class="attachment-heading"><div><div class="attachment-kicker">Dokumen pendukung</div><h2 class="attachment-title">Lampiran pengajuan cuti/sakit</h2></div><strong>{{ $leaveRequest->request_number }}</strong></header><figure class="image-attachment"><img src="{{ $attachment['url'] }}" alt="Dokumen pendukung pengajuan cuti/sakit"><figcaption><strong>Bukti pendukung</strong>Dokumen yang dilampirkan pada pengajuan.</figcaption></figure></section>
    @elseif($attachment && $attachment['mime_type'] === 'application/pdf')
        <div class="pdf-print-document" data-pdf-print data-pdf-url="{{ $attachment['url'] }}" data-document-label="Dokumen pendukung pengajuan cuti/sakit" data-description="Lampiran pengajuan {{ $leaveRequest->request_number }}"><div class="pdf-print-status" data-pdf-status>Memuat PDF lampiran…</div><div class="pdf-pages" data-pdf-pages></div></div>
    @endif
    </div>
</body>
</html>
