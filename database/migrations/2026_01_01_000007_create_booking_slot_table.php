<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_slot', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('booking_id');
            $table->unsignedBigInteger('lapangan_id');
            $table->date('tanggal');
            $table->time('jam_slot');

            $table->unique(['lapangan_id', 'tanggal', 'jam_slot'], 'uq_slot');
            $table->index('booking_id', 'idx_slot_booking');

            $table->foreign('booking_id', 'fk_slot_booking')
                ->references('id')->on('booking')->cascadeOnDelete();
            $table->foreign('lapangan_id', 'fk_slot_lapangan')
                ->references('id')->on('lapangan')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_slot');
    }
};
