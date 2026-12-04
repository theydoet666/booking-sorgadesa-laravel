<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produk', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_produk', 30);
            $table->string('kategori', 50);
            $table->string('nama_produk', 150);
            $table->decimal('harga_jual', 12, 2);
            $table->decimal('harga_modal', 12, 2);
            $table->unsignedInteger('stok')->default(0);
            $table->string('satuan', 20)->default('Pcs');
            $table->string('status', 20)->default('Aktif');
            $table->timestamps();

            $table->unique('kode_produk', 'uq_produk_kode');
            $table->index('status', 'idx_produk_status');
            $table->index('kategori', 'idx_produk_kategori');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produk');
    }
};
