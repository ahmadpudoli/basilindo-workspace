<section class="workspace-pdf-viewer" data-workspace-pdf-viewer data-pdf-url="{{ $url }}" data-download-url="{{ $downloadUrl ?? $url }}" aria-label="Pratinjau PDF">
    <div class="workspace-pdf-toolbar" role="toolbar" aria-label="Kontrol PDF">
        <div class="workspace-pdf-page-controls">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-pdf-previous aria-label="Halaman sebelumnya" disabled>‹</button>
            <span data-pdf-page-status aria-live="polite">Memuat PDF…</span>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-pdf-next aria-label="Halaman berikutnya" disabled>›</button>
        </div>
        <div class="workspace-pdf-zoom-controls">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-pdf-zoom-out aria-label="Perkecil PDF" disabled>−</button>
            <span data-pdf-zoom-label>100%</span>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-pdf-zoom-in aria-label="Perbesar PDF" disabled>+</button>
        </div>
        <a class="btn btn-sm btn-outline-primary" data-pdf-download href="{{ $downloadUrl ?? $url }}">Unduh</a>
    </div>
    <div class="workspace-pdf-pages" data-pdf-page-viewport tabindex="0" aria-label="Semua halaman PDF"></div>
    <div class="workspace-pdf-error" data-pdf-error role="alert" hidden>PDF tidak dapat ditampilkan. Silakan unduh file untuk membukanya.</div>
</section>
