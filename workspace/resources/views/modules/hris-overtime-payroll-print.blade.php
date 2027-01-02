<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rekap Lembur · {{ $period->name }}</title>
    <style>
        @page { size: A4 landscape; margin: 12mm; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 24px; color: #172b43; background: #edf3fa; font: 13px/1.45 Arial, sans-serif; }
        .toolbar { width: min(1123px, calc(100vw - 48px)); display: flex; justify-content: flex-end; gap: 8px; margin: 0 auto 14px; }
        .toolbar a, .toolbar button { display: inline-flex; align-items: center; gap: 7px; padding: 9px 14px; border: 1px solid #d4dfec; border-radius: 8px; background: #fff; color: #36516f; font: inherit; font-weight: 700; text-decoration: none; cursor: pointer; }
        .toolbar button { border-color: #0875cf; background: #0875cf; color: #fff; }
        .toolbar svg { width: 16px; height: 16px; fill: none; stroke: currentColor; stroke-width: 1.8; stroke-linecap: round; stroke-linejoin: round; }
        .paper { width: min(1123px, calc(100vw - 48px)); margin: 0 auto; padding: 34px 40px; border: 1px solid #dce5f0; border-radius: 14px; background: #fff; box-shadow: 0 14px 38px rgba(30, 58, 95, .1); }
        .document-header { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; padding-bottom: 18px; border-bottom: 2px solid #d9e7f7; }
        .eyebrow { color: #0875cf; font-size: 10px; font-weight: 800; letter-spacing: 1.3px; text-transform: uppercase; }
        h1 { margin: 4px 0 2px; color: #193b5e; font-size: 23px; }
        .company { color: #647991; font-size: 13px; font-weight: 700; }
        .printed { color: #667a91; font-size: 11px; text-align: right; white-space: nowrap; }
        .printed strong { display: block; margin-top: 3px; color: #304b68; font-size: 12px; }
        .period-info { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; margin: 15px 0 18px; padding: 12px 14px; border: 1px solid #e1eaf4; border-radius: 9px; background: linear-gradient(110deg, #f7fbff, #fbfaff); }
        .period-info span { display: block; color: #71839a; font-size: 10px; }
        .period-info strong { display: block; margin-top: 2px; color: #2d4764; font-size: 12px; }
        .period-status { display: inline-block; padding: 3px 8px; border: 1px solid transparent; border-radius: 999px; font-size: 10px !important; font-weight: 700; line-height: 1.3; white-space: nowrap; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        .period-status--open { border-color: #b9e5ce; background: #e9f7ef; color: #176b3a !important; }
        .period-status--closed { border-color: #f2d39a; background: #fff4db; color: #8a5600 !important; }
        h2 { margin: 0 0 8px; color: #294765; font-size: 14px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { padding: 8px 9px; border: 1px solid #dce5ef; text-align: left; vertical-align: top; }
        th { background: #f1f5fa; color: #566b83; font-size: 9px; letter-spacing: .45px; text-transform: uppercase; }
        .summary-table { font-size: 11px; }
        .summary-table .employee-summary td { background: #f8fbff; font-weight: 700; }
        .employee-name { min-width: 170px; }
        .employee-name small { display: block; margin-top: 2px; color: #74869b; font-weight: 400; }
        .number { text-align: right; white-space: nowrap; }
        .detail-cell { padding: 0; background: #fff; }
        .detail-wrap { padding: 10px 12px 13px; }
        .detail-caption { margin: 0 0 6px; color: #62768d; font-size: 10px; font-weight: 700; }
        .detail-table { font-size: 10px; }
        .detail-table th { background: #fafbfd; font-size: 8px; }
        .detail-table th, .detail-table td { padding: 5px 7px; }
        .day-type-badge { display: inline-block; padding: 3px 8px; border: 1px solid transparent; border-radius: 999px; font-size: 9px; font-weight: 700; line-height: 1.25; white-space: nowrap; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        .day-type-badge--workday { border-color: #b9e5ce; background: #e9f7ef; color: #176b3a; }
        .day-type-badge--holiday { border-color: #f1bfd0; background: #fceaf1; color: #9d3158; }
        .detail-table .description { min-width: 190px; white-space: normal; }
        tfoot th { background: #eaf2fb; color: #243f5e; font-size: 10px; }
        .empty { padding: 30px; color: #6d8096; text-align: center; }
        thead { display: table-header-group; }
        tr { break-inside: avoid; page-break-inside: avoid; }
        @media print {
            body { padding: 0; background: #fff; }
            .toolbar { display: none; }
            .paper { width: auto; margin: 0; padding: 0; border: 0; border-radius: 0; box-shadow: none; }
            .period-info, .summary-table .employee-summary td, tfoot th { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        }
        @media (max-width: 700px) {
            body { padding: 10px; }
            .paper, .toolbar { width: calc(100vw - 20px); }
            .paper { padding: 18px; overflow-x: auto; }
            .document-header { flex-direction: column; gap: 8px; }
            .printed { text-align: left; }
            .period-info { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
    </style>
</head>
<body>
    <nav class="toolbar" aria-label="Aksi pratinjau cetak">
        <a href="{{ route('workspace.hris.payroll.periods.show', $period) }}">Kembali ke periode</a>
        <button type="button" onclick="window.print()"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-4a3 3 0 0 1 3-3h12a3 3 0 0 1 3 3v4a2 2 0 0 1-2 2h-2M7 14h10v7H7z"/><path d="M18 11h.01"/></svg>Cetak / Simpan PDF</button>
    </nav>
    <main class="paper">
        <header class="document-header">
            <div><div class="eyebrow">Rekap pencatatan lembur</div><h1>{{ $period->name }}</h1><div class="company">{{ $company?->name ?? 'Perusahaan' }}</div></div>
            <div class="printed">Dicetak pada {{ $printedAt->format('d/m/Y H:i') }} WIB<strong>{{ $printedBy }}</strong></div>
        </header>
        <section class="period-info" aria-label="Informasi periode">
            <div><span>Perusahaan</span><strong>{{ $company?->name ?? '—' }}</strong></div>
            <div><span>Periode pencatatan</span><strong>{{ $period->name }}</strong></div>
            <div><span>Tanggal mulai</span><strong>{{ $period->start_date->format('d/m/Y') }}</strong></div>
            <div><span>Tanggal akhir</span><strong>{{ $period->end_date->format('d/m/Y') }}</strong></div>
            <div><span>Status saat dicetak</span><strong><span class="period-status {{ $period->status === 'closed' ? 'period-status--closed' : 'period-status--open' }}">{{ $period->status === 'closed' ? 'Ditutup' : 'Terbuka' }}</span></strong></div>
        </section>
        <h2>Rekap lembur tercatat per karyawan</h2>
        <table class="summary-table">
            <thead><tr><th>Karyawan</th><th class="number">Jumlah rincian</th><th class="number">Hari kerja</th><th class="number">Hari libur</th><th class="number">Total durasi</th></tr></thead>
            @forelse($employeeGroups as $group)
                <tbody class="employee-block">
                    <tr class="employee-summary"><td class="employee-name">{{ $group['employee']?->full_name ?? 'Karyawan' }}<small>NIP: {{ $group['employee']?->employee_number ?? '—' }}</small></td><td class="number">{{ $group['details']->count() }}</td><td class="number">{{ intdiv((int) $group['workday_minutes'], 60) }}j {{ (int) $group['workday_minutes'] % 60 }}m</td><td class="number">{{ intdiv((int) $group['holiday_minutes'], 60) }}j {{ (int) $group['holiday_minutes'] % 60 }}m</td><td class="number">{{ intdiv((int) $group['total_minutes'], 60) }}j {{ (int) $group['total_minutes'] % 60 }}m</td></tr>
                    <tr><td colspan="5" class="detail-cell"><div class="detail-wrap"><p class="detail-caption">Rincian lembur</p><table class="detail-table"><thead><tr><th>Pengajuan</th><th>Tanggal kerja</th><th>Jam</th><th>Jenis hari</th><th>Uraian pekerjaan</th><th class="number">Durasi</th><th>Waktu dicatat</th></tr></thead><tbody>
                        @foreach($group['details'] as $detail)
                            @php($record = $detail['record'])
                            <tr><td>{{ $detail['request_number'] ?? '—' }}</td><td>{{ $record->work_date?->format('d/m/Y') ?? '—' }}</td><td>{{ $record->work_date?->format('d/m/Y') }} {{ substr((string) $detail['start_time'], 0, 5) }}–{{ $detail['end_date'] ?? $record->work_date?->format('d/m/Y') }} {{ substr((string) $detail['end_time'], 0, 5) }}</td><td><span class="day-type-badge {{ $detail['day_type'] === 'holiday' ? 'day-type-badge--holiday' : 'day-type-badge--workday' }}">{{ $detail['day_type'] === 'holiday' ? 'Hari libur' : 'Hari kerja' }}</span></td><td class="description">{{ $detail['work_description'] ?: '—' }}</td><td class="number">{{ intdiv((int) $record->duration_minutes, 60) }}j {{ (int) $record->duration_minutes % 60 }}m</td><td>{{ $record->recorded_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }}</td></tr>
                        @endforeach
                    </tbody></table></div></td></tr>
                </tbody>
            @empty
                <tbody><tr><td colspan="5" class="empty">Belum ada rincian lembur yang dicatat pada periode ini.</td></tr></tbody>
            @endforelse
            @if($employeeGroups->isNotEmpty())
                <tfoot><tr><th>Total periode ({{ $totals['employees'] }} karyawan · {{ $totals['entries'] }} rincian)</th><th></th><th class="number">{{ intdiv((int) $totals['workday_minutes'], 60) }}j {{ (int) $totals['workday_minutes'] % 60 }}m</th><th class="number">{{ intdiv((int) $totals['holiday_minutes'], 60) }}j {{ (int) $totals['holiday_minutes'] % 60 }}m</th><th class="number">{{ intdiv((int) $totals['total_minutes'], 60) }}j {{ (int) $totals['total_minutes'] % 60 }}m</th></tr></tfoot>
            @endif
        </table>
    </main>
</body>
</html>
