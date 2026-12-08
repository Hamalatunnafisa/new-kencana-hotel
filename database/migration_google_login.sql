-- Migrasi login Google untuk tb_tamu
-- Jalankan sekali pada database yang sudah ada.

ALTER TABLE `tb_tamu`
  ADD COLUMN `password` varchar(255) NULL DEFAULT NULL AFTER `no_hp`,
  ADD COLUMN `negara` varchar(100) NULL DEFAULT 'Indonesia' AFTER `password`,
  ADD COLUMN `status_akun` tinyint(1) NOT NULL DEFAULT 1 AFTER `negara`,
  ADD COLUMN `google_id` varchar(255) NULL DEFAULT NULL AFTER `status_akun`,
  ADD COLUMN `google_avatar` varchar(500) NULL DEFAULT NULL AFTER `google_id`,
  ADD COLUMN `last_login` datetime NULL DEFAULT NULL AFTER `tgl_daftar`;

-- Index untuk pencarian akun Google
ALTER TABLE `tb_tamu`
  ADD UNIQUE KEY `uq_tamu_google_id` (`google_id`);

-- Catatan:
-- Jika kolom password/negara/status_akun/last_login sudah ada, hapus baris ADD COLUMN terkait
-- sebelum menjalankan migrasi ini, atau jalankan satu per satu.
