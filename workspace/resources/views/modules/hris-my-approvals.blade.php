@extends('layouts.app', ['title' => 'Persetujuan Saya'])

@section('content')
<div class="mb-4">
    <div class="text-uppercase text-secondary small fw-semibold mb-2">HRIS · Persetujuan</div>
    <h1 class="h3 mb-1">Persetujuan Saya</h1>
    <p class="text-secondary mb-0">Pengajuan yang sedang menunggu tindakan atau pernah Anda tangani dalam scope perusahaan Anda.</p>
</div>

<div data-workspace-ajax-table data-table-key="hris-my-approvals">
    <form method="GET" action="{{ route('workspace.hris.my-approvals') }}" class="workspace-list-filter-form workspace-my-approvals-filter mb-3" data-workspace-ajax-filter>
        <input type="hidden" name="tab" value="{{ $tab }}">
        <input type="hidden" name="sort" value="{{ $sort }}">
        <input type="hidden" name="direction" value="{{ $direction }}">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-md-6 col-xl-3"><div class="workspace-floating-field"><input id="my-approvals-search" name="q" value="{{ $search }}" type="search" class="form-control" placeholder=" " maxlength="120"><label class="form-label" for="my-approvals-search">Cari nama, NIP, atau nomor pengajuan</label></div></div>
            <div class="col-12 col-md-6 col-xl-4">
                <div class="workspace-date-range" data-workspace-date-range data-period="{{ $period }}" data-start="{{ $periodFrom }}" data-end="{{ $periodTo }}">
                    <div class="workspace-floating-field">
                        <input id="my-approvals-range-trigger" class="form-control" type="text" value="{{ \Illuminate\Support\Carbon::parse($periodFrom)->format('d/m/Y') }} - {{ \Illuminate\Support\Carbon::parse($periodTo)->format('d/m/Y') }}" placeholder=" " readonly autocomplete="off" data-workspace-date-range-trigger aria-haspopup="dialog" aria-expanded="false" aria-label="Rentang Tanggal">
                        <label class="form-label" for="my-approvals-range-trigger">Rentang Tanggal</label>
                    </div>
                    <input type="hidden" name="period" value="{{ $period }}" data-workspace-date-range-period>
                    <input type="hidden" name="from" value="{{ $periodFrom }}" data-workspace-date-range-start>
                    <input type="hidden" name="to" value="{{ $periodTo }}" data-workspace-date-range-end>
                </div>
            </div>
            <div class="col-6 col-md-3 col-xl-2"><div class="workspace-floating-field"><select id="my-approvals-limit" name="limit" class="form-select" aria-label="Jumlah baris per halaman">@foreach([10,25,50,100] as $limit)<option value="{{ $limit }}" @selected($perPage === $limit)>{{ $limit }}</option>@endforeach</select><label class="form-label" for="my-approvals-limit">Tampilan</label></div></div>
            <div class="col-6 col-md-3 col-xl-3"><div class="workspace-filter-actions"><a href="{{ route('workspace.hris.my-approvals', ['tab' => $tab, 'period' => 'month', 'from' => $periodFrom, 'to' => $periodTo, 'limit' => 10, 'sort' => 'created_at', 'direction' => 'desc']) }}" class="btn btn-sm btn-outline-secondary" data-workspace-ajax-reset>Reset</a><button class="btn btn-sm btn-primary" type="submit">Terapkan</button></div></div>
        </div>
        <div class="alert alert-danger d-none mt-3 mb-0" role="alert" data-workspace-ajax-error></div>
    </form>

    <div data-workspace-ajax-table-container data-table-owner="hris-my-approvals">@include('modules.partials.hris-my-approvals-content')</div>
</div>
@endsection
