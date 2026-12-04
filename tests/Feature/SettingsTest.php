<?php

use App\Enums\LogKategori;
use App\Enums\Role;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\LogAktivitas;
use App\Models\User;
use App\Rules\StrongPassword;
use App\Services\StaffService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

test('Kasir mendapat 403 di seluruh /admin/settings dan Admin mendapat 403 di Staf dan Log', function () {
    $kasir = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $super = User::factory()->superAdmin()->create();

    $this->actingAs($kasir)->get('/admin/settings')->assertStatus(403);
    $this->actingAs($kasir)->put('/admin/settings/umum', [])->assertStatus(403);

    $this->actingAs($admin)->get('/admin/settings?tab=umum')->assertStatus(200);
    $this->actingAs($admin)->get('/admin/settings?tab=staf')->assertStatus(403);
    $this->actingAs($admin)->get('/admin/settings?tab=log')->assertStatus(403);
    $this->actingAs($admin)->post('/admin/settings/staf', [])->assertStatus(403);
    $this->actingAs($admin)->get('/admin/settings/log')->assertStatus(403);

    $this->actingAs($super)->get('/admin/settings?tab=staf')->assertStatus(200);
    $this->actingAs($super)->get('/admin/settings?tab=log')->assertStatus(200);
});

test('validasi pengaturan umum, cache ter-flush, dan perubahan konten langsung tampil di landing page', function () {
    $admin = User::factory()->admin()->create();

    // nomor_wa_admin 08... ditolak
    $this->actingAs($admin)->put('/admin/settings/umum', [
        'nama_desa' => 'Sorga',
        'nomor_wa_admin' => '081234567890',
        'alamat' => 'Bali',
        'jam_operasional' => '08:00 - 22:00',
        'jam_buka' => '08:00',
        'jam_tutup' => '22:00',
        'nama_bank' => 'BRI',
        'nomor_rekening' => '123',
        'atas_nama_rekening' => 'Sorga',
        'qris_merchant_name' => 'Sorga',
    ])->assertSessionHasErrors('nomor_wa_admin');

    // jam_buka >= jam_tutup ditolak
    $this->actingAs($admin)->put('/admin/settings/umum', [
        'nama_desa' => 'Sorga',
        'nomor_wa_admin' => '6281234567890',
        'alamat' => 'Bali',
        'jam_operasional' => '08:00 - 22:00',
        'jam_buka' => '22:00',
        'jam_tutup' => '22:00',
        'nama_bank' => 'BRI',
        'nomor_rekening' => '123',
        'atas_nama_rekening' => 'Sorga',
        'qris_merchant_name' => 'Sorga',
    ])->assertSessionHasErrors('jam_tutup');

    // Simpan konten baru -> cache ter-flush & tampil di landing
    $this->actingAs($admin)->put('/admin/settings/konten', [
        'hero_badge' => 'BADGE BARU',
        'hero_title' => 'Judul Hero Baru Dinamis',
        'hero_sub_badge' => 'SUB',
        'hero_sub_title' => 'SUB TITLE',
        'hero_desc' => 'Deskripsi baru',
        'court_badge' => 'C',
        'court_title' => 'CT',
        'schedule_badge' => 'S',
        'schedule_title' => 'ST',
        'gallery_badge' => 'G',
        'gallery_title' => 'GT',
        'testimonial_badge' => 'T',
        'testimonial_title' => 'TT',
        'contact_badge' => 'K',
        'contact_title' => 'KT',
        'contact_desc' => 'KD',
    ])->assertRedirect('/admin/settings?tab=konten');

    $this->get('/')->assertStatus(200)->assertSee('Judul Hero Baru Dinamis');
});

