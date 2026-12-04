<?php

use App\Enums\LogKategori;
use App\Enums\StatusAkun;
use App\Models\LogAktivitas;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

test('staf aktif dapat login dengan username, sesi diregenerasi, last_login_at terisi, dan log AUTH tercatat', function () {
    $user = User::factory()->create([
        'username' => 'kasir.budi',
        'password' => Hash::make('SorgaKuat1'),
    ]);

    $oldSessionId = session()->getId();

    $response = $this->post('/login', [
        'username' => 'kasir.budi',
        'password' => 'SorgaKuat1',
    ]);

    $response->assertRedirect('/admin');
    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($oldSessionId);

    $user->refresh();
    expect($user->last_login_at)->not->toBeNull();

    $log = LogAktivitas::query()->latest('id')->first();
    expect($log)->not->toBeNull();
    expect($log->aksi)->toBe('Login Admin');
    expect($log->kategori)->toBe(LogKategori::Auth);
});

test('pesan galat login generik dan identik untuk username tidak ada dan sandi salah', function () {
    User::factory()->create([
        'username' => 'admin.ada',
        'password' => Hash::make('SorgaKuat1'),
    ]);

    $this->post('/login', [
        'username' => 'tidak.ada',
        'password' => 'Salah123',
    ])->assertSessionHasErrors('username');
    $err1 = session('errors')->first('username');

    $this->post('/login', [
        'username' => 'admin.ada',
        'password' => 'Salah123',
    ])->assertSessionHasErrors('username');
    $err2 = session('errors')->first('username');

    expect($err1)->toContain('Username atau kata sandi salah.');
    expect($err2)->toContain('Username atau kata sandi salah.');
});

test('5 kali gagal login mengunci 60 detik dan lepas setelah 60 detik', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-04 10:00:00', 'Asia/Makassar'));

    User::factory()->create([
        'username' => 'kasir.uji',
        'password' => Hash::make('SorgaKuat1'),
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->post('/login', [
            'username' => 'kasir.uji',
            'password' => 'Salah123',
        ]);
    }

    // Percobaan ke-6 meski sandi benar tetap ditolak
    $lockedResp = $this->post('/login', [
        'username' => 'kasir.uji',
        'password' => 'SorgaKuat1',
    ]);
    $lockedResp->assertSessionHasErrors('username');
    expect(session('errors')->first('username'))->toContain('Terlalu banyak percobaan login gagal');
    $this->assertGuest();

    // Setelah 61 detik lockout terlepas
    Carbon::setTestNow(Carbon::parse('2026-12-04 10:01:01', 'Asia/Makassar'));

    $unlockedResp = $this->post('/login', [
        'username' => 'kasir.uji',
        'password' => 'SorgaKuat1',
    ]);
    $unlockedResp->assertRedirect('/admin');
    $this->assertAuthenticated();

    Carbon::setTestNow();
});

test('akun Nonaktif ditolak saat login dan akun yang dinonaktifkan saat sesi berjalan langsung terlempar', function () {
    $nonaktif = User::factory()->nonaktif()->create([
        'username' => 'kasir.nonaktif',
        'password' => Hash::make('SorgaKuat1'),
    ]);

    $resp = $this->post('/login', [
        'username' => 'kasir.nonaktif',
        'password' => 'SorgaKuat1',
    ]);
    $resp->assertSessionHasErrors('username');
    expect(session('errors')->first('username'))->toBe('Akun Anda dinonaktifkan. Silakan hubungi Super Admin.');
    $this->assertGuest();

    // Akun aktif yang dinonaktifkan di tengah sesi
    $aktif = User::factory()->create([
        'username' => 'kasir.aktif',
        'password' => Hash::make('SorgaKuat1'),
    ]);
    $this->actingAs($aktif);
    $this->get('/admin')->assertStatus(200);

    $aktif->update(['status' => StatusAkun::Nonaktif]);

    $kicked = $this->get('/admin');
    $kicked->assertRedirect('/login');
    $this->assertGuest();
});

test('logout meng-invalidate sesi', function () {
    $user = User::factory()->create();
    $this->actingAs($user);

    $this->post('/logout')->assertRedirect('/login');
    $this->assertGuest();
    $this->get('/admin')->assertRedirect('/login');
});

