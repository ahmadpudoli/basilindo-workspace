# Panel filter ringkasan klaim tertutup pada mobile

## Perubahan

- Menghapus atribut yang memaksa filter Ringkasan Reimbursement/Cash Advance terbuka pada mobile.
- Handler panel mobile bersama kini membuatnya tertutup saat halaman dibuka; panel tetap terbuka pada desktop.

## Verifikasi

- Meninjau kondisi `data-mobile-open` dan perilaku default handler panel bersama.
- `git diff --check` dijalankan; build dan test otomatis tidak dijalankan.
