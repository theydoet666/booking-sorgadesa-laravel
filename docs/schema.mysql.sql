-- =============================================================================
-- Sorga Desa Belega — Skema Referensi MySQL 8.0.16+ / MariaDB 10.6+
-- Sumber kebenaran: ERD.md. Migration Laravel harus setara dengan berkas ini.
-- Jalankan:  mysql -u USER -p DB_NAME < schema.mysql.sql   (hanya untuk referensi/uji;
-- di proyek gunakan `php artisan migrate`).
-- =============================================================================

SET NAMES utf8mb4;
SET time_zone = '+08:00';
SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- 1. users  (pengganti profiles + auth.users)
-- -----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id`                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_user`             VARCHAR(20)  NOT NULL,
  `nama`                  VARCHAR(150) NOT NULL,
  `username`              VARCHAR(50)  NOT NULL,
  `password`              VARCHAR(255) NOT NULL,
  `role`                  VARCHAR(20)  NOT NULL,
  `status`                VARCHAR(20)  NOT NULL DEFAULT 'Aktif',
  `must_change_password`  TINYINT(1)   NOT NULL DEFAULT 0,
  `last_login_at`         DATETIME     NULL,
  `remember_token`        VARCHAR(100) NULL,
  `created_at`            TIMESTAMP    NULL,
  `updated_at`            TIMESTAMP    NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_kode`     (`kode_user`),
  UNIQUE KEY `uq_users_username` (`username`),
  KEY `idx_users_role_status`    (`role`, `status`),
  CONSTRAINT `chk_users_role`   CHECK (`role` IN ('Super Admin','Admin','Kasir')),
  CONSTRAINT `chk_users_status` CHECK (`status` IN ('Aktif','Nonaktif'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel sesi (SESSION_DRIVER=database) — sama dengan bawaan Laravel
CREATE TABLE `sessions` (
  `id`            VARCHAR(255)    NOT NULL,
  `user_id`       BIGINT UNSIGNED NULL,
  `ip_address`    VARCHAR(45)     NULL,
  `user_agent`    TEXT            NULL,
  `payload`       LONGTEXT        NOT NULL,
  `last_activity` INT             NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. pengaturan  (key-value; `key` adalah kata cadangan → selalu pakai backtick)
-- -----------------------------------------------------------------------------
CREATE TABLE `pengaturan` (
  `key`        VARCHAR(100) NOT NULL,
  `value`      TEXT         NOT NULL,
  `deskripsi`  TEXT         NULL,
  `created_at` TIMESTAMP    NULL,
  `updated_at` TIMESTAMP    NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. lapangan
-- -----------------------------------------------------------------------------
CREATE TABLE `lapangan` (
  `id`                     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_lapangan`          VARCHAR(20)   NOT NULL,
  `nama_lapangan`          VARCHAR(100)  NOT NULL,
  `status`                 VARCHAR(20)   NOT NULL DEFAULT 'Aktif',
  `harga_per_jam`          DECIMAL(12,2) NOT NULL,
  `harga_member`           DECIMAL(12,2) NOT NULL,
  `keterangan`             TEXT          NULL,
  `tanggal_tutup_mulai`    DATE          NULL,
  `tanggal_tutup_selesai`  DATE          NULL,
  `alasan_tutup`           TEXT          NULL,
  `created_at`             TIMESTAMP     NULL,
  `updated_at`             TIMESTAMP     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_lapangan_kode` (`kode_lapangan`),
  CONSTRAINT `chk_lapangan_status` CHECK (`status` IN ('Aktif','Non-Aktif','Maintenance')),
  CONSTRAINT `chk_lapangan_harga`  CHECK (`harga_per_jam` >= 0 AND `harga_member` >= 0),
  CONSTRAINT `chk_lapangan_tutup`  CHECK (
      `tanggal_tutup_selesai` IS NULL OR `tanggal_tutup_mulai` IS NULL
      OR `tanggal_tutup_selesai` >= `tanggal_tutup_mulai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 4. member
