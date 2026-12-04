<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_user', 20);
            $table->string('nama', 150);
            $table->string('username', 50);
            $table->string('password', 255);
            $table->string('role', 20);
            $table->string('status', 20)->default('Aktif');
            $table->boolean('must_change_password')->default(false);
            $table->dateTime('last_login_at')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->unique('kode_user', 'uq_users_kode');
            $table->unique('username', 'uq_users_username');
            $table->index(['role', 'status'], 'idx_users_role_status');
        });

        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });

        Schema::create('cache', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->integer('expiration')->index();
        });

        Schema::create('cache_locks', function (Blueprint $table): void {
            $table->string('key')->primary();
            $table->string('owner');
            $table->integer('expiration')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cache_locks');
        Schema::dropIfExists('cache');
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('users');
    }
};
