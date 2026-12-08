# Partial tanggal pengajuan klaim bersama

## Perubahan

- Menyatukan markup nomor dan tanggal pengajuan pada daftar pribadi serta ringkasan perusahaan melalui partial Blade bersama.
- Menghapus tabel inline lama pada render penuh daftar pribadi; halaman penuh dan AJAX kini memakai partial tabel yang sama.
- Menerapkan warna magenta dan font monospace untuk nomor pengajuan pada daftar pribadi.
- Membersihkan compiled view Laravel agar perubahan source termuat saat halaman dimuat ulang.
- Memperbarui requirement dan checklist.

## Verifikasi

- `php artisan view:clear` berhasil.
- `git diff --check` lolos.
- Test suite dan build tidak dijalankan.

## Catatan

- Tabel personal dan ringkasan tetap memakai partial tabel terpisah karena scope, kolom, dan aksi masing-masing berbeda; elemen nomor/tanggal pengajuan kini memiliki satu sumber markup.
