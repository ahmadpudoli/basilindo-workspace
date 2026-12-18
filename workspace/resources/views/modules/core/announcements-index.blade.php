@extends('layouts.app', ['title' => 'Pengumuman'])

@section('content')
    <div class="mb-4">
        <div class="workspace-page-header-with-action">
            <div class="workspace-page-header-copy">
                <div class="text-uppercase text-secondary small fw-semibold mb-2">Core &amp; Pengaturan</div>
                <h1 class="h3 mb-1">Pengumuman</h1>
                <p class="text-secondary mb-0">Buat informasi terjadwal untuk pengguna Workspace dan modul terkait.</p>
            </div>
            @can('create_announcements')
            <a href="{{ route('workspace.settings.announcements.create') }}" class="workspace-primary-action workspace-primary-action--compact">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-white bg-opacity-25 p-1">
                    <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                </span>
                <span>Buat Baru</span>
            </a>
            @endcan
        </div>
    </div>

    <div data-workspace-ajax-table data-table-key="announcements">
        <form method="GET" action="{{ route('workspace.settings.announcements') }}" class="workspace-list-filter-form mb-3" data-workspace-ajax-filter>
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="direction" value="{{ $direction }}">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-md-5">
                    <div class="workspace-floating-field">
                        <input class="form-control" type="search" name="search" value="{{ request('search') }}" placeholder=" " maxlength="120">
                        <label class="form-label">Cari judul atau isi</label>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="workspace-floating-field">
                        <select class="form-select" name="status">
                            <option value="">Semua status</option>
                            @foreach(['draft' => 'Draft', 'published' => 'Terbit', 'archived' => 'Arsip'] as $key => $label)
                                <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <label class="form-label">Status</label>
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <div class="workspace-floating-field">
                        <select class="form-select" name="per_page">
                            @foreach([10, 25, 50, 100] as $count)
                                <option value="{{ $count }}" @selected($perPage === $count)>{{ $count }}</option>
                            @endforeach
                        </select>
                        <label class="form-label">Baris per halaman</label>
                    </div>
                </div>
                <div class="col-12 col-md-2">
                    <div class="workspace-filter-actions">
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('workspace.settings.announcements', ['per_page' => 10, 'sort' => 'starts_at', 'direction' => 'desc']) }}" data-workspace-ajax-reset>Reset</a>
                        <button class="btn btn-sm btn-primary workspace-filter-apply" type="submit">Terapkan</button>
                    </div>
                </div>
            </div>
            <div class="alert alert-danger d-none mt-3 mb-0" role="alert" data-workspace-ajax-error></div>
        </form>
        <div class="workspace-table-card" data-workspace-ajax-table-container data-table-owner="announcements" data-workspace-table-view-root data-workspace-table-view-storage="workspace.core.announcements.layout">
            @include('modules.core.announcements-table-ajax')
        </div>
    </div>
@endsection
