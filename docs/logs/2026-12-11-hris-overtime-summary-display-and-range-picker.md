# Pilihan tampilan dan range picker Ringkasan Lembur — 2026-12-11

## Perubahan

- Menambahkan pilihan Tabel/Kartu yang berlaku pada daftar Per pengajuan dan Rekap per karyawan, dengan preferensi browser yang bertahan saat AJAX memperbarui tabel.
- Mengganti input tanggal mulai/akhir menjadi Date Range Picker bersama dengan preset dan rentang kustom.
- Mempertahankan tanggal default sesuai tab: awal tahun pada Per pengajuan dan awal bulan pada Rekap per karyawan, keduanya sampai hari ini.
- Memvalidasi identitas preset periode di server untuk menjaga state filter.

## Verifikasi

- `npm.cmd --cache "$env:TEMP\basilindo-npm-cache" run build`, `node --check resources/js/app.js`, dan `git diff --check` berhasil.
- Test aplikasi tidak dijalankan.
