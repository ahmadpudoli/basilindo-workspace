# 2026-12-03 - Utilitas hash password untuk pengujian

## Perubahan

- Menambahkan `docs/test/hash-password.php` untuk menerima email/password secara interaktif, membentuk input melalui `PasswordInput::combine`, dan membuat hash melalui Laravel `Hash::make`.
- Menambahkan petunjuk pemakaian di `docs/test/README.md`, termasuk aturan minimal 8 karakter dan perlindungan agar nilai rahasia tidak dibagikan.
- Memperbarui checklist fitur.

## Verifikasi

- Aturan kombinasi diverifikasi terhadap `PasswordInput` dan validasi password akun Workspace.
- Verifikasi eksekusi terhadap konfigurasi lokal belum dilakukan; skrip memerlukan dependency Composer dan konfigurasi runtime Workspace.

## Risiko tersisa

- Input password pada terminal tampil saat diketik; jalankan hanya di terminal pribadi dan jangan rekam/bagikan sesi.
