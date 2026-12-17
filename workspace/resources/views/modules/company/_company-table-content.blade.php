<div class="workspace-table-card workspace-company-table-card">
    <div class="workspace-table-view-toggle" data-workspace-table-view-root data-workspace-table-view-storage="workspace.company.companies.layout" role="group" aria-label="Pilihan tampilan daftar perusahaan">
        <span>Tampilan</span><button type="button" data-workspace-table-view="table" aria-pressed="true">Tabel</button><button type="button" data-workspace-table-view="card" aria-pressed="false">Kartu</button>
    </div>
    <div class="table-responsive workspace-company-table-responsive">
        <table class="table align-middle mb-0 workspace-data-table workspace-data-table--companies">
            <colgroup><col style="width:27%"><col style="width:24%"><col style="width:13%"><col style="width:14%"><col style="width:14%"><col style="width:8%"></colgroup>
            @include('modules.company._company-table-head', ['sort' => $sort, 'direction' => $direction])
            <tbody>
                @forelse($companies as $company)
                    @php($integrated = (bool) $company->is_integrated || filled($company->source_system))
                    <tr data-company-row>
                        <td data-label="Nama">
                            <div class="workspace-company-table-identity">
                                @if($company->logo_object_key)
                                    <img src="{{ route('workspace.company.logo', $company) }}" alt="Logo {{ $company->name }}" class="workspace-company-table-logo" width="36" height="36" loading="lazy" decoding="async" fetchpriority="low">
                                @else
                                    <span class="workspace-company-table-logo workspace-company-table-logo-placeholder" aria-label="Belum ada logo">{{ strtoupper(substr($company->code ?: $company->name, 0, 2)) }}</span>
                                @endif
                                <span class="workspace-company-table-name"><a href="{{ route('workspace.company.show', $company) }}" class="fw-semibold text-decoration-none">{{ $company->name }}</a>@if($integrated)<small>Odoo · field sumber terkunci</small>@endif</span>
                            </div>
                        </td>
                        <td data-label="Kode"><code class="workspace-code">{{ $company->code }}</code></td>
                        <td data-label="Jenis"><span class="badge rounded-pill {{ $company->entity_type === 'group' ? 'text-bg-primary' : 'text-bg-info' }}">{{ $company->entity_type === 'group' ? 'Group' : 'Company' }}</span></td>
                        <td data-label="Klasifikasi"><span class="badge rounded-pill {{ $company->classification === 'internal' ? 'text-bg-success' : 'text-bg-warning' }}">{{ $company->classification === 'internal' ? 'Internal' : 'External' }}</span></td>
                        <td data-label="Status"><span class="badge rounded-pill {{ $company->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $company->status === 'active' ? 'Aktif' : 'Nonaktif' }}</span></td>
                        <td data-label="Aksi" class="workspace-table-actions text-end">
                            @if(auth()->user()->can('update', $company) || (!$integrated && auth()->user()->can('delete', $company)))
                            @php($menuId = 'company-action-menu-'.$company->getKey())
                            <div class="workspace-table-action">
                                <button class="btn workspace-table-action-toggle" type="button" data-workspace-table-action-toggle data-menu-id="{{ $menuId }}" aria-controls="{{ $menuId }}" aria-haspopup="true" aria-expanded="false" aria-label="Aksi perusahaan {{ $company->name }}"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg></button>
                                <div id="{{ $menuId }}" class="dropdown-menu dropdown-menu-end workspace-table-action-menu" role="menu" hidden>
                                    @can('update', $company)
                                        <a class="dropdown-item" role="menuitem" href="{{ route('workspace.company.edit', $company) }}" title="{{ $integrated ? 'Field yang berasal dari Odoo tetap terkunci.' : '' }}">
                                            <span class="workspace-table-action-icon is-edit" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m14 5 5 5M4 20l4.2-.8L19 8.4 15.6 5 4.8 15.8 4 20Z" stroke-linecap="round" stroke-linejoin="round"/></svg></span>{{ $integrated ? 'Edit lokal' : 'Ubah' }}
                                        </a>
                                    @endcan
                                    @if(!$integrated)
                                        @can('delete', $company)
                                            <form method="POST" action="{{ route('workspace.company.destroy', $company) }}" data-confirm="Perusahaan ini akan dipindahkan ke arsip. Lanjutkan?" data-confirm-action="Arsipkan">
                                                @csrf @method('DELETE')<button class="dropdown-item text-danger" type="submit" role="menuitem"><span class="workspace-table-action-icon is-danger" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 7h16M9 7V4h6v3m3 0-.8 13H6.8L6 7m3.2 4v5m4-5v5" stroke-linecap="round" stroke-linejoin="round"/></svg></span>Arsipkan</button>
                                            </form>
                                        @endcan
                                    @endif
                                </div>
                            </div>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary py-5">Belum ada perusahaan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white workspace-list-pagination">@include('modules.company._company-pagination')</div>
</div>
