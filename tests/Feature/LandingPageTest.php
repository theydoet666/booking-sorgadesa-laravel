<?php

use App\Enums\StatusPublikasi;
use App\Models\Lapangan;
use App\Models\Pengaturan;
use App\Models\Testimoni;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('halaman landing 200 dan memuat teks dari pengaturan serta menyembunyikan lapangan Non-Aktif', function () {
    app(SettingService::class)->saveMany([
        'hero_title' => 'Judul Uji Sorga Desa',
        'nama_desa' => 'GOR Sorga Belega',
    ]);

    Lapangan::factory()->create(['kode_lapangan' => 'LAP-001', 'nama_lapangan' => 'Court Satu']);
    Lapangan::factory()->maintenance()->create(['kode_lapangan' => 'LAP-002', 'nama_lapangan' => 'Court Dua Maint']);
    Lapangan::factory()->nonAktif()->create(['kode_lapangan' => 'LAP-003', 'nama_lapangan' => 'Court Tiga Rahasia']);

    $resp = $this->get('/');

    $resp->assertStatus(200)
        ->assertSee('Judul Uji Sorga Desa')
        ->assertSee('GOR Sorga Belega')
        ->assertSee('Court Satu')
        ->assertSee('Court Dua Maint')
        ->assertDontSee('Court Tiga Rahasia');
});

test('testimoni Pending dan Nonaktif tidak tampil di landing sedangkan Aktif tampil berurutan', function () {
    Testimoni::factory()->create(['nama' => 'Budi Pending', 'status' => StatusPublikasi::Pending, 'urutan' => 1]);
    Testimoni::factory()->create(['nama' => 'Siti Nonaktif', 'status' => StatusPublikasi::Nonaktif, 'urutan' => 2]);
    Testimoni::factory()->create(['nama' => 'Made Kedua', 'status' => StatusPublikasi::Aktif, 'urutan' => 2]);
    Testimoni::factory()->create(['nama' => 'Wayan Pertama', 'status' => StatusPublikasi::Aktif, 'urutan' => 1]);

    $resp = $this->get('/');
    $resp->assertStatus(200)
        ->assertDontSee('Budi Pending')
        ->assertDontSee('Siti Nonaktif')
        ->assertSeeInOrder(['Wayan Pertama', 'Made Kedua']);
});

test('iframe peta dan tautan sosial tidak valid diganti dengan default (BR-33, BR-34)', function () {
    app(SettingService::class)->saveMany([
        'google_maps_iframe' => 'https://google.com.evil.com/maps/embed?pb=1',
        'sosmed_instagram' => 'https://evil-instagram.com/hack',
        'sosmed_facebook' => 'javascript:alert(1)',
    ]);

    $resp = $this->get('/');
    $resp->assertStatus(200)
        ->assertDontSee('google.com.evil.com')
        ->assertDontSee('evil-instagram.com')
        ->assertDontSee('javascript:alert(1)')
        ->assertSee(SettingService::DEFAULTS['sosmed_instagram'], false);
});

test('JSON-LD pada landing page valid dan sesuai pengaturan serta harga lapangan Aktif', function () {
    Lapangan::factory()->create(['harga_per_jam' => 50000]);
    Lapangan::factory()->create(['harga_per_jam' => 60000]);
    Lapangan::factory()->nonAktif()->create(['harga_per_jam' => 10000]);

    Pengaturan::query()->updateOrCreate(['key' => 'nomor_wa_admin'], ['value' => '628999111222']);
    app(SettingService::class)->flush();

    $html = $this->get('/')->getContent();
    preg_match('/<script type="application\/ld\+json">(.*?)<\/script>/s', $html, $matches);
    expect($matches)->toHaveKey(1);

    $json = json_decode($matches[1], true);
    expect($json)->toBeArray();
    expect($json['@type'])->toContain('SportsActivityLocation');
    expect($json['telephone'])->toBe('+628999111222');
    expect($json['priceRange'])->toBe('Rp 50.000 - Rp 60.000');
    expect($json['geo']['latitude'])->toBeFloat();
});

test('sitemap.xml dan robots.txt tersedia', function () {
    $this->get('/sitemap.xml')
        ->assertStatus(200)
        ->assertHeader('Content-Type', 'application/xml; charset=utf-8')
        ->assertSee('<urlset', false);

    expect(file_exists(public_path('robots.txt')))->toBeTrue();
});
