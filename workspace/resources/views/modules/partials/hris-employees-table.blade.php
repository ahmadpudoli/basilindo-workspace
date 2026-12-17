@php($sortUrl = fn (string $column) => request()->fullUrlWithQuery(['sort' => $column, 'direction' => $sort === $column && $direction === 'asc' ? 'desc' : 'asc', 'page' => 1]))
<div class="workspace-table-card workspace-table-card--employees">
    <div class="workspace-table-view-toggle" data-workspace-table-view-root data-workspace-table-view-storage="workspace.hris.employees.layout" role="group" aria-label="Pilihan tampilan daftar karyawan">
        <span>Tampilan</span><button type="button" data-workspace-table-view="table" aria-pressed="true">Tabel</button><button type="button" data-workspace-table-view="card" aria-pressed="false">Kartu</button>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0 workspace-data-table workspace-data-table--employees">
            <colgroup><col style="width:21%"><col style="width:14%"><col style="width:20%"><col style="width:17%"><col style="width:12%"><col style="width:16%"></colgroup>
            <thead><tr>
                <th><a class="workspace-sort-link {{ $sort === 'full_name' ? 'active' : '' }}" data-workspace-ajax-sort href="{{ $sortUrl('full_name') }}">Nama <span aria-hidden="true">{{ $sort === 'full_name' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                <th><a class="workspace-sort-link {{ $sort === 'employee_number' ? 'active' : '' }}" data-workspace-ajax-sort href="{{ $sortUrl('employee_number') }}">NIP <span aria-hidden="true">{{ $sort === 'employee_number' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                <th><a class="workspace-sort-link {{ $sort === 'company_id' ? 'active' : '' }}" data-workspace-ajax-sort href="{{ $sortUrl('company_id') }}">Perusahaan <span aria-hidden="true">{{ $sort === 'company_id' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                <th>Atasan</th>
                <th><a class="workspace-sort-link {{ $sort === 'status' ? 'active' : '' }}" data-workspace-ajax-sort href="{{ $sortUrl('status') }}">Status <span aria-hidden="true">{{ $sort === 'status' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                <th class="text-end">Aksi</th>
            </tr></thead>
            <tbody>
                @forelse($employees as $employee)
                    <tr data-employee-row>
                        <td data-label="Nama" class="fw-semibold">{{ $employee->full_name }}<small class="d-block text-secondary">{{ $employee->email ?? 'Tanpa email' }}</small></td>
                        <td data-label="NIP">{{ $employee->employee_number ?: '—' }}</td>
                        <td data-label="Perusahaan">{{ $employee->company?->name ?? '—' }}</td>
                        <td data-label="Atasan">{{ $employee->manager?->full_name ?? '—' }}</td>
                        <td data-label="Status"><span class="badge text-bg-{{ $employee->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($employee->status) }}</span></td>
                        @include('modules.partials.hris-employee-row-actions', ['employee' => $employee])
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary py-5">Belum ada karyawan dalam scope Anda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white workspace-list-pagination">
        <div class="workspace-pagination-summary">Menampilkan <strong>{{ $employees->firstItem() ?? 0 }}</strong>–<strong>{{ $employees->lastItem() ?? 0 }}</strong> dari <strong>{{ $employees->total() }}</strong> karyawan</div>
        {{ $employees->onEachSide(1)->links() }}
    </div>
</div>
