<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_terjadwal', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_jadwal', 20);
            $table->unsignedBigInteger('member_id');
            $table->unsignedBigInteger('lapangan_id');
            $table->string('hari', 100);
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->date('tanggal_mulai_periode');
            $table->date('tanggal_akhir_periode')->nullable();
            $table->string('status', 20)->default('Aktif');
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique('kode_jadwal', 'uq_jadwal_kode');
            $table->index('status', 'idx_jadwal_status');
            $table->index('member_id', 'idx_jadwal_member');
            $table->index('lapangan_id', 'idx_jadwal_lapangan');

            $table->foreign('member_id', 'fk_jadwal_member')
                ->references('id')->on('member')->cascadeOnDelete();
            $table->foreign('lapangan_id', 'fk_jadwal_lapangan')
                ->references('id')->on('lapangan')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_terjadwal');
    }
};