test('unggah file .php disamarkan jadi .jpg ditolak, logo > 1MB ditolak, dan SVG berbahaya disanitasi (BR-60)', function () {
    Storage::fake('public');
    $admin = User::factory()->admin()->create();

    // File PHP disamarkan jadi .jpg
    $fakePhp = UploadedFile::fake()->createWithContent('evil.jpg', '<?php echo "hack"; ?>');
    $this->actingAs($admin)->post('/admin/settings/logo', ['logo' => $fakePhp])
        ->assertSessionHasErrors('file');

    // Logo > 1 MB (1.1 MB) ditolak
    $bigLogo = UploadedFile::fake()->createWithContent('big.png', "\x89PNG\r\n\x1a\n".str_repeat("\0", 1100 * 1024));
    $this->actingAs($admin)->post('/admin/settings/logo', ['logo' => $bigLogo])
        ->assertSessionHasErrors('logo');

    // SVG berisi <script> disanitasi
    $dirtySvg = UploadedFile::fake()->createWithContent(
        'logo.svg',
        '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100"><script>alert(1)</script><circle cx="50" cy="50" r="40" onload="alert(2)"/></svg>'
    );
    $this->actingAs($admin)->post('/admin/settings/logo', ['logo' => $dirtySvg])
        ->assertSessionHasNoErrors();

    $files = Storage::disk('public')->files('branding');
    expect($files)->toHaveCount(1);
    $savedSvg = Storage::disk('public')->get($files[0]);
    expect($savedSvg)->not->toContain('<script')
        ->not->toContain('onload');
});

test('manajemen lapangan: kode duplikat, hapus ber-booking ditolak, dan Maintenance wajib alasan', function () {
    $admin = User::factory()->admin()->create();
    $lap = Lapangan::factory()->create(['kode_lapangan' => 'LAP-001']);
    Booking::factory()->create(['lapangan_id' => $lap->id]);

    $this->actingAs($admin)->post('/admin/settings/lapangan', [
        'kode_lapangan' => 'lap-001',
        'nama_lapangan' => 'Duplikat',
        'harga_per_jam' => 50000,
        'harga_member' => 45000,
        'status' => 'Aktif',
    ])->assertSessionHasErrors('kode_lapangan');

    $this->actingAs($admin)->delete("/admin/settings/lapangan/{$lap->id}")
        ->assertSessionHasErrors('lapangan');

    $this->actingAs($admin)->patch("/admin/settings/lapangan/{$lap->id}/maintenance", [
        'tanggal_tutup_mulai' => '2026-12-10',
        'alasan_tutup' => '',
    ])->assertSessionHasErrors('alasan_tutup');
});

test('manajemen staf: kode_user MAX+1, sandi acak kuat tidak tercatat di log, dan proteksi Super Admin terakhir (BR-41..44)', function () {
    $super = User::factory()->superAdmin()->create(['kode_user' => 'USR-01', 'username' => 'super.utama']);
    $mid = User::factory()->create(['kode_user' => 'USR-02', 'username' => 'kasir.dua']);
    User::factory()->create(['kode_user' => 'USR-03', 'username' => 'kasir.tiga']);

    // Hapus USR-02 -> staf baru harus USR-04 (MAX+1, bukan COUNT+1!)
    $mid->delete();

    // Super Admin terakhir tidak boleh dinonaktifkan atau diturunkan
    $this->actingAs($super)->patch("/admin/settings/staf/{$super->id}/status")
        ->assertSessionHasErrors('staf');
    expect(fn () => app(StaffService::class)->updateRole($super, Role::Admin, $super))
        ->toThrow(ValidationException::class);

    // Tambah staf baru
    $resp = $this->actingAs($super)->post('/admin/settings/staf', [
        'nama' => 'Staf Empat',
        'username' => 'Staf.Empat',
        'role' => 'Admin',
    ]);
    $resp->assertRedirect('/admin/settings?tab=staf')
        ->assertSessionHas('temp_password_info');

    $created = User::query()->where('username', 'staf.empat')->firstOrFail();
    expect($created->kode_user)->toBe('USR-04');
    expect($created->must_change_password)->toBeTrue();

    // Extract plain password & verify StrongPassword + tidak bocor di log
    preg_match('/:\s+(\S+)$/', (string) session('temp_password_info'), $m);
    $plain = $m[1] ?? '';
    $failed = false;
    (new StrongPassword)->validate('password', $plain, function () use (&$failed): void {
        $failed = true;
    });
    expect($failed)->toBeFalse();

    $logDetails = LogAktivitas::query()->where('kategori', LogKategori::Pengaturan->value)->pluck('detail')->implode(' ');
    expect($logDetails)->not->toContain($plain);

    // Username duplikat case-insensitive ditolak
    $this->actingAs($super)->post('/admin/settings/staf', [
        'nama' => 'Duplikat',
        'username' => 'STAF.EMPAT',
        'role' => 'Kasir',
    ])->assertSessionHasErrors('username');
});
