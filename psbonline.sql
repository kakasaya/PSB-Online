-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1:3306
-- Waktu pembuatan: 20 Des 2026 pada 06.42
-- Versi server: 13.0.2-MariaDB
-- Versi PHP: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Basis data: `psbonline`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `pendaftaran`
--

CREATE TABLE `pendaftaran` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `no_pendaftaran` varchar(20) NOT NULL,
  `nisn` varchar(10) DEFAULT NULL,
  `nik` varchar(16) DEFAULT NULL,
  `tempat_lahir` varchar(50) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `jenis_kelamin` enum('L','P') DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `nama_ayah` varchar(100) DEFAULT NULL,
  `nama_ibu` varchar(100) DEFAULT NULL,
  `no_hp_ortu` varchar(15) DEFAULT NULL,
  `file_kk` varchar(255) DEFAULT NULL,
  `file_ktp` varchar(255) DEFAULT NULL,
  `file_akta` varchar(255) DEFAULT NULL,
  `file_ijazah` varchar(255) DEFAULT NULL,
  `file_foto` varchar(255) DEFAULT NULL,
  `status_berkas` enum('pending','revisi','diterima') DEFAULT 'pending',
  `catatan_revisi` text DEFAULT NULL,
  `status_tes` enum('belum','sudah','dinilai') NOT NULL DEFAULT 'belum',
  `nilai_tes` int(11) DEFAULT 0,
  `jawaban_tes` longtext DEFAULT NULL,
  `waktu_tes` datetime DEFAULT NULL,
  `status_kelulusan` enum('pending','lulus','tidak_lulus') DEFAULT 'pending',
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pendaftaran`
--

INSERT INTO `pendaftaran` (`id`, `user_id`, `no_pendaftaran`, `nisn`, `nik`, `tempat_lahir`, `tanggal_lahir`, `jenis_kelamin`, `alamat`, `nama_ayah`, `nama_ibu`, `no_hp_ortu`, `file_kk`, `file_ktp`, `file_akta`, `file_ijazah`, `file_foto`, `status_berkas`, `catatan_revisi`, `status_tes`, `nilai_tes`, `jawaban_tes`, `waktu_tes`, `status_kelulusan`, `updated_at`) VALUES
(1, 2, 'PSB-2026-0001', '3132424901', '3518110706820003', 'Nganjuk', '2005-06-07', 'L', 'Surodadi Kedungrejo Tanjunganom Nganjuk', 'Muhammad Alfin', 'Siti Munawarah', '089765432121', 'kk/kk_2_sample.pdf', 'ktp/ktp_2_sample.pdf', 'akta/akta_2_sample.pdf', 'ijazah/ijazah_2_sample.pdf', 'foto/foto_2_sample.jpg', 'diterima', '', 'dinilai', 99, '{\"nama_anak\":\"Aidan Elvano Pratama\",\"umur\":\"7\",\"warna\":\"Biru\",\"matematika\":\"5\",\"huruf\":\"A\",\"sebelum_makan\":\"Mencuci tangan\",\"alasan\":\"karenaa sekolahnya josjiss\",\"harapan\":\"tambah pintar, tambah baik saat berperilaku\",\"karakter\":\"karakter yg lemah lembut dan bijaksana\",\"dukungan\":\"mendampingi saat belajar\",\"kelebihan\":\"potensinya bisa tekwondo\",\"kerja_sama\":\"Bersedia\"}', '2026-12-11 16:32:25', 'lulus', '2026-12-18 14:10:14'),
(3, 7, 'PSB-2026-0002', '0152185449', '3518110706820003', 'Nganjuk', '2005-07-08', 'L', 'gondang', 'Agus Salim', 'Ratna Sari', '087654367823', 'kk/kk_7_1797597965_227.pdf', 'ktp/ktp_7_1797597965_989.pdf', 'akta/akta_7_1797597965_285.pdf', 'ijazah/ijazah_7_1797597965_365.pdf', 'foto/foto_7_1797597965_982.jpeg', 'pending', NULL, 'belum', 0, NULL, NULL, 'pending', '2026-12-18 12:46:05');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama_lengkap` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('guru','siswa') NOT NULL DEFAULT 'siswa',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nama_lengkap`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Abdul Ghofur', 'abdulghofur@gmail.com', '$1$4SIdcm7O$2CGWr0PMDMi19qfhMx8.u1', 'guru', '2026-11-12 14:19:18'),
(2, 'Kaka Aburizal', 'kakaaburizal@gmail.com', '$2y$12$MNoNTG1kIjysBlscXXVfOO3BwYeOiwrlVGG19V.ZzS6Rj7Ea2lUqi', 'siswa', '2026-11-12 15:46:11'),
(3, 'budiono siregar', 'budionosiregar@gmail.com', '$2y$12$Ri4Rbff5/PcYeAm9XpVH4.Ct/j4530.trdADz9wmDahh1VIKb6VcG', 'siswa', '2026-11-21 03:58:19'),
(6, 'budiono siregar1', 'budionosiregar1@gmail.com', '$2y$12$E68s.gTuFkuAl/M3gXcuc.fO46ESQZmsL6jRZSG6FY1SCN8gDNG.u', 'siswa', '2026-11-21 04:46:24'),
(7, 'Aidan Elvano Pratama', 'aidanelvanopratama@gmail.com', '$2y$12$W8w8hbBL9glSIntRNlh93OYzzJDs.B9p7BiRt38Lm5eDf3LVigO46', 'siswa', '2026-12-11 08:17:16');

--
-- Indeks untuk tabel yang dibuang
--

--
-- Indeks untuk tabel `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `no_pendaftaran` (`no_pendaftaran`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `pendaftaran`
--
ALTER TABLE `pendaftaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `pendaftaran`
--
ALTER TABLE `pendaftaran`
  ADD CONSTRAINT `1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
