# Garis pemisah kartu ringkasan klaim

## Perubahan

- Menggabungkan garis bawah untuk sel berpasangan pada mode Kartu dua kolom agar separator membentang sepanjang kartu.
- Mempertahankan separator sel penuh pada layout satu kolom viewport kecil.
- Memaksa lebar setiap sel mengikuti track grid, mengatasi lebar intrinsik tabel yang sebelumnya membuat sel full-span tetap sempit.

## Verifikasi

- Memeriksa grid card dan batas tiap sel pada viewport sekitar 500 px.
- `git diff --check` dijalankan; build dan test otomatis tidak dijalankan.
