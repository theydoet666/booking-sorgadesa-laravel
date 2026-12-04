<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PublicBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $nama = $this->sanitizeText((string) $this->input('nama_pemesan', ''));
        $catatanRaw = $this->input('catatan');
        $catatan = $catatanRaw !== null ? $this->sanitizeText((string) $catatanRaw) : null;
        $noHp = preg_replace('/[^0-9+]/', '', (string) $this->input('no_hp', '')) ?? '';

        $this->merge([
            'nama_pemesan' => $nama,
            'no_hp' => $noHp,
            'catatan' => $catatan === '' ? null : $catatan,
        ]);
    }

    /**
     * @return array<string, array<int, string>>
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
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'lapangan_id.required' => 'Lapangan wajib dipilih.',
            'lapangan_id.exists' => 'Lapangan tidak ditemukan.',
            'tanggal.required' => 'Tanggal booking wajib diisi.',
            'tanggal.date_format' => 'Format tanggal harus YYYY-MM-DD.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai harus HH:MM.',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jam_selesai.date_format' => 'Format jam selesai harus HH:MM.',
            'nama_pemesan.required' => 'Nama pemesan wajib diisi.',
            'nama_pemesan.min' => 'Nama pemesan minimal 2 karakter.',
            'nama_pemesan.max' => 'Nama pemesan maksimal 100 karakter.',
            'no_hp.required' => 'Nomor WhatsApp wajib diisi.',
            'no_hp.regex' => 'Nomor WhatsApp harus terdiri dari 9–15 digit angka.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ];
    }

    private function sanitizeText(string $value): string
    {
        return trim(str_replace(['<', '>', "'", '"', '`'], '', $value));
    }
}
