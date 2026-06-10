-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jun 08, 2026 at 05:03 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `arm_garage`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `email`, `password`, `nama_lengkap`, `created_at`) VALUES
(1, 'admin', 'admin@bengkel.com', '$2y$10$t.nQjPctv4Xh0NuuMG7f2eTVosJhGQ/4DHbrKNSPhwV264lZT4MYe', 'Admin Bengkel', '2026-06-04 09:50:06');

-- --------------------------------------------------------

--
-- Table structure for table `cs_messages`
--

CREATE TABLE `cs_messages` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `nama_pengirim` varchar(100) NOT NULL,
  `email_pengirim` varchar(100) DEFAULT NULL,
  `pesan` text NOT NULL,
  `balasan_admin` text DEFAULT NULL,
  `status` enum('belum_dibaca','dibaca','dibalas') NOT NULL DEFAULT 'belum_dibaca',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `replied_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cs_messages`
--

INSERT INTO `cs_messages` (`id`, `customer_id`, `nama_pengirim`, `email_pengirim`, `pesan`, `balasan_admin`, `status`, `created_at`, `replied_at`) VALUES
(1, 1, 'Budi Santoso', 'budi@gmail.com', 'Selamat pagi, apakah bisa servis motor di hari Minggu?', 'Selamat pagi Pak Budi! Bengkel kami buka setiap hari Senin-Sabtu pukul 08.00-17.00. Untuk hari Minggu kami tutup. Terima kasih.', 'dibalas', '2026-06-04 09:50:06', '2026-06-03 09:50:06'),
(2, 3, 'Ahmad Fauzi', 'ahmad@gmail.com', 'Berapa estimasi biaya ganti kampas rem depan NMAX?', 'Untuk ganti kampas rem depan NMAX estimasi Rp 55.000 (jasa) + kampas rem sekitar Rp 55.000. Total sekitar Rp 110.000. Silakan booking terlebih dahulu ya Pak.', 'dibalas', '2026-06-04 09:50:06', '2026-06-04 09:50:06'),
(3, NULL, 'Tamu', 'tamu@email.com', 'Apakah tersedia jasa antar jemput kendaraan?', 'tidak', 'dibalas', '2026-06-04 09:50:06', '2026-06-08 05:53:48'),
(4, 2, 'Siti Rahayu', 'siti@gmail.com', 'Saya mau tanya, estimasi waktu tune up mobil berapa lama?', '5 hari', 'dibalas', '2026-06-04 09:50:06', '2026-06-08 05:53:59');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `no_telp` varchar(20) NOT NULL,
  `alamat` text DEFAULT NULL,
  `plat_nomor` varchar(15) NOT NULL,
  `jenis_kendaraan` enum('motor','mobil') NOT NULL DEFAULT 'motor',
  `merek_kendaraan` varchar(50) DEFAULT NULL,
  `tahun_kendaraan` year(4) DEFAULT NULL,
  `foto_profil` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `nama`, `email`, `password`, `no_telp`, `alamat`, `plat_nomor`, `jenis_kendaraan`, `merek_kendaraan`, `tahun_kendaraan`, `foto_profil`, `is_active`, `created_at`) VALUES
