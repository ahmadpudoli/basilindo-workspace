# Pengelolaan sesi akun Workspace

## Perubahan

- Menambahkan bagian `Sesi Aktif` di Pengaturan Akun setelah Preferensi Notifikasi.
- Menampilkan sesi dalam masa berlaku session lifetime, perangkat, alamat IP, aktivitas terakhir, dan perangkat saat ini.
- Menambahkan aksi mencabut satu sesi atau seluruh sesi lain untuk akun yang sedang login.
- Menggunakan dialog konfirmasi global Workspace untuk kedua aksi pencabutan.
- Membatasi query berdasarkan user ID, mempertahankan sesi saat ini, dan mencatat audit event tanpa menyertakan session ID dalam metadata.
- Mendokumentasikan requirement dan keputusan kebijakan multi-sesi.

## Verifikasi

- Meninjau route autentikasi, handler controller, query pemilik sesi, dan struktur view.
- Tidak menjalankan test suite atau build.

## Risiko tersisa

- Daftar sesi memerlukan session driver database; pada driver lain halaman menjelaskan keterbatasan dan aksi tidak tersedia.
- Session yang dicabut ditolak pada permintaan berikutnya; request yang sedang berlangsung mungkin selesai.
