# 2026-12-14 — Datepicker dialog mobile rincian reimbursement

## Perubahan

- Mengaktifkan datepicker dialog mobile bersama untuk tanggal nota dan tanggal kegiatan pada form reimbursement.
- Mendukung baris rincian yang dirender server maupun ditambahkan secara dinamis, termasuk form edit dan revisi.
- Memperbarui requirement serta checklist.

## Verifikasi

- Build Vite berhasil dan manifest aktif menunjuk ke JavaScript hasil build.
- Browser pada viewport 393 px mengonfirmasi kedua input tanggal pada form reimbursement membuka kalender dialog dengan backdrop dan tombol Batal/OK.
- Tombol Tambah rincian menghasilkan dua input tanggal baru yang terinisialisasi; salah satunya diuji membuka dan menutup dialog.
- `git diff --check` berhasil; form edit/revisi memakai partial dan initializer yang sama.

## Risiko tersisa

- Belum diverifikasi pada perangkat fisik iOS/Android.
