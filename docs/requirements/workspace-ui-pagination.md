# Standard pagination Workspace

Pagination Workspace menggunakan Bootstrap 5 sebagai fondasi UI, dengan warna dan spacing Basilindo Workspace. Setiap daftar server-side wajib:

- panel ringkasan yang dapat dilipat pada tampilan mobile memakai container, header, border, dan radius global `.workspace-mobile-panel`, konsisten dengan panel filter;
- menerjemahkan navigasi halaman sebelumnya/berikutnya ke Bahasa Indonesia dan menjaga tombol pagination tetap mudah disentuh pada layar kecil;
- pada layar kecil, grup pagination memakai class global `.workspace-pagination-mobile` dan berada di tengah footer dengan jarak konsisten serta urutan tombol halaman pertama, sebelumnya, hingga empat nomor halaman di sekitar halaman aktif, berikutnya, dan halaman terakhir. Tombol navigasi memakai ikon saja; tombol compact memiliki kontras jelas untuk normal, aktif, hover, dan disabled;
- class dan style mobile ini diterapkan konsisten ke semua paginator tabel, termasuk footer khusus seperti monitor queue, pada render awal maupun ketika fragment pagination baru dimasukkan melalui AJAX;

- menggunakan pilihan jumlah baris standar `10`, `25`, `50`, dan `100`; default standar adalah `10` kecuali requirement fitur menetapkan default lain secara eksplisit;

