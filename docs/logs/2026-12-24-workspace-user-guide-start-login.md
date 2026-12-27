# 2026-12-24 — Panduan memulai Workspace dan login

- Menambahkan topik Core “Mulai dan login” pada Panduan Pengguna Workspace.
- Menjelaskan urutan membuka halaman utama dan login memakai domain dari konfigurasi `APP_URL`, memasukkan email/kata sandi, lalu membuka dashboard.
- Menyediakan tautan langsung ke halaman utama dan halaman login.
- Menambahkan feature test yang memeriksa topik dan kedua tautan tersebut.
- Menambahkan tangkapan layar halaman utama melalui MCP dan crop MCP untuk hero halaman,
  tautan Masuk, field login, dan tombol submit. Crop dipetakan ke tiap langkah dan
  memakai lightbox gambar global yang sudah tersedia.
- Halaman login menampilkan nilai contoh netral pada screenshot; form tidak dikirim.
- Menata screenshot mengikuti alur: halaman utama lebih dahulu, lalu halaman login.
  Judul panel menyebut halaman yang ditampilkan. Langkah pertama tidak menampilkan crop
  karena tidak dibutuhkan; capture tombol dan form hanya menyertai langkah yang relevan.
- Aset WebP: `core-start-home.webp`, `core-start-login.webp`, serta empat aset di
  `images/user-guide/steps/core-start-*.webp`.
- `php artisan test tests/Feature/UserGuideGettingStartedTest.php`: 1 test lulus, 6 assertion.
- Pest memberi warning bahwa file result cache di `workspace/vendor` tidak bisa ditulis; test selesai dengan status lulus.
