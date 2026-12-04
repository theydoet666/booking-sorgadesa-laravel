<?php

use App\Enums\KategoriProduk;
use App\Enums\MetodeBayar;
use App\Enums\SumberBooking;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\Produk;
use App\Models\TransaksiPos;
use App\Models\TransaksiPosItem;
use App\Models\User;
use App\Services\BookingService;
use App\Services\DTO\NewBooking;
use App\Services\PosService;
use App\Services\ReportService;
use App\Services\SettingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('laporan menghitung KPI sewa, POS, laba snapshot, okupansi, dan boundary WITA dengan akurat (BR-50..55)', function () {
    $admin = User::factory()->admin()->create();
    $l1 = Lapangan::factory()->create(['kode_lapangan' => 'LAP-001', 'harga_per_jam' => 50000]);
    $l2 = Lapangan::factory()->create(['kode_lapangan' => 'LAP-002', 'harga_per_jam' => 50000]);
    $l3 = Lapangan::factory()->create(['kode_lapangan' => 'LAP-003', 'harga_per_jam' => 50000]);

    $bookingService = app(BookingService::class);

    // 4 booking non-batal pada 2026-12-10..2026-12-12 (3 hari) + 1 Dibatalkan
    // L1: 2 jam = 100.000
    $bookingService->create(new NewBooking($l1->id, '2026-12-10', '18:00', '20:00', 'A', '08111111111', SumberBooking::Admin, dibuatOleh: 'Admin'));
    // L2: 3 jam = 150.000
    $bookingService->create(new NewBooking($l2->id, '2026-12-11', '18:00', '21:00', 'B', '08111111112', SumberBooking::Admin, dibuatOleh: 'Admin'));
    // L3: 1 jam = 50.000 (created_at di luar rentang, tanggal main di dalam rentang -> harus dihitung!)
    $b3 = $bookingService->create(new NewBooking($l3->id, '2026-12-12', '18:00', '19:00', 'C', '08111111113', SumberBooking::Admin, dibuatOleh: 'Admin'));
    Booking::query()->where('id', $b3->id)->update(['created_at' => Carbon::parse('2026-11-01 10:00:00', 'Asia/Makassar')]);
    // L1 tambahan 1 jam = 50.000
    $bookingService->create(new NewBooking($l1->id, '2026-12-12', '19:00', '20:00', 'D', '08111111114', SumberBooking::Admin, dibuatOleh: 'Admin'));
    // L2 Dibatalkan -> tidak boleh dihitung
    $batal = $bookingService->create(new NewBooking($l2->id, '2026-12-12', '10:00', '12:00', 'E', '08111111115', SumberBooking::Admin, dibuatOleh: 'Admin'));
    $bookingService->cancel($batal);

    // POS: Bola (jual 15.000, modal 12.000) & Minuman (jual 8.000, modal 5.000)
    $bola = Produk::factory()->create(['kategori' => KategoriProduk::Bola, 'harga_jual' => 15000, 'harga_modal' => 12000, 'stok' => 50]);
    $minum = Produk::factory()->create(['kategori' => KategoriProduk::Minuman, 'harga_jual' => 8000, 'harga_modal' => 5000, 'stok' => 50]);

    $posService = app(PosService::class);
    // Transaksi 23:30 WITA pada 2026-12-10 (masuk rentang)
    Carbon::setTestNow(Carbon::parse('2026-12-10 23:30:00', 'Asia/Makassar'));
    $posService->checkout([['produk_id' => $bola->id, 'qty' => 2]], MetodeBayar::Tunai, $admin); // omset 30.000, laba 6.000

    // Transaksi 00:30 WITA pada 2026-12-13 (di luar rentang 10..12 Des!)
    Carbon::setTestNow(Carbon::parse('2026-12-13 00:30:00', 'Asia/Makassar'));
    $posService->checkout([['produk_id' => $minum->id, 'qty' => 5]], MetodeBayar::Tunai, $admin);

    // Transaksi 00:30 WITA pada 2026-12-11 (masuk rentang)
    Carbon::setTestNow(Carbon::parse('2026-12-11 00:30:00', 'Asia/Makassar'));
    $posService->checkout([['produk_id' => $minum->id, 'qty' => 3]], MetodeBayar::QRIS, $admin); // omset 24.000, laba 9.000

    // Ubah harga_modal produk setelah transaksi -> laba laporan TIDAK boleh berubah!
    $bola->update(['harga_modal' => 14000]);
    $minum->update(['harga_modal' => 7000]);

    Carbon::setTestNow();

    $mulai = Carbon::parse('2026-12-10', 'Asia/Makassar');
    $akhir = Carbon::parse('2026-12-12', 'Asia/Makassar');
    $summary = app(ReportService::class)->summary($mulai, $akhir);

    // Sewa: 100.000 + 150.000 + 50.000 + 50.000 = 350.000; Jam: 2+3+1+1 = 7 jam
    expect($summary->omsetSewa)->toBe(350000.0);
    expect($summary->totalJamTerpakai)->toBe(7.0);
    // POS: 30.000 + 24.000 = 54.000; Laba: 6.000 + 9.000 = 15.000
    expect($summary->omsetPos)->toBe(54000.0);
    expect($summary->labaKotorPos)->toBe(15000.0);
    expect($summary->totalOmset)->toBe(404000.0);
    // Kapasitas: 3 hari * 14 jam * 3 lapangan = 126 jam -> 7/126 * 100 = 5.55 -> round 6%
    expect($summary->okupansiKeseluruhan)->toBe(6);

    // Rekap kategori selalu 3 baris, Makanan = 0
    expect($summary->rekapKategoriPos)->toHaveCount(3);
    $makanan = collect($summary->rekapKategoriPos)->firstWhere('kategori', 'Makanan');
    expect($makanan['qty'])->toBe(0);

    // Ubah jam operasional menjadi 10 jam -> kapasitas 3 * 10 * 3 = 90 -> 7/90*100 = 8%
    app(SettingService::class)->saveMany(['jam_buka' => '10:00', 'jam_tutup' => '20:00']);
    $summary10 = app(ReportService::class)->summary($mulai, $akhir);
    expect($summary10->okupansiKeseluruhan)->toBe(8);
});

