@extends('layouts.app', ['title' => $project->name])
@section('content')
<div class="pm-page-heading d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4"><div><a href="{{ route('workspace.pm.resource', 'projects') }}" class="text-decoration-none">Semua project</a><h1 class="mt-2">{{ $project->name }}</h1><p><span class="workspace-project-number-label">{{ $project->project_number }}</span> · {{ $project->company?->name ?: 'Tanpa perusahaan' }} · {{ $project->description }}</p></div>@can('update', $project)<a href="{{ route('workspace.pm.edit', ['projects', $project->getKey()]) }}" class="btn btn-outline-primary">Ubah project</a>@endcan</div>
<div class="row g-4"><div class="col-lg-8">
    <div class="workspace-table-card mb-4"><div class="p-3 fw-semibold">Tugas dan progres</div><div class="table-responsive"><table class="table align-middle mb-0 workspace-data-table"><thead><tr><th>Tugas</th><th>Status</th><th>PIC / Ditugaskan kepada</th><th>Jatuh tempo</th></tr></thead><tbody>@forelse($project->tickets as $ticket)@php($assigneeNames = $ticket->assignees->map(fn ($assignee) => $assignee->name ?: $assignee->email)->filter()->implode(', '))<tr><td data-label="Tugas">{{ $ticket->name }}</td><td data-label="Status">@include('modules.project-management._ticket-status-badge', ['status' => $ticket->status, 'emptyLabel' => 'Tanpa status'])</td><td data-label="PIC / Ditugaskan kepada">{{ $assigneeNames ?: 'Belum ditugaskan' }}</td><td data-label="Jatuh tempo">{{ $ticket->due_date?->format('d/m/Y') ?: '—' }}</td></tr>@empty<tr><td colspan="4" class="text-secondary text-center py-4">Belum ada tugas.</td></tr>@endforelse</tbody></table></div></div>
    <div class="workspace-table-card mb-4">
        <div class="p-3 d-flex justify-content-between align-items-center gap-3">
            <span class="fw-semibold">Dokumen project</span>
            @if($canUploadDocuments)
                <a href="{{ route('workspace.documents.create', ['project_id' => $project->getKey()]) }}" class="btn btn-sm btn-primary"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 4v16M4 12h16" stroke-linecap="round"/></svg>Upload</a>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0 workspace-data-table">
                <thead><tr><th>Judul</th><th>Jenis</th><th>Tanggal dokumen</th><th class="text-end">Aksi</th></tr></thead>
                <tbody>
                    @forelse($documents as $document)
                        <tr>
                            <td data-label="Judul">{{ $document->title }}</td>
                            <td data-label="Jenis">{{ $document->documentType?->name ?: '—' }}</td>
                            <td data-label="Tanggal dokumen">{{ $document->document_date?->format('d/m/Y') ?: '—' }}</td>
                            <td data-label="Aksi" class="workspace-table-actions text-end">
                                @can('preview', $document)
                                    @if($document->currentVersion)
                                        @php($menuId = 'project-document-action-menu-'.$document->getKey())
                                        <div class="workspace-table-action">
                                            <button class="btn workspace-table-action-toggle" type="button" data-workspace-table-action-toggle data-menu-id="{{ $menuId }}" aria-controls="{{ $menuId }}" aria-haspopup="true" aria-expanded="false" aria-label="Aksi dokumen {{ $document->title }}"><svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="5" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="12" cy="19" r="1.8"/></svg></button>
                                            <div id="{{ $menuId }}" class="dropdown-menu dropdown-menu-end workspace-table-action-menu" role="menu" hidden>
                                                <a href="{{ route('documents.preview', $document) }}" class="dropdown-item" role="menuitem" data-workspace-preview data-preview-url="{{ route('documents.preview', $document) }}" data-preview-fallback-url="{{ route('workspace.documents.show', $document) }}" data-preview-type="{{ $document->currentVersion->mime_type }}" data-preview-title="{{ $document->title }}"><span class="workspace-table-action-icon is-view" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M2.5 12s3.3-6 9.5-6 9.5 6 9.5 6-3.3 6-9.5 6-9.5-6-9.5-6Z"/><circle cx="12" cy="12" r="2.7"/></svg></span>Lihat dokumen</a>
                                            </div>
                                        </div>
                                    @endif
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-secondary py-4">{{ $canViewDocuments ? 'Belum ada dokumen.' : 'Anda tidak memiliki akses untuk melihat dokumen project.' }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="card border-0 shadow-sm"><div class="card-header bg-white fw-semibold">Catatan</div><div class="card-body"><p class="mb-2">{{ $project->notes->count() }} catatan pada project ini.</p></div></div>
</div><div class="col-lg-4"><div class="card border-0 shadow-sm" data-pm-project-members><div class="card-header bg-white fw-semibold">Anggota project</div><div class="card-body">
    <div class="small d-none mb-3" data-pm-member-feedback role="status" aria-live="polite"></div>
    <div data-pm-project-members-content>@include('modules.project-management._project-members-content', ['project' => $project, 'users' => $users])</div>
</div></div></div></div>
@endsection
