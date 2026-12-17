@php
    $sortUrl = fn (string $column) => request()->fullUrlWithQuery(['sort' => $column, 'direction' => $sort === $column && $direction === 'asc' ? 'desc' : 'asc', 'page' => 1]);
    $vendorSortLabels = ['name' => 'Nama vendor', 'code' => 'Kode', 'vendor_company_id' => 'Master perusahaan vendor', 'company_id' => 'Perusahaan operasional', 'tax_identifier' => 'Tax ID', 'status' => 'Status'];
@endphp
<div class="workspace-table-card workspace-vendor-table-card">
    <div class="workspace-table-view-toggle" data-workspace-table-view-root data-workspace-table-view-storage="workspace.company.vendors.layout" role="group" aria-label="Pilihan tampilan daftar vendor">
        <span>Tampilan</span><button type="button" data-workspace-table-view="table" aria-pressed="true">Tabel</button><button type="button" data-workspace-table-view="card" aria-pressed="false">Kartu</button>
    </div>
    <div class="table-responsive workspace-vendor-table-responsive">
        <table class="table align-middle mb-0 workspace-data-table workspace-data-table--vendors">
            <thead><tr>
                @foreach($vendorSortLabels as $column => $label)
                    <th scope="col"><a class="workspace-sort-link {{ $sort === $column ? 'active' : '' }}" data-workspace-ajax-sort href="{{ $sortUrl($column) }}">{{ $label }} <span aria-hidden="true">{{ $sort === $column ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                @endforeach
                <th scope="col"><span class="visually-hidden">Aksi</span></th>
            </tr></thead>
            <tbody>
                @forelse($vendors as $vendor)
                    <tr data-vendor-row>
                        <td data-label="Nama vendor"><a href="{{ route('workspace.company.vendors.show', $vendor) }}" class="fw-semibold text-decoration-none">{{ $vendor->name }}</a></td>
                        <td data-label="Kode">@if($vendor->code)<code class="workspace-code">{{ $vendor->code }}</code>@else<span class="text-secondary">—</span>@endif</td>
                        <td data-label="Master perusahaan vendor">@if($vendor->vendorCompany)<a href="{{ route('workspace.company.show', $vendor->vendorCompany) }}" class="text-decoration-none">{{ $vendor->vendorCompany->name }}</a><small class="d-block text-secondary font-monospace">{{ $vendor->vendorCompany->code }}</small>@else<span class="text-secondary">Belum terhubung</span>@endif</td>
                        <td data-label="Perusahaan operasional"><span class="d-flex flex-wrap gap-1">@forelse($vendor->operationalCompanies as $company)<span class="badge rounded-pill text-bg-light border font-monospace">{{ $company->code }}</span>@empty<span class="text-secondary">—</span>@endforelse</span></td>
                        <td data-label="Tax ID">{{ $vendor->tax_identifier ?: '—' }}</td>
                        <td data-label="Status"><span class="badge rounded-pill {{ $vendor->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $vendor->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td data-label="Aksi" class="workspace-table-actions text-end">
                            @if(auth()->user()->can('update', $vendor) || auth()->user()->can('delete', $vendor))
                                @php($menuId = 'vendor-action-menu-'.$vendor->getKey())
                                <div class="workspace-table-action">
                                    <button class="btn workspace-table-action-toggle" type="button" data-workspace-table-action-toggle data-menu-id="{{ $menuId }}" aria-controls="{{ $menuId }}" aria-haspopup="true" aria-expanded="false" aria-label="Aksi vendor {{ $vendor->name }}"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg></button>
                                    <div id="{{ $menuId }}" class="dropdown-menu dropdown-menu-end workspace-table-action-menu" role="menu" hidden>
                                        @can('update', $vendor)
                                            <a href="{{ route('workspace.company.vendors.edit', $vendor) }}" class="dropdown-item" role="menuitem"><span class="workspace-table-action-icon is-edit" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m14 5 5 5M4 20l4.2-.8L19 8.4 15.6 5 4.8 15.8 4 20Z" stroke-linecap="round" stroke-linejoin="round"/></svg></span>Ubah</a>
                                        @endcan
                                        @can('delete', $vendor)
                                            <form method="POST" action="{{ route('workspace.company.vendors.destroy', $vendor) }}" data-confirm="Vendor ini akan dipindahkan ke arsip. Lanjutkan?" data-confirm-action="Arsipkan" data-loading-message="Mengarsipkan data">
                                                @csrf @method('DELETE')<button class="dropdown-item text-danger" type="submit" role="menuitem"><span class="workspace-table-action-icon is-danger" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 7h16M9 7V4h6v3m3 0-.8 13H6.8L6 7m3.2 4v5m4-5v5" stroke-linecap="round" stroke-linejoin="round"/></svg></span>Arsipkan</button>
                                            </form>
                                        @endcan
                                    </div>
                                </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-secondary py-5">Belum ada vendor dalam scope Anda.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white workspace-list-pagination"><div class="workspace-pagination-summary">Menampilkan <strong>{{ $vendors->firstItem() ?? 0 }}</strong>–<strong>{{ $vendors->lastItem() ?? 0 }}</strong> dari <strong>{{ $vendors->total() }}</strong> vendor</div>{{ $vendors->onEachSide(1)->links() }}</div>
</div>
