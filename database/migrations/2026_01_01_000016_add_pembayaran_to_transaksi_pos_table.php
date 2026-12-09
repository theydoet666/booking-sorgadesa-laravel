<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transaksi_pos', function (Blueprint $table): void {
            $table->decimal('nominal_bayar', 12, 2)->nullable()->after('total_belanja');
            $table->decimal('kembalian', 12, 2)->nullable()->after('nominal_bayar');
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE `transaksi_pos` ADD CONSTRAINT `chk_trx_bayar` CHECK ((`nominal_bayar` IS NULL OR `nominal_bayar` >= 0) AND (`kembalian` IS NULL OR `kembalian` >= 0))');
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE `transaksi_pos` DROP CHECK `chk_trx_bayar`');
        }

        Schema::table('transaksi_pos', function (Blueprint $table): void {
            $table->dropColumn(['nominal_bayar', 'kembalian']);
        });
    }
};
