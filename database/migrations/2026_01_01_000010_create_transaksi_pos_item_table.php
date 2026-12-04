<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transaksi_pos_item', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('transaksi_pos_id');
            $table->unsignedBigInteger('produk_id');
            $table->unsignedInteger('qty');
            $table->decimal('harga_satuan', 12, 2);
            $table->decimal('harga_modal_satuan', 12, 2)->nullable();
            $table->decimal('subtotal', 12, 2);

            $table->index('transaksi_pos_id', 'idx_item_trx');
            $table->index('produk_id', 'idx_item_produk');

            $table->foreign('transaksi_pos_id', 'fk_item_trx')
                ->references('id')->on('transaksi_pos')->cascadeOnDelete();
            $table->foreign('produk_id', 'fk_item_produk')
                ->references('id')->on('produk')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_pos_item');
    }
};
