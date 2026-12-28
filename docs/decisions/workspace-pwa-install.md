# Keputusan PWA Workspace

Status: diterima.

Manifest dan registrasi service worker hanya ditawarkan pada halaman authenticated. Service worker menggunakan network-only untuk request GET dan tidak menyimpan halaman/data privat agar setiap pembukaan tetap melewati session, policy, dan scope Workspace. Jika request jaringan gagal, service worker mengembalikan respons 503 tanpa cache agar rejection tidak menjadi unhandled promise. PWA awal tidak menyediakan mode offline. Safari iOS memakai petunjuk Add to Home Screen karena tidak menyediakan event prompt instalasi standar.

Logo Workspace yang diunggah menghasilkan empat PNG launch screen iOS untuk ponsel/tablet pada orientasi portrait dan landscape. Layout authenticated memilih aset melalui `apple-touch-startup-image` media query. Chrome Android tetap memakai splash screen yang dibuat browser dari manifest (`name`, ikon 512 px, `background_color`, dan `theme_color`); tidak ada gambar splash Android terpisah.

Setelah dokumen aplikasi mulai dirender, PWA standalone menampilkan overlay animasi satu kali per sesi aplikasi sebagai transisi dari launch screen statis milik sistem. Overlay memakai logo dan nama brand, memiliki durasi minimum singkat dan batas timeout, serta mengikuti `prefers-reduced-motion`. Browser biasa tidak menampilkan overlay ini.