(1, 'Budi Santoso', 'budi@gmail.com', '$2y$10$74VtWjQ83D2bkxrVDqL4KuqFMWe6vbbRE6o8.e1o/vf7KuSQh7keC', '081234567890', 'Jl. Merdeka No. 12, Surakarta', 'AD 1234 AB', 'motor', 'Honda Beat', '2020', NULL, 1, '2026-06-04 09:50:06'),
(2, 'Siti Rahayu', 'siti@gmail.com', '$2y$10$74VtWjQ83D2bkxrVDqL4KuqFMWe6vbbRE6o8.e1o/vf7KuSQh7keC', '082345678901', 'Jl. Veteran No. 5, Solo', 'AD 5678 CD', 'mobil', 'Toyota Avanza', '2019', NULL, 1, '2026-06-04 09:50:06'),
(3, 'Ahmad Fauzi', 'ahmad@gmail.com', '$2y$10$74VtWjQ83D2bkxrVDqL4KuqFMWe6vbbRE6o8.e1o/vf7KuSQh7keC', '083456789012', 'Jl. Diponegoro No. 8, Surakarta', 'AD 9012 EF', 'motor', 'Yamaha NMAX', '2021', NULL, 1, '2026-06-04 09:50:06'),
(4, 'Dewi Lestari', 'dewi@gmail.com', '$2y$10$74VtWjQ83D2bkxrVDqL4KuqFMWe6vbbRE6o8.e1o/vf7KuSQh7keC', '084567890123', 'Jl. Slamet Riyadi No. 20, Solo', 'AD 3456 GH', 'mobil', 'Honda Brio', '2022', NULL, 1, '2026-06-04 09:50:06'),
(5, 'Roni Wibowo', 'roni@gmail.com', '$2y$10$74VtWjQ83D2bkxrVDqL4KuqFMWe6vbbRE6o8.e1o/vf7KuSQh7keC', '085678901234', 'Jl. Gatot Subroto No. 3, Surakarta', 'AD 7890 IJ', 'motor', 'Honda Vario', '2018', NULL, 1, '2026-06-04 09:50:06');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `reservation_id` int(11) NOT NULL,
  `metode` enum('bank_transfer','e_wallet','tunai') NOT NULL DEFAULT 'bank_transfer',
  `nama_provider` varchar(50) DEFAULT NULL COMMENT 'BCA, BRI, GoPay, OVO, dll.',
  `no_rekening` varchar(50) DEFAULT NULL,
  `total_bayar` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status_bayar` enum('menunggu','menunggu_konfirmasi','lunas','gagal') NOT NULL DEFAULT 'menunggu',
  `qr_code_path` varchar(255) DEFAULT NULL,
  `bukti_bayar` varchar(255) DEFAULT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payments`
--

INSERT INTO `payments` (`id`, `reservation_id`, `metode`, `nama_provider`, `no_rekening`, `total_bayar`, `status_bayar`, `qr_code_path`, `bukti_bayar`, `catatan`, `paid_at`, `created_at`) VALUES
(1, 4, 'bank_transfer', 'BCA', '1234567890', 425000.00, 'lunas', NULL, NULL, NULL, '2026-06-02 09:50:06', '2026-06-04 09:50:06'),
(2, 5, 'e_wallet', 'GoPay', '085678901234', 215000.00, 'lunas', NULL, NULL, NULL, '2026-05-30 09:50:06', '2026-06-04 09:50:06'),
(3, 6, 'tunai', NULL, NULL, 235000.00, 'lunas', NULL, NULL, NULL, '2026-05-25 09:50:06', '2026-06-04 09:50:06'),
(4, 1, 'bank_transfer', 'BRI', '0987654321', 75000.00, 'menunggu', NULL, NULL, NULL, NULL, '2026-06-04 09:50:06'),
(5, 2, 'e_wallet', 'OVO', '082345678901', 350000.00, 'menunggu', NULL, NULL, NULL, NULL, '2026-06-04 09:50:06'),
(6, 8, 'bank_transfer', '', '', 25000.00, 'lunas', 'https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=Arm+Garage%7C%7C%7C25000&choe=UTF-8', 'uploads/bukti/img_1780908522_59b16307.jpg', NULL, '2026-06-08 08:49:03', '2026-06-08 08:48:04'),
(7, 9, 'bank_transfer', '', '', 35000.00, 'menunggu', 'https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=Arm+Garage%7C%7C%7C35000&choe=UTF-8', NULL, NULL, NULL, '2026-06-08 14:25:12');

-- --------------------------------------------------------

--
-- Table structure for table `reservations`
--

