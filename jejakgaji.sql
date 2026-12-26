-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 26, 2026 at 03:21 PM
-- Server version: 8.4.3
-- PHP Version: 8.3.33

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `jejakgaji`
--

-- --------------------------------------------------------

--
-- Table structure for table `akun`
--

CREATE TABLE `akun` (
  `id_akun` int UNSIGNED NOT NULL,
  `nama_pengguna` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hash_sandi` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `peran` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `aktif` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `id_pegawai` int UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `akun`
--

INSERT INTO `akun` (`id_akun`, `nama_pengguna`, `hash_sandi`, `peran`, `aktif`, `id_pegawai`) VALUES
(1, 'owner', '$2y$10$cD/pR7MV9hCMVHYE.AatBeP2luuNmMXvGCWy8RKq8fM2Ldct3tA46', 'pemilik', 1, NULL),
(2, 'pegawai1', '$2y$10$hSz8/A.YwMw366ACA17KJuPWFbVWu0bAd34fk/5.f9qvZEEt6JBwO', 'pegawai', 1, 1),
(3, 'pegawai2', '$2y$10$kkSQCQCkJvH4EI4kie2VHuwMCkdICt3h/3uDtU9bu6Z4iySGHRRGS', 'pegawai', 1, 2),
(4, 'pegawai3', '$2y$10$QlcVMLnCosVUwBaRnoYpL.KX.KuBW7oGopaOjYhKNcWXGlzdFupxa', 'pegawai', 1, 3),
(5, 'pegawai4', '$2y$10$lHeXmqi28Vj6u7VdhetVj.kMi73fzpYSs3mYNuFoLvor1sA.LbHBC', 'pegawai', 1, 4);

-- --------------------------------------------------------

--
-- Table structure for table `detail_gaji`
--

CREATE TABLE `detail_gaji` (
  `id_periode` int UNSIGNED NOT NULL,
  `id_pegawai` int UNSIGNED NOT NULL,
  `nama_saat_itu` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jabatan_saat_itu` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `pokok` int UNSIGNED NOT NULL,
  `bonus` int UNSIGNED NOT NULL DEFAULT '0',
  `potongan` int UNSIGNED NOT NULL DEFAULT '0',
  `bersih` int UNSIGNED DEFAULT NULL
) ;

-- --------------------------------------------------------

--
-- Table structure for table `pegawai`
--

CREATE TABLE `pegawai` (
  `id_pegawai` int UNSIGNED NOT NULL,
  `kode` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nama` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `jabatan` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gaji_pokok` int UNSIGNED NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT '1'
) ;

--
-- Dumping data for table `pegawai`
--

INSERT INTO `pegawai` (`id_pegawai`, `kode`, `nama`, `jabatan`, `gaji_pokok`, `aktif`) VALUES
(1, 'JG001', 'Andi Pratama', 'Barista 1', 2000000, 1),
(2, 'JG002', 'Budi Santoso', 'Barista 2', 2000000, 1),
(3, 'JG003', 'Citra Lestari', 'Kasir', 1900000, 1),
(4, 'JG004', 'Dewi Anggraini', 'Juru Masak', 2100000, 1);

-- --------------------------------------------------------

--
-- Table structure for table `periode_gaji`
--

CREATE TABLE `periode_gaji` (
  `id_periode` int UNSIGNED NOT NULL,
  `bulan` tinyint UNSIGNED NOT NULL,
  `tahun` smallint UNSIGNED NOT NULL,
  `status` enum('Draf','Terhitung','Final') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Draf',
  `versi` int UNSIGNED NOT NULL DEFAULT '1'
) ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `akun`
--
ALTER TABLE `akun`
  ADD PRIMARY KEY (`id_akun`),
  ADD UNIQUE KEY `username` (`nama_pengguna`),
  ADD UNIQUE KEY `uq_akun_id_pegawai` (`id_pegawai`);

--
-- Indexes for table `detail_gaji`
--
ALTER TABLE `detail_gaji`
  ADD PRIMARY KEY (`id_periode`,`id_pegawai`),
  ADD KEY `fk_detail_pegawai` (`id_pegawai`);

--
-- Indexes for table `pegawai`
--
ALTER TABLE `pegawai`
  ADD PRIMARY KEY (`id_pegawai`),
  ADD UNIQUE KEY `nip` (`kode`);

--
-- Indexes for table `periode_gaji`
--
ALTER TABLE `periode_gaji`
  ADD PRIMARY KEY (`id_periode`),
  ADD UNIQUE KEY `uq_periode_bulan_tahun` (`bulan`,`tahun`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `akun`
--
ALTER TABLE `akun`
  MODIFY `id_akun` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `pegawai`
--
ALTER TABLE `pegawai`
  MODIFY `id_pegawai` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `periode_gaji`
--
ALTER TABLE `periode_gaji`
  MODIFY `id_periode` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `akun`
--
ALTER TABLE `akun`
  ADD CONSTRAINT `fk_akun_pegawai` FOREIGN KEY (`id_pegawai`) REFERENCES `pegawai` (`id_pegawai`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `detail_gaji`
--
ALTER TABLE `detail_gaji`
  ADD CONSTRAINT `fk_detail_pegawai` FOREIGN KEY (`id_pegawai`) REFERENCES `pegawai` (`id_pegawai`) ON DELETE RESTRICT ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_detail_periode` FOREIGN KEY (`id_periode`) REFERENCES `periode_gaji` (`id_periode`) ON DELETE RESTRICT ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
ALTER TABLE pegawai
ADD CONSTRAINT chk_pegawai_gaji_pokok
CHECK (gaji_pokok > 0);

ALTER TABLE periode_gaji
ADD CONSTRAINT chk_periode_bulan
CHECK (bulan BETWEEN 1 AND 12);

ALTER TABLE detail_gaji
ADD CONSTRAINT chk_detail_pokok
CHECK (pokok > 0);

ALTER TABLE detail_gaji
ADD CONSTRAINT chk_detail_bersih
CHECK (bersih IS NULL OR bersih >= 0);