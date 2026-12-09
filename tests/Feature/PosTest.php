<?php

use App\Enums\LogKategori;
use App\Enums\StatusAkun;
use App\Enums\StatusBooking;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\LogAktivitas;
use App\Models\Produk;
use App\Models\TransaksiPos;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('checkout POS sukses mengurangi stok, menyimpan snapshot harga, mengabaikan harga klien, dan menulis log (BR-45)', function () {
    $kasir = User::factory()->create();
    $p1 = Produk::factory()->create(['harga_jual' => 3333.33, 'harga_modal' => 2000.00, 'stok' => 10]);
    $p2 = Produk::factory()->create(['harga_jual' => 8000.00, 'harga_modal' => 6000.00, 'stok' => 5]);

    $resp = $this->actingAs($kasir)->postJson('/admin/pos/checkout', [
        'items' => [
            ['produk_id' => $p1->id, 'qty' => 2, 'harga' => 1], // harga palsu harus diabaikan
            ['produk_id' => $p1->id, 'qty' => 1], // duplikat digabung jadi 3
            ['produk_id' => $p2->id, 'qty' => 1],
        ],
        'metode_bayar' => 'Tunai',
        'nama_konsumen' => 'Pak Made',
    ]);

    // 3 * 3333.33 + 8000.00 = 9999.99 + 8000.00 = 17999.99
    $resp->assertStatus(201)
        ->assertJsonPath('total_belanja', 17999.99);

    expect($p1->fresh()->stok)->toBe(7);
    expect($p2->fresh()->stok)->toBe(4);

    $trx = TransaksiPos::query()->with('items')->firstOrFail();
    expect($trx->kode_transaksi)->toMatch('/^TRX-\d{8}-[A-Z0-9]{4}$/');
    expect($trx->items)->toHaveCount(2);

    $item1 = $trx->items->firstWhere('produk_id', $p1->id);
    expect((float) $item1->harga_satuan)->toBe(3333.33);
    expect((float) $item1->harga_modal_satuan)->toBe(2000.0);

    expect(LogAktivitas::query()->where('aksi', 'Transaksi POS Baru')->where('kategori', LogKategori::Pos->value)->count())->toBe(1);
});

test('checkout atomik: satu item stok kurang menggagalkan seluruh transaksi dan menjaga semua stok utuh (BR-45)', function () {
    $kasir = User::factory()->create();
    $p1 = Produk::factory()->create(['nama_produk' => 'Kok A', 'stok' => 10]);
    $p2 = Produk::factory()->create(['nama_produk' => 'Minuman B', 'stok' => 1]);
    $p3 = Produk::factory()->create(['nama_produk' => 'Snack C', 'stok' => 5]);

    $resp = $this->actingAs($kasir)->postJson('/admin/pos/checkout', [
        'items' => [
            ['produk_id' => $p1->id, 'qty' => 2],
            ['produk_id' => $p2->id, 'qty' => 3], // kurang
            ['produk_id' => $p3->id, 'qty' => 1],
        ],
        'metode_bayar' => 'QRIS',
    ]);

    $resp->assertStatus(422)
        ->assertJsonPath('message', 'Stok untuk Minuman B tidak mencukupi. Tersisa: 1, diminta: 3');

    expect($p1->fresh()->stok)->toBe(10);
    expect($p2->fresh()->stok)->toBe(1);
    expect($p3->fresh()->stok)->toBe(5);
    expect(TransaksiPos::query()->count())->toBe(0);
});

test('produk Nonaktif dan booking Dibatalkan ditolak saat checkout (BR-47)', function () {
    $kasir = User::factory()->create();
    $nonaktif = Produk::factory()->create(['status' => StatusAkun::Nonaktif, 'stok' => 10]);
    $aktif = Produk::factory()->create(['status' => StatusAkun::Aktif, 'stok' => 10]);
    $lap = Lapangan::factory()->create();
    $batal = Booking::factory()->create(['lapangan_id' => $lap->id, 'status_booking' => StatusBooking::Dibatalkan]);

    $this->actingAs($kasir)->postJson('/admin/pos/checkout', [
        'items' => [['produk_id' => $nonaktif->id, 'qty' => 1]],
        'metode_bayar' => 'Tunai',
    ])->assertStatus(422);

    $this->actingAs($kasir)->postJson('/admin/pos/checkout', [
        'items' => [['produk_id' => $aktif->id, 'qty' => 1]],
        'metode_bayar' => 'Tunai',
        'booking_id' => $batal->id,
    ])->assertStatus(422);
});