test('ganti kata sandi menghapus banner must_change_password dan menulis log AUTH', function () {
    $user = User::factory()->create([
        'password' => Hash::make('SandiLama1'),
        'must_change_password' => true,
    ]);

    $this->actingAs($user);
    $this->get('/admin')
        ->assertStatus(200)
        ->assertSee('Anda masih menggunakan kata sandi sementara');

    // Sandi lama salah -> gagal
    $this->post('/admin/password', [
        'password_lama' => 'Salah123',
        'password' => 'SandiBaru1',
        'password_confirmation' => 'SandiBaru1',
    ])->assertSessionHasErrors('password_lama');

    // Sandi baru lemah -> gagal
    $this->post('/admin/password', [
        'password_lama' => 'SandiLama1',
        'password' => 'lemah',
        'password_confirmation' => 'lemah',
    ])->assertSessionHasErrors('password');

    // Sukses
    $this->post('/admin/password', [
        'password_lama' => 'SandiLama1',
        'password' => 'SandiBaru1',
        'password_confirmation' => 'SandiBaru1',
    ])->assertSessionHasNoErrors();

    $user->refresh();
    expect($user->must_change_password)->toBeFalse();
    expect(Hash::check('SandiBaru1', $user->password))->toBeTrue();

    $this->get('/admin')
        ->assertStatus(200)
        ->assertDontSee('Anda masih menggunakan kata sandi sementara');

    expect(LogAktivitas::query()->where('aksi', 'Ganti Kata Sandi')->exists())->toBeTrue();
});

test('FORCE_PASSWORD_CHANGE=true memaksa redirect ke /admin/password sampai sandi diganti', function () {
    config()->set('sorga.force_password_change', true);

    $user = User::factory()->create([
        'password' => Hash::make('SandiLama1'),
        'must_change_password' => true,
    ]);

    $this->actingAs($user);
    $this->get('/admin')->assertRedirect('/admin/password');
    $this->get('/admin/bookings')->assertRedirect('/admin/password');
    $this->get('/admin/password')->assertStatus(200);

    $this->post('/admin/password', [
        'password_lama' => 'SandiLama1',
        'password' => 'SandiBaru1',
        'password_confirmation' => 'SandiBaru1',
    ])->assertSessionHasNoErrors();

    $this->get('/admin')->assertStatus(200);
});

test('matriks otorisasi rute admin untuk Tamu, Kasir, Admin, dan Super Admin', function () {
    $kasir = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $super = User::factory()->superAdmin()->create();

    $routes = [
        '/admin' => ['tamu' => 302, 'kasir' => 200, 'admin' => 200, 'super' => 200],
        '/admin/bookings' => ['tamu' => 302, 'kasir' => 200, 'admin' => 200, 'super' => 200],
        '/admin/schedules' => ['tamu' => 302, 'kasir' => 200, 'admin' => 200, 'super' => 200],
        '/admin/pos' => ['tamu' => 302, 'kasir' => 200, 'admin' => 200, 'super' => 200],
        '/admin/pos?tab=inventaris' => ['tamu' => 302, 'kasir' => 403, 'admin' => 200, 'super' => 200],
        '/admin/reports' => ['tamu' => 302, 'kasir' => 403, 'admin' => 200, 'super' => 200],
        '/admin/settings' => ['tamu' => 302, 'kasir' => 403, 'admin' => 200, 'super' => 200],
        '/admin/settings?tab=staf' => ['tamu' => 302, 'kasir' => 403, 'admin' => 403, 'super' => 200],
        '/admin/settings?tab=log' => ['tamu' => 302, 'kasir' => 403, 'admin' => 403, 'super' => 200],
    ];

    foreach ($routes as $url => $expected) {
        auth()->logout();
        $this->get($url)->assertStatus($expected['tamu']);

        $this->actingAs($kasir)->get($url)->assertStatus($expected['kasir']);
        $this->actingAs($admin)->get($url)->assertStatus($expected['admin']);
        $this->actingAs($super)->get($url)->assertStatus($expected['super']);
    }
});
