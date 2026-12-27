@php($sortUrl = fn (string $column) => request()->fullUrlWithQuery(['sort' => $column, 'direction' => $sort === $column && $direction === 'asc' ? 'desc' : 'asc', 'page' => 1]))
<div class="d-flex justify-content-end align-items-center gap-2 px-3 pt-3">
    <span class="small text-secondary">Tampilan</span>
    <div class="workspace-table-view-toggle" role="group" aria-label="Tampilan tabel"><button type="button" class="btn btn-sm btn-outline-primary active" data-workspace-table-view="table" aria-pressed="true">Tabel</button><button type="button" class="btn btn-sm btn-outline-primary" data-workspace-table-view="card" aria-pressed="false">Kartu</button></div>
</div>
<div class="table-responsive">
    <table class="table align-middle mb-0 workspace-data-table workspace-users-table">
        <thead><tr>
            <th><a class="workspace-sort-link {{ $sort === 'name' ? 'active' : '' }}" href="{{ $sortUrl('name') }}" data-workspace-ajax-sort>Nama <span aria-hidden="true">{{ $sort === 'name' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
            <th><a class="workspace-sort-link {{ $sort === 'email' ? 'active' : '' }}" href="{{ $sortUrl('email') }}" data-workspace-ajax-sort>Email <span aria-hidden="true">{{ $sort === 'email' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
            <th>Karyawan</th><th>Role</th><th>Perusahaan yang dapat diakses</th>
            <th><a class="workspace-sort-link {{ $sort === 'status' ? 'active' : '' }}" href="{{ $sortUrl('status') }}" data-workspace-ajax-sort>Status <span aria-hidden="true">{{ $sort === 'status' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
            <th class="text-end">Aksi</th>
        </tr></thead>
        <tbody>
        @forelse($users as $user)
            @php($linkedEmployee = $employeesByUserId->get($user->getKey()))
            <tr data-user-row>
                <td data-label="Nama"><span class="fw-semibold">{{ $user->name }}</span></td>
                <td data-label="Email">{{ $user->email }}</td>
                <td data-label="Karyawan">{{ $linkedEmployee?->full_name ?? '—' }}@if($linkedEmployee)<small class="d-block text-secondary">{{ $linkedEmployee->employee_number }}</small>@endif</td>
                <td data-label="Role">{{ $user->roles->pluck('name')->join(', ') ?: '—' }}</td>
                <td data-label="Perusahaan yang dapat diakses">{{ $user->companies->pluck('code')->join(', ') ?: '—' }}</td>
                <td data-label="Status"><span class="badge {{ $user->trashed() ? 'text-bg-secondary' : ($user->isProtectedSystemAccount() ? 'text-bg-secondary' : ($user->is_active ? 'text-bg-success' : 'text-bg-danger')) }}">{{ $user->trashed() ? 'Diarsipkan' : ($user->isProtectedSystemAccount() ? 'Akun sistem' : ($user->is_active ? 'Aktif' : 'Tidak Aktif')) }}</span></td>
                <td data-label="Aksi" class="workspace-table-actions text-end">
                    @canany(['update', 'delete', 'restore'], $user)
                        @php($menuId = 'user-action-menu-'.$user->getKey())
                        <div class="workspace-table-action">
                            <button class="btn workspace-table-action-toggle" type="button" data-workspace-table-action-toggle data-menu-id="{{ $menuId }}" aria-controls="{{ $menuId }}" aria-haspopup="true" aria-expanded="false" aria-label="Aksi pengguna {{ $user->name }}"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg></button>
                            <div id="{{ $menuId }}" class="dropdown-menu dropdown-menu-end workspace-table-action-menu" role="menu" hidden>
                                @if($user->trashed())
                                    @can('restore', $user)<form method="POST" action="{{ route('workspace.core.users.restore', $user->getKey()) }}" data-confirm="Pulihkan pengguna {{ $user->name }} dari arsip?" data-confirm-action="Pulihkan pengguna">@csrf @method('PATCH')<button class="dropdown-item" type="submit" role="menuitem"><span class="workspace-table-action-icon is-success"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 12a8 8 0 1 0 2.3-5.6L4 8.5M4 4v4.5h4.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Pulihkan</span></button></form>@endcan
                                @else
                                    @can('update', $user)<a href="{{ route('workspace.core.users.edit', $user) }}" class="dropdown-item" role="menuitem"><span class="workspace-table-action-icon is-edit"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m14 5 5 5M4 20l4.2-.8L19 8.4 15.6 5 4.8 15.8 4 20Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Edit</span></a>@endcan
                                    @can('delete', $user)<form method="POST" action="{{ route('workspace.core.users.destroy', $user) }}" data-confirm="Arsipkan pengguna {{ $user->name }}? Data akan tetap tersimpan dan dapat dipulihkan." data-confirm-action="Arsipkan pengguna">@csrf @method('DELETE')<button class="dropdown-item text-danger" type="submit" role="menuitem"><span class="workspace-table-action-icon is-danger"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16m-10 4v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6l1 3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Arsipkan</span></button></form>@endcan
                                @endif
                            </div>
                        </div>
                    @else<span class="text-secondary">—</span>@endcanany
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-secondary py-5">Belum ada pengguna yang sesuai filter.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="workspace-list-pagination"><div class="workspace-pagination-summary">Menampilkan <strong>{{ $users->firstItem() ?? 0 }}</strong>&ndash;<strong>{{ $users->lastItem() ?? 0 }}</strong> dari <strong>{{ $users->total() }}</strong> pengguna</div>{{ $users->onEachSide(1)->links() }}</div>
