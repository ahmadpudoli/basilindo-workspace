@extends('layouts.app', ['title' => ($record ?? null) ? 'Ubah '.$label : 'Tambah '.$label])
@section('content')
@php($record = $record ?? null)
@php($isIntegrated = $record && ((bool) ($record->is_integrated ?? false) || filled($record->source_system ?? null)))
@php($isEdit = (bool) $record)
@php($projectLinkMode = old('project_link_mode', !empty($currentOpportunityId) ? 'opportunity' : 'manual'))
@php($primaryClientName = collect($clientCompanies ?? [])->firstWhere('id', $primaryClientCompanyId ?? null)?->name)
<div class="workspace-resource-form-page">
<div class="workspace-page-header-copy workspace-resource-page-header mb-4"><div class="text-uppercase text-secondary small fw-semibold mb-2">Project Management</div><h1 class="h3 mb-1">{{ $isEdit ? 'Ubah '.$label : 'Tambah '.$label }}</h1><p class="text-secondary mb-0">Lengkapi informasi {{ strtolower($label) }} berikut.</p></div>
@if($isIntegrated)<div class="alert alert-info">Field sumber Odoo dikunci. Hanya field lokal Workspace yang dapat diperbarui.</div>@endif
<form method="POST" action="{{ $isEdit ? route('workspace.pm.update', [$resource, $record->getKey()]) : route('workspace.pm.store', $resource) }}" class="card workspace-resource-form workspace-resource-form--compact" data-client-validation="project-management" data-pm-resource="{{ $resource }}" data-workspace-mobile-date-dialog novalidate>
    @csrf @if($isEdit) @method('PUT') @endif
    <div class="workspace-resource-form-heading"><div><div class="workspace-resource-form-eyebrow">{{ $isEdit ? 'PERBARUI DATA' : 'FORMULIR BARU' }}</div><h2>{{ $resource === 'projects' ? 'Informasi project' : 'Informasi '.strtolower($label) }}</h2><p>{{ $resource === 'projects' && ! $isEdit ? 'Nomor project akan dibuat otomatis saat disimpan.' : 'Lengkapi detail berikut dengan informasi yang benar.' }}</p></div>@if($resource === 'projects')<span class="workspace-resource-form-number-pill"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M9 4 7 20M17 4l-2 16M4 9h16M3 15h16" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>{{ $isEdit ? $record->project_number : 'Nomor otomatis' }}</span>@endif</div>
    <div class="card-body workspace-resource-form-body"><div class="row g-3">
        @if($resource === 'projects')
            @if($isIntegrated || ($relationshipsReadOnly ?? false))
                <input type="hidden" name="project_link_mode" value="manual"><input type="hidden" name="client_company_id" value="{{ $primaryClientCompanyId ?? '' }}">
                <div class="col-md-6"><div class="workspace-floating-field"><select id="pm-company" name="company_id" class="form-select @error('company_id') is-invalid @enderror" disabled><option value="{{ $record->company_id }}" selected>{{ $companies[$record->company_id] ?? $record->company?->name ?? 'Perusahaan project' }}</option></select><label for="pm-company" class="form-label">Perusahaan operasional *</label></div><input type="hidden" name="company_id" value="{{ $record->company_id }}"><div class="form-text">Perusahaan pemilik tidak dapat diubah setelah project dibuat.</div></div>
                <div class="col-12"><section class="workspace-project-link-readonly"><h3>Relasi client dan Pipeline</h3><p class="mb-1">{{ $isIntegrated ? 'Relasi project ini mengikuti data sumber Odoo.' : 'Relasi Pipeline project ini tidak dapat diubah dalam cakupan akses Anda.' }}</p><div><strong>Client:</strong> {{ $primaryClientName ?: 'Belum dipetakan' }}</div>@if($currentOpportunityName)<div><strong>Opportunity:</strong> {{ $currentOpportunityName }}</div>@endif</section></div>
            @else
                <fieldset class="col-12 workspace-project-link-switch" data-project-link-switch>
                    <legend class="form-label">Pilih sumber project</legend>
                    <div class="workspace-project-link-choices">
                        <label class="workspace-project-link-choice workspace-project-link-choice--manual"><input type="radio" class="form-check-input" name="project_link_mode" value="manual" @checked($projectLinkMode === 'manual')><span class="workspace-project-link-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="M4 7.5h16v12H4zM8 7.5V5h8v2.5M8 12h8M8 15.5h5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span class="workspace-project-link-copy"><strong>Project mandiri</strong><small>Atur perusahaan dan client sendiri</small></span></label>
                        <label class="workspace-project-link-choice workspace-project-link-choice--opportunity {{ collect($projectOpportunities ?? [])->isEmpty() ? 'is-unavailable' : '' }}"><input type="radio" class="form-check-input" name="project_link_mode" value="opportunity" @checked($projectLinkMode === 'opportunity') @disabled(collect($projectOpportunities ?? [])->isEmpty())><span class="workspace-project-link-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none"><path d="m12 3 2.2 5.1L20 9l-4.2 3.7 1.2 5.7-5-2.9-5 2.9 1.2-5.7L4 9l5.8-.9L12 3Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="m9.5 11.7 1.6 1.6 3.5-3.6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg></span><span class="workspace-project-link-copy"><strong>Dari Opportunity Won</strong><small>Ikuti perusahaan dan client Opportunity</small></span></label>
                    </div>
                    @error('project_link_mode')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @error('company_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @if(collect($projectOpportunities ?? [])->isEmpty())<div class="form-text">Belum ada Opportunity Won yang tersedia dengan client terpetakan dalam cakupan perusahaan ini.</div>@endif
                    <div class="workspace-project-link-panel workspace-project-link-manual-fields" data-project-link-manual @if($projectLinkMode !== 'manual') hidden @endif>
                        <div><div class="workspace-floating-field"><select id="pm-company" name="company_id" class="form-select @error('company_id') is-invalid @enderror" @disabled($isEdit) data-project-company-locked="{{ $isEdit ? 'true' : 'false' }}"><option value="">Pilih perusahaan operasional</option>@foreach($companies as $id => $name)<option value="{{ $id }}" @selected((string) old('company_id', $record->company_id ?? '') === (string) $id)>{{ $name }}</option>@endforeach</select><label for="pm-company" class="form-label">Perusahaan operasional *</label></div>@if($isEdit)<input type="hidden" name="company_id" value="{{ $record->company_id }}"><div class="form-text">Perusahaan pemilik tidak dapat diubah setelah project dibuat.</div>@endif</div>
                        <div class="workspace-floating-field workspace-project-client-picker" data-project-client-picker>
                            <select name="client_company_id" class="form-select d-none @error('client_company_id') is-invalid @enderror" data-project-client-select aria-hidden="true" tabindex="-1">
                                <option value="">Tanpa client</option>
                                @foreach($clientCompanies ?? [] as $clientCompany)
                                    <option value="{{ $clientCompany->getKey() }}" @selected((string) old('client_company_id', $primaryClientCompanyId ?? '') === (string) $clientCompany->getKey())>{{ $clientCompany->name }}</option>
                                @endforeach
                            </select>
                            <label for="pm-client-company-picker" class="form-label">Perusahaan client (opsional)</label>
                            <button id="pm-client-company-picker" type="button" class="workspace-project-client-trigger" data-project-client-trigger aria-label="Perusahaan client (opsional)" aria-haspopup="dialog" aria-expanded="false">
                                <span data-project-client-value>Tanpa client</span><span aria-hidden="true">⌄</span>
                            </button>
                            <div class="workspace-project-client-menu" data-project-client-menu hidden role="dialog" aria-label="Cari perusahaan client">
                                <input type="search" class="form-control form-control-sm" data-project-client-search placeholder="Cari client, scope, kontak, atau PIC" aria-label="Cari client, scope, kontak, atau PIC">
                                <div class="table-responsive">
                                    <table class="table table-sm mb-0"><thead><tr><th scope="col">Perusahaan client</th><th scope="col">Visibilitas scope</th><th scope="col">Kontak perusahaan</th><th scope="col">PIC</th></tr></thead>
                                        <tbody>
                                            <tr data-project-client-row data-project-client-name="tanpa client" data-project-client-scope="" data-project-client-contact="" data-project-client-pic=""><td><button type="button" data-project-client-option="">Tanpa client</button></td><td>—</td><td>—</td><td>—</td></tr>
                                            @foreach($clientCompanies ?? [] as $clientCompany)
                                                @php($clientPics = $clientCompanyPics[$clientCompany->getKey()] ?? [])
                                                @php($clientPicSearch = collect($clientPics)->flatten()->implode(' '))
                                                @php($clientContact = $clientCompanyContacts[$clientCompany->getKey()] ?? [])
                                                @php($clientScope = $clientCompany->operationalVisibility->isEmpty() ? 'Global' : $clientCompany->operationalVisibility->map(fn ($company) => trim($company->code.' '.$company->name))->implode(', '))
                                                @php($clientContactSearch = collect($clientContact)->implode(' '))
                                                <tr data-project-client-row data-project-client-name="{{ strtolower($clientCompany->name) }}" data-project-client-scope="{{ strtolower($clientScope) }}" data-project-client-contact="{{ strtolower($clientContactSearch) }}" data-project-client-pic="{{ strtolower($clientPicSearch) }}">
                                                    <td><button type="button" data-project-client-option="{{ $clientCompany->getKey() }}">{{ $clientCompany->name }}</button></td>
                                                    <td>
                                                        @if($clientCompany->operationalVisibility->isEmpty())<span class="workspace-project-client-global-scope">Global</span>@else
                                                            @foreach($clientCompany->operationalVisibility as $scopeCompany)<span class="workspace-project-client-scope-badge">{{ $scopeCompany->code ? $scopeCompany->code.' · '.$scopeCompany->name : $scopeCompany->name }}</span>@endforeach
                                                        @endif
                                                    </td>
                                                    <td>
                                                        <div class="workspace-project-client-contact"><strong>{{ $clientContact['email'] ?? '—' }}</strong><small>{{ $clientContact['phone'] ?? '—' }}</small></div>
                                                    </td>
                                                    <td>
                                                        @forelse($clientPics as $clientPic)
                                                            <div class="workspace-project-client-contact"><strong>{{ $clientPic['name'] ?: '—' }}</strong><small>{{ $clientPic['email'] ?: '—' }} · {{ $clientPic['phone'] ?: '—' }}</small></div>
                                                        @empty
                                                            —
                                                        @endforelse
                                                    </td>
                                                </tr>
                                            @endforeach
                                            <tr data-project-client-empty hidden><td colspan="4">Client tidak ditemukan.</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                        @error('client_company_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="workspace-project-link-panel mt-3" data-project-link-opportunity @if($projectLinkMode !== 'opportunity') hidden @endif>
                        <div class="workspace-floating-field workspace-project-opportunity-picker" data-project-opportunity-picker>
                            <select id="pm-crm-opportunity" name="crm_opportunity_id" class="form-select d-none @error('crm_opportunity_id') is-invalid @enderror" data-project-opportunity-select aria-hidden="true" tabindex="-1">
                                <option value="">Pilih Opportunity Won</option>
                                @foreach($projectOpportunities ?? [] as $opportunity)
                                    <option value="{{ $opportunity['id'] }}" data-project-company-id="{{ $opportunity['company_id'] }}" data-project-company-name="{{ $companies[$opportunity['company_id']] ?? $opportunity['company_id'] }}" data-client-company-id="{{ $opportunity['client_company_id'] }}" data-client-company-name="{{ $opportunity['client_company_name'] }}" @selected((string) old('crm_opportunity_id', $currentOpportunityId ?? '') === (string) $opportunity['id'])>{{ $opportunity['name'] }}{{ $opportunity['is_current'] ? ' · terhubung saat ini' : '' }}</option>
                                @endforeach
                            </select>
                            <label for="pm-crm-opportunity-picker" class="form-label">Opportunity Won</label>
                            <button id="pm-crm-opportunity-picker" type="button" class="workspace-project-client-trigger" data-project-opportunity-trigger aria-label="Pilih Opportunity Won" aria-haspopup="dialog" aria-expanded="false">
                                <span data-project-opportunity-value>Pilih Opportunity Won</span><span aria-hidden="true">▾</span>
                            </button>
                            <div class="workspace-project-opportunity-menu" data-project-opportunity-menu hidden role="dialog" aria-label="Pilih Opportunity Won">
                                <div class="workspace-project-opportunity-dialog-heading"><strong>Pilih Opportunity Won</strong><button type="button" class="btn btn-sm" data-project-opportunity-close aria-label="Tutup dialog">×</button></div>
                                <input type="search" class="form-control form-control-sm" data-project-opportunity-search placeholder="Cari opportunity, status, client, kontak, atau perusahaan pemilik" aria-label="Cari opportunity Won">
                                <div class="table-responsive">
                                    <table class="table table-sm align-middle mb-0"><thead><tr><th>Opportunity</th><th>Status</th><th>Client</th><th>Kontak</th><th>Perusahaan pemilik</th><th class="text-end">Pilih</th></tr></thead><tbody>
                                        @foreach($projectOpportunities ?? [] as $opportunity)
                                            @php($opportunityOwner = $companies[$opportunity['company_id']] ?? $opportunity['company_id'])
                                            @php($opportunitySearch = implode(' ', [$opportunity['name'], $opportunity['status'], $opportunity['client_company_name'], $opportunity['contact_name'] ?? '', $opportunityOwner, $opportunity['won_at'] ?? '', $opportunity['stage'] ?? '', $opportunity['closing_status'] ?? '']))
                                            <tr data-project-opportunity-row data-project-opportunity-search="{{ strtolower($opportunitySearch) }}">
                                                <td class="fw-semibold">{{ $opportunity['name'] }}{{ $opportunity['is_current'] ? ' · terhubung saat ini' : '' }}</td>
                                                <td class="text-nowrap"><span class="badge rounded-pill {{ $opportunity['status'] === 'Won' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $opportunity['status'] }}</span>@if($opportunity['stage']) <span class="badge rounded-pill text-bg-light">Stage: {{ $opportunity['stage'] }}</span>@endif @if($opportunity['closing_status'])<span class="badge rounded-pill text-bg-secondary">Closing: {{ $opportunity['closing_status'] }}</span>@endif @if($opportunity['won_at']) <span class="badge rounded-pill text-bg-light">{{ $opportunity['won_at'] }}</span>@endif</td>
                                                <td>{{ $opportunity['client_company_name'] }}</td>
                                                <td>{{ $opportunity['contact_name'] ?: '—' }}</td>
                                                <td>{{ $opportunityOwner }}</td>
                                                <td class="text-end"><button type="button" class="btn btn-sm btn-outline-primary" data-project-opportunity-option="{{ $opportunity['id'] }}">Pilih</button></td>
                                            </tr>
                                        @endforeach
                                        <tr data-project-opportunity-empty hidden><td colspan="6" class="text-center text-secondary py-3">Opportunity Won tidak ditemukan.</td></tr>
                                    </tbody></table>
                                </div>
                            </div>
                        </div>
                        @error('crm_opportunity_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <div class="workspace-project-link-client-summary" data-project-opportunity-company-summary aria-live="polite"></div>
                        <div class="workspace-project-link-client-summary" data-project-link-client-summary aria-live="polite"></div>
                    </div>
                </fieldset>
            @endif
            <div class="col-md-6"><div class="workspace-floating-field"><input id="pm-name" name="name" value="{{ old('name', $record->name ?? '') }}" class="form-control @error('name') is-invalid @enderror" maxlength="255" @readonly($isIntegrated)><label for="pm-name" class="form-label">Nama project *</label></div>@error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
            <div class="col-md-6"><div class="workspace-floating-field"><input id="pm-prefix" name="ticket_prefix" value="{{ old('ticket_prefix', $record->ticket_prefix ?? '') }}" class="form-control @error('ticket_prefix') is-invalid @enderror" maxlength="20"><label for="pm-prefix" class="form-label">Prefix kode tugas</label></div>@error('ticket_prefix')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
            @include('modules.project-management._resource-field', ['name' => 'color', 'label' => 'Warna project', 'type' => 'color', 'value' => $record->color ?? '#0d6efd', 'class' => 'col-md-6'])
            @include('modules.project-management._resource-field', ['name' => 'start_date', 'label' => 'Tanggal mulai', 'type' => 'date', 'value' => $record->start_date ?? null, 'class' => 'col-md-6'])
            @include('modules.project-management._resource-field', ['name' => 'end_date', 'label' => 'Tanggal selesai', 'type' => 'date', 'value' => $record->end_date ?? null, 'class' => 'col-md-6'])
            @include('modules.project-management._resource-field', ['name' => 'description', 'label' => 'Deskripsi', 'type' => 'textarea', 'value' => $record->description ?? '', 'class' => 'col-12', 'rows' => 4])
        @elseif(in_array($resource, ['tickets', 'notes'], true))
            <div class="col-md-6">
                @if($isEdit)
                    <div class="workspace-floating-field">
                        <select id="pm-project" class="form-select" disabled aria-disabled="true">
                            <option selected>{{ $record->project?->name ?? 'Project tersimpan' }}</option>
                        </select>
                        <input type="hidden" name="project_id" value="{{ $record->project_id }}">
                        <label for="pm-project" class="form-label">Project *</label>
                    </div>
                    <div class="form-text">Project tidak dapat diubah setelah {{ $resource === 'tickets' ? 'tugas' : 'catatan' }} dibuat.</div>
                @else
                <div class="workspace-floating-field">
                    <div id="pm-project" class="workspace-dropdown-multiselect dropdown" data-searchable-dropdown data-single-select="true" data-dropdown-empty-label="Pilih project" data-workspace-searchable-dialog>
                        <button type="button" class="form-select text-start workspace-dropdown-trigger @error('project_id') is-invalid @enderror" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-labelledby="pm-project-label"><span data-dropdown-label>Pilih project</span></button>
                        <div class="dropdown-menu workspace-dropdown-menu workspace-project-picker-menu p-2">
                            <div class="workspace-searchable-dialog-heading"><strong id="pm-project-dialog-title">Pilih project</strong><button type="button" class="workspace-searchable-dialog-close" data-workspace-searchable-dialog-close aria-label="Tutup pilihan project">Tutup</button></div>
                            <input type="search" class="form-control form-control-sm mb-2" placeholder="Cari project, perusahaan, atau client..." data-dropdown-search>
                            <div class="table-responsive workspace-project-picker-table-wrap"><table class="table workspace-data-table workspace-project-picker-table align-middle mb-0"><thead><tr><th>Project</th><th>Perusahaan operasional</th><th>Client</th></tr></thead><tbody>
                                @forelse($projects as $id => $project)
                                    @php($primaryClientParty = $project->parties->firstWhere('is_primary', true) ?? $project->parties->first())
                                    <tr class="workspace-project-picker-option" data-dropdown-option><td><label class="workspace-project-picker-choice"><input type="radio" name="project_id" value="{{ $id }}" aria-label="Pilih {{ $project->name }}, perusahaan {{ $project->company?->name ?? 'belum diatur' }}, client {{ $primaryClientParty?->company?->name ?? 'belum diatur' }}" data-dropdown-item data-dropdown-value="{{ $project->name }}" @checked((string) old('project_id', $record->project_id ?? '') === (string) $id)><span>{{ $project->name }}</span></label></td><td>{{ $project->company?->name ?? '—' }}</td><td>{{ $primaryClientParty?->company?->name ?? '—' }}</td></tr>
                                @empty
                                    <tr><td colspan="3" class="text-center text-secondary py-3">Belum ada project yang dapat dipilih.</td></tr>
                                @endforelse
                            </tbody></table></div>
                        </div>
                    </div>
                    <label id="pm-project-label" class="form-label">Project *</label>
                </div>
                @error('project_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                @endif
            </div>
            @if($resource === 'tickets')
                @php($selectedAssigneeIds = collect(old('assignees', $record?->assignees?->pluck('id')->all() ?? []))->map(fn ($id) => (string) $id)->all())
                @include('modules.project-management._resource-field', ['name' => 'name', 'label' => 'Nama tugas', 'value' => $record->name ?? '', 'class' => 'col-md-6', 'required' => true, 'maxlength' => 255])
                <div class="col-md-6"><div class="workspace-floating-field"><select id="pm-status" name="ticket_status_id" class="form-select @error('ticket_status_id') is-invalid @enderror"><option value="">Pilih status</option>@foreach($statuses as $id => $name)<option value="{{ $id }}" @selected((string) old('ticket_status_id', $record->ticket_status_id ?? '') === (string) $id)>{{ $name }}</option>@endforeach</select><label for="pm-status" class="form-label">Status</label></div>@error('ticket_status_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                <div class="col-md-6"><div class="workspace-floating-field"><select id="pm-priority" name="priority_id" class="form-select @error('priority_id') is-invalid @enderror"><option value="">Pilih prioritas</option>@foreach($priorities as $id => $name)<option value="{{ $id }}" @selected((string) old('priority_id', $record->priority_id ?? '') === (string) $id)>{{ $name }}</option>@endforeach</select><label for="pm-priority" class="form-label">Prioritas</label></div>@error('priority_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                @include('modules.project-management._resource-field', ['name' => 'start_date', 'label' => 'Tanggal mulai', 'type' => 'date', 'value' => $record->start_date ?? null, 'class' => 'col-md-6'])
                @include('modules.project-management._resource-field', ['name' => 'due_date', 'label' => 'Tenggat', 'type' => 'date', 'value' => $record->due_date ?? null, 'class' => 'col-md-6'])
                <div class="col-md-6"><div class="workspace-floating-field"><div id="pm-assignees" class="workspace-dropdown-multiselect dropdown" data-searchable-dropdown data-dropdown-summary="count" data-dropdown-empty-label="Pilih penanggung jawab" data-workspace-searchable-dialog><button type="button" class="form-select text-start workspace-dropdown-trigger @error('assignees') is-invalid @enderror" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-labelledby="pm-assignees-label"><span data-dropdown-label>Pilih penanggung jawab</span></button><div class="dropdown-menu workspace-dropdown-menu p-2"><div class="workspace-searchable-dialog-heading"><strong id="pm-assignees-dialog-title">Pilih penanggung jawab</strong><button type="button" class="workspace-searchable-dialog-close" data-workspace-searchable-dialog-close aria-label="Tutup pilihan penanggung jawab">Tutup</button></div><input type="search" class="form-control form-control-sm mb-2" placeholder="Cari pengguna..." data-dropdown-search><div class="workspace-dropdown-options">@forelse($users as $id => $user)<label class="workspace-dropdown-option" data-dropdown-option><input type="checkbox" name="assignees[]" value="{{ $id }}" data-dropdown-item data-dropdown-value="{{ $user->name }}" @checked(in_array((string) $id, $selectedAssigneeIds, true))><span><strong>{{ $user->name }}</strong><small>{{ $user->email }}</small></span></label>@empty<div class="text-secondary small p-2">Belum ada pengguna yang dapat dipilih.</div>@endforelse</div></div></div><label id="pm-assignees-label" class="form-label">Penanggung jawab</label></div>@error('assignees')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror<div class="form-text">Pilih satu atau beberapa pengguna.</div></div>
            @else
                @include('modules.project-management._resource-field', ['name' => 'title', 'label' => 'Judul catatan', 'value' => $record->title ?? '', 'class' => 'col-md-6', 'required' => true, 'maxlength' => 255])
                @include('modules.project-management._resource-field', ['name' => 'note_date', 'label' => 'Tanggal catatan', 'type' => 'date', 'value' => $record->note_date ?? null, 'class' => 'col-md-6'])
                @include('modules.project-management._resource-field', ['name' => 'content', 'label' => 'Isi catatan', 'type' => 'textarea', 'value' => $record->content ?? '', 'class' => 'col-12', 'required' => true, 'rows' => 6])
            @endif
            @if($resource === 'tickets')@include('modules.project-management._resource-field', ['name' => 'description', 'label' => 'Deskripsi tugas', 'type' => 'textarea', 'value' => $record->description ?? '', 'class' => 'col-12', 'rows' => 5])@endif
        @elseif($resource === 'comments')
            <div class="col-md-12">
                <div class="workspace-floating-field">
                    <div id="pm-ticket" class="workspace-dropdown-multiselect dropdown" data-searchable-dropdown data-single-select="true" data-dropdown-empty-label="Pilih tugas" data-workspace-searchable-dialog>
                        <button type="button" class="form-select text-start workspace-dropdown-trigger @error('ticket_id') is-invalid @enderror" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-labelledby="pm-ticket-label"><span data-dropdown-label>Pilih tugas</span></button>
                        <div class="dropdown-menu workspace-dropdown-menu workspace-ticket-picker-menu p-2">
                            <div class="workspace-searchable-dialog-heading"><strong id="pm-ticket-dialog-title">Pilih tugas</strong><button type="button" class="workspace-searchable-dialog-close" data-workspace-searchable-dialog-close aria-label="Tutup pilihan tugas">Tutup</button></div>
                            <input type="search" class="form-control form-control-sm mb-2" placeholder="Cari tugas, status, prioritas, project, perusahaan, atau client..." data-dropdown-search>
                            <div class="table-responsive workspace-ticket-picker-table-wrap"><table class="table workspace-data-table workspace-data-table--ticket-picker align-middle mb-0"><thead><tr><th>Nama tugas</th><th>Pembuat</th><th>Status tugas</th><th>Prioritas</th><th>Project</th><th>Perusahaan</th><th>Client</th></tr></thead><tbody>
                                @forelse($tickets as $ticket)
                                    @php($primaryClientParty = $ticket->project?->parties->firstWhere('is_primary', true) ?? $ticket->project?->parties->first())
                                    <tr data-dropdown-option><td><label class="workspace-project-picker-choice"><input type="radio" name="ticket_id" value="{{ $ticket->getKey() }}" data-dropdown-item data-dropdown-value="{{ $ticket->name }}" aria-label="Pilih tugas {{ $ticket->name }}" required @checked((string) old('ticket_id', $record->ticket_id ?? '') === (string) $ticket->getKey())><span>{{ $ticket->name }}</span></label></td><td>{{ $ticket->creator?->name ?: '—' }}</td><td>@include('modules.project-management._ticket-status-badge', ['status' => $ticket->status, 'emptyLabel' => 'Tanpa status'])</td><td>{{ $ticket->priority?->name ?: '—' }}</td><td>{{ $ticket->project?->name ?: '—' }}</td><td>{{ $ticket->project?->company?->name ?: '—' }}</td><td>{{ $primaryClientParty?->company?->name ?: '—' }}</td></tr>
                                @empty
                                    <tr><td colspan="7" class="text-center text-secondary py-3">{{ $record ? 'Tidak ada tugas lain yang ditugaskan kepada Anda.' : 'Belum ada tugas yang ditugaskan kepada Anda.' }}</td></tr>
                                @endforelse
                            </tbody></table></div>
                        </div>
                    </div>
                    <label id="pm-ticket-label" class="form-label">Tugas *</label>
                </div>
                @error('ticket_id')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
            </div>
            @include('modules.project-management._resource-field', ['name' => 'comment', 'label' => 'Komentar', 'type' => 'textarea', 'value' => $record->comment ?? '', 'class' => 'col-12', 'required' => true, 'rows' => 6])
        @else
            @include('modules.project-management._resource-field', ['name' => 'name', 'label' => $resource === 'statuses' ? 'Nama status' : 'Nama prioritas', 'value' => $record->name ?? '', 'class' => 'col-md-6', 'required' => true, 'maxlength' => 100])
            @include('modules.project-management._resource-field', ['name' => 'color', 'label' => 'Warna', 'type' => 'color', 'value' => $record->color ?? '#0d6efd', 'class' => 'col-md-6'])
            @include('modules.project-management._resource-field', ['name' => 'sort_order', 'label' => 'Urutan tampil', 'type' => 'number', 'value' => $record->sort_order ?? 0, 'class' => 'col-md-6', 'min' => 0, 'max' => 9999])
            @if($resource === 'statuses')<div class="col-md-6"><div class="form-check"><input type="hidden" name="is_completed" value="0"><input id="pm-status-complete" type="checkbox" class="form-check-input" name="is_completed" value="1" @checked(old('is_completed', $record->is_completed ?? false))><label for="pm-status-complete" class="form-check-label">Menandai tugas selesai</label></div></div>@endif
        @endif
    </div></div>
    <div class="workspace-submit-actions"><a href="{{ route('workspace.pm.resource', $resource) }}" class="workspace-submit-action workspace-submit-action--cancel"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m14 5-7 7 7 7M7 12h13"/></svg><span>Batal</span></a><button type="submit" class="workspace-submit-action workspace-submit-action--primary"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 4h12l3 3v13H4V4h1Zm3 0v6h8V4M8 20v-7h8v7" stroke-linejoin="round"/></svg><span>Simpan</span></button></div>
</form>
</div>
@endsection
