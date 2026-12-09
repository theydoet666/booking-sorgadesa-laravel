<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_pembayaran', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('booking_id');
            $table->dateTime('tanggal');
            $table->decimal('nominal', 12, 2);
            $table->string('metode_bayar', 20)->default('Tunai');
            $table->string('catatan', 255)->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('petugas_nama', 100)->default('Sistem');
            $table->timestamps();

            $table->index('booking_id', 'idx_bayar_booking');
            $table->index('tanggal', 'idx_bayar_tanggal');

            $table->foreign('booking_id', 'fk_bayar_booking')
                ->references('id')->on('booking')->cascadeOnDelete();
            $table->foreign('user_id', 'fk_bayar_user')
                ->references('id')->on('users')->nullOnDelete();
        });

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE `booking_pembayaran` ADD CONSTRAINT `chk_bayar_metode` CHECK (`metode_bayar` IN ('Tunai','QRIS','Transfer'))");
            DB::statement('ALTER TABLE `booking_pembayaran` ADD CONSTRAINT `chk_bayar_nominal` CHECK (`nominal` > 0)');
        }

        // Backfill: booking lama yang sudah memiliki nominal_dibayar menjadi satu baris pembayaran.
        $now = now('Asia/Makassar');

        DB::table('booking')
            ->select(['id', 'nominal_dibayar', 'dibuat_oleh', 'created_at'])
            ->where('nominal_dibayar', '>', 0)
            ->orderBy('id')
            ->chunkById(200, function ($rows) use ($now): void {
                $insert = [];

                foreach ($rows as $row) {
                    $tanggal = $row->created_at ?? $now->toDateTimeString();

                    $insert[] = [
                        'booking_id' => $row->id,
                        'tanggal' => $tanggal,
                        'nominal' => $row->nominal_dibayar,
                        'metode_bayar' => 'Tunai',
                        'catatan' => 'Saldo awal (migrasi)',
                        'user_id' => null,
                        'petugas_nama' => $row->dibuat_oleh ?: 'Sistem',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                if ($insert !== []) {
                    DB::table('booking_pembayaran')->insert($insert);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_pembayaran');
    }
};
