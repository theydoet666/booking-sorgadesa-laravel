<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('galeri', function (Blueprint $table): void {
            $table->id();
            $table->text('url_foto');
            $table->string('judul', 150)->nullable();
            $table->integer('urutan')->default(0);
            $table->string('status', 20)->default('Aktif');
            $table->timestamps();

            $table->index(['status', 'urutan'], 'idx_galeri_status_urutan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('galeri');
    }
};
