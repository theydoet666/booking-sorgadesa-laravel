<?php

namespace App\Services;

use App\Enums\LogKategori;
use App\Enums\MetodeBayar;
use App\Enums\StatusAkun;
use App\Exceptions\InsufficientStockException;
use App\Models\Booking;
use App\Models\Produk;
use App\Models\TransaksiPos;
use App\Models\User;
use App\Support\KodeGenerator;
use App\Support\Rupiah;
use App\Support\UniqueRetry;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PosService
{
    /**
     * Checkout POS atomik dengan lockForUpdate berurutan (BR-45, BR-46, BR-47).
     *
     * @param  array<int, array{produk_id: int, qty: int}>  $items
     */
    public function checkout(
        array $items,
        MetodeBayar $metodeBayar,
        User $actor,
        ?string $namaKonsumen = null,
        ?int $bookingId = null,
        ?float $nominalBayar = null,
    ): TransaksiPos {
        $merged = $this->mergeDuplicates($items);

        if ($merged === []) {
            throw ValidationException::withMessages([
                'items' => ['Keranjang belanja tidak boleh kosong.'],
            ]);
        }

        return UniqueRetry::run('uq_trx_kode', fn (): TransaksiPos => DB::transaction(function () use ($merged, $metodeBayar, $actor, $namaKonsumen, $bookingId, $nominalBayar): TransaksiPos {
            if ($bookingId !== null) {
                $bookingValid = Booking::query()->aktif()->where('id', $bookingId)->exists();
                if (! $bookingValid) {
                    throw ValidationException::withMessages([
                        'booking_id' => ['Booking yang dipilih tidak ditemukan atau sudah dibatalkan.'],
                    ]);
                }
            }

            $ids = array_keys($merged);
            sort($ids);

            /** @var Collection<int, Produk> $produkMap */
            $produkMap = Produk::query()
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $total = '0.00';
            $rows = [];

            foreach ($merged as $produkId => $qty) {
                $produk = $produkMap->get($produkId);
                if (! $produk instanceof Produk) {
                    throw ValidationException::withMessages([
                        'items' => ['Produk tidak ditemukan.'],
                    ]);
                }

                if ($produk->status !== StatusAkun::Aktif) {
                    throw new InsufficientStockException("Produk {$produk->nama_produk} tidak aktif.");
                }

                if ($produk->stok < $qty) {
                    throw new InsufficientStockException(
                        "Stok untuk {$produk->nama_produk} tidak mencukupi. Tersisa: {$produk->stok}, diminta: {$qty}"
                    );
                }

                $produk->decrement('stok', $qty);

                $hargaSatuan = number_format((float) $produk->harga_jual, 2, '.', '');
                $hargaModal = number_format((float) $produk->harga_modal, 2, '.', '');
                $subtotal = bcmul($hargaSatuan, (string) $qty, 2);
                $total = bcadd($total, $subtotal, 2);

                $rows[] = [
                    'produk_id' => $produk->id,
                    'qty' => $qty,
                    'harga_satuan' => $hargaSatuan,
                    'harga_modal_satuan' => $hargaModal,
                    'subtotal' => $subtotal,
                ];
            }

            $now = now('Asia/Makassar');
            $kode = $this->generateUniqueKode($now->toDateString());

            $nominal = $nominalBayar !== null
                ? number_format($nominalBayar, 2, '.', '')
                : $total;

            if (bccomp($nominal, $total, 2) < 0) {
                throw ValidationException::withMessages([
                    'nominal_bayar' => ['Uang diterima kurang dari total belanja.'],
                ]);
            }

            $trx = TransaksiPos::query()->create([
                'kode_transaksi' => $kode,
                'tanggal' => $now,
                'booking_id' => $bookingId,
                'total_belanja' => $total,
                'nominal_bayar' => $nominal,
                'kembalian' => bcsub($nominal, $total, 2),
                'metode_bayar' => $metodeBayar,
                'user_id' => $actor->id,
                'kasir_nama' => $actor->nama,
                'nama_konsumen' => $namaKonsumen !== null && trim($namaKonsumen) !== '' ? trim($namaKonsumen) : null,
            ]);

            $trx->items()->createMany($rows);

            ActivityLogger::log(
                'Transaksi POS Baru',
                "Transaksi {$trx->kode_transaksi} senilai Rp ".Rupiah::format($total),
                LogKategori::Pos,
                $actor
            );

            return $trx;
        }, 3));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createProduct(array $data, User $actor): Produk
    {
        return UniqueRetry::run('uq_produk_kode', fn (): Produk => DB::transaction(function () use ($data, $actor): Produk {
            $maxNum = (int) (Produk::query()
                ->selectRaw('COALESCE(MAX(CAST(SUBSTRING(kode_produk, 5) AS UNSIGNED)), 0) as max_num')
                ->lockForUpdate()
                ->value('max_num') ?? 0);

            $produk = Produk::query()->create([
                'kode_produk' => KodeGenerator::produk($maxNum + 1),
                'kategori' => $data['kategori'],
                'nama_produk' => $data['nama_produk'],
                'harga_jual' => $data['harga_jual'],
                'harga_modal' => $data['harga_modal'],
                'stok' => $data['stok'],
                'satuan' => $data['satuan'],
                'status' => $data['status'],
            ]);

            ActivityLogger::log(
                'Tambah Produk',
                "Produk {$produk->kode_produk} ({$produk->nama_produk}) ditambahkan.",
                LogKategori::Pos,
                $actor
            );

            return $produk;
        }, 3));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateProduct(Produk $produk, array $data, User $actor): Produk
    {
        $produk->update([
            'kategori' => $data['kategori'],
            'nama_produk' => $data['nama_produk'],
            'harga_jual' => $data['harga_jual'],
            'harga_modal' => $data['harga_modal'],
            'stok' => $data['stok'],
            'satuan' => $data['satuan'],
            'status' => $data['status'],
        ]);

        ActivityLogger::log(
            'Ubah Produk',
            "Produk {$produk->kode_produk} ({$produk->nama_produk}) diperbarui.",
            LogKategori::Pos,
            $actor
        );

        return $produk->fresh() ?? $produk;
    }

    public function deleteProduct(Produk $produk, User $actor): void
    {
        if ($produk->items()->exists()) {
            throw ValidationException::withMessages([
                'produk' => ["Produk {$produk->nama_produk} sudah pernah terjual dan tidak dapat dihapus. Ubah status menjadi Nonaktif."],
            ]);
        }

        $kode = $produk->kode_produk;
        $nama = $produk->nama_produk;
        $produk->delete();

        ActivityLogger::log(
            'Hapus Produk',
            "Produk {$kode} ({$nama}) dihapus.",
            LogKategori::Pos,
            $actor
        );
    }

    /**
     * @param  array<int, array{produk_id: int, qty: int}>  $items
     * @return array<int, int>
     */
    private function mergeDuplicates(array $items): array
    {
        $merged = [];
        foreach ($items as $item) {
            $id = (int) $item['produk_id'];
            $qty = (int) $item['qty'];
            if ($qty < 1) {
                throw ValidationException::withMessages([
                    'items' => ['Jumlah (qty) produk minimal 1.'],
                ]);
            }
            $merged[$id] = ($merged[$id] ?? 0) + $qty;
        }

        return $merged;
    }

    private function generateUniqueKode(string $tanggal): string
    {
        for ($i = 0; $i < 10; $i++) {
            $kode = KodeGenerator::transaksi($tanggal);
            if (! TransaksiPos::query()->where('kode_transaksi', $kode)->exists()) {
                return $kode;
            }
        }

        return KodeGenerator::transaksi($tanggal);
    }
}