test('data POS lama tanpa snapshot harga_modal_satuan memakai fallback BR-53 (0.7 x harga)', function () {
    $p = Produk::factory()->create(['kategori' => KategoriProduk::Bola, 'harga_jual' => 10000, 'harga_modal' => 0]);
    $trx = TransaksiPos::factory()->create(['tanggal' => Carbon::parse('2026-12-10 12:00:00', 'Asia/Makassar'), 'total_belanja' => 10000]);
    TransaksiPosItem::query()->create([
        'transaksi_pos_id' => $trx->id,
        'produk_id' => $p->id,
        'qty' => 1,
        'harga_satuan' => 10000,
        'harga_modal_satuan' => null,
        'subtotal' => 10000,
    ]);

    $summary = app(ReportService::class)->summary(
        Carbon::parse('2026-12-10', 'Asia/Makassar'),
        Carbon::parse('2026-12-10', 'Asia/Makassar')
    );

    expect($summary->labaKotorPos)->toBe(3000.0); // 10000 - (10000 * 0.7)
});

test('validasi rentang tanggal, ekspor PDF & CSV cocok dengan KPI, dan Kasir mendapat 403', function () {
    $kasir = User::factory()->create();
    $admin = User::factory()->admin()->create();
    $lap = Lapangan::factory()->create(['harga_per_jam' => 50000]);

    app(BookingService::class)->create(new NewBooking($lap->id, '2026-12-10', '18:00', '19:00', 'Wayan Uji', '081234567890', SumberBooking::Admin, dibuatOleh: 'Admin'));

    // Kasir 403 untuk halaman, PDF, CSV
    $this->actingAs($kasir)->get('/admin/reports')->assertStatus(403);
    $this->actingAs($kasir)->get('/admin/reports/pdf')->assertStatus(403);
    $this->actingAs($kasir)->get('/admin/reports/csv')->assertStatus(403);

    // Rentang invalid -> 422 (JSON)
    $this->actingAs($admin)->getJson('/admin/reports?mulai=2026-12-10&akhir=2026-12-09')->assertStatus(422);
    $this->actingAs($admin)->getJson('/admin/reports?mulai=2025-01-01&akhir=2026-12-31')->assertStatus(422);

    // PDF download
    $pdfResp = $this->actingAs($admin)->get('/admin/reports/pdf?mulai=2026-12-10&akhir=2026-12-10');
    $pdfResp->assertStatus(200)
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('Content-Disposition', 'attachment; filename=Laporan_Keuangan_SorgaDesa_2026-12-10_2026-12-10.pdf');
    expect(strlen($pdfResp->getContent()))->toBeGreaterThan(500);

    // CSV streaming UTF-8 BOM
    $csvResp = $this->actingAs($admin)->get('/admin/reports/csv?mulai=2026-12-10&akhir=2026-12-10');
    $csvResp->assertStatus(200);
    $csvContent = $csvResp->streamedContent();
    expect(str_starts_with($csvContent, "\xEF\xBB\xBF"))->toBeTrue();
    expect($csvContent)->toContain('no_hp')
        ->toContain('081234567890')
        ->toContain('50000')
        ->not->toContain('Kembalian');
});
