<div class="workspace-table-view-toggle" data-workspace-table-view-root data-workspace-table-view-storage="workspace.hris.payroll-periods.layout" role="group" aria-label="Pilihan tampilan periode penggajian"><span>Tampilan</span><button type="button" data-workspace-table-view="table" aria-pressed="true">Tabel</button><button type="button" data-workspace-table-view="card" aria-pressed="false">Kartu</button></div>
<div class="table-responsive payroll-period-table-responsive">
    <table class="table align-middle mb-0 workspace-data-table workspace-data-table--payroll-periods">
        <thead>
            <tr>
                @foreach(['name' => 'Periode', 'company_id' => 'Perusahaan', 'start_date' => 'Rentang tanggal'] as $column => $label)
                    @php($nextDirection = $periodSort === $column && $periodDirection === 'asc' ? 'desc' : 'asc')
                    <th scope="col"><a class="workspace-sort-link {{ $periodSort === $column ? 'active' : '' }}" data-workspace-ajax-sort href="{{ request()->fullUrlWithQuery(['period_sort' => $column, 'period_direction' => $nextDirection, 'period_page' => null, 'partial' => null]) }}">{{ $label }} <span aria-hidden="true">{{ $periodSort === $column ? ($periodDirection === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                @endforeach
                @php($nextDirection = $periodSort === 'status' && $periodDirection === 'asc' ? 'desc' : 'asc')
                <th scope="col"><a class="workspace-sort-link {{ $periodSort === 'status' ? 'active' : '' }}" data-workspace-ajax-sort href="{{ request()->fullUrlWithQuery(['period_sort' => 'status', 'period_direction' => $nextDirection, 'period_page' => null, 'partial' => null]) }}">Status <span aria-hidden="true">{{ $periodSort === 'status' ? ($periodDirection === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                <th scope="col" class="text-end">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($periods as $period)
                <tr data-payroll-period-row>
                    <td data-label="Periode" class="fw-semibold">{{ $period->name }}</td>
                    <td data-label="Perusahaan">{{ $periodCompanyNames[$period->company_id] ?? 'Perusahaan' }}</td>
                    <td data-label="Rentang tanggal">{{ $period->start_date->format('d/m/Y') }} – {{ $period->end_date->format('d/m/Y') }}</td>
                    <td data-label="Status"><span class="badge text-bg-{{ $period->status === 'open' ? 'success' : 'secondary' }}">{{ $period->status === 'open' ? 'Terbuka' : 'Ditutup' }}</span></td>
                    <td data-label="Aksi" class="workspace-table-actions text-end">
                        <button class="btn workspace-table-action-toggle" type="button" data-workspace-table-action-toggle data-menu-id="payroll-period-action-menu-{{ $period->getKey() }}" aria-controls="payroll-period-action-menu-{{ $period->getKey() }}" aria-haspopup="true" aria-expanded="false" aria-label="Aksi periode {{ $period->name }}">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>
                        </button>
                        <div id="payroll-period-action-menu-{{ $period->getKey() }}" class="dropdown-menu dropdown-menu-end workspace-table-action-menu" role="menu" hidden>
                            <a class="dropdown-item" role="menuitem" href="{{ route('workspace.hris.payroll.periods.show', $period) }}"><span class="workspace-table-action-icon"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z" stroke="currentColor" stroke-width="1.7"/><circle cx="12" cy="12" r="2.7" stroke="currentColor" stroke-width="1.7"/></svg></span><span>Detail</span></a>
                            @if((auth()->user()?->hasRole('super_admin') || auth()->user()?->can('manage_hris_payroll')) && $period->status === 'open')
                                <button class="dropdown-item" role="menuitem" type="button" data-payroll-edit data-name="{{ $period->name }}" data-company="{{ $period->company_id }}" data-start="{{ $period->start_date->format('Y-m-d') }}" data-end="{{ $period->end_date->format('Y-m-d') }}" data-action="{{ route('workspace.hris.payroll.periods.update', $period) }}"><span class="workspace-table-action-icon is-edit"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m14 5 5 5M4 20l4.2-.8L19 8.4 15.6 5 4.8 15.8 4 20Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Edit</span></button>
                            @endif
                            @if(auth()->user()?->hasRole('super_admin') || auth()->user()?->can('print_hris_overtime'))
                                <a class="dropdown-item" role="menuitem" href="{{ route('workspace.hris.payroll.periods.print', $period) }}" target="_blank" rel="noopener"><span class="workspace-table-action-icon"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-4a3 3 0 0 1 3-3h12a3 3 0 0 1 3 3v4a2 2 0 0 1-2 2h-2M7 14h10v7H7z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M18 11h.01" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg></span><span>Cetak</span></a>
                            @endif
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-secondary py-5">Belum ada periode penggajian yang sesuai filter.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
<div class="card-footer bg-white workspace-list-pagination">
    <div class="workspace-pagination-summary">Menampilkan <strong>{{ $periods->firstItem() ?? 0 }}</strong>–<strong>{{ $periods->lastItem() ?? 0 }}</strong> dari <strong>{{ $periods->total() }}</strong> periode</div>
    {{ $periods->onEachSide(1)->links() }}
</div>
