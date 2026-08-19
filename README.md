# SPK Pemilihan Supplier Air Mineral — Metode Weighted Product

Aplikasi web **PHP native (tanpa framework) + MySQL** untuk Sistem Pendukung Keputusan
pemilihan supplier air mineral di **NAIR Distributor Minuman & Gas**, dibangun persis
mengikuti struktur, kriteria, dan algoritma pada paper Tugas Akhir
(Athal Naufal Aryaputra — 202243500741, UNINDRA).

## Cara Menjalankan (Laragon / XAMPP)

1. Salin folder `spk-wp` ke direktori web server, mis. `C:\laragon\www\spk-wp`.
2. Buat database & import skema:
   - Buka phpMyAdmin → import file **`database.sql`**.
3. Salin **`config/database.example.php`** → **`config/database.php`**, sesuaikan kredensial (default Laragon: user `root`, password kosong). File asli di-*gitignore*.
4. Set kata sandi login: buka di browser **satu kali**
   `http://localhost/spk-wp/auth/seed_password.php`, lalu hapus file tersebut.
5. Buka **`http://localhost/spk-wp/`**.
   Login demo: **admin / admin123**

## Struktur Program

```
spk-wp/
├── index.php                  # redirect ke login/dashboard
├── database.sql               # skema + data sesuai paper (6 kriteria, 5 supplier)
├── config/database.php        # koneksi PDO
├── auth/
│   ├── login.php  logout.php  seed_password.php
├── includes/
│   ├── auth.php               # proteksi sesi
│   ├── header.php footer.php  # layout (sidebar + topbar, glassmorphism)
│   └── wp_engine.php          # mesin perhitungan Weighted Product
├── pages/
│   ├── dashboard.php          # ringkasan + ranking
│   ├── kriteria.php           # CRUD kriteria + atribut + bobot
│   ├── alternatif.php         # CRUD supplier
│   ├── penilaian.php          # input matriks keputusan (skala 1–5)
│   ├── perhitungan.php        # tahapan WP: normalisasi → Vektor S → Vektor V
│   └── hasil.php              # ranking akhir + kesimpulan
└── assets/css/style.css       # tema "Aquatic Glass"
```

## Algoritma Weighted Product (sesuai BAB III & IV paper)

1. **Matriks Keputusan (X)** — nilai supplier × kriteria.
2. **Normalisasi bobot**: `Wj* = Wj / ΣWj` sehingga `ΣWj* = 1`.
3. **Vektor S**: `Si = Π (Xij ^ Wj*)`; pangkat **positif** untuk *benefit*, **negatif** untuk *cost*.
4. **Vektor V**: `Vi = Si / ΣS`.
5. **Ranking**: nilai V tertinggi = supplier terbaik.

### Data uji (dari paper) & hasil verifikasi
Kriteria: C1 Harga (cost), C2 Kualitas (benefit), C3 Ketepatan Waktu (benefit),
C4 Kapasitas Stok (benefit), C5 Layanan Purna Jual (benefit), C6 Jarak (cost).
Bobot: 0.25 / 0.20 / 0.20 / 0.15 / 0.10 / 0.10 (Σ = 1.00).

Hasil ranking: **S4 Bening Abadi (terbaik, V=0.2436)** → S5 → S2 → S1 → S3.

## Desain
Tema **Aquatic Glass**: gradient deep-water biru–teal, kartu *frosted glass*
(glassmorphism — tren UI dominan 2026), aksen cyan jernih, bento stat grid,
responsif hingga mobile, mendukung `prefers-reduced-motion`.

## Menjalankan 100 Data Konkret (8 Kriteria)
Setelah import `database.sql`, import **`database_seed_100.sql`** untuk memuat
**100 supplier konkret** yang produknya berasal dari merek air mineral nyata di
Indonesia (Aqua, Le Minerale, Cleo, Amidis, Crystalline, VIT, Ades, Nestle Pure
Life, Club, Pristine, Equil, dll) yang didistribusikan oleh depot-depot di wilayah
Depok/Jabodetabek. Nilai kriteria dikonversi dari parameter terukur (pH, kekeruhan,
TDS, harga galon). Buka kembali aplikasi — seluruh perhitungan WP & ranking otomatis
memakai 100 data tersebut.

Hasil: **Depot Cleo Tapos (merek Cleo, S011)** menjadi rekomendasi terbaik
(V = 0.014294), unggul karena kemurnian tinggi (TDS & kekeruhan rendah) + harga
kompetitif. Angka pada program identik dengan lampiran Excel dan dokumen BAB IV.
