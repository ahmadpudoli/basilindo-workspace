# Ringkasan reimbursement: rentang tanggal dan mode tampilan

## Perubahan

- Filter periode Ringkasan Reimbursement memakai komponen DateRangePicker bersama yang juga digunakan halaman Pengajuan Saya. Preset periode dan tanggalnya disinkronkan melalui parameter `period`, `from`, dan `to`; periode awal adalah Bulan Ini.
- Tabel Ringkasan Reimbursement memiliki pilihan Tabel/Kartu. Tabel tetap menjadi default, pilihan disimpan di browser, dan preferensi bertahan ketika isi tabel diganti oleh respons AJAX.
- Mode Tabel mempertahankan header/kolom tabel dengan scroll horizontal pada layar kecil. Mode Kartu menampilkan baris sebagai kartu ringkas.
- Requirement dan checklist fitur diperbarui.

## Verifikasi

- `php -l` pada controller, `node --check` pada `app.js`, `git diff --check`, dan `npm run build` berhasil.
- Build memberi peringatan yang sudah ada tentang chunk PDF lebih dari 500 kB.
- Test suite tidak dijalankan.
- Grid filter reimbursement/cash advance disusun ulang berdasarkan class field supaya tidak meninggalkan slot kosong bekas input Periode sampai; field setelah rentang tanggal kini bergeser ke kiri pada desktop dan perangkat kecil.

## Risiko/catatan

- Preferensi Tabel/Kartu tersimpan per browser melalui localStorage; jika storage browser tidak tersedia, tampilan kembali ke Tabel.
