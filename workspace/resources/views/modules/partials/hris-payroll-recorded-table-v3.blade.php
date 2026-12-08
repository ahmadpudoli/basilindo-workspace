@php($canCancel = $canManagePayroll ?? (auth()->user()?->hasRole('super_admin') || auth()->user()?->can('manage_hris_payroll')))
@php($canBulkCancel = $canCancel && $selectedPeriod->status === 'open')
@php($bulkCancelFormId = 'payroll-bulk-cancel-'.$selectedPeriod->getKey())
<div class="table-responsive">
    <table class="table align-middle mb-0 workspace-data-table payroll-request-table" style="--workspace-table-min-width: 820px">
        <thead>
            <tr>
                <th><a href="{{ request()->fullUrlWithQuery(['recorded_sort' => 'employee', 'recorded_page' => 1]) }}" class="workspace-sort-link" data-workspace-ajax-sort>Karyawan {{ request('recorded_sort') === 'employee' ? (request('recorded_direction') === 'asc' ? '↑' : '↓') : '' }}</a></th>
                <th><a href="{{ request()->fullUrlWithQuery(['recorded_sort' => 'request_number', 'recorded_page' => 1]) }}" class="workspace-sort-link" data-workspace-ajax-sort>Pengajuan {{ request('recorded_sort') === 'request_number' ? (request('recorded_direction') === 'asc' ? '↑' : '↓') : '' }}</a></th>
                <th><a href="{{ request()->fullUrlWithQuery(['recorded_sort' => 'work_date', 'recorded_page' => 1]) }}" class="workspace-sort-link" data-workspace-ajax-sort>Realisasi {{ request('recorded_sort', 'work_date') === 'work_date' ? (request('recorded_direction', 'asc') === 'asc' ? '↑' : '↓') : '' }}</a></th>
                <th><a href="{{ request()->fullUrlWithQuery(['recorded_sort' => 'recorded_at', 'recorded_page' => 1]) }}" class="workspace-sort-link" data-workspace-ajax-sort>Dicatat {{ request('recorded_sort') === 'recorded_at' ? (request('recorded_direction') === 'asc' ? '↑' : '↓') : '' }}</a></th>
                <th class="text-end"><a href="{{ request()->fullUrlWithQuery(['recorded_sort' => 'duration_minutes', 'recorded_page' => 1]) }}" class="workspace-sort-link" data-workspace-ajax-sort>Total durasi {{ request('recorded_sort') === 'duration_minutes' ? (request('recorded_direction') === 'asc' ? '↑' : '↓') : '' }}</a></th>
                <th class="text-end"><div class="d-flex align-items-center justify-content-end gap-2"><span>Aksi</span>@if($canBulkCancel)<input type="checkbox" class="form-check-input payroll-select-checkbox" data-payroll-recorded-select-all aria-label="Pilih semua pengajuan tercatat di halaman ini">@endif</div></th>
            </tr>
        </thead>
        <tbody>
            @forelse($recordedEntries as $overtimeRequest)
                @php($requestMinutes = $overtimeRequest->payrollEntries->sum('duration_minutes'))
                @php($workdayMinutes = $overtimeRequest->payrollEntries->filter(fn ($recorded) => $recorded->overtimeEntry?->day_type !== 'holiday')->sum('duration_minutes'))
                @php($holidayMinutes = $overtimeRequest->payrollEntries->filter(fn ($recorded) => $recorded->overtimeEntry?->day_type === 'holiday')->sum('duration_minutes'))
                @php($detailId = 'payroll-recorded-details-'.$overtimeRequest->getKey())
                @php($firstWorkDate = $overtimeRequest->payrollEntries->min('work_date'))
                @php($lastWorkDate = $overtimeRequest->payrollEntries->max('work_date'))
                @php($firstRecordedAt = $overtimeRequest->payrollEntries->min('recorded_at'))
                <tr class="payroll-request-row workspace-selectable-row">
                    <td><strong>{{ $overtimeRequest->employee?->full_name ?? 'Karyawan' }}</strong><small class="d-block text-secondary">NIP: {{ $overtimeRequest->employee?->employee_number ?? '—' }}</small></td>
                    <td class="fw-semibold">{{ $overtimeRequest->request_number ?? '—' }}<small class="d-block text-secondary fw-normal">{{ $overtimeRequest->revision_submitted_at ? 'Dikirim ulang' : 'Diajukan' }} {{ ($overtimeRequest->revision_submitted_at ?: $overtimeRequest->submitted_at ?: $overtimeRequest->created_at)?->timezone(config('app.timezone'))->translatedFormat('d M Y') ?? '—' }}</small><small class="d-block text-secondary fw-normal">Disetujui HR {{ $overtimeRequest->hr_approved_at?->timezone(config('app.timezone'))->translatedFormat('d M Y') ?? '—' }}</small></td>
                    <td>{{ $overtimeRequest->payrollEntries->count() }} rincian<small class="d-block text-secondary">{{ $firstWorkDate?->format('d/m/Y') ?? '—' }}@if($lastWorkDate && $lastWorkDate->format('Y-m-d') !== $firstWorkDate?->format('Y-m-d')) – {{ $lastWorkDate->format('d/m/Y') }}@endif</small></td>
                    <td>{{ $firstRecordedAt?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }}</td>
                    <td class="text-end"><strong class="d-block">{{ intdiv((int) $requestMinutes, 60) }}j {{ (int) $requestMinutes % 60 }}m</strong><small class="payroll-duration-breakdown"><span>Hari kerja <b>{{ intdiv((int) $workdayMinutes, 60) }}j {{ (int) $workdayMinutes % 60 }}m</b></span><span>Hari libur <b>{{ intdiv((int) $holidayMinutes, 60) }}j {{ (int) $holidayMinutes % 60 }}m</b></span></small></td>
                    <td class="text-end"><div class="d-flex justify-content-end align-items-center gap-2">
                        <button class="btn btn-sm btn-icon payroll-expand-button" type="button" data-bs-toggle="collapse" data-bs-target="#{{ $detailId }}" aria-expanded="false" aria-controls="{{ $detailId }}" aria-label="Lihat rincian {{ $overtimeRequest->request_number }}" title="Lihat rincian"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg></button>
                        @if($canCancel && $selectedPeriod->status === 'open')
                            <form method="POST" action="{{ route('workspace.hris.payroll.periods.requests.cancel', [$selectedPeriod, $overtimeRequest]) }}" data-workspace-ajax-mutation data-confirm="Batalkan seluruh pencatatan lembur untuk pengajuan {{ $overtimeRequest->request_number }}? Semua rincian akan tersedia kembali untuk dicatat." data-confirm-action="Batalkan pengajuan">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-icon btn-outline-danger payroll-cancel-button" aria-label="Batalkan pencatatan {{ $overtimeRequest->request_number }}" title="Batalkan pencatatan"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12a8 8 0 1 0 2.35-5.65L4 8.7M4 4v4.7h4.7M12 8v4l2.7 1.7" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
                            </form>
                        @endif
                    @if($canBulkCancel)<input type="checkbox" class="form-check-input payroll-select-checkbox" name="request_ids[]" value="{{ $overtimeRequest->getKey() }}" form="{{ $bulkCancelFormId }}" data-payroll-recorded-request aria-label="Pilih pengajuan {{ $overtimeRequest->request_number }} untuk pembatalan massal">@endif</div></td>
                </tr>
                <tr class="collapse payroll-detail-row" id="{{ $detailId }}"><td colspan="6"><section class="payroll-entry-detail-panel">
                    <div class="payroll-entry-detail-heading"><div><span class="payroll-detail-kicker">Rincian yang sudah dicatat</span><h3>{{ $overtimeRequest->request_number }}</h3></div><span class="badge rounded-pill text-bg-light">{{ $overtimeRequest->payrollEntries->count() }} rincian</span></div>
                    <div class="table-responsive"><table class="table align-middle mb-0 workspace-data-table payroll-entry-detail-table" style="--workspace-table-min-width: 820px"><thead><tr><th>Tanggal kerja</th><th>Jam</th><th>Jenis hari</th><th>Uraian pekerjaan</th><th class="text-end">Durasi</th><th>Waktu dicatat</th></tr></thead><tbody>
                        @foreach($overtimeRequest->payrollEntries as $recorded)
                            @php($entry = $recorded->overtimeEntry)
                            <tr><td class="text-nowrap fw-semibold">{{ $recorded->work_date?->format('d/m/Y') ?? '—' }}</td><td class="text-nowrap">{{ substr((string) $entry?->start_time, 0, 5) }}–{{ substr((string) $entry?->end_time, 0, 5) }}</td><td><span class="payroll-day-type">{{ $entry?->day_type === 'holiday' ? 'Hari libur' : ($entry?->day_type === 'weekend' ? 'Akhir pekan' : 'Hari kerja') }}</span></td><td class="payroll-work-description">{{ $entry?->work_description ?: '—' }}</td><td class="text-end text-nowrap fw-semibold">{{ intdiv($recorded->duration_minutes, 60) }}j {{ $recorded->duration_minutes % 60 }}m</td><td class="text-nowrap">{{ $recorded->recorded_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? '—' }}</td></tr>
                        @endforeach
                    </tbody></table></div>
                </section></td></tr>
            @empty
                <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada rincian yang dicatat pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="card-footer bg-white workspace-list-pagination"><div class="workspace-pagination-summary">Menampilkan <strong>{{ $recordedEntries->firstItem() ?? 0 }}</strong>–<strong>{{ $recordedEntries->lastItem() ?? 0 }}</strong> dari <strong>{{ $recordedEntries->total() }}</strong> pengajuan</div><div class="d-flex align-items-center gap-3">{{ $recordedEntries->onEachSide(1)->links() }}@if($canBulkCancel)<form id="{{ $bulkCancelFormId }}" method="POST" action="{{ route('workspace.hris.payroll.periods.requests.cancel-bulk', $selectedPeriod) }}" data-workspace-ajax-mutation data-confirm="Batalkan pencatatan untuk seluruh pengajuan terpilih? Rincian akan tersedia kembali untuk dicatat." data-confirm-action="Batalkan pencatatan massal">@csrf @method('DELETE')<button type="submit" class="btn btn-sm btn-outline-danger" data-payroll-recorded-bulk-submit disabled>Batalkan terpilih <span class="badge text-bg-light ms-1" data-payroll-recorded-selected-count>0</span></button></form>@endif</div></div>
