<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_terjadwal', function (Blueprint $table): void {
            $table->dropForeign('fk_jadwal_lapangan');
            $table->foreign('lapangan_id', 'fk_jadwal_lapangan')
                ->references('id')->on('lapangan')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('booking_terjadwal', function (Blueprint $table): void {
            $table->dropForeign('fk_jadwal_lapangan');
            $table->foreign('lapangan_id', 'fk_jadwal_lapangan')
                ->references('id')->on('lapangan')->cascadeOnDelete();
        });
    }
};