- menggunakan `paginate()` dan query yang sama untuk search, sorting, dan pagination;
- mempertahankan filter dan urutan pada link halaman;
- menerima pencarian, filter, sorting kolom, dan jumlah baris melalui parameter GET yang divalidasi dan di-whitelist di server;
- menggunakan multi-select searchable untuk filter relasi ketika satu record dapat terkait dengan beberapa pilihan, lalu memproses semua nilai terpilih pada query server-side;
- mengatur sorting dan filter pada query sebelum `paginate()`, lalu meneruskan seluruh parameter dengan `withQueryString()`;
- selalu memakai filter, sorting, reset, pagination, dan perubahan jumlah baris berbasis AJAX tanpa reload penuh. Request partial memakai `partial=1` dan header `X-Requested-With`; controller mengembalikan JSON `{ "html": "..." }` yang berisi tabel serta pagination terbaru;
- memasang delegated handler sorting/pagination melalui handler bersama `workspace/resources/js/app.js` bila kartu tabel berada di luar form filter; event pagination tidak boleh bergantung pada bubbling ke form filter;
- hanya mengirim pencarian/filter ketika pengguna menekan `Terapkan` atau Enter; perubahan nilai field tidak otomatis mengambil data, sedangkan `Reset` segera menghapus filter melalui AJAX dan mengembalikan seluruh kontrol visual ke nilai default (teks, tanggal/date picker, select, checkbox, serta label multiselect);
- memakai handler tabel bersama di `workspace/resources/js/app.js` melalui atribut `data-workspace-ajax-table`, `data-workspace-ajax-filter`, `data-workspace-ajax-table-container`, `data-workspace-ajax-sort`, `data-workspace-ajax-reset`, dan `data-workspace-ajax-error`. State filter dan sorting tetap di query string/history; back/forward browser memuat ulang tabel sesuai URL;
- mendukung loading, error, empty state, pembatalan request lama, dan fallback halaman GET penuh;
- menampilkan ringkasan rentang data dan jumlah total;
- menyediakan filter dan pilihan jumlah record per halaman jika resource membutuhkannya;
- menggunakan tinggi kontrol filter yang seragam, serta menempatkan tombol `Reset` dan `Terapkan` dalam satu grup aksi yang menyatu dengan radius luar pada sisi kiri dan kanan;
- menyusun lebar field filter dalam grid proporsional sesuai prioritas konten, menjaga grup aksi tetap rata kanan, dan memakai background primary pada tombol `Terapkan`;
- menyelaraskan posisi floating label multiselect dengan kontrolnya ketika wrapper multiselect memiliki ruang vertikal tambahan;
- mempertahankan offset floating label multiselect sebagai aturan akhir komponen agar tetap sejajar setelah wrapper filter diberi padding;
- setiap field pada panel filter wajib memakai struktur global `.workspace-floating-field`, dengan control sebelum label dan class input/select/multiselect yang sama seperti form create/edit;
- struktur panel filter daftar wajib mengikuti pola standar `form.workspace-list-filter-form` lalu `.row.g-2.align-items-end`, setiap field berada di dalam wrapper `col-*`, dan kontrol dibungkus `.workspace-floating-field`; layout khusus resource hanya boleh mengatur proporsi kolom melalui class barisnya;
- dropdown multiselect di dalam `.workspace-floating-field` wajib mengikuti tinggi dan padding kontrol input/select global agar tidak membuat field lebih tinggi;
- wrapper `.workspace-dropdown-multiselect` juga wajib memakai tinggi dan padding vertikal yang sama, bukan hanya tombol trigger di dalamnya;
- menggunakan baris tabel compact dengan padding vertikal yang tidak berlebihan;
- menggunakan style tabel global `.workspace-table-card` pada container, `.workspace-data-table` pada tabel, serta `.workspace-list-pagination` pada footer bila tabel membutuhkan tampilan kartu putih, header abu-abu uppercase, divider halus, hover lembut, dan pagination yang konsisten; lebar scroll minimum dapat diatur melalui `--workspace-table-min-width` dan modifier konteks seperti `.workspace-data-table--claims`;
- memakai `.workspace-table-action-toggle` dan `.workspace-table-action-menu` untuk aksi per baris; menu diposisikan fixed di luar container tabel dan dapat dipindahkan ke `document.body` agar tidak terpotong overflow;
- menjaga menu aksi global tetap compact (lebar sekitar 172px), dengan permukaan berlapis, aksen gradasi halus, tile ikon kecil, elevasi lembut, animasi masuk singkat, serta state hover/focus yang jelas; gerakan dinonaktifkan saat pengguna memilih reduced motion;
- menutup menu aksi setelah pengguna memilih tindakan apa pun, termasuk tombol yang membuka modal;
- menetapkan lebar kolom tabel secara proporsional terhadap isi dan prioritas informasi; kolom nominal cukup untuk angka/mata uang, status dibatasi agar tidak mengambil ruang berlebih, dan Aksi tetap ringkas;
- menggunakan tombol aksi ukuran `btn-sm` dan tabel `table-sm` untuk daftar data yang padat;
- bila tabel memiliki aksi per baris, kolom `Aksi` hanya menampilkan tombol dropdown compact berikon tiga titik vertikal; seluruh tautan/form aksi ditempatkan di menu ringkas dengan ikon, dan authorization setiap aksi tetap dipertahankan;
- menu aksi baris harus tampil di atas container tabel dan tidak terpotong oleh scroll/overflow; gunakan class global `.workspace-table-action-toggle`/`.workspace-table-action-menu` dan pindahkan menu fixed ke `document.body`;
- menyediakan state loading, empty state, dan error state yang layak.

`pos-laravel-admin` menjadi referensi pola pagination Bootstrap, sedangkan warna aktif, border, radius, dan ukuran diselaraskan dengan token visual Workspace.
# Spacing panel filter daftar

- Seluruh panel filter pada halaman daftar memakai class global `.workspace-list-filter-form` dan style yang didefinisikan di `workspace/resources/css/app.css`.
- Padding atas dan bawah panel filter global adalah 17 px (bertambah 5 px dari 12 px sebelumnya); modifier compact mempertahankan tambahan 5 px dari nilai compact sebelumnya.
- Filter dengan tata letak khusus tetap memakai class global dan modifier `.workspace-list-filter-form--contained` agar padding konten internalnya konsisten.
