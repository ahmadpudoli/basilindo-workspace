# Standar generik header dan tombol Workspace

## Tujuan

Menyediakan pola UI yang konsisten untuk halaman fitur baru dan perubahan fitur yang sudah ada di seluruh modul Workspace.

## Header halaman

- Header menampilkan kicker opsional, judul, deskripsi singkat, dan aksi utama jika tersedia.
- Judul header menggunakan teks tanpa gambar, logo, atau tile ikon dekoratif di sisi kiri. Jangan menambahkan pseudo-element yang menyisipkan ikon sebagai pengganti gambar.
- Header menggunakan alignment, spacing, dan tipografi yang sama dengan pola HRIS; isi dan tombol tetap responsif pada layar sempit.
- Ikon fungsional di dalam aksi header diperbolehkan dan tidak dianggap sebagai ikon dekoratif judul.

## Tombol

- Tombol aksi baru menggunakan ukuran ringkas `btn btn-sm` dengan label singkat dan warna sesuai konteks: aksi utama memakai treatment primary, navigasi/aksi sekunder memakai outline atau neutral, dan tindakan destruktif memakai danger.
- CTA utama pada header menggunakan `.workspace-primary-action` dan modifier global yang sesuai; tombol boleh satu tingkat lebih besar dari `sm` jika dibutuhkan hierarki visual. Treatment tetap jelas, berwarna, memiliki radius/bayangan halus, serta state hover dan focus yang terlihat.
- Tombol aksi memakai ikon SVG kontekstual yang sesuai dengan tindakan, mengikuti pola ikon global yang sudah digunakan Workspace. Ikon ditempatkan sebelum label dan tidak menggantikan label teks. Tombol filter `Reset` dan `Terapkan` secara default tetap berupa teks tanpa ikon agar ringkas; gunakan `.workspace-filter-actions--spaced` bila tombol ditampilkan sebagai aksi terpisah.
- Tombol ikon saja hanya digunakan untuk kontrol yang ruangnya terbatas, seperti menu aksi per baris, dan wajib memiliki `aria-label` yang menjelaskan tindakannya.
- Jangan mengandalkan warna saja untuk menjelaskan tindakan. Jangan menulis ulang warna, ukuran, spacing, radius, bayangan, animasi, atau ikon tombol secara lokal per halaman.
- Jangan menambah library ikon baru; gunakan SVG inline sesuai pola global atau icon asset yang sudah tersedia.
- `.workspace-spring-button` hanya untuk tombol aksi biasa. Jangan menerapkannya pada pemicu menu akun, elemen popup/dropdown, menu aksi dalam tabel, pemicu dropdown topbar, atau header accordion/collapse; area tersebut mempertahankan treatment khususnya.
- Classifier bersama harus menjaga pengecualian tersebut untuk kontrol awal maupun kontrol dinamis/AJAX. Fitur baru tidak boleh menambahkan class spring manual pada area yang dikecualikan.

## Acceptance criteria

1. Halaman baru tidak menampilkan ikon/gambar dekoratif di samping judul utama.
2. Tombol aksi ringkas menggunakan `btn btn-sm`, gaya warna kontekstual, label yang jelas, ikon kontekstual, dan state hover/focus yang terlihat; filter Reset/Terapkan tetap tanpa ikon dan CTA utama dapat satu tingkat di atas `sm`.
3. CTA utama memakai class global `.workspace-primary-action` tanpa style tombol lokal.
4. Tombol ikon saja memiliki nama aksesibel melalui `aria-label`.
5. Tidak ada dependency ikon baru atau style tombol yang disalin per halaman.

## Sumber implementasi

Gunakan `.workspace-primary-action`, `.workspace-primary-action--compact`, `.btn.btn-sm`, `.btn-primary`, `.btn-outline-primary`, dan style tombol global lain yang sudah didefinisikan di `workspace/resources/css/app.css`. Untuk menu baris tabel, ikuti rule 14a/14b pada `AGENTS.md`.
