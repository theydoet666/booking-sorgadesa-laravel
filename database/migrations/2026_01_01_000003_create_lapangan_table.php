<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lapangan', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_lapangan', 20);
            $table->string('nama_lapangan', 100);
            $table->string('status', 20)->default('Aktif');
            $table->decimal('harga_per_jam', 12, 2);
            $table->decimal('harga_member', 12, 2);
            $table->text('keterangan')->nullable();
            $table->date('tanggal_tutup_mulai')->nullable();
            $table->date('tanggal_tutup_selesai')->nullable();
            $table->text('alasan_tutup')->nullable();
            $table->timestamps();

            $table->unique('kode_lapangan', 'uq_lapangan_kode');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lapangan');
    }
};
