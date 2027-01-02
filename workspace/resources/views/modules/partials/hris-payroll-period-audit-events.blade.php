<div class="payroll-audit-summary"><span class="payroll-audit-summary-icon" aria-hidden="true">✓</span><span><strong>{{ $events->count() }} event</strong><small>tercatat pada periode ini</small></span></div>
@forelse($events as $event)
    @php($eventTone = $event->event === 'period_closed' ? 'closed' : (str_contains($event->event, 'cancelled') ? 'cancelled' : (str_contains($event->event, 'recorded') ? 'recorded' : (str_starts_with($event->event, 'period_') ? 'period' : 'default'))))
    <article class="payroll-audit-event payroll-audit-event--{{ $eventTone }}">
        <span class="payroll-audit-event-marker" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="m7 12 3.2 3.2L17.5 8" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg></span>
        <div class="payroll-audit-event-main">
            <div class="payroll-audit-event-heading"><div>@if($event->event === 'period_closed')<span class="payroll-audit-event-status-badge is-closed">{{ $event->label }}</span>@else<h3>{{ $event->label }}</h3>@endif<span class="payroll-audit-actor"><span aria-hidden="true">{{ \App\Support\NameFormatter::initials($event->actor_name, 2, '?') }}</span>{{ \App\Support\NameFormatter::normalize($event->actor_name) }}</span></div><time datetime="{{ $event->created_at }}">{{ \Illuminate\Support\Carbon::parse($event->created_at)->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</time></div>
            @if($event->details)<p class="payroll-audit-event-detail">{{ $event->details }}</p>@endif
            @if($event->entry_details->isNotEmpty())
                <details class="payroll-audit-details">
                    <summary><span class="payroll-audit-details-label"><span>{{ str_contains($event->event, 'cancelled') ? 'Rincian yang dibatalkan' : 'Rincian pencatatan' }}</span><span class="payroll-audit-details-count">{{ $event->entry_details->count() }} item</span></span></summary>
                    <div class="table-responsive payroll-audit-details-table-wrap">
                        <table class="payroll-audit-details-table">
                            <thead><tr><th>Tanggal</th><th>Karyawan / pengajuan</th><th>Jam</th><th>Jenis hari</th><th class="text-end">Durasi</th></tr></thead>
                            <tbody>@foreach($event->entry_details as $detail)<tr>
                                <td class="text-nowrap">{{ $detail['work_date'] }}</td>
                                <td><strong>{{ $detail['request_number'] }}</strong><small>{{ $detail['employee_name'] }}</small><small class="payroll-audit-work-description">{{ $detail['work_description'] }}</small></td>
                                <td class="text-nowrap">{{ $detail['work_date'] }} {{ $detail['start_time'] }}–{{ $detail['end_date'] ?? $detail['work_date'] }} {{ $detail['end_time'] }}</td>
                                <td><span class="payroll-audit-day-badge {{ $detail['day_type'] === 'Hari libur' ? 'is-holiday' : 'is-workday' }}">{{ $detail['day_type'] }}</span></td>
                                <td class="text-end text-nowrap">{{ intdiv($detail['duration_minutes'], 60) }}j {{ $detail['duration_minutes'] % 60 }}m</td>
                            </tr>@endforeach</tbody>
                        </table>
                    </div>
                </details>
            @endif
            @if($event->reason)<div class="payroll-audit-reason"><strong>Alasan</strong><span>{{ $event->reason }}</span></div>@endif
        </div>
    </article>
@empty
    <div class="payroll-audit-empty">
        <span class="payroll-audit-empty-icon" aria-hidden="true">↻</span>
        <strong>Belum ada perubahan</strong>
        <span>Aktivitas pada periode ini akan tampil di sini.</span>
    </div>
@endforelse
