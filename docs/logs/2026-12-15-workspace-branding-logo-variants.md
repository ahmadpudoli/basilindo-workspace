# Log varian logo aplikasi dan loading — 2026-12-15

- Menambahkan pembuatan varian PNG transparan dari logo sumber menggunakan GD yang sudah tersedia: navbar, app, favicon 32/64, Apple touch, PWA 192/512, dan loading.
- File sumber tetap privat pada local disk; setiap varian disajikan oleh endpoint logo yang memvalidasi path dan nama varian. Logo lama beserta varian turunannya dibersihkan setelah logo baru berhasil dibuat dan disimpan.
- Favicon, Apple touch icon, PWA manifest, login, landing, navbar, overlay navigasi, dan overlay loading tabel memakai varian yang sesuai.
- Manifest mengganti ikon statis bawaan dengan ikon kustom setelah varian berhasil disiapkan. Logo lama yang belum punya varian akan diproses aman saat ikon diminta; flock mencegah beberapa request awal memproses file yang sama bersamaan.
- Logo pada overlay loading navigasi dan loading tabel berada di dalam ring spinner yang berputar.
- Memperbaiki import `BrandingAssetGenerator` pada controller setelah ReflectionException saat menyimpan identitas; class autoload berhasil dan route branding terdaftar kembali.
- `php -l` pada service/controller dan `node --check` pada JS berhasil; route endpoint logo serta pengaturan branding terdaftar.
- Verifikasi tampilan browser dan test suite tidak dijalankan.
- Runtime PHP deployment harus mengaktifkan ekstensi GD.