test('inventaris: Kasir mendapat 403, Admin bisa CRUD, dan hapus produk terjual ditolak (FR-POS-06)', function () {
    $kasir = User::factory()->create();
    $admin = User::factory()->admin()->create();

    $this->actingAs($kasir)->get('/admin/pos?tab=inventaris')->assertStatus(403);
    $this->actingAs($kasir)->post('/admin/pos/produk', [
        'nama_produk' => 'Tes',
        'kategori' => 'Bola',
        'harga_jual' => 10000,
        'harga_modal' => 8000,
        'stok' => 5,
        'satuan' => 'Pcs',
        'status' => 'Aktif',
    ])->assertStatus(403);

    $this->actingAs($admin)->post('/admin/pos/produk', [
        'nama_produk' => 'Kok Baru',
        'kategori' => 'Bola',
        'harga_jual' => 15000,
        'harga_modal' => 12000,
        'stok' => 10,
        'satuan' => 'Pcs',
        'status' => 'Aktif',
    ])->assertRedirect('/admin/pos?tab=inventaris');

    $produk = Produk::query()->firstOrFail();
    expect($produk->kode_produk)->toBe('PRD-0001');

    // Jual 1 unit
    $this->actingAs($admin)->postJson('/admin/pos/checkout', [
        'items' => [['produk_id' => $produk->id, 'qty' => 1]],
        'metode_bayar' => 'Tunai',
    ])->assertStatus(201);

    // Hapus produk terjual ditolak dengan saran Nonaktif
    $this->actingAs($admin)->delete("/admin/pos/produk/{$produk->id}")
        ->assertSessionHasErrors('produk');
    expect(Produk::query()->where('id', $produk->id)->exists())->toBeTrue();

    // Produk baru yang belum terjual dapat dihapus
    $baru = Produk::factory()->create(['kode_produk' => 'PRD-0002']);
    $this->actingAs($admin)->delete("/admin/pos/produk/{$baru->id}")
        ->assertRedirect('/admin/pos?tab=inventaris');
    expect(Produk::query()->where('id', $baru->id)->exists())->toBeFalse();
});

test('checkout Tunai menyimpan uang diterima & kembalian dan mengembalikan URL struk', function () {
    $kasir = User::factory()->create();
    $produk = Produk::factory()->create(['harga_jual' => 15000, 'stok' => 5]);

    $resp = $this->actingAs($kasir)->postJson('/admin/pos/checkout', [
        'items' => [['produk_id' => $produk->id, 'qty' => 2]],
        'metode_bayar' => 'Tunai',
        'nominal_bayar' => 50000,
    ])->assertStatus(201);

    $trx = TransaksiPos::query()->firstOrFail();

    expect((float) $trx->nominal_bayar)->toBe(50000.0);
    expect((float) $trx->kembalian)->toBe(20000.0);
    expect($resp->json('struk_url'))->toContain('/admin/pos/struk/'.$trx->id);
});

test('checkout menolak uang diterima kurang dari total belanja', function () {
    $kasir = User::factory()->create();
    $produk = Produk::factory()->create(['harga_jual' => 15000, 'stok' => 5]);

    $this->actingAs($kasir)->postJson('/admin/pos/checkout', [
        'items' => [['produk_id' => $produk->id, 'qty' => 2]],
        'metode_bayar' => 'Tunai',
        'nominal_bayar' => 20000,
    ])->assertStatus(422)->assertJsonValidationErrors('nominal_bayar');

    expect(TransaksiPos::query()->count())->toBe(0);
    expect($produk->fresh()->stok)->toBe(5);
});

test('struk POS hanya untuk staf aktif dan memuat rincian transaksi', function () {
    $kasir = User::factory()->create(['nama' => 'Kasir Satu']);
    $produk = Produk::factory()->create(['nama_produk' => 'Kok Bulu Angsa', 'harga_jual' => 15000, 'stok' => 5]);

    $this->actingAs($kasir)->postJson('/admin/pos/checkout', [
        'items' => [['produk_id' => $produk->id, 'qty' => 2]],
        'metode_bayar' => 'Tunai',
        'nominal_bayar' => 50000,
        'nama_konsumen' => 'Pak Made',
    ])->assertStatus(201);

    $trx = TransaksiPos::query()->firstOrFail();

    auth()->logout();
    $this->get("/admin/pos/struk/{$trx->id}")->assertRedirect('/login');

    $this->actingAs($kasir)->get("/admin/pos/struk/{$trx->id}")
        ->assertOk()
        ->assertSee($trx->kode_transaksi)
        ->assertSee('Kok Bulu Angsa')
        ->assertSee('Kasir Satu')
        ->assertSee('Pak Made')
        ->assertSee('Rp 30.000')
        ->assertSee('Diterima')
        ->assertSee('Rp 20.000');

    $this->actingAs($kasir)->get('/admin/pos/struk/999999')->assertNotFound();
});

test('tab riwayat transaksi menampilkan transaksi sesuai tanggal', function () {
    $kasir = User::factory()->create();
    $produk = Produk::factory()->create(['harga_jual' => 10000, 'stok' => 5]);

    $this->actingAs($kasir)->postJson('/admin/pos/checkout', [
        'items' => [['produk_id' => $produk->id, 'qty' => 1]],
        'metode_bayar' => 'QRIS',
    ])->assertStatus(201);

    $trx = TransaksiPos::query()->firstOrFail();
    $hariIni = now('Asia/Makassar')->toDateString();

    $this->actingAs($kasir)->get('/admin/pos?tab=riwayat&tanggal='.$hariIni)
        ->assertOk()
        ->assertSee($trx->kode_transaksi)
        ->assertSee('Cetak');

    $this->actingAs($kasir)->get('/admin/pos?tab=riwayat&tanggal=2020-01-01')
        ->assertOk()
        ->assertDontSee($trx->kode_transaksi);
});
