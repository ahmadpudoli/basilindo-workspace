<div class="modal-header workspace-modal-header">
    <div class="workspace-modal-heading">
        <span class="workspace-modal-icon {{ ($icon ?? 'document') === 'warning' ? 'workspace-modal-icon-warning' : 'workspace-modal-icon-document' }}" aria-hidden="true">
            @if(($icon ?? 'document') === 'warning')
                <svg viewBox="0 0 24 24"><path d="M12 4 3 20h18L12 4Z"/><path d="M12 9v5M12 17h.01"/></svg>
            @else
                <svg viewBox="0 0 24 24"><path d="M6 3h8l4 4v14H6zM14 3v5h5M9 13h6M9 17h6"/></svg>
            @endif
        </span>
        <div>
            <span class="workspace-modal-kicker">{{ $kicker ?? 'Workspace' }}</span>
            <h2 class="modal-title {{ $titleClass ?? 'h5' }}" id="{{ $titleId }}">{{ $title }}</h2>
        </div>
    </div>
    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
</div>
