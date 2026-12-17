# Daftar Master Penomoran

## Tujuan

Mempercepat pengelolaan aturan nomor dokumen dengan pembaruan daftar tanpa reload penuh serta pola tampilan yang konsisten dengan tabel Workspace.

## Acceptance criteria

- Pencarian dan filter hanya mengirim request setelah `Terapkan` atau Enter; Reset memuat nilai default melalui AJAX.
- Sorting kolom, pagination, dan pilihan jumlah baris memperbarui fragment tabel melalui endpoint GET `partial=1`; URL query string dan browser history tetap merepresentasikan state daftar.
- Kartu tabel menampilkan indikator loading saat request berlangsung dan pesan error bila request gagal. GET biasa tetap merender halaman sebagai fallback.
- Aksi baris ditampilkan dalam menu popup global dan tetap tunduk pada authorization `update_numbering_rules`.
- Pengguna dapat memilih Tabel atau Kartu. Pilihan disimpan di localStorage dan tetap berlaku setelah fragment tabel diperbarui.
- Query tetap dibatasi pada perusahaan operasional yang dapat diakses pengguna, dengan validasi filter serta whitelist sort dan jumlah baris.

## Implementasi

- Halaman menggunakan handler AJAX bersama di `workspace/resources/js/app.js`.
- Controller mengembalikan JSON `{ "html": "..." }` untuk request partial dan mempertahankan render halaman penuh untuk GET biasa.
- Menu aksi dan toolbar tampilan menggunakan class serta atribut global Workspace.
