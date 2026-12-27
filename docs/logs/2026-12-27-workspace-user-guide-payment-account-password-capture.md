# Capture verifikasi password rekening pembayaran

Tanggal: 2026-12-27

## Perubahan

- Pemetaan langkah 4 topik Data Pembayaran Karyawan diatur tanpa capture.
- Capture tombol Simpan pada langkah 5 diganti dengan dialog verifikasi saat membuka
  nomor rekening, dengan kotak merah pada field Password akun.
- Teks langkah 5 disesuaikan agar menerangkan alur Lihat nomor dan verifikasi password.
- Capture disimpan di
  `workspace/public/images/user-guide/steps/employee-payment-password.png`.

## Verifikasi

- Membuka halaman Data Pembayaran Karyawan melalui MCP Playwright dan memilih Lihat
  nomor untuk menampilkan dialog verifikasi.
- Capture diperiksa secara visual: field Password akun kosong dan ditandai kotak merah.
- Tombol Verifikasi & lihat tidak dijalankan; tidak ada password atau nomor rekening
  yang dibuka.
- Tidak menjalankan test suite.
