# 2026-12-14 — Dialog input rincian lembur pada mobile

## Perubahan

- Menggunakan dialog kalender global untuk input tanggal rincian lembur pada layar mobile.
- Membuat pemilih jam mulai dan selesai menjadi dialog dengan pilihan sementara serta tombol Batal/OK pada layar mobile.
- Menampilkan pilihan jam dan menit sebagai daftar yang dapat digulir di dalam dialog, agar menu native tidak meluap dari layar.
- Memperbesar tipografi pilihan jam dan menit pada dialog mobile menjadi 18 px, memperbesar area baris, dan membatasi daftar ke lima opsi terlihat agar mudah disentuh.
- Memperbarui requirement dan checklist.

## Verifikasi

- Build Vite berhasil dan manifest aktif diperbarui ke JavaScript serta CSS hasil build.
- Browser pada viewport mobile memastikan dialog kalender tampil dengan backdrop dan tombol Batal/OK.
- Browser pada viewport mobile memastikan pemilih jam tampil sebagai dialog; Batal mempertahankan nilai lama, sedangkan OK menerapkan pilihan 18:45.
- Setelah daftar jam/menit ditampilkan langsung di dialog, browser memastikan kedua kontrol berukuran 129 px dan seluruhnya berada di dalam dialog 354 × 295 px pada viewport 393 × 852 px.
- Browser mengonfirmasi ukuran teks opsi jam dan menit 18 px, lima baris terlihat dengan tinggi kontrol 216 px (sekitar 43 px per baris), dan tombol aksi sekitar 43 px pada viewport 393 × 852 px.
- `git diff --check` berhasil; tersisa hanya peringatan line ending pada file yang diedit.

## Risiko tersisa

- Pemeriksaan dilakukan pada viewport browser mobile; belum diuji pada perangkat fisik iOS/Android.
