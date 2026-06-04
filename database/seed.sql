-- ============================================
-- Bengkel Bpk. Ardians - Seed Data
-- ============================================

-- Admin (password: admin123)
INSERT INTO admins (username, email, password, nama_lengkap) VALUES
('ardians', 'ardians@bengkel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'Bapak Ardians'),
('admin', 'admin@bengkel.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', 'Admin Bengkel');

-- Customers (password semua: user123)
INSERT INTO customers (nama, email, password, no_telp, alamat, plat_nomor, jenis_kendaraan, merek_kendaraan, tahun_kendaraan) VALUES
('Budi Santoso', 'budi@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', '081234567890', 'Jl. Merdeka No. 12, Surakarta', 'AD 1234 AB', 'motor', 'Honda Beat', 2020),
('Siti Rahayu', 'siti@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', '082345678901', 'Jl. Veteran No. 5, Solo', 'AD 5678 CD', 'mobil', 'Toyota Avanza', 2019),
('Ahmad Fauzi', 'ahmad@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', '083456789012', 'Jl. Diponegoro No. 8, Surakarta', 'AD 9012 EF', 'motor', 'Yamaha NMAX', 2021),
('Dewi Lestari', 'dewi@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', '084567890123', 'Jl. Slamet Riyadi No. 20, Solo', 'AD 3456 GH', 'mobil', 'Honda Brio', 2022),
('Roni Wibowo', 'roni@gmail.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.', '085678901234', 'Jl. Gatot Subroto No. 3, Surakarta', 'AD 7890 IJ', 'motor', 'Honda Vario', 2018);

-- Services
INSERT INTO services (nama_layanan, deskripsi, harga_estimasi, durasi_estimasi, kategori) VALUES
('Ganti Oli Mesin', 'Penggantian oli mesin dengan oli berkualitas tinggi, cocok untuk semua jenis kendaraan. Termasuk pengecekan level oli dan filter.', 75000, 30, 'perawatan'),
('Ganti Oli Transmisi', 'Penggantian oli transmisi untuk menjaga performa perpindahan gigi tetap halus dan optimal.', 85000, 45, 'perawatan'),
('Tune Up Motor', 'Servis lengkap meliputi busi, filter udara, karburator/injeksi, dan penyetelan mesin agar performa optimal.', 150000, 90, 'tune_up'),
('Tune Up Mobil', 'Servis berkala mobil: filter udara, busi, throttle body cleaning, dan pengecekan sistem kelistrikan.', 350000, 120, 'tune_up'),
('Cleaning Karburator', 'Pembersihan karburator menyeluruh untuk mengatasi boros bensin dan tarikan mesin yang berat.', 80000, 60, 'cleaning'),
('Cuci Motor', 'Pencucian motor lengkap dengan shampo khusus dan pengeringan sempurna.', 25000, 30, 'cleaning'),
('Cuci Mobil', 'Pencucian mobil interior dan eksterior dengan peralatan profesional.', 75000, 60, 'cleaning'),
('Ganti Ban Motor', 'Penggantian ban motor (luar/dalam) dengan berbagai pilihan merek. Harga belum termasuk ban.', 25000, 20, 'ban'),
('Ganti Ban Mobil', 'Penggantian ban mobil beserta balancing dan spooring. Harga belum termasuk ban.', 100000, 45, 'ban'),
('Servis Rem Motor', 'Pengecekan dan perbaikan sistem rem (kampas rem, minyak rem, kabel rem).', 60000, 40, 'rem'),
('Servis Rem Mobil', 'Pengecekan dan perbaikan sistem rem mobil termasuk cakram dan kampas rem.', 200000, 90, 'rem'),
('Ganti Aki', 'Penggantian aki kendaraan dengan aki baru. Harga belum termasuk aki.', 35000, 20, 'kelistrikan');

-- Spare parts
INSERT INTO spare_parts (nama_part, deskripsi, harga, stok, kategori) VALUES
('Oli Mesin Enduro 4T 0.8L', 'Oli mesin khusus motor 4 tak, viskositas 10W-40, cocok iklim tropis.', 45000, 50, 'oli'),
('Oli Mesin Shell Helix 1L', 'Oli mesin premium untuk mobil, teknologi aktif cleansing.', 85000, 30, 'oli'),
('Filter Oli Motor Universal', 'Filter oli motor aftermarket, kompatibel berbagai merek motor.', 25000, 40, 'filter'),
('Filter Udara Honda Beat', 'Filter udara original Honda Beat, memastikan pembakaran optimal.', 35000, 20, 'filter'),
('Busi NGK Motor', 'Busi NGK CR6HSA untuk motor Honda. Pengapian lebih stabil dan irit bahan bakar.', 22000, 60, 'pengapian'),
('Busi Denso Mobil', 'Busi Denso untuk mesin mobil 1000-1500cc. Daya tahan tinggi.', 45000, 35, 'pengapian'),
('Kampas Rem Depan Motor', 'Kampas rem cakram motor aftermarket, daya pengereman baik.', 55000, 25, 'rem'),
('Kampas Rem Mobil (1 Set)', 'Kampas rem mobil satu set (4 buah), untuk mobil LCGC/city car.', 250000, 15, 'rem'),
('Aki Motor GS GTZ5S', 'Aki motor basah GS GTZ5S 5Ah, untuk motor 100-150cc.', 180000, 12, 'aki'),
('Aki Mobil GS NS40Z', 'Aki mobil GS MF NS40Z 35Ah, maintenance free.', 650000, 8, 'aki'),
('Ban Motor IRC NR78 80/90-14', 'Ban luar motor tubles 80/90-14 untuk motor matic.', 210000, 20, 'ban'),
('Minyak Rem DOT 3 100ml', 'Minyak rem DOT 3 kemasan 100ml, cocok untuk motor dan mobil kecil.', 15000, 45, 'rem'),
('Sabuk/V-Belt Honda Vario', 'V-Belt matic Honda Vario 125/150 original, pengganti CVT.', 125000, 18, 'transmisi'),
('Gear Set Motor (Kamprat)', 'Set gigi kamprat motor bebek/matic aftermarket berkualitas.', 95000, 22, 'transmisi');

-- Reservations
INSERT INTO reservations (customer_id, tanggal_servis, jam_servis, keluhan, status, catatan_admin, total_estimasi) VALUES
(1, CURDATE(), '09:00:00', 'Oli sudah lama tidak ganti, sekitar 3000km sejak ganti terakhir.', 'in_progress', 'Dikerjakan oleh mekanik Joko', 75000),
(2, CURDATE(), '10:00:00', 'Mobil terasa boros bensin dan akselerasi kurang responsif.', 'reserved', 'Konfirmasi via WA sudah dikirim', 350000),
(3, DATE_ADD(CURDATE(), INTERVAL 1 DAY), '08:00:00', 'Bunyi berisik saat ngerem, kampas rem mungkin sudah tipis.', 'menunggu', NULL, 60000),
(4, DATE_SUB(CURDATE(), INTERVAL 2 DAY), '13:00:00', 'Servis rutin 6 bulanan mobil.', 'selesai', 'Selesai, semua normal', 425000),
(5, DATE_SUB(CURDATE(), INTERVAL 5 DAY), '14:00:00', 'Motor susah distarter dan lampu kedip-kedip.', 'selesai', 'Ganti aki baru', 215000),
(1, DATE_SUB(CURDATE(), INTERVAL 10 DAY), '09:30:00', 'Ban bocor, minta ganti ban baru.', 'selesai', 'Ban luar dan dalam sudah diganti', 235000);

-- Reservation services
INSERT INTO reservation_services (reservation_id, service_id, harga_aktual, qty) VALUES
(1, 1, 75000, 1),
(2, 4, 350000, 1),
(3, 10, 60000, 1),
(4, 4, 350000, 1),
(4, 7, 75000, 1),
(5, 12, 35000, 1),
(6, 8, 25000, 1);

-- Payments
INSERT INTO payments (reservation_id, metode, nama_provider, no_rekening, total_bayar, status_bayar, paid_at) VALUES
(4, 'bank_transfer', 'BCA', '1234567890', 425000, 'lunas', DATE_SUB(NOW(), INTERVAL 2 DAY)),
(5, 'e_wallet', 'GoPay', '085678901234', 215000, 'lunas', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(6, 'tunai', NULL, NULL, 235000, 'lunas', DATE_SUB(NOW(), INTERVAL 10 DAY)),
(1, 'bank_transfer', 'BRI', '0987654321', 75000, 'menunggu', NULL),
(2, 'e_wallet', 'OVO', '082345678901', 350000, 'menunggu', NULL);

-- CS Messages
INSERT INTO cs_messages (customer_id, nama_pengirim, email_pengirim, pesan, balasan_admin, status, replied_at) VALUES
(1, 'Budi Santoso', 'budi@gmail.com', 'Selamat pagi, apakah bisa servis motor di hari Minggu?', 'Selamat pagi Pak Budi! Bengkel kami buka setiap hari Senin-Sabtu pukul 08.00-17.00. Untuk hari Minggu kami tutup. Terima kasih.', 'dibalas', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(3, 'Ahmad Fauzi', 'ahmad@gmail.com', 'Berapa estimasi biaya ganti kampas rem depan NMAX?', 'Untuk ganti kampas rem depan NMAX estimasi Rp 55.000 (jasa) + kampas rem sekitar Rp 55.000. Total sekitar Rp 110.000. Silakan booking terlebih dahulu ya Pak.', 'dibalas', NOW()),
(NULL, 'Tamu', 'tamu@email.com', 'Apakah tersedia jasa antar jemput kendaraan?', NULL, 'belum_dibaca', NULL),
(2, 'Siti Rahayu', 'siti@gmail.com', 'Saya mau tanya, estimasi waktu tune up mobil berapa lama?', NULL, 'dibaca', NULL);
