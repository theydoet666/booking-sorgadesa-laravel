<?php

namespace App\Http\Controllers\Admin;

use App\Enums\KategoriProduk;
use App\Enums\MetodeBayar;
use App\Exceptions\InsufficientStockException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CheckoutRequest;
use App\Models\Booking;
use App\Models\Produk;
use App\Models\User;
use App\Services\PosService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class PosController extends Controller
{
    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'kasir');
        if ($tab === 'inventaris') {
            Gate::authorize('manage-products');
        }

        $produkAktif = Produk::query()
            ->aktif()
            ->orderBy('kategori')
            ->orderBy('nama_produk')
            ->get();

        $bookingHariIni = Booking::query()
            ->with('lapangan')
            ->aktif()
            ->tanggal(now('Asia/Makassar')->toDateString())
            ->orderBy('jam_mulai')
            ->get();

        $invKategori = (string) $request->query('kategori', '');
        $invQ = trim((string) $request->query('q', ''));

        $inventarisQuery = Produk::query();
        if ($invKategori !== '' && KategoriProduk::tryFrom($invKategori) !== null) {
            $inventarisQuery->where('kategori', $invKategori);
        }
        if ($invQ !== '') {
            $inventarisQuery->where(function ($sub) use ($invQ): void {
                $sub->where('nama_produk', 'like', "%{$invQ}%")
                    ->orWhere('kode_produk', 'like', "%{$invQ}%");
            });
        }

        $inventaris = $inventarisQuery->orderBy('kode_produk')->paginate(10)->withQueryString();

        return view('admin.pos.index', [
            'tab' => $tab === 'inventaris' ? 'inventaris' : 'kasir',
            'produkAktif' => $produkAktif,
            'bookingHariIni' => $bookingHariIni,
            'inventaris' => $inventaris,
            'invKategori' => $invKategori,
            'invQ' => $invQ,
        ]);
    }

    public function checkout(CheckoutRequest $request, PosService $posService): JsonResponse
    {
        $data = $request->validated();
        /** @var User $actor */
        $actor = Auth::user();

        /** @var array<int, array{produk_id: int, qty: int}> $items */
        $items = array_map(static fn (array $item): array => [
            'produk_id' => (int) $item['produk_id'],
            'qty' => (int) $item['qty'],
        ], $data['items']);

        try {
            $trx = $posService->checkout(
                items: $items,
                metodeBayar: MetodeBayar::from((string) $data['metode_bayar']),
                actor: $actor,
                namaKonsumen: $data['nama_konsumen'] ?? null,
                bookingId: isset($data['booking_id']) && $data['booking_id'] !== '' ? (int) $data['booking_id'] : null,
            );
        } catch (InsufficientStockException $e) {
            return response()->json([
                'message' => $e->getMessage(),
            ], 422);
        }

        return response()->json([
            'kode_transaksi' => $trx->kode_transaksi,
            'total_belanja' => (float) $trx->total_belanja,
        ], 201);
    }
}
