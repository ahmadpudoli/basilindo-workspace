<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $item->request_number }} · Dokumen Pengajuan Lembur</title>
    @vite('resources/js/claim-print.js')
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 32px; color: #172033; background: #eef3f9; font: 14px/1.55 Arial, sans-serif; }
        .toolbar { width: min(var(--paper-preview-width,794px),calc(100vw - 64px)); display: flex; align-items: center; justify-content: flex-end; gap: 8px; margin: 0 auto 18px; }
        .paper-size-control { display: inline-flex; align-items: center; gap: 7px; padding: 5px 8px 5px 10px; border: 1px solid #d9e3ef; border-radius: 8px; background: linear-gradient(135deg,#fff,#f7faff); color: #526178; font-size: 12px; }
        .paper-size-control select { min-width: 142px; padding: 4px 24px 4px 8px; border: 1px solid #dce5f0; border-radius: 6px; background: #fff; color: #243b53; font: inherit; font-weight: 700; }
        button { padding: 9px 16px; border: 0; border-radius: 6px; background: #0875cf; color: #fff; font-weight: 700; cursor: pointer; }
        button:disabled { opacity: .65; cursor: wait; }
        .print-document-pages { display: block; }
        .paper { width: min(var(--paper-preview-width,794px),calc(100vw - 64px)); height: var(--paper-preview-height,1123px); min-height: 0; margin: 0 auto 24px; padding: var(--paper-preview-margin,53px); border: 1px solid #dce5f0; border-radius: 14px; background: #fff; box-shadow: 0 14px 38px #1e3a5f12; }
        .letterhead { padding-bottom: 16px; border-bottom: 3px solid transparent; border-image: linear-gradient(90deg,#0875cf,#8b5cf6) 1; }
        .company { margin: 0; color: #0759a1; font-size: 25px; font-weight: 700; }
        .caption { margin-top: 3px; color: #718096; font-size: 11px; letter-spacing: 1.4px; text-transform: uppercase; }
        .document-title { margin: 18px 0 3px; font-size: 23px; }
        .muted, .metadata, .field label { color: #65738a; }
        .metadata { margin-top: 3px; font-size: 11px; }
        .summary { display: grid; grid-template-columns: 1fr 1fr; gap: 10px 20px; margin: 14px 0; padding: 15px; border: 1px solid #dbe3ee; border-radius: 10px; background: linear-gradient(135deg,#f7fbff,#faf8ff); }
        .field label { display: block; margin-bottom: 2px; font-size: 12px; }
        .field strong { overflow-wrap: anywhere; }
        .wide { grid-column: 1/-1; }
        .status { display: inline-block; padding: 4px 10px; border-radius: 20px; background: #dcfce7; color: #166534; font-weight: 700; }
        .duration-badge { display: inline-flex; align-items: center; gap: 7px; padding: 5px 11px; border: 1px solid #c7d2fe; border-radius: 999px; background: linear-gradient(135deg,#eef2ff,#f5f3ff); color: #4338ca; font-size: 13px; font-weight: 700; white-space: nowrap; }
        .duration-badge::before { width: 8px; height: 8px; border-radius: 50%; background: #6366f1; content: ""; }
        .day-type-badge { display: inline-block; padding: 3px 9px; border: 1px solid transparent; border-radius: 999px; font-size: 11px; font-weight: 700; white-space: nowrap; }
        .day-type-workday { border-color: #bbf7d0; background: #dcfce7; color: #166534; }
        .day-type-holiday { border-color: #fecaca; background: #fee2e2; color: #b91c1c; }
        .print-content-panel { margin: 0 0 14px; padding: 12px 14px; border: 1px solid #dce5f0; border-radius: 10px; background: linear-gradient(135deg,#f5f9ff,#fff 58%,#faf9ff); }
        .print-content-panel > h3 { margin: 0 0 9px; color: #213d60; font-size: 16px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 7px; border: 1px solid #dbe3ee; text-align: left; vertical-align: top; }
        th { background: #f2f6fb; font-size: 11px; text-transform: uppercase; }
        .number { text-align: right; white-space: nowrap; }
        .signatures { display: grid; grid-template-columns: repeat(3,minmax(0,1fr)); gap: 10px; margin-top: 10px; }
        .signature { display: grid; grid-template-rows: 20px 1fr auto auto; align-content: start; min-height: 145px; padding: 10px; border: 1px solid #dce5f0; border-radius: 10px; background: #fbfdff; }
        .signature-title { color: #66758c; font-size: 11px; font-weight: 700; line-height: 18px; text-transform: uppercase; letter-spacing: .4px; }
        .signature-mark-area { position: relative; display: grid; place-items: center start; min-height: 70px; }
        .approval-check { display: flex; align-items: center; gap: 8px; color: #15803d; font-size: 12px; font-weight: 700; }
        .check-icon { display: inline-grid; width: 22px; height: 22px; place-items: center; border-radius: 50%; background: #dcfce7; color: #15803d; font-size: 15px; }
        .signature-space { position: absolute; inset: 0; border-bottom: 1px solid #8793a5; }
        .signer { font-size: 12px; font-weight: 700; }
        .approval-time { margin-top: 2px; color: #65738a; font-size: 10px; }
        @media print { body { padding: 0; background: #fff; } .print-document-pages { display: contents; } .toolbar { display: none; } .paper { width: auto; min-height: var(--paper-print-height,269mm); height: var(--paper-print-height,269mm); margin: 0; padding: 0; border: 0; border-radius: 0; box-shadow: none; } .summary { grid-template-columns: 1fr 1fr; } .signatures { grid-template-columns: repeat(3,minmax(0,1fr)); } .duration-badge,.day-type-badge { -webkit-print-color-adjust: exact; print-color-adjust: exact; } tr { break-inside: avoid; } }
        @media (max-width: 600px) { body { padding: 12px; } .toolbar,.paper { width: calc(100vw - 24px); } .toolbar { align-items: stretch; flex-wrap: wrap; } .paper-size-control { flex: 1 1 auto; justify-content: space-between; } .paper-size-control select { flex: 1 1 auto; } .paper { min-height: 0; padding: 24px; } .summary { grid-template-columns: 1fr 1fr; gap: 9px 12px; padding: 12px; } .wide { grid-column: 1/-1; } .signatures { grid-template-columns: 1fr; } .signature { min-height: 120px; } }
    </style>
</head>
<body>
    <div class="toolbar"><label class="paper-size-control" for="overtime-paper-size"><span>Ukuran kertas</span><select id="overtime-paper-size" data-paper-size><option value="a4">A4 · 210 × 297 mm</option><option value="letter">Letter · 216 × 279 mm</option><option value="legal">Legal · 216 × 356 mm</option><option value="a3">A3 · 297 × 420 mm</option></select></label><button type="button" data-print-document disabled>Memuat pratinjau…</button></div>
    <div class="print-document-pages" data-print-pages><main class="paper" data-print-first-page>
        <header class="letterhead"><h1 class="company">{{ $item->employee?->company?->name ?? 'Perusahaan' }}</h1><div class="caption">Dokumen resmi pengajuan lembur</div></header>
        <h2 class="document-title">Dokumen Pengajuan Lembur</h2>
        <div class="muted">Nomor pengajuan: {{ $item->request_number ?: '—' }}</div>
        <div class="metadata">Dicetak oleh <strong>{{ $printedBy }}</strong> · {{ $printedAt->format('d/m/Y H:i') }} WIB</div>
        @php($managerApproval = $approvalEvents->where('step', 'manager')->last())
        @php($hrApproval = $approvalEvents->where('step', 'hr')->last())
        @php($referenceName = $item->reference_name_snapshot ?: $item->project?->name ?: $item->opportunity?->name ?: '—')
        <section class="summary" data-print-flow-block>
            <div class="field"><label>Status pengajuan</label><strong><span class="status">Disetujui</span></strong></div>
            <div class="field"><label>Jenis lembur</label><strong>{{ $item->overtime_type === 'external_project' ? 'Project / eksternal' : 'Internal' }}</strong></div>
            <div class="field"><label>Nama karyawan</label><strong>{{ $item->employee?->full_name ?? '—' }}</strong></div>
            <div class="field"><label>NIP</label><strong>{{ $item->employee?->employee_number ?? '—' }}</strong></div>
            <div class="field"><label>Tanggal pengajuan</label><strong>{{ $item->effective_submission_date?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }} WIB</strong></div>
            <div class="field"><label>Total durasi</label><strong><span class="duration-badge">{{ intdiv((int) $item->duration_minutes, 60) }} jam {{ (int) $item->duration_minutes % 60 }} menit</span></strong></div>
            <div class="field"><label>Unit / jabatan</label><strong>{{ $item->organization_unit_name ?: ($item->employee?->organizationUnit?->name ?? '—') }}{{ $item->job_title_snapshot ? ' · '.$item->job_title_snapshot : '' }}</strong></div>
            @if($item->overtime_type === 'external_project')
                <div class="field"><label>Project / referensi</label><strong>{{ $referenceName }}</strong></div>
                <div class="field"><label>Perusahaan pemilik</label><strong>{{ $item->project?->company?->name ?? $item->opportunity?->company?->name ?? '—' }}</strong></div>
                <div class="field"><label>Client</label><strong>{{ $item->project?->clients?->pluck('name')->filter()->unique()->join(', ') ?: $item->opportunity?->account?->name ?? '—' }}</strong></div>
            @endif
        </section>
        <section class="print-content-panel" data-print-flow-block><h3>Rincian pekerjaan lembur</h3>
            <table><thead><tr><th>#</th><th>Tanggal</th><th>Waktu</th><th>Jenis hari</th><th>Uraian pekerjaan</th><th>Durasi</th></tr></thead><tbody>
                @foreach($item->entries as $index => $entry)<tr><td>{{ $index + 1 }}</td><td>{{ $entry->work_date?->format('d/m/Y') ?? '—' }}</td><td>{{ substr((string) $entry->start_time, 0, 5) }}–{{ substr((string) $entry->end_time, 0, 5) }}</td><td>{{ $entry->day_type === 'holiday' ? 'Hari Libur' : 'Hari Kerja' }}</td><td>{{ $entry->work_description }}</td><td>{{ intdiv((int) $entry->duration_minutes, 60) }}j {{ (int) $entry->duration_minutes % 60 }}m</td></tr>@endforeach
            </tbody></table>
            @if($item->reason)<div class="field wide mt-3"><label>Alasan pengajuan</label><strong>{{ $item->reason }}</strong></div>@endif
        </section>
        <section class="print-content-panel" data-print-flow-block><h3>Tanda tangan dan persetujuan</h3><div class="signatures">
            <section class="signature"><div class="signature-title">Pemohon</div><div class="signature-mark-area"><div class="approval-check"><span class="check-icon">✓</span><span>Dokumen diajukan</span></div><div class="signature-space"></div></div><div class="signer">{{ $item->employee?->full_name ?? '—' }}</div><div class="approval-time">Diajukan {{ $item->effective_submission_date?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }} WIB</div></section>
            <section class="signature"><div class="signature-title">Persetujuan Atasan</div><div class="signature-mark-area"><div class="approval-check"><span class="check-icon">✓</span><span>Disetujui</span></div><div class="signature-space"></div></div><div class="signer">{{ $managerApproval?->actor?->name ?? 'Atasan' }}</div><div class="approval-time">{{ $managerApproval?->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }} WIB</div></section>
            <section class="signature"><div class="signature-title">Persetujuan HR</div><div class="signature-mark-area"><div class="approval-check"><span class="check-icon">✓</span><span>Disetujui</span></div><div class="signature-space"></div></div><div class="signer">{{ $hrApproval?->actor?->name ?? 'HR' }}</div><div class="approval-time">{{ $hrApproval?->created_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }} WIB</div></section>
        </div></section>
    </main></div>
    <script>
        document.querySelectorAll('.print-content-panel tbody tr td:nth-child(4)').forEach((cell) => {
            const dayType = cell.textContent.trim();
            if (!['Hari Kerja', 'Hari Libur'].includes(dayType)) return;

            const badge = document.createElement('span');
            badge.className = `day-type-badge ${dayType === 'Hari Libur' ? 'day-type-holiday' : 'day-type-workday'}`;
            badge.textContent = dayType;
            cell.replaceChildren(badge);
        });
    </script>
</body>
</html>
