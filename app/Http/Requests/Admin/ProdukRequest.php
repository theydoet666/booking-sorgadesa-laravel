<?php

namespace App\Http\Requests\Admin;

use App\Enums\KategoriProduk;
use App\Enums\StatusAkun;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ProdukRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manage-products');
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'kategori' => ['required', Rule::enum(KategoriProduk::class)],
            'nama_produk' => ['required', 'string', 'min:2', 'max:150'],
            'harga_jual' => ['required', 'numeric', 'gt:0'],
            'harga_modal' => ['required', 'numeric', 'min:0'],
            'stok' => ['required', 'integer', 'min:0'],
            'satuan' => ['required', 'string', 'max:20'],
            'status' => ['required', Rule::enum(StatusAkun::class)],
        ];
    }
}
