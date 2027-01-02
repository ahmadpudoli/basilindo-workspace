@extends('layouts.app', ['title' => $project->name])
@section('content')
<div class="pm-page-heading pm-project-detail-heading d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4"><div><a href="{{ route('workspace.pm.resource', 'projects') }}" class="text-decoration-none">Semua project</a><h1 class="mt-2">{{ $project->name }}</h1><p><span class="workspace-project-number-label">{{ $project->project_number }}</span> · {{ $project->company?->name ?: 'Tanpa perusahaan' }} · {{ $project->description }}</p></div>@can('update', $project)<a href="{{ route('workspace.pm.edit', ['projects', $project->getKey()]) }}" class="btn btn-outline-primary">Ubah project</a>@endcan</div>
<div data-pm-project-detail data-project-id="{{ $project->getKey() }}">
    <div class="small d-none mb-3" data-pm-project-feedback role="status" aria-live="polite"></div>
    <div class="row g-4"><div class="col-lg-8">
        @include('modules.project-management._project-tasks-panel')
        @include('modules.project-management._project-documents-panel')
        @include('modules.project-management._project-notes-panel')
    </div><div class="col-lg-4"><div class="card border-0 shadow-sm" data-pm-project-members><div class="card-header bg-white fw-semibold">Anggota project</div><div class="card-body">
        <div class="small d-none mb-3" data-pm-member-feedback role="status" aria-live="polite"></div>
        <div data-pm-project-members-content>@include('modules.project-management._project-members-content', ['project' => $project, 'users' => $users])</div>
    </div></div></div></div>
</div>
@endsection
