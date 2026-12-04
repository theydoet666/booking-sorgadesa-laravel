<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('testimoni', function (Blueprint $table): void {
            $table->id();
            $table->string('nama', 150);
            $table->string('platform', 50)->default('Google Maps');
            $table->text('avatar_url')->nullable();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('komentar');
            $table->integer('urutan')->default(0);
            $table->string('status', 20)->default('Pending');
            $table->timestamps();

            $table->index(['status', 'urutan'], 'idx_testimoni_status_urutan');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('testimoni');
    }
};