CREATE TABLE `reservations` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `tanggal_servis` date NOT NULL,
  `jam_servis` time NOT NULL,
  `keluhan` text DEFAULT NULL,
  `status` enum('menunggu','reserved','in_progress','selesai','dibatalkan') NOT NULL DEFAULT 'menunggu',
  `catatan_admin` text DEFAULT NULL,
  `total_estimasi` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reservations`
--

INSERT INTO `reservations` (`id`, `customer_id`, `tanggal_servis`, `jam_servis`, `keluhan`, `status`, `catatan_admin`, `total_estimasi`, `created_at`, `updated_at`) VALUES
(1, 1, '2026-06-04', '09:00:00', 'Oli sudah lama tidak ganti, sekitar 3000km sejak ganti terakhir.', 'selesai', 'Dikerjakan oleh mekanik Joko', 75000.00, '2026-06-04 09:50:06', '2026-06-08 08:47:33'),
(2, 2, '2026-06-04', '10:00:00', 'Mobil terasa boros bensin dan akselerasi kurang responsif.', 'in_progress', 'Konfirmasi via WA sudah dikirim', 350000.00, '2026-06-04 09:50:06', '2026-06-08 08:43:45'),
(3, 3, '2026-06-05', '08:00:00', 'Bunyi berisik saat ngerem, kampas rem mungkin sudah tipis.', 'menunggu', NULL, 60000.00, '2026-06-04 09:50:06', '2026-06-04 09:50:06'),
(4, 4, '2026-06-02', '13:00:00', 'Servis rutin 6 bulanan mobil.', 'selesai', 'Selesai, semua normal', 425000.00, '2026-06-04 09:50:06', '2026-06-04 09:50:06'),
(5, 5, '2026-05-30', '14:00:00', 'Motor susah distarter dan lampu kedip-kedip.', 'selesai', 'Ganti aki baru', 215000.00, '2026-06-04 09:50:06', '2026-06-04 09:50:06'),
(6, 1, '2026-05-25', '09:30:00', 'Ban bocor, minta ganti ban baru.', 'selesai', 'Ban luar dan dalam sudah diganti', 235000.00, '2026-06-04 09:50:06', '2026-06-04 09:50:06'),
(7, 1, '2026-06-20', '09:00:00', '', 'dibatalkan', NULL, 120000.00, '2026-06-08 08:43:22', '2026-06-08 08:45:11'),
(8, 1, '2026-06-12', '10:30:00', '', 'selesai', NULL, 25000.00, '2026-06-08 08:46:37', '2026-06-08 08:47:49'),
(9, 1, '2026-06-10', '10:00:00', 'sering mati', 'selesai', NULL, 35000.00, '2026-06-08 14:16:30', '2026-06-08 14:24:56');

-- --------------------------------------------------------

--
-- Table structure for table `reservation_services`
--

CREATE TABLE `reservation_services` (
  `id` int(11) NOT NULL,
  `reservation_id` int(11) NOT NULL,
  `service_id` int(11) NOT NULL,
  `harga_aktual` decimal(10,2) NOT NULL DEFAULT 0.00,
  `qty` int(11) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reservation_services`
--

INSERT INTO `reservation_services` (`id`, `reservation_id`, `service_id`, `harga_aktual`, `qty`) VALUES
(1, 1, 1, 75000.00, 1),
(3, 3, 10, 60000.00, 1),
(6, 5, 12, 35000.00, 1),
(7, 6, 8, 25000.00, 1),
(8, 7, 3, 120000.00, 1),
(9, 8, 8, 25000.00, 1),
(10, 9, 12, 35000.00, 1);

-- --------------------------------------------------------

--
-- Table structure for table `services`
--

