-- ============================================
-- Bengkel Bpk. Ardians - Database Schema
-- ============================================

SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS cs_messages;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS reservation_services;
DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS spare_parts;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS customers;
DROP TABLE IF EXISTS admins;

SET FOREIGN_KEY_CHECKS = 1;

-- 1. Tabel admins
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Tabel customers
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    no_telp VARCHAR(20) NOT NULL,
    alamat TEXT,
    plat_nomor VARCHAR(15) NOT NULL,
    jenis_kendaraan ENUM('motor', 'mobil') NOT NULL DEFAULT 'motor',
    merek_kendaraan VARCHAR(50),
    tahun_kendaraan YEAR,
    foto_profil VARCHAR(255) DEFAULT NULL,
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 3. Tabel services (layanan bengkel)
CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_layanan VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    harga_estimasi DECIMAL(10,2) NOT NULL DEFAULT 0,
    durasi_estimasi INT NOT NULL DEFAULT 60 COMMENT 'dalam menit',
    gambar VARCHAR(255) DEFAULT NULL,
    kategori VARCHAR(50) DEFAULT 'umum',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Tabel spare_parts
CREATE TABLE spare_parts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_part VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    harga DECIMAL(10,2) NOT NULL DEFAULT 0,
    stok INT NOT NULL DEFAULT 0,
    gambar VARCHAR(255) DEFAULT NULL,
    kategori VARCHAR(50) DEFAULT 'umum',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 5. Tabel reservations
CREATE TABLE reservations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    tanggal_servis DATE NOT NULL,
    jam_servis TIME NOT NULL,
    keluhan TEXT,
    status ENUM('menunggu','reserved','in_progress','selesai','dibatalkan') NOT NULL DEFAULT 'menunggu',
    catatan_admin TEXT DEFAULT NULL,
    total_estimasi DECIMAL(10,2) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 6. Tabel reservation_services (pivot)
CREATE TABLE reservation_services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    service_id INT NOT NULL,
    harga_aktual DECIMAL(10,2) NOT NULL DEFAULT 0,
    qty INT NOT NULL DEFAULT 1,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 7. Tabel payments
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    reservation_id INT NOT NULL,
    metode ENUM('bank_transfer','e_wallet','tunai') NOT NULL DEFAULT 'bank_transfer',
    nama_provider VARCHAR(50) COMMENT 'BCA, BRI, GoPay, OVO, dll.',
    no_rekening VARCHAR(50) DEFAULT NULL,
    total_bayar DECIMAL(10,2) NOT NULL DEFAULT 0,
    status_bayar ENUM('menunggu','menunggu_konfirmasi','lunas','gagal') NOT NULL DEFAULT 'menunggu',
    qr_code_path VARCHAR(255) DEFAULT NULL,
    bukti_bayar VARCHAR(255) DEFAULT NULL,
    catatan VARCHAR(255) DEFAULT NULL,
    paid_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (reservation_id) REFERENCES reservations(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 8. Tabel cs_messages (customer service)
CREATE TABLE cs_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT DEFAULT NULL,
    nama_pengirim VARCHAR(100) NOT NULL,
    email_pengirim VARCHAR(100) DEFAULT NULL,
    pesan TEXT NOT NULL,
    balasan_admin TEXT DEFAULT NULL,
    status ENUM('belum_dibaca','dibaca','dibalas') NOT NULL DEFAULT 'belum_dibaca',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    replied_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
