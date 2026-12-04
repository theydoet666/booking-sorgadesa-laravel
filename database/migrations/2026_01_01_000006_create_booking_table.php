<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_booking', 50);
            $table->unsignedBigInteger('lapangan_id');
            $table->date('tanggal');
            $table->time('jam_mulai');
            $table->time('jam_selesai');
            $table->string('nama_pemesan', 150);
            $table->string('no_hp', 20);
            $table->string('sumber_booking', 50)->default('Landing Page');
            $table->string('status_booking', 20)->default('Pending');
            $table->string('status_pembayaran', 20)->default('Belum Bayar');
            $table->decimal('nominal_dibayar', 12, 2)->default(0);
            $table->decimal('total_harga', 12, 2);
            $table->unsignedBigInteger('member_id')->nullable();
            $table->unsignedBigInteger('booking_terjadwal_id')->nullable();
            $table->text('catatan')->nullable();
            $table->string('dibuat_oleh', 100)->default('Sistem');
            $table->unsignedBigInteger('created_by_user_id')->nullable();
            $table->timestamps();

            $table->unique('kode_booking', 'uq_booking_kode');
            $table->unique(['booking_terjadwal_id', 'tanggal'], 'uq_booking_jadwal_tanggal');
            $table->index('tanggal', 'idx_booking_tanggal');
            $table->index('status_booking', 'idx_booking_status');
            $table->index(['lapangan_id', 'tanggal'], 'idx_booking_lapangan_tanggal');
            $table->index('no_hp', 'idx_booking_no_hp');
            $table->index('created_at', 'idx_booking_created');
            $table->index(['status_booking', 'status_pembayaran', 'sumber_booking', 'created_at'], 'idx_booking_expire');

            $table->foreign('lapangan_id', 'fk_booking_lapangan')
                ->references('id')->on('lapangan')->restrictOnDelete();
            $table->foreign('member_id', 'fk_booking_member')
                ->references('id')->on('member')->nullOnDelete();
            $table->foreign('booking_terjadwal_id', 'fk_booking_jadwal')
                ->references('id')->on('booking_terjadwal')->nullOnDelete();
            $table->foreign('created_by_user_id', 'fk_booking_user')
                ->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking');
    }
};
