    <div class="table-responsive">
        <table class="table workspace-data-table align-middle mb-0">
            <thead><tr>
                @foreach(['code' => 'Kode', 'name' => 'Nama wilayah', 'level' => 'Tingkat', 'parent_name' => 'Wilayah induk'] as $column => $label)
                    <th><a class="workspace-sort-link" href="{{ request()->fullUrlWithQuery(['sort' => $column, 'direction' => $sort === $column && $direction === 'asc' ? 'desc' : 'asc', 'page' => 1]) }}">{{ $label }} {!! $sort === $column ? ($direction === 'asc' ? '↑' : '↓') : '' !!}</a></th>
                @endforeach
                <th>Status</th>
                <th>Kode pos</th>
                <th class="text-end">Aksi</th>
            </tr></thead>
            <tbody>
                @forelse($regions as $region)
                    @php($menuId = 'region-action-'.$loop->index.'-'.substr(sha1($region->code), 0, 8))
                    <tr>
                        <td class="font-monospace fw-semibold">{{ $region->code }}</td>
                        <td>{{ $region->name }}@if($region->aliases->isNotEmpty()) <span class="small text-secondary d-block">Alias: {{ $region->aliases->pluck('alias_value')->take(2)->join(', ') }}</span>@endif</td>
                        <td>{{ ['province' => 'Provinsi', 'city' => 'Kabupaten/Kota', 'district' => 'Kecamatan', 'village' => 'Desa/Kelurahan'][$region->level] ?? $region->level }}</td>
                        <td>{{ $region->parent_name ?: '—' }}</td>
                        <td>@if($region->is_active)<span class="badge text-bg-success">Aktif</span>@else<span class="badge text-bg-secondary">Nonaktif</span>@endif</td>
                        <td>{{ $region->level === 'village' ? $region->postalCodes->where('is_active', true)->count() : '—' }}</td>
                        <td class="workspace-table-actions text-end">
                            @can('manage_hris_regions')
                            <button class="btn workspace-table-action-toggle" type="button" data-workspace-table-action-toggle data-menu-id="{{ $menuId }}" aria-controls="{{ $menuId }}" aria-haspopup="true" aria-expanded="false" aria-label="Aksi wilayah {{ $region->name }}"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg></button>
                            <div id="{{ $menuId }}" class="dropdown-menu dropdown-menu-end workspace-table-action-menu" role="menu">
                                @can('manage_hris_regions')
                                <a class="dropdown-item" role="menuitem" href="{{ request()->fullUrlWithQuery(['edit' => $region->code]) }}"><span class="workspace-table-action-icon is-edit"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m14 5 5 5M4 20l4.2-.8L19 8.4 15.6 5 4.8 15.8 4 20Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Ubah nama</span></a>
                                @if($region->is_active)
                                    <form method="POST" action="{{ route('workspace.settings.hris.regions.archive', $region) }}" data-confirm="Wilayah akan dinonaktifkan. Data dan referensi alamat lama tetap disimpan. Lanjutkan?" data-confirm-action="Nonaktifkan">@csrf @method('PATCH')<button class="dropdown-item" role="menuitem" type="submit"><span class="workspace-table-action-icon is-danger"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="12" cy="12" r="8" stroke="currentColor" stroke-width="1.7"/><path d="M8 12h8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg></span><span>Nonaktifkan</span></button></form>
                                @else
                                    <form method="POST" action="{{ route('workspace.settings.hris.regions.restore', $region) }}">@csrf @method('PATCH')<button class="dropdown-item" role="menuitem" type="submit"><span class="workspace-table-action-icon"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M20 11a8 8 0 0 0-14.8-3L3 11m0-5v5h5M4 13a8 8 0 0 0 14.8 3L21 13m0 5v-5h-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Aktifkan</span></button></form>
                                @endif
                                @endcan
                            </div>
                            @else —
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-secondary py-5">Tidak ada wilayah untuk filter ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="workspace-list-pagination d-flex justify-content-between align-items-center flex-wrap gap-2 px-3 py-3">
        <small class="text-secondary">Menampilkan {{ $regions->firstItem() ?? 0 }}–{{ $regions->lastItem() ?? 0 }} dari {{ $regions->total() }} wilayah</small>
        {{ $regions->onEachSide(1)->links() }}
    </div>
