# Requirement: Identitas aplikasi Workspace

## Tujuan

Pengelola Workspace dapat mengganti nama brand dan logo aplikasi dari Core → Pengaturan. Kata “Workspace” tetap menjadi bagian tetap identitas aplikasi. Logo perusahaan pada modul Company tetap terpisah.

## Acceptance criteria

- Pengguna dengan `access_settings` dapat membuka menu Identitas aplikasi; perubahan memerlukan permission `manage_workspace_branding` atau role `super_admin`.
- Nama brand wajib 2–40 karakter; kata Workspace ditampilkan sebagai suffix tetap.
- Logo menerima PNG, JPEG, atau WebP maksimal 2 MB, disimpan pada storage private lokal, dan disajikan melalui endpoint khusus tanpa URL storage permanen.
- Penggantian logo menghapus file logo sebelumnya dan mencatat audit event tanpa isi file.
- Nama/logo global dipakai di sidebar, login, landing page, title default, halaman error, dan nama aplikasi PWA.
- Jika logo kustom belum diatur, aplikasi memakai aset logo bawaan.
- Akses pengguna tanpa permission ditolak; file selain tipe/ukuran yang diizinkan ditolak dengan pesan validasi.
- Halaman identitas memiliki hierarki visual yang jelas, form dan preview brand yang mudah dipindai, tampilan responsif, serta preview langsung untuk nama dan logo.
- Kontrol file logo dan keterangan format/ukuran tampil pada baris terpisah dengan jarak cukup; keterangannya membungkus dan tidak terpotong pada lebar mobile maupun desktop.
- Saat logo kustom diunggah, aplikasi membuat varian PNG transparan berukuran sesuai kebutuhan navbar, tampilan aplikasi, favicon, ikon PWA, dan overlay loading tanpa mengubah file sumber.
- Saat logo kustom diunggah, aplikasi juga membuat empat aset PNG launch screen iOS untuk orientasi portrait/landscape pada ponsel/tablet, dengan latar yang sama seperti `background_color` PWA dan logo berada di tengah.
- Halaman authenticated memasang `apple-touch-startup-image` dengan media query sesuai orientasi dan kelas ukuran perangkat; Chrome Android tetap memakai splash otomatis dari manifest.
- Pada instalasi PWA standalone, transisi dari splash sistem ke Workspace menampilkan splash animasi singkat memakai logo/nama brand dan progress motion; hanya tampil sekali per sesi aplikasi, mengikuti ukuran visual viewport, memiliki fallback timeout, dan menghormati `prefers-reduced-motion`.
- Navbar, login, landing page, favicon/apple touch icon, manifest PWA, overlay loading global, dan loading konten tabel menggunakan varian yang sesuai.
- Saat logo kustom tersedia, ikon PWA dinamis menjadi ikon utama pada manifest Android/Chrome; ikon Apple touch dinamis digunakan saat menambahkan halaman ke Home Screen iOS melalui Safari/Chrome. Manifest tidak mencampur ikon statis bawaan ketika ikon kustom berhasil disiapkan.
- Logo lama yang tersimpan sebelum fitur varian tersedia juga dibuatkan turunannya secara aman saat diminta. Pengguna yang sudah memasang aplikasi mungkin perlu menghapus lalu memasang ulang shortcut agar cache ikon sistem diperbarui.
- Pada loading halaman maupun tabel, logo tampil di tengah ring spinner yang berputar, bukan sebagai gambar terpisah di sebelah spinner.
- Proses konversi memakai ekstensi GD, menerima sumber maksimal 16 megapiksel, dan gagal dengan pesan validasi yang jelas jika format gambar tidak dapat diproses; file logo sebelumnya tetap tersedia bila proses unggahan/konversi gagal.
