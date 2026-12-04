<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 150);
            $table->string('no_hp', 20);
            $table->string('tipe_member', 20)->default('Reguler');
            $table->date('tanggal_daftar');
            $table->string('status', 20)->default('Aktif');
            $table->timestamps();

            $table->index('no_hp', 'idx_member_no_hp');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member');
    }
};
