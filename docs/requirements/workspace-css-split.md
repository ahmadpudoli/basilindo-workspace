# Pemecahan stylesheet utama Workspace

## Requirement

Stylesheet utama `workspace/resources/css/app.css` dipecah menjadi lima file berdasarkan rentang baris sumber. Isi setiap rentang dipindahkan utuh tanpa mengubah selector atau deklarasi; `app.css` tetap menjadi entrypoint Vite dan mengimpor file dalam urutan sumber.

## Acceptance criteria

- [x] `base.css`, `layout.css`, `components.css`, `pages.css`, dan `feature-pages.css` memuat rentang sumber berurutan 1–399, 400–999, 1000–1999, 2000–3199, dan 3200–4517.
- [x] Isi tiap rentang identik byte demi byte dengan isi `app.css` sebelum pemecahan.
- [x] `app.css` mengimpor kelima file sesuai urutan tersebut.
- [x] Entry point Blade dan konfigurasi Vite tetap memakai `resources/css/app.css`.
