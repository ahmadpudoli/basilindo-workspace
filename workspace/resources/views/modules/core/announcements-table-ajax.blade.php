@php($sortUrl = fn (string $column) => request()->fullUrlWithQuery(['sort' => $column, 'direction' => $sort === $column && $direction === 'asc' ? 'desc' : 'asc', 'page' => 1]))
<div class="announcement-table-content">
    <div class="d-flex justify-content-end align-items-center gap-2 px-3 pt-3">
        <span class="small text-secondary">Tampilan</span>
        <div class="workspace-table-view-toggle" role="group" aria-label="Tampilan tabel"><button type="button" class="btn btn-sm btn-outline-primary active" data-workspace-table-view="table" aria-pressed="true">Tabel</button><button type="button" class="btn btn-sm btn-outline-primary" data-workspace-table-view="card" aria-pressed="false">Kartu</button></div>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0 workspace-data-table workspace-announcements-admin-table" style="--workspace-table-min-width: 1180px">
            <thead><tr>
                @foreach(['title' => 'Pengumuman', 'priority' => 'Prioritas', 'status' => 'Status', 'starts_at' => 'Mulai tayang', 'ends_at' => 'Berakhir'] as $column => $label)
                    <th><a href="{{ $sortUrl($column) }}" class="workspace-sort-link text-decoration-none" data-workspace-ajax-sort>{{ $label }} <span aria-hidden="true">{{ $sort === $column ? ($direction === 'asc' ? '↑' : '↓') : '↕' }}</span></a></th>
                @endforeach
                <th>Sasaran</th><th class="text-end">Aksi</th>
            </tr></thead>
            <tbody>
            @forelse($announcements as $announcement)
                <tr data-admin-announcement-row>
                    <td data-label="Pengumuman"><strong>{{ $announcement->title }}</strong><div class="small text-secondary">{{ \Illuminate\Support\Str::limit(strip_tags($announcement->body), 100) }}</div></td>
                    <td data-label="Prioritas"><span class="badge {{ $announcement->priority === 'important' ? 'text-bg-warning' : 'text-bg-light' }}">{{ $announcement->priority === 'important' ? 'Penting' : 'Normal' }}</span></td>
                    <td data-label="Status"><span class="badge {{ ['draft' => 'text-bg-secondary', 'published' => 'text-bg-success', 'archived' => 'text-bg-dark'][$announcement->status] }}">{{ ['draft' => 'Draft', 'published' => 'Terbit', 'archived' => 'Arsip'][$announcement->status] }}</span></td>
                    <td data-label="Mulai tayang">{{ $announcement->starts_at->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                    <td data-label="Berakhir">{{ $announcement->ends_at?->timezone(config('app.timezone'))->format('d/m/Y H:i') ?? 'Tanpa batas' }}</td>
                    <td data-label="Sasaran">{{ $audienceLabels[$announcement->id] ?? 'Semua pengguna' }}</td>
                    <td data-label="Aksi" class="text-end">
                        @if(auth()->user()->can('update_announcements') || (auth()->user()->can('delete_announcements') && $announcement->status !== 'archived'))
                            @php($menuId = 'announcement-action-menu-'.$announcement->getKey())
                            <div class="workspace-table-action">
                                <button class="btn workspace-table-action-toggle" type="button" data-workspace-table-action-toggle data-menu-id="{{ $menuId }}" aria-controls="{{ $menuId }}" aria-haspopup="true" aria-expanded="false" aria-label="Aksi pengumuman {{ $announcement->title }}"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg></button>
                                <div id="{{ $menuId }}" class="dropdown-menu dropdown-menu-end workspace-table-action-menu" role="menu" hidden>
                                    @can('update_announcements')<a href="{{ route('workspace.settings.announcements.edit', $announcement) }}" class="dropdown-item" role="menuitem"><span class="workspace-table-action-icon is-edit"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m14 5 5 5M4 20l4.2-.8L19 8.4 15.6 5 4.8 15.8 4 20Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Ubah</span></a>@endcan
                                    @if($announcement->status !== 'archived')@can('delete_announcements')<form method="POST" action="{{ route('workspace.settings.announcements.archive', $announcement) }}" data-confirm="Arsipkan pengumuman ini?" data-confirm-action="Arsipkan pengumuman">@csrf @method('PATCH')<button class="dropdown-item" type="submit" role="menuitem"><span class="workspace-table-action-icon is-danger"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 7h16m-10 4v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6l1 3" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span>Arsipkan</span></button></form>@endcan @endif
                                </div>
                            </div>
                        @else<span class="text-secondary">—</span>@endif
                    </td>
                </tr>
            @empty<tr><td colspan="7"><div class="workspace-table-empty"><strong>Belum ada pengumuman.</strong><span>Buat pengumuman pertama atau ubah filter.</span></div></td></tr>@endforelse
            </tbody>
        </table>
    </div>
    <div class="workspace-list-pagination d-flex justify-content-between align-items-center flex-wrap gap-2"><span class="small text-secondary">Menampilkan {{ $announcements->firstItem() ?? 0 }}–{{ $announcements->lastItem() ?? 0 }} dari {{ $announcements->total() }} pengumuman</span>{{ $announcements->onEachSide(1)->links() }}</div>
</div>
