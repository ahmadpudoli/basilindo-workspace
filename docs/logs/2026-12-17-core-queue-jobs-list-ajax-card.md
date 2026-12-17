# 2026-12-17 — Optimasi monitor Queue & Job Core

- Menambahkan response JSON partial untuk daftar queue/job dengan GET fallback.
- Filter, KPI status, Reset, jumlah baris, sorting, dan pagination terhubung ke handler AJAX bersama dengan loading/error state dan sinkronisasi query/history.
- Aksi Detail dan Antrikan ulang memakai popup aksi global; retry mempertahankan pemeriksaan permission, kondisi job terminal, dan konfirmasi.
- Menambahkan mode Tabel/Kartu tersimpan dan kartu riwayat responsif dengan label field.
- Memperbarui requirement, checklist, dan peta dokumentasi.
- Verifikasi: `git diff --check` berhasil. Test dan pemeriksaan browser tidak dijalankan.
- Risiko tersisa: perilaku browser belum diverifikasi pada sesi ini.
