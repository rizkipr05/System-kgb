-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Waktu pembuatan: 18 Feb 2026 pada 14.13
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sistem_kgb`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` varchar(20) NOT NULL DEFAULT 'info',
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type`, `message`, `is_read`, `created_at`) VALUES
(1, 2, 'warning', 'PENGINGAT: Jadwal KGB Anda sudah dekat/terlewat. Segera ajukan.', 1, '2026-02-16 05:52:58');

-- --------------------------------------------------------

--
-- Struktur dari tabel `notifikasi_email`
--

CREATE TABLE `notifikasi_email` (
  `id` int(11) NOT NULL,
  `pegawai_id` int(11) NOT NULL,
  `jenis` enum('reminder_kgb','status_pengajuan') NOT NULL,
  `judul` varchar(150) DEFAULT NULL,
  `pesan` text DEFAULT NULL,
  `status_kirim` enum('pending','sent','failed') DEFAULT 'pending',
  `tanggal_kirim` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `notif_reminder_kgb_log`
--

CREATE TABLE `notif_reminder_kgb_log` (
  `id` int(11) NOT NULL,
  `pegawai_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `reminder_for_date` date NOT NULL,
  `sent_success` tinyint(1) NOT NULL DEFAULT 0,
  `sent_at` datetime DEFAULT NULL,
  `source` varchar(30) NOT NULL DEFAULT 'cron',
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `notif_reminder_kgb_settings`
--

CREATE TABLE `notif_reminder_kgb_settings` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `days_before` int(11) NOT NULL DEFAULT 30,
  `send_time` char(5) NOT NULL DEFAULT '07:00',
  `send_to_employee` tinyint(1) NOT NULL DEFAULT 1,
  `recipient_emails` text DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `notif_reminder_kgb_settings`
--

INSERT INTO `notif_reminder_kgb_settings` (`id`, `days_before`, `send_time`, `send_to_employee`, `recipient_emails`, `updated_at`) VALUES
(1, 1, '07:00', 0, '', '2026-02-16 03:29:28');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pegawai`
--

CREATE TABLE `pegawai` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `nip` varchar(50) NOT NULL,
  `jabatan` varchar(100) DEFAULT NULL,
  `golongan` varchar(50) DEFAULT NULL,
  `tmt_mulai` date NOT NULL,
  `masa_kerja` int(11) DEFAULT 0,
  `unit_kerja` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pegawai`
--

