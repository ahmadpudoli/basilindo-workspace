@php($sortUrl = fn (string $column) => request()->fullUrlWithQuery(['sort' => $column, 'direction' => $sort === $column && $direction === 'asc' ? 'desc' : 'asc', 'page' => 1]))
<section class="roles-table-content">
    <div class="d-flex justify-content-end align-items-center gap-2 px-3 pt-3">
        <span class="small text-secondary">Tampilan</span>
        <div class="workspace-table-view-toggle" role="group" aria-label="Tampilan tabel"><button type="button" class="btn btn-sm btn-outline-primary active" data-workspace-table-view="table" aria-pressed="true">Tabel</button><button type="button" class="btn btn-sm btn-outline-primary" data-workspace-table-view="card" aria-pressed="false">Kartu</button></div>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0 workspace-data-table roles-table">
            <thead>
                <tr>
                    <th scope="col"><a class="workspace-sort-link {{ $sort === 'name' ? 'active' : '' }}" href="{{ $sortUrl('name') }}" data-workspace-ajax-sort aria-sort="{{ $sort === 'name' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' }}">Nama role <span aria-hidden="true">{{ $sort === 'name' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                    <th scope="col" class="text-end"><a class="workspace-sort-link {{ $sort === 'users_count' ? 'active' : '' }}" href="{{ $sortUrl('users_count') }}" data-workspace-ajax-sort aria-sort="{{ $sort === 'users_count' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' }}">Pengguna <span aria-hidden="true">{{ $sort === 'users_count' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                    <th scope="col"><a class="workspace-sort-link {{ $sort === 'guard_name' ? 'active' : '' }}" href="{{ $sortUrl('guard_name') }}" data-workspace-ajax-sort aria-sort="{{ $sort === 'guard_name' ? ($direction === 'asc' ? 'ascending' : 'descending') : 'none' }}">Guard <span aria-hidden="true">{{ $sort === 'guard_name' ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                    <th scope="col" class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($roles as $role)
                    <tr data-role-row>
                        <td data-label="Nama role"><span class="fw-semibold">{{ $role->name }}</span>@if($role->name === 'super_admin') <span class="badge rounded-pill text-bg-primary ms-1">Sistem</span>@endif</td>
                        <td data-label="Pengguna" class="text-end">{{ number_format($role->users_count, 0, ',', '.') }}</td>
                        <td data-label="Guard"><code class="workspace-code">{{ $role->guard_name }}</code></td>
                        <td data-label="Aksi" class="workspace-table-actions text-end">
                            @if($role->name === 'super_admin')
                                <span class="badge text-bg-secondary" title="Role sistem tidak dapat dihapus. Role super_admin tidak dapat diubah.">Terkunci</span>
                            @else
                            <button class="btn workspace-table-action-toggle" type="button" data-workspace-table-action-toggle data-menu-id="role-action-menu-{{ $role->getKey() }}" aria-controls="role-action-menu-{{ $role->getKey() }}" aria-haspopup="true" aria-expanded="false" aria-label="Aksi role {{ $role->name }}"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg></button>
                            <div id="role-action-menu-{{ $role->getKey() }}" class="dropdown-menu dropdown-menu-end workspace-table-action-menu" role="menu" hidden>
                                @can('update', $role)
                                    <a class="dropdown-item" role="menuitem" href="{{ route('workspace.core.roles.edit', $role) }}"><span class="workspace-table-action-icon is-edit"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m14 5 5 5M4 20l4.2-.8L19 8.4 15.6 5 4.8 15.8 4 20Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Edit</span></a>
                                @endcan
                                @if($role->name !== 'super_admin')
                                    @can('create', \Core\Models\Role::class)
                                        <form method="POST" action="{{ route('workspace.core.roles.copy', $role) }}" data-confirm="Buat salinan role {{ $role->name }} beserta permission-nya? Pengguna yang terhubung tidak ikut disalin." data-confirm-action="Copy role">@csrf<button class="dropdown-item" role="menuitem" type="submit"><span class="workspace-table-action-icon"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><rect x="8" y="8" width="12" height="12" rx="2" stroke="currentColor" stroke-width="1.7"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><span>Copy</span></button></form>
                                    @endcan
                                @endif
                                @can('delete', $role)
                                    @if($role->name !== 'super_admin')
                                        <form method="POST" action="{{ route('workspace.core.roles.destroy', $role) }}" data-confirm="Role {{ $role->name }} akan dihapus dan tidak dapat dipulihkan. Lanjutkan?" data-confirm-action="Hapus role">@csrf @method('DELETE')<button class="dropdown-item text-danger" role="menuitem" type="submit"><span class="workspace-table-action-icon is-danger"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16m-10 4v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6l1 3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Hapus</span></button></form>
                                    @endif
                                @endcan
                            </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-secondary py-5">Belum ada role yang sesuai filter.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="workspace-list-pagination">
        <div class="workspace-pagination-summary">Menampilkan <strong>{{ $roles->firstItem() ?? 0 }}</strong>&ndash;<strong>{{ $roles->lastItem() ?? 0 }}</strong> dari <strong>{{ $roles->total() }}</strong> role</div>
        {{ $roles->onEachSide(1)->links() }}
    </div>
</section>
