<?php

namespace App\Http\Requests\Admin;

use App\Enums\MetodeBayar;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAktif() ?? false;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.produk_id' => ['required', 'integer', 'exists:produk,id'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'metode_bayar' => ['required', Rule::enum(MetodeBayar::class)],
            'nominal_bayar' => ['nullable', 'numeric', 'min:0'],
            'nama_konsumen' => ['nullable', 'string', 'max:150'],
            'booking_id' => ['nullable', 'integer'],
        ];
    }
}