INSERT INTO `pegawai` (`id`, `user_id`, `nip`, `jabatan`, `golongan`, `tmt_mulai`, `masa_kerja`, `unit_kerja`, `created_at`, `updated_at`) VALUES
(1, 2, '23312191', 'hr', '0', '2026-02-15', 2024, '123', '2026-02-14 23:38:26', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengajuan_kgb`
--

CREATE TABLE `pengajuan_kgb` (
  `id` int(11) NOT NULL,
  `pegawai_id` int(11) NOT NULL,
  `periode_kgb` date NOT NULL,
  `file_berkas` varchar(255) NOT NULL,
  `status` enum('draft','submitted','revisi','approved','rejected') DEFAULT 'draft',
  `catatan_admin` text DEFAULT NULL,
  `tanggal_pengajuan` date DEFAULT NULL,
  `tanggal_verifikasi` date DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pengajuan_kgb`
--

INSERT INTO `pengajuan_kgb` (`id`, `pegawai_id`, `periode_kgb`, `file_berkas`, `status`, `catatan_admin`, `tanggal_pengajuan`, `tanggal_verifikasi`, `verified_by`, `created_at`, `updated_at`) VALUES
(1, 1, '2026-02-25', 'uploads/berkas_kgb/kgb_1_1771211727_dcb3a17b.pdf', 'approved', 'sjdan bener', '2026-02-16', '2026-02-16', 1, '2026-02-16 03:15:27', '2026-02-16 03:16:14');

-- --------------------------------------------------------

--
-- Struktur dari tabel `sk_kgb`
--

CREATE TABLE `sk_kgb` (
  `id` int(11) NOT NULL,
  `pengajuan_id` int(11) NOT NULL,
  `nomor_sk` varchar(100) DEFAULT NULL,
  `file_sk` varchar(255) NOT NULL,
  `tanggal_approve` date NOT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `sk_kgb`
--

INSERT INTO `sk_kgb` (`id`, `pengajuan_id`, `nomor_sk`, `file_sk`, `tanggal_approve`, `uploaded_by`, `created_at`) VALUES
(1, 1, 'dwdwb', 'uploads/sk_kgb/sk_kgb_1_1771211792_1bd5cb3c.pdf', '2026-02-16', 1, '2026-02-16 03:16:32');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','pegawai') NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nama`, `email`, `password`, `role`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'Admin Kepegawaian', 'admin@kgb.local', '$2y$10$zVxLa7wk9EEMpfesqUiFiun54va13Mzy8gtsy9R6N8FMu0vSbiis.', 'admin', 1, NULL, '2026-02-14 22:49:55', '2026-02-14 23:21:24'),
(2, 'kiki', 'rizki.qq05@gmail.com', '$2y$10$pi6C4Lj8MrJ8NBlt7gq/jeGaCcWDr6lFJXeeT6e7UYT/fQjdBbstC', 'pegawai', 1, NULL, '2026-02-14 23:37:43', NULL);

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_read` (`user_id`,`is_read`),
  ADD KEY `idx_created_at` (`created_at`);

--
-- Indeks untuk tabel `notifikasi_email`
--
ALTER TABLE `notifikasi_email`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_notif_pegawai` (`pegawai_id`);

--
-- Indeks untuk tabel `notif_reminder_kgb_log`
--
ALTER TABLE `notif_reminder_kgb_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reminder_date` (`reminder_for_date`),
  ADD KEY `idx_pegawai_date` (`pegawai_id`,`reminder_for_date`);

--
-- Indeks untuk tabel `notif_reminder_kgb_settings`
--
ALTER TABLE `notif_reminder_kgb_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `pegawai`
--
ALTER TABLE `pegawai`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nip` (`nip`),
  ADD KEY `fk_pegawai_user` (`user_id`),
  ADD KEY `idx_pegawai_nip` (`nip`);

--
-- Indeks untuk tabel `pengajuan_kgb`
--
ALTER TABLE `pengajuan_kgb`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_pengajuan_pegawai` (`pegawai_id`),
  ADD KEY `fk_pengajuan_admin` (`verified_by`),
  ADD KEY `idx_pengajuan_status` (`status`),
  ADD KEY `idx_pengajuan_periode` (`periode_kgb`);

--
-- Indeks untuk tabel `sk_kgb`
--
ALTER TABLE `sk_kgb`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pengajuan_id` (`pengajuan_id`),
  ADD KEY `fk_sk_admin` (`uploaded_by`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_users_email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `notifikasi_email`
--
ALTER TABLE `notifikasi_email`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `notif_reminder_kgb_log`
--
ALTER TABLE `notif_reminder_kgb_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pegawai`
--
ALTER TABLE `pegawai`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `pengajuan_kgb`
--
ALTER TABLE `pengajuan_kgb`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `sk_kgb`
--
ALTER TABLE `sk_kgb`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `notifikasi_email`
--
ALTER TABLE `notifikasi_email`
  ADD CONSTRAINT `fk_notif_pegawai` FOREIGN KEY (`pegawai_id`) REFERENCES `pegawai` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pegawai`
--
ALTER TABLE `pegawai`
  ADD CONSTRAINT `fk_pegawai_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pengajuan_kgb`
--
ALTER TABLE `pengajuan_kgb`
  ADD CONSTRAINT `fk_pengajuan_admin` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_pengajuan_pegawai` FOREIGN KEY (`pegawai_id`) REFERENCES `pegawai` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `sk_kgb`
--
ALTER TABLE `sk_kgb`
  ADD CONSTRAINT `fk_sk_admin` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_sk_pengajuan` FOREIGN KEY (`pengajuan_id`) REFERENCES `pengajuan_kgb` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
