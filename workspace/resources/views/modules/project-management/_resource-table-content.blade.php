<div class="workspace-table-card workspace-table-card--project-management">
    <div class="workspace-table-view-toggle" data-workspace-table-view-root data-workspace-table-view-storage="workspace.project-management.{{ $resource }}.layout" role="group" aria-label="Pilihan tampilan {{ $label }}">
        <span>Tampilan</span><button type="button" data-workspace-table-view="table" aria-pressed="true">Tabel</button><button type="button" data-workspace-table-view="card" aria-pressed="false">Kartu</button>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0 workspace-data-table workspace-data-table--project-management {{ $resource === 'projects' ? 'workspace-data-table--projects' : '' }}">
            <thead><tr>
                @foreach($columns as $key => $columnLabel)
                    @php($nextDirection = $sort === $key && $direction === 'asc' ? 'desc' : 'asc')
                    <th scope="col"><a class="workspace-sort-link {{ $sort === $key ? 'active' : '' }}" data-workspace-ajax-sort href="{{ request()->fullUrlWithQuery(['sort' => $key, 'direction' => $nextDirection, 'page' => null, 'partial' => null]) }}">{{ $columnLabel }} <span aria-hidden="true">{{ $sort === $key ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                @endforeach
                <th scope="col" class="text-end"><span class="visually-hidden">Aksi</span></th>
            </tr></thead>
            <tbody>
                @forelse($records as $row)
                    <tr data-project-management-row>
                        @foreach($row['values'] as $index => $value)
                            <td data-label="{{ array_values($columns)[$index] }}">
                                @if($resource === 'projects' && $index === 0)
                                    <span class="pm-project-number">{{ $value ?: '—' }}</span>
                                @elseif($resource === 'projects' && $index === 1)
                                    <div class="pm-project-list-name">{{ $value ?: '—' }}</div>
                                    @if($row['integration']['external_id'])<small class="pm-project-integration-meta">ID Odoo: {{ $row['integration']['external_id'] }}</small>@endif
                                @elseif($resource === 'projects' && $index === 3)
                                    <span class="pm-project-source-badge {{ $row['integration']['integrated'] ? 'is-integrated' : 'is-local' }}">{{ $value }}</span>
                                    <small class="pm-project-integration-meta">{{ $row['integration']['integrated'] ? 'Terhubung ke sistem sumber' : 'Dikelola di Workspace' }}</small>
                                @elseif($resource === 'projects' && $index === 7)
                                    {{ $value ?: '—' }}
                                    @if($row['integration']['integrated'] && $value !== '—')<small class="pm-project-integration-meta">Waktu sinkronisasi terakhir</small>@endif
                                @elseif($resource === 'tickets' && $index === 4)
                                    @include('modules.project-management._ticket-status-badge', ['status' => $row['record']->status])
                                @else
                                    {{ $value ?: '—' }}
                                @endif
                            </td>
                        @endforeach
                        <td data-label="Aksi" class="workspace-table-actions text-end">
                            @if($row['can_update'] || $row['can_delete'] || $resource === 'projects')
                                @php($menuId = 'pm-'.$resource.'-actions-'.$row['id'])
                                <div class="workspace-table-action">
                                    <button class="btn workspace-table-action-toggle" type="button" data-workspace-table-action-toggle data-menu-id="{{ $menuId }}" aria-controls="{{ $menuId }}" aria-haspopup="true" aria-expanded="false" aria-label="Aksi {{ strtolower($label) }}"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg></button>
                                    <div id="{{ $menuId }}" class="dropdown-menu dropdown-menu-end workspace-table-action-menu" role="menu" hidden>
                                        @if($resource === 'projects')<a class="dropdown-item" role="menuitem" href="{{ route('workspace.pm.project.show', $row['id']) }}"><span class="workspace-table-action-icon is-view"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M2.5 12s3.4-6 9.5-6 9.5 6 9.5 6-3.4 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.5"/></svg></span>Detail</a>@endif
                                        @if($row['can_update'])<a class="dropdown-item" role="menuitem" href="{{ route('workspace.pm.edit', [$resource, $row['id']]) }}"><span class="workspace-table-action-icon is-edit"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m14 5 5 5M4 20l4.2-.8L19 8.4 15.6 5 4.8 15.8 4 20Z" stroke-linecap="round" stroke-linejoin="round"/></svg></span>Ubah</a>@endif
                                        @if($row['can_delete'])<form method="POST" action="{{ route('workspace.pm.destroy', [$resource, $row['id']]) }}" data-confirm="Hapus {{ strtolower($label) }} ini?" data-confirm-action="Hapus">@csrf @method('DELETE')<button class="dropdown-item text-danger" type="submit" role="menuitem"><span class="workspace-table-action-icon is-danger"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 7h16M9 7V4h6v3m3 0-.8 13H6.8L6 7m3.2 4v5m4-5v5" stroke-linecap="round" stroke-linejoin="round"/></svg></span>Hapus</button></form>@endif
                                    </div>
                                </div>
                            @else<span class="text-secondary">—</span>@endif
                        </td>
                    </tr>
                @empty
                    <tr class="workspace-table-empty-row"><td colspan="{{ count($columns) + 1 }}" class="text-center text-secondary py-5">Belum ada {{ strtolower($label) }} untuk filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="workspace-list-pagination"><div class="workspace-pagination-summary">Menampilkan <strong>{{ $records->firstItem() ?? 0 }}</strong>–<strong>{{ $records->lastItem() ?? 0 }}</strong> dari <strong>{{ $records->total() }}</strong> {{ strtolower($label) }}</div>{{ $records->onEachSide(1)->links() }}</div>
</div>