-- -----------------------------------------------------------------------------
CREATE TABLE `member` (
  `id`             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama`           VARCHAR(150) NOT NULL,
  `no_hp`          VARCHAR(20)  NOT NULL,
  `tipe_member`    VARCHAR(20)  NOT NULL DEFAULT 'Reguler',
  `tanggal_daftar` DATE         NOT NULL,
  `status`         VARCHAR(20)  NOT NULL DEFAULT 'Aktif',
  `created_at`     TIMESTAMP    NULL,
  `updated_at`     TIMESTAMP    NULL,
  PRIMARY KEY (`id`),
  KEY `idx_member_no_hp` (`no_hp`),
  CONSTRAINT `chk_member_tipe`   CHECK (`tipe_member` IN ('Reguler','VIP')),
  CONSTRAINT `chk_member_status` CHECK (`status` IN ('Aktif','Nonaktif'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. booking_terjadwal  (jadwal rutin / langganan member)
-- -----------------------------------------------------------------------------
CREATE TABLE `booking_terjadwal` (
  `id`                     BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_jadwal`            VARCHAR(20)  NOT NULL,
  `member_id`              BIGINT UNSIGNED NOT NULL,
  `lapangan_id`            BIGINT UNSIGNED NOT NULL,
  `hari`                   VARCHAR(100) NOT NULL,
  `jam_mulai`              TIME         NOT NULL,
  `jam_selesai`            TIME         NOT NULL,
  `tanggal_mulai_periode`  DATE         NOT NULL,
  `tanggal_akhir_periode`  DATE         NULL,
  `status`                 VARCHAR(20)  NOT NULL DEFAULT 'Aktif',
  `catatan`                TEXT         NULL,
  `created_at`             TIMESTAMP    NULL,
  `updated_at`             TIMESTAMP    NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_jadwal_kode` (`kode_jadwal`),
  KEY `idx_jadwal_status` (`status`),
  KEY `idx_jadwal_member` (`member_id`),
  KEY `idx_jadwal_lapangan` (`lapangan_id`),
  CONSTRAINT `fk_jadwal_member`   FOREIGN KEY (`member_id`)   REFERENCES `member`   (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_jadwal_lapangan` FOREIGN KEY (`lapangan_id`) REFERENCES `lapangan` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `chk_jadwal_status`  CHECK (`status` IN ('Aktif','Nonaktif')),
  CONSTRAINT `chk_jadwal_jam`     CHECK (`jam_selesai` > `jam_mulai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. booking
-- -----------------------------------------------------------------------------
CREATE TABLE `booking` (
  `id`                    BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_booking`          VARCHAR(50)   NOT NULL,
  `lapangan_id`           BIGINT UNSIGNED NOT NULL,
  `tanggal`               DATE          NOT NULL,
  `jam_mulai`             TIME          NOT NULL,
  `jam_selesai`           TIME          NOT NULL,
  `nama_pemesan`          VARCHAR(150)  NOT NULL,
  `no_hp`                 VARCHAR(20)   NOT NULL,
  `sumber_booking`        VARCHAR(50)   NOT NULL DEFAULT 'Landing Page',
  `status_booking`        VARCHAR(20)   NOT NULL DEFAULT 'Pending',
  `status_pembayaran`     VARCHAR(20)   NOT NULL DEFAULT 'Belum Bayar',
  `nominal_dibayar`       DECIMAL(12,2) NOT NULL DEFAULT 0,
  `total_harga`           DECIMAL(12,2) NOT NULL,
  `member_id`             BIGINT UNSIGNED NULL,
  `booking_terjadwal_id`  BIGINT UNSIGNED NULL,
  `catatan`               TEXT          NULL,
  `dibuat_oleh`           VARCHAR(100)  NOT NULL DEFAULT 'Sistem',
  `created_by_user_id`    BIGINT UNSIGNED NULL,
  `created_at`            TIMESTAMP     NULL,
  `updated_at`            TIMESTAMP     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_booking_kode` (`kode_booking`),
  UNIQUE KEY `uq_booking_jadwal_tanggal` (`booking_terjadwal_id`, `tanggal`),
  KEY `idx_booking_tanggal` (`tanggal`),
  KEY `idx_booking_status` (`status_booking`),
  KEY `idx_booking_lapangan_tanggal` (`lapangan_id`, `tanggal`),
  KEY `idx_booking_no_hp` (`no_hp`),
  KEY `idx_booking_created` (`created_at`),
  KEY `idx_booking_expire` (`status_booking`, `status_pembayaran`, `sumber_booking`, `created_at`),
  CONSTRAINT `fk_booking_lapangan` FOREIGN KEY (`lapangan_id`) REFERENCES `lapangan` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_booking_member`   FOREIGN KEY (`member_id`)   REFERENCES `member` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_booking_jadwal`   FOREIGN KEY (`booking_terjadwal_id`) REFERENCES `booking_terjadwal` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_booking_user`     FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_booking_sumber`  CHECK (`sumber_booking` IN ('Landing Page','Admin','Terjadwal')),
  CONSTRAINT `chk_booking_status`  CHECK (`status_booking` IN ('Pending','Dikonfirmasi','Dibatalkan','Selesai')),
  CONSTRAINT `chk_booking_bayar`   CHECK (`status_pembayaran` IN ('Belum Bayar','DP','Lunas')),
  CONSTRAINT `chk_booking_jam`     CHECK (`jam_selesai` > `jam_mulai`),
  CONSTRAINT `chk_booking_uang`    CHECK (`nominal_dibayar` >= 0 AND `total_harga` >= 0 AND `nominal_dibayar` <= `total_harga`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. booking_slot  — pengganti EXCLUDE USING gist (anti double-booking)
--    Hanya berisi booking AKTIF. Dikelola eksklusif oleh BookingService.
-- -----------------------------------------------------------------------------
CREATE TABLE `booking_slot` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id`  BIGINT UNSIGNED NOT NULL,
  `lapangan_id` BIGINT UNSIGNED NOT NULL,
  `tanggal`     DATE NOT NULL,
  `jam_slot`    TIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_slot` (`lapangan_id`, `tanggal`, `jam_slot`),
  KEY `idx_slot_booking` (`booking_id`),
  CONSTRAINT `fk_slot_booking`  FOREIGN KEY (`booking_id`)  REFERENCES `booking`  (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_slot_lapangan` FOREIGN KEY (`lapangan_id`) REFERENCES `lapangan` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7b. booking_pembayaran — ledger pembayaran booking (DP / pelunasan)
--     booking.nominal_dibayar = Σ nominal; status_pembayaran diturunkan service.
-- -----------------------------------------------------------------------------
CREATE TABLE `booking_pembayaran` (
  `id`            BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id`    BIGINT UNSIGNED NOT NULL,
  `tanggal`       DATETIME        NOT NULL,
  `nominal`       DECIMAL(12,2)   NOT NULL,
  `metode_bayar`  VARCHAR(20)     NOT NULL DEFAULT 'Tunai',
  `catatan`       VARCHAR(255)    NULL,
  `user_id`       BIGINT UNSIGNED NULL,
  `petugas_nama`  VARCHAR(100)    NOT NULL DEFAULT 'Sistem',
  `created_at`    TIMESTAMP       NULL,
  `updated_at`    TIMESTAMP       NULL,
  PRIMARY KEY (`id`),
  KEY `idx_bayar_booking` (`booking_id`),
  KEY `idx_bayar_tanggal` (`tanggal`),
  CONSTRAINT `fk_bayar_booking` FOREIGN KEY (`booking_id`) REFERENCES `booking` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_bayar_user`    FOREIGN KEY (`user_id`)    REFERENCES `users`   (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_bayar_metode`  CHECK (`metode_bayar` IN ('Tunai','QRIS','Transfer')),
  CONSTRAINT `chk_bayar_nominal` CHECK (`nominal` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE `produk` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_produk` VARCHAR(30)   NOT NULL,
  `kategori`    VARCHAR(50)   NOT NULL,
  `nama_produk` VARCHAR(150)  NOT NULL,
  `harga_jual`  DECIMAL(12,2) NOT NULL,
  `harga_modal` DECIMAL(12,2) NOT NULL,
  `stok`        INT UNSIGNED  NOT NULL DEFAULT 0,
  `satuan`      VARCHAR(20)   NOT NULL DEFAULT 'Pcs',
  `status`      VARCHAR(20)   NOT NULL DEFAULT 'Aktif',
  `created_at`  TIMESTAMP     NULL,
  `updated_at`  TIMESTAMP     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_produk_kode` (`kode_produk`),
  KEY `idx_produk_status` (`status`),
  KEY `idx_produk_kategori` (`kategori`),
  CONSTRAINT `chk_produk_kategori` CHECK (`kategori` IN ('Bola','Makanan','Minuman')),
  CONSTRAINT `chk_produk_status`   CHECK (`status` IN ('Aktif','Nonaktif')),
  CONSTRAINT `chk_produk_harga`    CHECK (`harga_jual` > 0 AND `harga_modal` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 9. transaksi_pos
-- -----------------------------------------------------------------------------
CREATE TABLE `transaksi_pos` (
  `id`              BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `kode_transaksi`  VARCHAR(40)   NOT NULL,
  `tanggal`         DATETIME      NOT NULL,
  `booking_id`      BIGINT UNSIGNED NULL,
  `total_belanja`   DECIMAL(12,2) NOT NULL,
  `nominal_bayar`   DECIMAL(12,2) NULL,
  `kembalian`       DECIMAL(12,2) NULL,
  `metode_bayar`    VARCHAR(20)   NOT NULL DEFAULT 'Tunai',
  `user_id`         BIGINT UNSIGNED NULL,
  `kasir_nama`      VARCHAR(100)  NOT NULL,
  `nama_konsumen`   VARCHAR(150)  NULL,
  `created_at`      TIMESTAMP     NULL,
  `updated_at`      TIMESTAMP     NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_trx_kode` (`kode_transaksi`),
  KEY `idx_trx_tanggal` (`tanggal`),
  KEY `idx_trx_booking` (`booking_id`),
  CONSTRAINT `fk_trx_booking` FOREIGN KEY (`booking_id`) REFERENCES `booking` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_trx_user`    FOREIGN KEY (`user_id`)    REFERENCES `users`   (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_trx_metode` CHECK (`metode_bayar` IN ('Tunai','QRIS','Transfer')),
  CONSTRAINT `chk_trx_total`  CHECK (`total_belanja` >= 0),
  CONSTRAINT `chk_trx_bayar`  CHECK ((`nominal_bayar` IS NULL OR `nominal_bayar` >= 0) AND (`kembalian` IS NULL OR `kembalian` >= 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 10. transaksi_pos_item
-- -----------------------------------------------------------------------------
CREATE TABLE `transaksi_pos_item` (
  `id`                  BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `transaksi_pos_id`    BIGINT UNSIGNED NOT NULL,
  `produk_id`           BIGINT UNSIGNED NOT NULL,
  `qty`                 INT UNSIGNED  NOT NULL,
  `harga_satuan`        DECIMAL(12,2) NOT NULL,
  `harga_modal_satuan`  DECIMAL(12,2) NULL,
  `subtotal`            DECIMAL(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_item_trx` (`transaksi_pos_id`),
  KEY `idx_item_produk` (`produk_id`),
  CONSTRAINT `fk_item_trx`    FOREIGN KEY (`transaksi_pos_id`) REFERENCES `transaksi_pos` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_item_produk` FOREIGN KEY (`produk_id`)        REFERENCES `produk`        (`id`) ON DELETE RESTRICT,
  CONSTRAINT `chk_item_qty`   CHECK (`qty` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 11. log_aktivitas  (append-only)
-- -----------------------------------------------------------------------------
CREATE TABLE `log_aktivitas` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     BIGINT UNSIGNED NULL,
  `user_nama`   VARCHAR(100) NOT NULL,
  `aksi`        VARCHAR(150) NOT NULL,
  `kategori`    VARCHAR(20)  NOT NULL DEFAULT 'SYSTEM',
  `detail`      TEXT         NULL,
  `ip_address`  VARCHAR(45)  NULL,
  `created_at`  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_log_created` (`created_at`),
  KEY `idx_log_kategori_created` (`kategori`, `created_at`),
  KEY `idx_log_user` (`user_nama`),
  CONSTRAINT `fk_log_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `chk_log_kategori` CHECK (`kategori` IN ('AUTH','BOOKING','POS','PENGATURAN','SYSTEM'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 12. galeri
-- -----------------------------------------------------------------------------
CREATE TABLE `galeri` (
  `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `url_foto`   TEXT         NOT NULL,
  `judul`      VARCHAR(150) NULL,
  `urutan`     INT          NOT NULL DEFAULT 0,
  `status`     VARCHAR(20)  NOT NULL DEFAULT 'Aktif',
  `created_at` TIMESTAMP    NULL,
  `updated_at` TIMESTAMP    NULL,
  PRIMARY KEY (`id`),
  KEY `idx_galeri_status_urutan` (`status`, `urutan`),
  CONSTRAINT `chk_galeri_status` CHECK (`status` IN ('Aktif','Nonaktif'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 13. testimoni
-- -----------------------------------------------------------------------------
CREATE TABLE `testimoni` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `nama`        VARCHAR(150) NOT NULL,
  `platform`    VARCHAR(50)  NOT NULL DEFAULT 'Google Maps',
  `avatar_url`  TEXT         NULL,
  `rating`      TINYINT UNSIGNED NOT NULL DEFAULT 5,
  `komentar`    TEXT         NOT NULL,
  `urutan`      INT          NOT NULL DEFAULT 0,
  `status`      VARCHAR(20)  NOT NULL DEFAULT 'Pending',
  `created_at`  TIMESTAMP    NULL,
  `updated_at`  TIMESTAMP    NULL,
  PRIMARY KEY (`id`),
  KEY `idx_testimoni_status_urutan` (`status`, `urutan`),
  CONSTRAINT `chk_testimoni_platform` CHECK (`platform` IN ('Facebook','Instagram','Google Maps','X/Twitter')),
  CONSTRAINT `chk_testimoni_rating`   CHECK (`rating` BETWEEN 1 AND 5),
  CONSTRAINT `chk_testimoni_status`   CHECK (`status` IN ('Pending','Aktif','Nonaktif'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- =============================================================================
-- Seed minimal pengaturan (nilai awal dari mockData.js sistem asli)
-- Disarankan lewat PengaturanSeeder; berikut contoh sebagian.
-- =============================================================================
INSERT INTO `pengaturan` (`key`,`value`,`deskripsi`,`created_at`,`updated_at`) VALUES
('nama_desa','Sorga Desa Belega','Nama bisnis',NOW(),NOW()),
('alamat','Jl. Raya Belega, Blahbatuh, Gianyar, Bali','Alamat lengkap',NOW(),NOW()),
('nomor_wa_admin','6281234567890','WhatsApp admin (diawali 62)',NOW(),NOW()),
('jam_operasional','08:00 - 22:00','Teks jam operasional',NOW(),NOW()),
('jam_buka','08:00','Jam buka (HH:MM) — dipakai grid & validasi',NOW(),NOW()),
('jam_tutup','22:00','Jam tutup (HH:MM) — dipakai grid & validasi',NOW(),NOW()),
('nama_bank','MANDIRI','Bank pembayaran',NOW(),NOW()),
('nomor_rekening','145-00-1234567-8','Nomor rekening',NOW(),NOW()),
('atas_nama_rekening','Sorga Desa Belega','Atas nama rekening',NOW(),NOW()),
('qris_merchant_name','Sorga Desa Belega','Nama merchant QRIS',NOW(),NOW()),
('qris_nmid','','NMID QRIS (opsional)',NOW(),NOW()),
('qris_image_url','','Gambar QRIS',NOW(),NOW()),
('logo_url','','Logo / favicon',NOW(),NOW());
