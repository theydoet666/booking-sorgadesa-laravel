<?php

namespace App\Http\Requests\Admin;

use App\Enums\StatusPembayaran;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAktif() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $noHp = preg_replace('/[^0-9+]/', '', (string) $this->input('no_hp', '')) ?? '';
        $this->merge([
            'nama_pemesan' => trim((string) $this->input('nama_pemesan', '')),
            'no_hp' => $noHp,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'lapangan_id' => ['required', 'integer', 'exists:lapangan,id'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i'],
            'nama_pemesan' => ['required', 'string', 'min:2', 'max:100'],
            'no_hp' => ['required', 'string', 'regex:/^[0-9+]{9,15}$/'],
            'status_pembayaran' => ['required', Rule::enum(StatusPembayaran::class)],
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
            'no_hp.required' => 'Nomor WhatsApp wajib diisi.',
            'no_hp.regex' => 'Nomor WhatsApp harus terdiri dari 9–15 digit angka.',
        ];
    }
}
