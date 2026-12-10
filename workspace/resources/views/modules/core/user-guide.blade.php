@extends('layouts.app', ['title' => 'Panduan Pengguna'])

@section('content')
<div class="workspace-user-guide">
    <header class="workspace-user-guide-header">
        <div class="text-uppercase text-secondary small fw-semibold mb-2">Core · Bantuan Workspace</div>
        <h1 class="h3 mb-1">Panduan pengguna</h1>
        <p class="text-secondary mb-0">Petunjuk penggunaan modul Company dan HRIS.</p>
    </header>

    <div class="workspace-user-guide-layout">
        <aside class="workspace-user-guide-sidebar offcanvas offcanvas-md offcanvas-start" tabindex="-1" id="workspaceUserGuideSidebar" aria-labelledby="workspaceUserGuideSidebarTitle">
            <div class="offcanvas-header workspace-user-guide-mobile-header d-md-none">
                <h2 class="offcanvas-title h5 mb-0" id="workspaceUserGuideSidebarTitle">Daftar panduan</h2>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup menu panduan"></button>
            </div>
            <div class="workspace-user-guide-sidebar-title">Modul</div>
            @foreach($modules as $moduleKey => $module)
                <details class="workspace-user-guide-module {{ $activeModule === $moduleKey ? 'is-active' : '' }}" @if($activeModule === $moduleKey) open @endif>
                    <summary class="workspace-user-guide-module-link">
                        <span>{{ $module['label'] }}</span>
                        <span class="workspace-user-guide-count">{{ count($module['items']) }}</span>
                    </summary>
                    <nav class="workspace-user-guide-groups" aria-label="Kelompok fitur {{ $module['label'] }}">
                        @foreach($module['groups'] as $groupKey => $group)
                            <details class="workspace-user-guide-group {{ $activeModule === $moduleKey && $activeGroup === $groupKey ? 'is-active' : '' }}" @if($activeModule === $moduleKey && $activeGroup === $groupKey) open @endif>
                                <summary class="workspace-user-guide-group-link">{{ $group['label'] }}</summary>
                                <div class="workspace-user-guide-subnav">
                                    @foreach($group['items'] as $featureKey)
                                        @php($item = $module['items'][$featureKey])
                                        <a href="{{ route('workspace.user-guide', ['module' => $moduleKey, 'group' => $groupKey, 'feature' => $featureKey]) }}" class="workspace-user-guide-subnav-link {{ $activeModule === $moduleKey && $activeFeature === $featureKey ? 'is-active' : '' }}" @if($activeModule === $moduleKey && $activeFeature === $featureKey) aria-current="page" @endif>{{ $item['label'] }}</a>
                                    @endforeach
                                </div>
                            </details>
                        @endforeach
                    </nav>
                </details>
            @endforeach
        </aside>

        <main class="workspace-user-guide-content">
            <div class="workspace-user-guide-breadcrumb"><span>{{ $moduleData['label'] }}</span><span aria-hidden="true">/</span><span>{{ $groupData['label'] }}</span><span aria-hidden="true">/</span><span>{{ $page['label'] }}</span></div>
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
                <div><h2 class="h4 mb-2">{{ $page['title'] }}</h2><p class="text-secondary mb-0">{{ $page['intro'] }}</p></div>
                @if(Route::has($page['route']))<a href="{{ route($page['route']) }}" class="btn btn-sm btn-outline-primary workspace-user-guide-open">Buka fitur <span aria-hidden="true">↗</span></a>@endif
            </div>

            <section class="workspace-user-guide-section" aria-labelledby="guide-steps-title">
                <h3 id="guide-steps-title">Langkah penggunaan</h3>
                <ol class="workspace-user-guide-steps">
                    @foreach($page['steps'] as $step)<li>{{ $step }}</li>@endforeach
                </ol>
            </section>

            @if(!empty($page['notes']))
                <section class="workspace-user-guide-notes" aria-labelledby="guide-notes-title">
                    <h3 id="guide-notes-title">Catatan</h3>
                    <ul>@foreach($page['notes'] as $note)<li>{{ $note }}</li>@endforeach</ul>
                </section>
            @endif

            <footer class="workspace-user-guide-footer"><span>{{ $moduleData['label'] }} · {{ $groupData['label'] }} · {{ $page['label'] }}</span><a href="{{ route('workspace.user-guide', ['module' => $activeModule, 'group' => $activeGroup]) }}">Lihat topik {{ $groupData['label'] }}</a></footer>
        </main>
    </div>
</div>
@endsection
