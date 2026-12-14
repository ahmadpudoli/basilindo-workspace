# Dialog Input Rincian Lembur pada Mobile

## Tujuan

Memudahkan pemilihan tanggal, jam mulai, dan jam selesai untuk setiap rincian lembur pada perangkat mobile.

## Cakupan

- Form create, edit draft, dan revisi pengajuan lembur.
- Semua rincian, termasuk rincian yang ditambahkan secara dinamis.

## Kriteria penerimaan

- Pada layar mobile, input tanggal membuka dialog kalender terpusat dengan backdrop dan tombol **Batal**/**OK**.
- Pada layar mobile, input jam mulai dan selesai membuka dialog pemilih jam terpusat dengan tombol **Batal**/**OK**.
- Daftar jam dan menit tetap berada di dalam dialog dan dapat digulir; browser tidak membuka menu pilihan native yang meluap dari layar.
- Pilihan jam dan menit pada dialog mobile menggunakan tipografi 18 px dan target sentuh yang lega, minimal 40 px per baris.
- Pilihan tanggal dan waktu bersifat sementara sampai pengguna menekan **OK**.
- **Batal**, tombol Escape, atau menekan backdrop menutup dialog tanpa mengubah nilai sebelumnya.
- Nilai yang dikonfirmasi tetap mengikuti validasi form dan batas tanggal yang berlaku.
- Pada desktop, kalender tetap berupa popover dan pemilih waktu tetap berupa popup.
