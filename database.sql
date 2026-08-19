-- =====================================================================
-- DATABASE: SPK Pemilihan Supplier Air Mineral - Metode Weighted Product
-- Studi Kasus: NAIR Distributor Minuman & Gas, Depok
-- Berdasarkan Tugas Akhir: Athal Naufal Aryaputra (202243500741) - UNINDRA
-- =====================================================================

CREATE DATABASE IF NOT EXISTS spk_wp_nair
  CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE spk_wp_nair;

-- ---------------------------------------------------------------------
-- Tabel User (Login Admin / Manajemen)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    nama      VARCHAR(100)  NOT NULL,
    username  VARCHAR(50)   NOT NULL UNIQUE,
    password  VARCHAR(255)  NOT NULL,
    role      ENUM('admin','manajemen') DEFAULT 'admin',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- password default: admin123 (hash bcrypt valid, langsung bisa login)
INSERT INTO users (nama, username, password, role) VALUES
('Manajemen Nair', 'admin', '$2y$10$NnMmfxzvYW2P30Epc80hFO8O6B/reO8f0auV7kKRgiGsr2Z70LyC6', 'manajemen');
-- hash di atas valid untuk 'admin123' (auth.php memakai password_verify).

-- ---------------------------------------------------------------------
-- Tabel Kriteria (C1..C6) - sesuai Tabel 4.2 paper
-- ---------------------------------------------------------------------
CREATE TABLE kriteria (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    kode      VARCHAR(5)    NOT NULL UNIQUE,
    nama      VARCHAR(100)  NOT NULL,
    atribut   ENUM('benefit','cost') NOT NULL,
    bobot     DECIMAL(6,4)  NOT NULL,
    keterangan VARCHAR(50)
) ENGINE=InnoDB;

INSERT INTO kriteria (kode, nama, atribut, bobot, keterangan) VALUES
('C1', 'Harga Per Galon',              'cost',    0.25, 'Sangat Penting'),
('C2', 'Kualitas Air',                 'benefit', 0.20, 'Penting'),
('C3', 'Ketepatan Waktu Pengiriman',   'benefit', 0.20, 'Penting'),
('C4', 'Kapasitas Stok / Ketersediaan','benefit', 0.15, 'Cukup Penting'),
('C5', 'Layanan Purna Jual',           'benefit', 0.10, 'Kurang Penting'),
('C6', 'Jarak / Lokasi Supplier',      'cost',    0.10, 'Kurang Penting');

-- ---------------------------------------------------------------------
-- Tabel Alternatif / Supplier (S1..S5) - sesuai Tabel 4.1 paper
-- ---------------------------------------------------------------------
CREATE TABLE alternatif (
    id        INT AUTO_INCREMENT PRIMARY KEY,
    kode      VARCHAR(5)    NOT NULL UNIQUE,
    nama      VARCHAR(100)  NOT NULL,
    alamat    VARCHAR(150),
    keterangan TEXT
) ENGINE=InnoDB;

INSERT INTO alternatif (kode, nama, alamat, keterangan) VALUES
('S1', 'Tirta Jaya',    'Jl. Raya Depok No. 12',    'Supplier lokal wilayah Depok, menyediakan galon isi ulang bermerek'),
('S2', 'Aqua Prima',    'Jl. Margonda Raya No. 45', 'Distributor resmi air mineral bermerek nasional wilayah Depok'),
('S3', 'Sumber Sehat',  'Jl. Sawangan No. 7',       'Supplier air mineral dengan sumber mata air pegunungan Bogor'),
('S4', 'Bening Abadi',  'Jl. Cinere Raya No. 23',   'Distributor air mineral galon berbasis regional Jabodetabek'),
('S5', 'Mitra Galon',   'Jl. Limo Raya No. 9',      'Supplier air mineral galon dengan layanan antar cepat');

-- ---------------------------------------------------------------------
-- Tabel Penilaian (Matriks Keputusan X) - sesuai matriks paper, skala 1-5
-- ---------------------------------------------------------------------
CREATE TABLE penilaian (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    alternatif_id INT NOT NULL,
    kriteria_id   INT NOT NULL,
    nilai         DECIMAL(8,2) NOT NULL,
    UNIQUE KEY uniq_alt_kri (alternatif_id, kriteria_id),
    FOREIGN KEY (alternatif_id) REFERENCES alternatif(id) ON DELETE CASCADE,
    FOREIGN KEY (kriteria_id)   REFERENCES kriteria(id)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- Matriks Keputusan (C1 C2 C3 C4 C5 C6)
-- S1 Tirta Jaya   : 3 4 3 3 3 3
-- S2 Aqua Prima   : 4 4 4 4 4 4
-- S3 Sumber Sehat : 5 3 3 3 3 5
-- S4 Bening Abadi : 3 5 5 4 4 3
-- S5 Mitra Galon  : 4 4 5 4 3 4
INSERT INTO penilaian (alternatif_id, kriteria_id, nilai) VALUES
(1,1,3),(1,2,4),(1,3,3),(1,4,3),(1,5,3),(1,6,3),
(2,1,4),(2,2,4),(2,3,4),(2,4,4),(2,5,4),(2,6,4),
(3,1,5),(3,2,3),(3,3,3),(3,4,3),(3,5,3),(3,6,5),
(4,1,3),(4,2,5),(4,3,5),(4,4,4),(4,5,4),(4,6,3),
(5,1,4),(5,2,4),(5,3,5),(5,4,4),(5,5,3),(5,6,4);
