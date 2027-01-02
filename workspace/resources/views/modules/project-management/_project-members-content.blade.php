@can('update', $project)
    <form method="POST" action="{{ route('workspace.pm.project.members.add', $project) }}" class="mb-3" data-client-validation="project-management-member" data-pm-member-mutation novalidate>
        @csrf
        <div class="workspace-floating-field">
            <div id="pm-member-users" class="workspace-dropdown-multiselect dropdown" data-searchable-dropdown data-dropdown-summary="count" data-dropdown-empty-label="Pilih pengguna" data-workspace-searchable-dialog>
                <button type="button" class="form-select text-start workspace-dropdown-trigger" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-labelledby="pm-member-users-label">
                    <span data-dropdown-label>Pilih pengguna</span>
                </button>
                <div class="dropdown-menu workspace-dropdown-menu p-2">
                    <div class="workspace-searchable-dialog-heading"><strong id="pm-member-users-dialog-title">Tambah anggota</strong><button type="button" class="workspace-searchable-dialog-close" data-workspace-searchable-dialog-close aria-label="Tutup pilihan pengguna">Tutup</button></div>
                    <input type="search" class="form-control form-control-sm mb-2" placeholder="Cari nama atau email..." aria-label="Cari pengguna" data-dropdown-search>
                    <div class="workspace-dropdown-options">
                        @forelse($users->reject(fn ($user) => $project->members->contains('id', $user->getKey())) as $user)
                            <label class="workspace-dropdown-option" data-dropdown-option>
                                <input type="checkbox" name="user_ids[]" value="{{ $user->getKey() }}" data-dropdown-item data-dropdown-value="{{ $user->name }} · {{ $user->email }}">
                                <span><strong>{{ $user->name }}</strong><small>{{ $user->email }}</small></span>
                            </label>
                        @empty
                            <div class="text-secondary small p-2">Tidak ada pengguna yang dapat dipilih.</div>
                        @endforelse
                    </div>
                </div>
            </div>
            <label id="pm-member-users-label" class="form-label">Tambah anggota</label>
        </div>
        <button type="submit" class="btn btn-sm btn-primary mt-2">Tambah anggota</button>
    </form>
@endcan

<ul class="list-group list-group-flush" data-pm-project-member-list>
    @forelse($project->members as $member)
        @php($memberMenu = 'pm-member-actions-'.$member->getKey())
        <li class="list-group-item px-0 d-flex justify-content-between align-items-center gap-2" data-pm-project-member="{{ $member->getKey() }}">
            <span>{{ $member->name ?? $member->email }}</span>
            @if((string) $member->getKey() === (string) auth()->id())
                <span class="badge text-bg-light">Anda</span>
            @else
                @can('update', $project)
                    <div class="workspace-table-action">
                        <button class="btn workspace-table-action-toggle" type="button" data-workspace-table-action-toggle data-menu-id="{{ $memberMenu }}" aria-controls="{{ $memberMenu }}" aria-haspopup="true" aria-expanded="false" aria-label="Aksi anggota {{ $member->name ?? $member->email }}">
                            <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg>
                        </button>
                        <div id="{{ $memberMenu }}" class="dropdown-menu dropdown-menu-end workspace-table-action-menu" role="menu" hidden>
                            <form method="POST" action="{{ route('workspace.pm.project.members.remove', [$project, $member]) }}" data-confirm="Keluarkan anggota ini dari project?" data-confirm-action="Keluarkan" data-pm-member-mutation data-workspace-ajax-mutation>
                                @csrf @method('DELETE')
                                <button type="submit" class="dropdown-item text-danger" role="menuitem"><span class="workspace-table-action-icon is-danger"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3m3 0-.8 13H6.8L6 7" stroke-linecap="round" stroke-linejoin="round"/></svg></span>Keluarkan</button>
                            </form>
                        </div>
                    </div>
                @endcan
            @endif
        </li>
    @empty
        <li class="list-group-item px-0 text-secondary">Belum ada anggota.</li>
    @endforelse
</ul>
