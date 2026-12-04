<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_pos', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_transaksi', 40);
            $table->dateTime('tanggal');
            $table->unsignedBigInteger('booking_id')->nullable();
            $table->decimal('total_belanja', 12, 2);
            $table->string('metode_bayar', 20)->default('Tunai');
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('kasir_nama', 100);
            $table->string('nama_konsumen', 150)->nullable();
            $table->timestamps();

            $table->unique('kode_transaksi', 'uq_trx_kode');
            $table->index('tanggal', 'idx_trx_tanggal');
            $table->index('booking_id', 'idx_trx_booking');

            $table->foreign('booking_id', 'fk_trx_booking')
                ->references('id')->on('booking')->nullOnDelete();
            $table->foreign('user_id', 'fk_trx_user')
                ->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_pos');
    }
};
