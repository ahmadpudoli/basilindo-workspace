@foreach($events as $event)
    @php
        $oldJson = json_encode($event->old_values ?? new \stdClass(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $newJson = json_encode($event->new_values ?? new \stdClass(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $metadataJson = json_encode($event->metadata ?? new \stdClass(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    @endphp
    <div class="modal fade" id="audit-detail-{{ $event->id }}" tabindex="-1" aria-labelledby="audit-detail-label-{{ $event->id }}" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content workspace-audit-modal">
            <div class="modal-header"><div><span class="workspace-form-kicker">Detail audit</span><h2 class="modal-title fs-5" id="audit-detail-label-{{ $event->id }}">{{ str($event->action)->headline() }}</h2></div><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <div class="modal-body"><div class="workspace-audit-detail-meta">
                <div><small>Pengguna</small><strong>{{ $event->actor?->name ?: 'Sistem / anonim' }}</strong><span>{{ $event->actor?->email ?: '—' }}</span></div>
                <div><small>Waktu</small><strong>{{ $event->created_at?->format('d/m/Y H:i:s') }}</strong><span>{{ $event->module ?: 'system' }}</span></div>
                <div><small>IP / device</small><strong>{{ $event->ip_address ?: '—' }}</strong><span>{{ $event->device ?: '—' }}</span></div>
                <div><small>Route</small><code>{{ $event->http_method ?: '—' }} {{ $event->route_name ?: '—' }}</code></div>
                <div class="workspace-audit-detail-subject"><small>Subject</small><code>{{ $event->subject_type ?: '—' }}{{ $event->subject_id ? ' #'.$event->subject_id : '' }}</code></div>
            </div><div class="workspace-audit-json-grid"><section><div class="workspace-audit-json-heading"><h3>Sebelum</h3><span>old_values</span></div><pre class="workspace-audit-json">{{ $oldJson }}</pre></section><section><div class="workspace-audit-json-heading"><h3>Sesudah</h3><span>new_values</span></div><pre class="workspace-audit-json">{{ $newJson }}</pre></section></div>
            <section class="workspace-audit-metadata-block"><div class="workspace-audit-json-heading"><h3>Konteks aksi</h3><span>metadata audit</span></div>@if($event->metadata)<pre class="workspace-audit-json">{{ $metadataJson }}</pre>@else<div class="workspace-audit-empty">Tidak ada konteks tambahan untuk aksi ini.</div>@endif</section><details class="workspace-audit-user-agent"><summary>User agent lengkap</summary><p>{{ $event->user_agent ?: '—' }}</p></details></div>
        </div></div>
    </div>
@endforeach
