@php($counterScopes = ['yearly' => 'Tahunan', 'monthly' => 'Bulanan', 'daily' => 'Harian', 'global' => 'Global'])
@php($sortLink = fn ($column) => request()->fullUrlWithQuery(['sort' => $column, 'direction' => $sort === $column && $direction === 'asc' ? 'desc' : 'asc', 'page' => null]))
<div class="d-flex justify-content-end align-items-center gap-2 px-3 pt-3" data-workspace-table-view-root data-workspace-table-view-storage="workspace.core.numbering-rules.layout">
        <span class="small text-secondary">Tampilan</span>
        <div class="workspace-table-view-toggle" role="group" aria-label="Tampilan tabel">
            <button type="button" class="btn btn-sm btn-outline-primary active" data-workspace-table-view="table" aria-pressed="true">Tabel</button>
            <button type="button" class="btn btn-sm btn-outline-primary" data-workspace-table-view="card" aria-pressed="false">Kartu</button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0 workspace-data-table numbering-rules-table" style="--workspace-table-min-width: 980px">
            <thead><tr>
                @foreach(['company_id' => 'Perusahaan', 'form_key' => 'Form', 'format' => 'Format', 'counter_scope' => 'Counter', 'is_active' => 'Status'] as $column => $label)
                    <th><a href="{{ $sortLink($column) }}" class="workspace-sort-link text-decoration-none text-reset" data-workspace-ajax-sort>{{ $label }} @if($sort === $column)<span aria-hidden="true">{{ $direction === 'asc' ? '↑' : '↓' }}</span><span class="visually-hidden">urut {{ $direction === 'asc' ? 'naik' : 'turun' }}</span>@endif</a></th>
                @endforeach
                <th>Counter terakhir</th><th class="text-end">Aksi</th>
            </tr></thead>
            <tbody>
            @forelse($rules as $rule)
                <tr data-numbering-rule-row>
                    <td data-label="Perusahaan">{{ $rule->company?->name }}</td>
                    <td data-label="Form"><strong>{{ $rule->name }}</strong><br><code>{{ $rule->form_key }}</code></td>
                    <td data-label="Format"><code>{{ $rule->format }}</code></td>
                    <td data-label="Counter">{{ $counterScopes[$rule->counter_scope] ?? $rule->counter_scope }}</td>
                    <td data-label="Status"><span class="badge {{ $rule->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $rule->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td data-label="Counter terakhir">{{ max(0, (int) $rule->next_number - 1) }}</td>
                    <td data-label="Aksi" class="text-end">
                        @if(auth()->user()->hasRole('super_admin') || auth()->user()->can('update_numbering_rules'))
                            @php($menuId = 'numbering-rule-actions-'.$rule->getKey())
                            <div class="workspace-table-action">
                                <button class="btn workspace-table-action-toggle" type="button" data-workspace-table-action-toggle data-menu-id="{{ $menuId }}" aria-controls="{{ $menuId }}" aria-haspopup="true" aria-expanded="false" aria-label="Aksi {{ $rule->name }}"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg></button>
                                <div id="{{ $menuId }}" class="dropdown-menu dropdown-menu-end workspace-table-action-menu" role="menu" hidden>
                                    <a href="{{ request()->fullUrlWithQuery(['edit' => $rule->id, 'partial' => null, 'table' => null]) }}" class="dropdown-item" role="menuitem"><span class="workspace-table-action-icon text-primary"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/></svg></span>Edit</a>
                                    <form method="POST" action="{{ route('workspace.core.numbering-rules.update', $rule) }}" class="m-0">@csrf @method('PUT')<input type="hidden" name="name" value="{{ $rule->name }}"><input type="hidden" name="format" value="{{ $rule->format }}"><input type="hidden" name="counter_scope" value="{{ $rule->counter_scope }}"><input type="hidden" name="is_active" value="{{ $rule->is_active ? 0 : 1 }}"><button class="dropdown-item" type="submit" role="menuitem"><span class="workspace-table-action-icon {{ $rule->is_active ? 'text-warning' : 'text-success' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3v9"/><path d="M7 6.5a8 8 0 1 0 10 0"/></svg></span>{{ $rule->is_active ? 'Nonaktifkan' : 'Aktifkan' }}</button></form>
                                </div>
                            </div>
                        @else<span class="text-secondary">—</span>@endif
                    </td>
                </tr>
            @empty<tr><td colspan="7" class="text-center text-secondary py-4">Belum ada master penomoran.</td></tr>@endforelse
            </tbody>
        </table>
    </div>
    <div class="workspace-list-pagination d-flex justify-content-between align-items-center flex-wrap gap-2"><span class="small text-secondary">Menampilkan {{ $rules->firstItem() ?? 0 }}–{{ $rules->lastItem() ?? 0 }} dari {{ $rules->total() }} data</span>{{ $rules->onEachSide(1)->links() }}</div>
