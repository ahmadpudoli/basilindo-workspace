# Panduan pemasangan PWA Workspace lintas perangkat

## Perubahan

- Menambahkan topik `Pasang di perangkat` pada modul Basilindo Workspace di menu Panduan Pengguna.
- Menjelaskan pemasangan melalui Chrome di Android dan Windows, Safari di iPhone/iPad, serta Safari di MacBook dengan macOS Sonoma 14 atau lebih baru.
- Menambahkan catatan HTTPS/jangkauan perangkat, login dan scope tetap berlaku, serta aplikasi memerlukan jaringan.
- Menambahkan tombol pada topik yang membuka dialog bantuan pemasangan global; dialog memuat langkah semua platform yang didukung.
- Menambahkan visual di masing-masing dari lima langkah: ilustrasi alur Chrome Android, Safari iPhone/iPad, Chrome Windows, Safari macOS, dan capture halaman login Workspace. Setiap visual ada di disclosure pada langkah terkait dan bisa diperbesar; ilustrasi diberi label sebagai contoh, bukan capture sistem operasi.
- Bilah alamat pada ilustrasi Android, iPhone/iPad, Windows, dan MacBook menampilkan URL production `https://hub.basilindo.co.id` sebagai alamat contoh.
- Menambahkan jalur cepat dari dropdown akun: menu akun kanan atas → Pasang aplikasi. Visual menu akun menyorot opsi tersebut dan memakai alamat email contoh, lalu langkah perangkat manual tetap tersedia.
- Requirement dan checklist panduan diperbarui.

## Verifikasi

- Prosedur platform dicocokkan dengan panduan resmi Apple dan Google.
- [Google Chrome Help — Android](https://support.google.com/chrome/answer/9658361?co=GENIE.Platform%3DAndroid&hl=en)
- [Google Chrome Help — komputer](https://support.google.com/chrome/answer/9658361?hl=en)
- [Apple Support — install web app di iPhone](https://support.apple.com/en-my/guide/iphone/iphea86e5236/27/ios/27)
- [Apple Support — web app Safari di Mac](https://support.apple.com/en-ca/104996)
- Build Vite dan `git diff --check` berhasil; PHP lint konfigurasi panduan lolos.
- Pemeriksaan MCP memastikan tombol panduan membuka dialog dan empat kelompok platform tampil.
- Pemeriksaan halaman panduan memastikan visual tersedia di tiap langkah instalasi dan capture login dipakai pada langkah terakhir.
- Setelah pemeriksaan viewport mobile menemukan disclosure berada di kolom nomor langkah dan menyempit, grid diperbaiki agar panel visual menempati kolom konten penuh. MCP pada lebar 393 px memastikan panel terbuka selebar area konten, gambar tetap di dalam kartu, dan aksi perbesar terlihat.