CREATE TABLE `services` (
  `id` int(11) NOT NULL,
  `nama_layanan` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga_estimasi` decimal(10,2) NOT NULL DEFAULT 0.00,
  `durasi_estimasi` int(11) NOT NULL DEFAULT 60 COMMENT 'dalam menit',
  `gambar` varchar(255) DEFAULT NULL,
  `kategori` varchar(50) DEFAULT 'umum',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `services`
--

INSERT INTO `services` (`id`, `nama_layanan`, `deskripsi`, `harga_estimasi`, `durasi_estimasi`, `gambar`, `kategori`, `is_active`, `created_at`) VALUES
(1, 'Ganti Oli Mesin', 'Penggantian oli mesin dengan oli berkualitas tinggi, cocok untuk motor. Termasuk pengecekan level oli dan filter.', 15000.00, 30, 'uploads/layanan/img_1780891295_ce98ec7b.jpg', 'service ringan', 1, '2026-06-04 09:50:06'),
(3, 'Tune Up Motor', 'Servis lengkap meliputi busi, filter udara, karburator/injeksi, dan penyetelan mesin agar performa optimal.', 120000.00, 90, 'uploads/layanan/img_1780889383_c7eb934b.jpg', 'service berat', 1, '2026-06-04 09:50:06'),
(5, 'Cleaning Karburator', 'Pembersihan karburator menyeluruh untuk mengatasi boros bensin dan tarikan mesin yang berat.', 80000.00, 60, 'uploads/layanan/img_1780889353_08fff6f2.jpg', 'service ringan', 1, '2026-06-04 09:50:06'),
(8, 'Ganti Ban Motor', 'Penggantian ban motor (luar/dalam) dengan berbagai pilihan merek. Harga belum termasuk ban.', 25000.00, 20, 'uploads/layanan/img_1780888795_a247f41c.jpg', 'service berat', 1, '2026-06-04 09:50:06'),
(10, 'Servis Rem Motor', 'Pengecekan dan perbaikan sistem rem (kampas rem, minyak rem, kabel rem).', 40000.00, 40, 'uploads/layanan/img_1780891350_8314ad25.jpg', 'service ringan', 1, '2026-06-04 09:50:06'),
(12, 'Ganti Aki', 'Penggantian aki kendaraan dengan aki baru. Harga belum termasuk aki.', 35000.00, 20, 'uploads/layanan/img_1780891316_17b3b94b.jpg', 'service berat', 1, '2026-06-04 09:50:06'),
(13, 'Cleaning cvt', 'proses membongkar, membersihkan, dan melumasi komponen transmisi motor matic untuk menghilangkan debu, kotoran, dan sisa gemuk (grease).', 30000.00, 60, 'uploads/layanan/img_1780902529_c2715bf8.jpg', 'service ringan', 1, '2026-06-08 07:08:49'),
(14, 'Ganti air radiator', 'Menguras dan mengisi ulang coolant untuk motor berpendingin cairan.\r\nharga belum termasuk air radiator', 5000.00, 60, 'uploads/layanan/img_1780904302_9aac14ac.jpg', 'service ringan', 1, '2026-06-08 07:38:22'),
(15, 'Service Shockbreaker', 'Ganti oli shock depan atau ganti sil shock yang bocor.', 15000.00, 60, 'uploads/layanan/img_1780904349_e34ad9f6.jpg', 'service berat', 1, '2026-06-08 07:39:09');

-- --------------------------------------------------------

--
-- Table structure for table `spare_parts`
--

CREATE TABLE `spare_parts` (
  `id` int(11) NOT NULL,
  `nama_part` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga` decimal(10,2) NOT NULL DEFAULT 0.00,
  `stok` int(11) NOT NULL DEFAULT 0,
  `gambar` varchar(255) DEFAULT NULL,
  `kategori` varchar(50) DEFAULT 'umum',
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `spare_parts`
--

INSERT INTO `spare_parts` (`id`, `nama_part`, `deskripsi`, `harga`, `stok`, `gambar`, `kategori`, `is_active`, `created_at`) VALUES
(1, 'Oli Mesin Enduro 4T 0.8L', 'Oli mesin khusus motor 4 tak, viskositas 10W-40, cocok iklim tropis.', 45000.00, 50, 'uploads/sparepart/img_1780888496_483ff71c.jpg', 'fast moving', 1, '2026-06-04 09:50:06'),
(3, 'Filter Oli Motor Universal', 'Filter oli motor aftermarket, kompatibel berbagai merek motor.', 25000.00, 40, 'uploads/sparepart/img_1780897753_42b640dd.png', 'fast moving', 1, '2026-06-04 09:50:06'),
(4, 'Filter Udara Honda Beat', 'Filter udara original Honda Beat, memastikan pembakaran optimal.', 35000.00, 20, 'uploads/sparepart/img_1780897765_a3cff1d5.png', 'fast moving', 1, '2026-06-04 09:50:06'),
(5, 'Busi NGK Motor', 'Busi NGK CR6HSA untuk motor Honda. Pengapian lebih stabil dan irit bahan bakar.', 22000.00, 60, 'uploads/sparepart/img_1780888542_cd845ad6.jpg', 'fast moving', 1, '2026-06-04 09:50:06'),
(7, 'Kampas Rem Depan Motor', 'Kampas rem cakram motor aftermarket, daya pengereman baik.', 55000.00, 25, 'uploads/sparepart/img_1780888576_7ff2ff9c.jpg', 'fast moving', 1, '2026-06-04 09:50:06'),
(9, 'Aki Motor GS GTZ5S', 'Aki motor basah GS GTZ5S 5Ah, untuk motor 100-150cc.', 180000.00, 12, 'uploads/sparepart/aki_motor.jpg', 'sparepart rutin', 1, '2026-06-04 09:50:06'),
(11, 'Ban Motor IRC NR78 80/90-14', 'Ban luar motor tubles 80/90-14 untuk motor matic.', 210000.00, 20, 'uploads/sparepart/img_1780881760_e352a04d.jpg', 'fast moving', 1, '2026-06-04 09:50:06'),
(12, 'Minyak Rem DOT 3 100ml', 'Minyak rem DOT 3 kemasan 100ml, cocok untuk motor dan mobil kecil.', 15000.00, 45, 'uploads/sparepart/img_1780897773_f5c3777b.png', 'fast moving', 1, '2026-06-04 09:50:06'),
(13, 'Sabuk/V-Belt Honda Vario', 'V-Belt matic Honda Vario 125/150 original, pengganti CVT.', 125000.00, 18, 'uploads/sparepart/img_1780888629_e70468b8.jpg', 'sparepart rutin', 1, '2026-06-04 09:50:06'),
(14, 'Gear Set Motor (Kamprat)', 'Set gigi kamprat motor bebek/matic aftermarket berkualitas.', 95000.00, 22, 'uploads/sparepart/img_1780888645_971dde53.jpg', 'fast moving', 1, '2026-06-04 09:50:06'),
(15, 'Oli Gardan', 'oli gardan ori 100% dijamin segel, bagus, kuat, mantapp..', 28000.00, 200, 'uploads/sparepart/img_1780902412_59eedb1c.jpeg', 'sparepart rutin', 1, '2026-06-08 07:06:52'),
(16, 'Coolant', 'kategori pendingin, keterangan, Cairan pendingin untuk motor berpendingin cairan.', 30000.00, 10, 'uploads/sparepart/img_1780920471_23600377.jpeg', 'sparepart berkala', 1, '2026-06-08 12:07:51'),
(17, 'Rantai', 'Sparepart Penggerak - Suku cadang untuk meneruskan putaran mesin ke roda.gin, keterangan, Cairan pendingin untuk motor berpendingin cairan.', 0.00, 0, 'uploads/sparepart/img_1780920638_0929c6f0.jpg', 'sparepart rutin', 1, '2026-06-08 12:10:38'),
(18, 'Gear', '- Sparepart Penggerak - Suku cadang yang bekerja bersama rantai.', 50000.00, 30, 'uploads/sparepart/img_1780920706_da605f3e.jpeg', 'sparepart berkala', 1, '2026-06-08 12:11:46'),
(19, 'Seal Shockbreaker', '- Sparepart Suspensi Suku cadang untuk mencegah kebocoran shockbreaker.', 10000.00, 100, 'uploads/sparepart/img_1780920772_9dabc8e8.jpeg', 'sparepart berkala', 1, '2026-06-08 12:12:52'),
(20, 'Kampas Rem Belakang', '- Sistem Pengereman - Komponen yang bergesekan dengan tromol atau cakram untuk memperlambat dan menghentikan laju kendaraan.', 30000.00, 25, 'uploads/sparepart/img_1780920822_fb5faea6.jpeg', 'sparepart berkala', 1, '2026-06-08 12:13:42');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `cs_messages`
--
ALTER TABLE `cs_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reservation_id` (`reservation_id`);

--
-- Indexes for table `reservations`
--
ALTER TABLE `reservations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexes for table `reservation_services`
--
ALTER TABLE `reservation_services`
  ADD PRIMARY KEY (`id`),
  ADD KEY `reservation_id` (`reservation_id`),
  ADD KEY `service_id` (`service_id`);

--
-- Indexes for table `services`
--
ALTER TABLE `services`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `spare_parts`
--
ALTER TABLE `spare_parts`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `cs_messages`
--
ALTER TABLE `cs_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `reservations`
--
ALTER TABLE `reservations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `reservation_services`
--
ALTER TABLE `reservation_services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `services`
--
ALTER TABLE `services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `spare_parts`
--
ALTER TABLE `spare_parts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cs_messages`
--
ALTER TABLE `cs_messages`
  ADD CONSTRAINT `cs_messages_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reservations`
--
ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reservation_services`
--
ALTER TABLE `reservation_services`
  ADD CONSTRAINT `reservation_services_ibfk_1` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reservation_services_ibfk_2` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
