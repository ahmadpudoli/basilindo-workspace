# Requirement: Relasi client dan Opportunity Won pada Project

## Tujuan

Form Project dapat menyimpan client secara langsung atau menghubungkan Project ke Opportunity Won dan mengikuti Company client yang dipetakan pada account Opportunity.

## Acceptance criteria

- Form tambah dan ubah Project menyediakan mode **Project mandiri** dan **Dari Opportunity Won**.
- Pilihan sumber Project ditampilkan sebelum pilihan perusahaan. Pada mode Opportunity, user memilih Opportunity lebih dulu dan perusahaan operasional internal otomatis mengikuti `opportunities.company_id`; user tidak diminta memilih perusahaan lagi.
- Pada mode Project mandiri, field perusahaan operasional dan perusahaan client memiliki jarak vertikal yang jelas.
- Label pilihan sumber Project memiliki jarak yang cukup sebelum kartu pilihan Project mandiri dan Opportunity Won.
- Blok pilihan sumber Project memiliki jarak atas yang jelas dari garis bawah header panel formulir.
- Ruang atas panel pilihan cukup pada layout aktual ketika berada tepat di bawah header formulir Project.
- Project mandiri boleh memilih Company ber-role `client` yang terlihat oleh user; client bersifat opsional untuk project internal.
- Pilihan perusahaan client pada mode mandiri dapat dicari berdasarkan nama client, nama contact, email, atau nomor HP dan tampil dalam tabel; contact CRM dan contact Odoo dari proyeksi lokal yang account serta client-nya berada dalam scope akses ditampilkan sebagai PIC beserta email dan nomor HP.
- Tabel pilihan client menampilkan scope visibilitas client (Global atau daftar perusahaan operasional yang ditetapkan), kontak perusahaan dari proyeksi lokal, serta detail PIC.
- Kotak pencarian selebar field pemicu dropdown dan tetap menempel di bagian atas panel saat daftar client di-scroll.
- Pilihan Opportunity Won memakai pola dropdown tabel searchable dari pemilih Opportunity pada form Lembur HRIS; hasil hanya memuat Opportunity Won yang dapat diakses, dengan kolom status, client, kontak, dan perusahaan pemilik.
- Lebar dropdown desktop mengikuti lebar input pemicu; pada mobile pemilih ditampilkan sebagai dialog terpusat dengan backdrop.
- Klik di area mana pun pada baris tabel memilih client terkait.
- Field perusahaan operasional, client, dan field project lain sejajar pada batas kiri/kanan grid yang sama; jarak keduanya konsisten. Tautan aksi Batal tanpa garis bawah.
- Tombol pilihan di dalam dropdown client tidak menggunakan animasi easing global.
- Mode Opportunity hanya menerima Opportunity dengan `won_at` terisi, dalam company operasional yang sama, belum tertaut ke project lain, dan memiliki account yang sudah dipetakan ke Company client.
- Saat Opportunity dipilih, Company client otomatis diturunkan dari `CrmOpportunity.account.partyCompany` dan disimpan sebagai client utama `ProjectParty`; field client tidak dapat menyimpang dari account Opportunity.
- Satu Opportunity hanya tertaut ke satu Project. Mengubah mode atau Opportunity melepas relasi lama milik Project itu saja.
- Relasi vendor/partner lain pada `project_parties` tidak dihapus saat primary client berubah.
- Perubahan relasi pada project lokal mendukung tambah dan ubah. Relasi project bersumber Odoo ditampilkan baca-saja dan tidak menulis balik ke Odoo.
- Boundary memvalidasi company scope, role client, `won_at`, mapping account, serta konflik tautan di server; feedback field terkait juga tersedia di client.
- Perubahan relasi dicatat pada audit trail dengan ID dan status saja.
