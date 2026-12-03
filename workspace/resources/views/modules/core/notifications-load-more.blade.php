@extends('layouts.app', ['title' => 'Notifikasi'])

@section('content')
    <div class="d-flex justify-content-between align-items-end gap-3 mb-4">
        <div>
            <div class="text-uppercase text-secondary small fw-semibold mb-2">Workspace</div>
            <h1 class="h3 mb-1">Notifikasi</h1>
            <p class="text-secondary mb-0">Daftar informasi dan perubahan yang berkaitan dengan pekerjaan Anda.</p>
        </div>
        <form method="POST" action="{{ route('workspace.notifications.read-all') }}">@csrf<button class="btn btn-outline-primary" type="submit">Tandai semua dibaca</button></form>
    </div>

    <form method="GET" class="card border-0 shadow-sm mb-3 workspace-list-filter-form">
        <div class="card-body">
            <div class="row g-3 align-items-end">
                <div class="col-lg-5"><label class="form-label" for="notification-search">Pencarian</label><input id="notification-search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari judul atau pesan"></div>
                <div class="col-lg-3"><label class="form-label" for="notification-read-filter">Status</label><select id="notification-read-filter" name="read" class="form-select"><option value="">Semua status</option><option value="unread" @selected($read === 'unread')>Belum dibaca</option><option value="read" @selected($read === 'read')>Sudah dibaca</option></select></div>
                <div class="col-lg-2"><label class="form-label" for="notification-page-size">Baris per muat</label><select id="notification-page-size" name="limit" class="form-select"><option value="10" @selected($perPage === 10)>10</option><option value="20" @selected($perPage === 20)>20</option><option value="25" @selected($perPage === 25)>25</option><option value="50" @selected($perPage === 50)>50</option><option value="100" @selected($perPage === 100)>100</option></select></div>
                <div class="col-lg-2 d-flex gap-2"><a href="{{ route('workspace.notifications') }}" class="btn btn-outline-secondary flex-fill">Reset</a><button class="btn btn-primary flex-fill">Terapkan</button></div>
            </div>
        </div>
    </form>

    <div class="card border-0 shadow-sm" data-notification-feed data-next-url="{{ $notifications->nextPageUrl() }}" data-has-more="{{ $notifications->hasMorePages() ? '1' : '0' }}">
        <div class="list-group list-group-flush" data-notification-items>@include('modules.core.partials.notification-items', ['notifications' => $notifications])</div>
        <div class="workspace-notification-load-more" data-notification-load-more @if(!$notifications->hasMorePages()) hidden @endif>
            <span class="workspace-notification-load-status" data-notification-load-status aria-live="polite">Gulir ke bawah atau tekan tombol untuk memuat notifikasi berikutnya.</span>
            <button class="btn btn-primary btn-sm" type="button" data-notification-load-button aria-label="Muat notifikasi berikutnya">Muat notifikasi lainnya</button>
        </div>
        <noscript><div class="card-footer bg-white workspace-list-pagination">{{ $notifications->onEachSide(1)->links() }}</div></noscript>
    </div>
@endsection
