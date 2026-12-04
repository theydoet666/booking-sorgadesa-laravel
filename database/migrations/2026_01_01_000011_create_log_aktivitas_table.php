<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_aktivitas', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('user_nama', 100);
            $table->string('aksi', 150);
            $table->string('kategori', 20)->default('SYSTEM');
            $table->text('detail')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('created_at', 'idx_log_created');
            $table->index(['kategori', 'created_at'], 'idx_log_kategori_created');
            $table->index('user_nama', 'idx_log_user');

            $table->foreign('user_id', 'fk_log_user')
                ->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas');
    }
};
