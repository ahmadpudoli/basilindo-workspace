# Preset dan ukuran DateRangePicker bersama

## Perubahan

- DateRangePicker bersama pada Pengajuan Saya, ringkasan lembur, dan ringkasan reimbursement kini menyediakan preset Tahun Ini (1 Januari sampai hari ini) dan Tahun Lalu (1 Januari sampai 31 Desember tahun sebelumnya).
- Controller Pengajuan Saya menerima kedua preset dan menerapkan rentang kalender yang sesuai. Ringkasan reimbursement dan lembur mempertahankan kode preset pada parameter filter.
- Lebar input rentang dibatasi 260 px dan popover kalender dibuat compact dengan lebar maksimum 700 px pada layar lebar. Panel preset dan kalender ikut dirapatkan; batas viewport mobile tetap digunakan.
- Requirement dan checklist fitur diperbarui.

## Verifikasi

- Pemeriksaan sintaks PHP/JavaScript, build Vite, dan `git diff --check` dilakukan setelah perubahan.
- Test suite tidak dijalankan.

## Risiko/catatan

- Build dapat tetap menampilkan peringatan ukuran chunk PDF yang melampaui 500 kB.
