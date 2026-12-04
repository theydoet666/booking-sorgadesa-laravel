<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProdukRequest;
use App\Models\Produk;
use App\Models\User;
use App\Services\PosService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;

class ProdukController extends Controller
{
    use AuthorizesRequests;

    public function store(ProdukRequest $request, PosService $posService): RedirectResponse
    {
        $this->authorize('create', Produk::class);

        /** @var User $actor */
        $actor = Auth::user();
        $produk = $posService->createProduct($request->validated(), $actor);

        return redirect()
            ->route('admin.pos.index', ['tab' => 'inventaris'])
            ->with('success', "Produk {$produk->kode_produk} berhasil ditambahkan.");
    }

    public function update(ProdukRequest $request, Produk $produk, PosService $posService): RedirectResponse
    {
        $this->authorize('update', $produk);

        /** @var User $actor */
        $actor = Auth::user();
        $posService->updateProduct($produk, $request->validated(), $actor);

        return redirect()
            ->route('admin.pos.index', ['tab' => 'inventaris'])
            ->with('success', "Produk {$produk->kode_produk} berhasil diperbarui.");
    }

    public function destroy(Produk $produk, PosService $posService): RedirectResponse
    {
        $this->authorize('delete', $produk);

        /** @var User $actor */
        $actor = Auth::user();
        $posService->deleteProduct($produk, $actor);

        return redirect()
            ->route('admin.pos.index', ['tab' => 'inventaris'])
            ->with('success', 'Produk berhasil dihapus.');
    }
}
