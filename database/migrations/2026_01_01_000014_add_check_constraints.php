<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement("ALTER TABLE `users` ADD CONSTRAINT `chk_users_role` CHECK (`role` IN ('Super Admin','Admin','Kasir'))");
        DB::statement("ALTER TABLE `users` ADD CONSTRAINT `chk_users_status` CHECK (`status` IN ('Aktif','Nonaktif'))");

        DB::statement("ALTER TABLE `lapangan` ADD CONSTRAINT `chk_lapangan_status` CHECK (`status` IN ('Aktif','Non-Aktif','Maintenance'))");
        DB::statement('ALTER TABLE `lapangan` ADD CONSTRAINT `chk_lapangan_harga` CHECK (`harga_per_jam` >= 0 AND `harga_member` >= 0)');
        DB::statement('ALTER TABLE `lapangan` ADD CONSTRAINT `chk_lapangan_tutup` CHECK (`tanggal_tutup_selesai` IS NULL OR `tanggal_tutup_mulai` IS NULL OR `tanggal_tutup_selesai` >= `tanggal_tutup_mulai`)');

        DB::statement("ALTER TABLE `member` ADD CONSTRAINT `chk_member_tipe` CHECK (`tipe_member` IN ('Reguler','VIP'))");
        DB::statement("ALTER TABLE `member` ADD CONSTRAINT `chk_member_status` CHECK (`status` IN ('Aktif','Nonaktif'))");

        DB::statement("ALTER TABLE `booking_terjadwal` ADD CONSTRAINT `chk_jadwal_status` CHECK (`status` IN ('Aktif','Nonaktif'))");
        DB::statement('ALTER TABLE `booking_terjadwal` ADD CONSTRAINT `chk_jadwal_jam` CHECK (`jam_selesai` > `jam_mulai`)');

        DB::statement("ALTER TABLE `booking` ADD CONSTRAINT `chk_booking_sumber` CHECK (`sumber_booking` IN ('Landing Page','Admin','Terjadwal'))");
        DB::statement("ALTER TABLE `booking` ADD CONSTRAINT `chk_booking_status` CHECK (`status_booking` IN ('Pending','Dikonfirmasi','Dibatalkan','Selesai'))");
        DB::statement("ALTER TABLE `booking` ADD CONSTRAINT `chk_booking_bayar` CHECK (`status_pembayaran` IN ('Belum Bayar','DP','Lunas'))");
        DB::statement('ALTER TABLE `booking` ADD CONSTRAINT `chk_booking_jam` CHECK (`jam_selesai` > `jam_mulai`)');
        DB::statement('ALTER TABLE `booking` ADD CONSTRAINT `chk_booking_uang` CHECK (`nominal_dibayar` >= 0 AND `total_harga` >= 0 AND `nominal_dibayar` <= `total_harga`)');

        DB::statement("ALTER TABLE `produk` ADD CONSTRAINT `chk_produk_kategori` CHECK (`kategori` IN ('Bola','Makanan','Minuman'))");
        DB::statement("ALTER TABLE `produk` ADD CONSTRAINT `chk_produk_status` CHECK (`status` IN ('Aktif','Nonaktif'))");
        DB::statement('ALTER TABLE `produk` ADD CONSTRAINT `chk_produk_harga` CHECK (`harga_jual` > 0 AND `harga_modal` >= 0)');

        DB::statement("ALTER TABLE `transaksi_pos` ADD CONSTRAINT `chk_trx_metode` CHECK (`metode_bayar` IN ('Tunai','QRIS','Transfer'))");
        DB::statement('ALTER TABLE `transaksi_pos` ADD CONSTRAINT `chk_trx_total` CHECK (`total_belanja` >= 0)');

        DB::statement('ALTER TABLE `transaksi_pos_item` ADD CONSTRAINT `chk_item_qty` CHECK (`qty` > 0)');

        DB::statement("ALTER TABLE `log_aktivitas` ADD CONSTRAINT `chk_log_kategori` CHECK (`kategori` IN ('AUTH','BOOKING','POS','PENGATURAN','SYSTEM'))");

        DB::statement("ALTER TABLE `galeri` ADD CONSTRAINT `chk_galeri_status` CHECK (`status` IN ('Aktif','Nonaktif'))");

        DB::statement("ALTER TABLE `testimoni` ADD CONSTRAINT `chk_testimoni_platform` CHECK (`platform` IN ('Facebook','Instagram','Google Maps','X/Twitter'))");
        DB::statement('ALTER TABLE `testimoni` ADD CONSTRAINT `chk_testimoni_rating` CHECK (`rating` BETWEEN 1 AND 5)');
        DB::statement("ALTER TABLE `testimoni` ADD CONSTRAINT `chk_testimoni_status` CHECK (`status` IN ('Pending','Aktif','Nonaktif'))");
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        $drops = [
            ['testimoni', 'chk_testimoni_status'],
            ['testimoni', 'chk_testimoni_rating'],
            ['testimoni', 'chk_testimoni_platform'],
            ['galeri', 'chk_galeri_status'],
            ['log_aktivitas', 'chk_log_kategori'],
            ['transaksi_pos_item', 'chk_item_qty'],
            ['transaksi_pos', 'chk_trx_total'],
            ['transaksi_pos', 'chk_trx_metode'],
            ['produk', 'chk_produk_harga'],
            ['produk', 'chk_produk_status'],
            ['produk', 'chk_produk_kategori'],
            ['booking', 'chk_booking_uang'],
            ['booking', 'chk_booking_jam'],
            ['booking', 'chk_booking_bayar'],
            ['booking', 'chk_booking_status'],
            ['booking', 'chk_booking_sumber'],
            ['booking_terjadwal', 'chk_jadwal_jam'],
            ['booking_terjadwal', 'chk_jadwal_status'],
            ['member', 'chk_member_status'],
            ['member', 'chk_member_tipe'],
            ['lapangan', 'chk_lapangan_tutup'],
            ['lapangan', 'chk_lapangan_harga'],
            ['lapangan', 'chk_lapangan_status'],
            ['users', 'chk_users_status'],
            ['users', 'chk_users_role'],
        ];

        foreach ($drops as [$table, $constraint]) {
            DB::statement("ALTER TABLE `{$table}` DROP CHECK `{$constraint}`");
        }
    }
};
