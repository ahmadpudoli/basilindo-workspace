# Log implementasi relasi client dan Opportunity Won pada Project

## Perubahan

- Dropdown perusahaan client mandiri mendukung pencarian nama client/PIC dan menyajikan hasil dalam tabel. PIC diambil dari contact utama account CRM yang lolos pemeriksaan akses; jika tidak ada atau tidak dapat dilihat, tampil `—`.

- Form tambah dan ubah Project menyediakan pilihan Project mandiri atau dari Opportunity Won.
- Mode mandiri mendukung pemilihan Company client aktif yang berada dalam scope akses user, termasuk tanpa client.
- Mode Opportunity mengambil client dari account yang dipetakan ke Company client, dan menampilkan ringkasan client turunan.
- Pilihan sumber Project dipindahkan ke awal form. Mode Opportunity kini memilih perusahaan operasional secara otomatis dari Opportunity; mode mandiri tetap meminta pilihan perusahaan.
- Menambahkan jarak vertikal antar-field perusahaan operasional dan perusahaan client pada mode mandiri.
- Menambah jarak antara label “Pilih sumber project” dan kartu pilihan mode.
- Menambah ruang atas pada blok pilihan sumber agar tidak menempel ke header panel formulir.
- Menjaga jarak blok pilihan dari header memakai margin fieldset, sementara jarak legend ke kartu dikembalikan rapat setelah review menemukan padding atas membuatnya renggang.
- Opportunity dibatasi ke `won_at`, Company operasional pemilik Project, akses CRM user, Company client aktif, dan tautan Project yang belum dipakai.
- Pergantian client mempertahankan party Project lainnya dan mengganti primary client. Pergantian mode/Opportunity melepas tautan CRM lama milik Project.
- Project Odoo dan relasi CRM yang tidak dapat dilihat user ditampilkan baca-saja. Perubahan relasi dicatat dengan ID pada audit log.
- Requirement dan keputusan arsitektur dicatat dan checklist diperbarui.
- Form Project mandiri memakai dropdown client yang bisa dicari; tabel hasil menampilkan nama perusahaan dan contact CRM utama (PIC) yang lolos scope akses. Pemilihan tetap mengirim `client_company_id` yang sama dan dropdown terkunci pada mode Opportunity.

## Koreksi PIC

- Tampilan PIC kini memuat semua contact CRM pada account yang dipetakan ke client, tidak hanya contact dengan `is_primary=true`. Nama, email, dan nomor HP ikut tersedia untuk pencarian; hasil tetap dibatasi oleh akses account dan contact.
- Pemeriksaan database lokal menunjukkan tabel contact CRM kosong, tetapi proyeksi lokal `res_partner` memiliki 22 contact child untuk perusahaan client; dropdown juga membaca proyeksi lokal itu tanpa koneksi ke database Odoo.
- Tombol pilihan di popup dropdown client ditambahkan ke pengecualian classifier easing global.
- Tabel dropdown client menampilkan label Global atau scope perusahaan operasional, email/telepon perusahaan dari proyeksi partner lokal, serta daftar PIC; pencarian mencakup scope dan kontak perusahaan.
- Panel dropdown disamakan lebarnya dengan field pemicu dan kotak pencarian dibuat sticky di bagian atas saat hasil di-scroll.
- Klik pada area mana pun dari baris tabel client kini memilih baris tersebut.
- Jarak field perusahaan operasional dan client pada form project dibuat konsisten; tautan Batal tidak lagi bergaris bawah.
- Padding horizontal fieldset pilihan sumber mengikuti gutter grid Bootstrap, sehingga pilihan sumber dan field perusahaan sejajar dengan input lainnya.
- Pemilih Opportunity Won mengikuti dropdown tabel searchable pada form Lembur HRIS, dengan status, client, kontak, dan perusahaan pemilik; filter server tetap membatasi hasil pada Won.
- Lebar dropdown Opportunity disamakan dengan input pemicu pada desktop; pada mobile dibuka sebagai dialog terpusat dengan backdrop, fokus keyboard terjaga, dan scroll halaman dikunci selama dialog tampil.

## Verifikasi

- `git diff --check` dijalankan; tidak menemukan whitespace error. Git menampilkan peringatan normal tentang konversi line ending pada beberapa file yang sudah berubah.
- `php -l workspace/app/Modules/ProjectManagement/Application/ProjectRelationshipService.php` berhasil; `git diff --check` untuk perubahan ini bersih.
- Test otomatis tidak ditambahkan atau dijalankan pada pekerjaan ini; checklist menandai pekerjaan berjalan hingga cakupan test ditambahkan.

## Risiko tersisa

- Penulisan relasi menggunakan koneksi database Core dan CRM yang berbeda; keduanya tidak berada dalam satu transaksi database terdistribusi. Konflik tautan Opportunity dikunci dan divalidasi pada transaksi CRM, sementara kegagalan sebelum transaksi Core selesai akan membatalkan perubahan Core.
