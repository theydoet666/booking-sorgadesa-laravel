<?php

namespace App\Http\Requests\Admin;

use App\Enums\StatusPembayaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAktif() ?? false;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('no_hp')) {
            $noHp = preg_replace('/[^0-9+]/', '', (string) $this->input('no_hp', '')) ?? '';
            $this->merge(['no_hp' => $noHp]);
        }
        if ($this->has('nama_pemesan')) {
            $this->merge(['nama_pemesan' => trim((string) $this->input('nama_pemesan', ''))]);
        }
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'lapangan_id' => ['sometimes', 'integer', 'exists:lapangan,id'],
            'tanggal' => ['sometimes', 'date_format:Y-m-d'],
            'jam_mulai' => ['sometimes', 'date_format:H:i'],
            'jam_selesai' => ['sometimes', 'date_format:H:i'],
            'nama_pemesan' => ['sometimes', 'string', 'min:2', 'max:100'],
            'no_hp' => ['sometimes', 'string', 'regex:/^[0-9+]{9,15}$/'],
            'status_pembayaran' => ['sometimes', Rule::enum(StatusPembayaran::class)],
            'nominal_dibayar' => ['nullable', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'no_hp.regex' => 'Nomor WhatsApp harus terdiri dari 9–15 digit angka.',
        ];
    }
}
