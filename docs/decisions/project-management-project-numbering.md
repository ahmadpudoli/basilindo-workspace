# Keputusan nomor Project

- **Status:** Accepted — 2026-12-29
- **Keputusan:** Nomor Project menggunakan format global `PRJ-` diikuti ID Project yang di-zero-pad minimal enam digit, contoh `PRJ-000123`. Nomor dihasilkan pada event `created` model Project Management, sehingga semua jalur Eloquent mendapat nomor setelah ID database tersedia. Nilai disimpan pada kolom unik `project_number` dan dipertahankan saat backfill dari tabel legacy.
- **Backfill:** Migration incremental mengisi Project lama berdasarkan ID yang telah ada sebelum membuat unique index. Data Project tidak dihapus atau dibuat ulang.
- **Tampilan:** Nomor ditampilkan pada daftar, detail, dan form edit. Form create memberi tahu bahwa nomor akan terbit saat simpan; pengguna tidak dapat mengubahnya.
- **Alasan:** ID database memberi alokasi unik yang aman saat request bersamaan tanpa counter race, dan prefix membuat identifier mudah dikenali.
- **Alternatif:** Counter global/per-company memerlukan lock dan kebijakan reset; UUID tidak mudah dibaca. Keduanya tidak dipilih untuk kebutuhan identifikasi operasional ini.
