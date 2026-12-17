# Helper normalisasi nama dan inisial avatar

Tanggal: 2026-12-17

## Review dan perubahan

- Sebelumnya, header akun hanya menampilkan huruf pertama; pohon organisasi menghitung dua inisial sendiri menggunakan `preg_split`; beberapa avatar approver juga mengambil satu karakter langsung.
- Menambahkan `Core\Models\TextNormalizer` untuk menyatukan whitespace berurutan dan memangkas whitespace tepi; `App\Support\NameFormatter` memakainya untuk menghasilkan inisial Unicode maksimal dua kata.
- Menggunakan helper untuk avatar header dan pengaturan akun, pohon organisasi HRIS, avatar approver formulir, serta aktor audit payroll. Tampilan nama pada konteks tersebut juga dirapikan.
- Menambahkan mutator `User.name` dan `Employee.full_name`, sehingga nilai nama dinormalisasi pada insert/update Eloquent di semua alur penyimpanan model.

## Verifikasi

- PHP lint helper: lulus.
- PHP lint model User dan Employee serta normalizer: lulus.
- `php artisan view:cache`: lulus.
- `git diff --check`: lulus.
- Test suite tidak dijalankan.
