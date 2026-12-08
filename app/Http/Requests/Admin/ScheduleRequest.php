<?php

namespace App\Http\Requests\Admin;

use App\Services\SettingService;
use App\Support\DateHelper;
use App\Support\TimeSlots;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

class ScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('manage-schedules');
    }

    protected function prepareForValidation(): void
    {
        $noHp = preg_replace('/[^0-9+]/', '', (string) $this->input('no_hp', '')) ?? '';
        $hariInput = $this->input('hari', '');
        if (is_array($hariInput)) {
            $hariInput = implode(',', array_map('trim', $hariInput));
        }

        $this->merge([
            'nama_member' => trim((string) $this->input('nama_member', '')),
            'no_hp' => $noHp,
            'hari' => trim((string) $hariInput),
        ]);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'nama_member' => ['required', 'string', 'min:2', 'max:150'],
            'no_hp' => ['required', 'string', 'regex:/^[0-9+]{9,15}$/'],
            'lapangan_id' => ['required', 'integer', 'exists:lapangan,id'],
            'hari' => ['required', 'string', 'max:100'],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i'],
            'tanggal_mulai_periode' => ['required', 'date_format:Y-m-d'],
            'tanggal_akhir_periode' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai_periode'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama_member.required' => 'Nama member wajib diisi.',
            'nama_member.min' => 'Nama member minimal 2 karakter.',
            'nama_member.max' => 'Nama member maksimal 150 karakter.',
            'no_hp.required' => 'Nomor HP/WhatsApp wajib diisi.',
            'no_hp.regex' => 'Nomor HP/WhatsApp harus terdiri dari 9–15 digit angka.',
            'lapangan_id.required' => 'Lapangan wajib dipilih.',
            'lapangan_id.exists' => 'Lapangan tidak ditemukan.',
            'hari.required' => 'Hari jadwal wajib dipilih.',
            'jam_mulai.required' => 'Jam mulai wajib diisi.',
            'jam_mulai.date_format' => 'Format jam mulai harus HH:MM.',
            'jam_selesai.required' => 'Jam selesai wajib diisi.',
            'jam_selesai.date_format' => 'Format jam selesai harus HH:MM.',
            'tanggal_mulai_periode.required' => 'Tanggal mulai periode wajib diisi.',
            'tanggal_mulai_periode.date_format' => 'Format tanggal mulai periode harus YYYY-MM-DD.',
            'tanggal_akhir_periode.date_format' => 'Format tanggal akhir periode harus YYYY-MM-DD.',
            'tanggal_akhir_periode.after_or_equal' => 'Tanggal akhir periode harus sama atau setelah tanggal mulai periode.',
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $jamMulai = (string) $this->input('jam_mulai', '');
                $jamSelesai = (string) $this->input('jam_selesai', '');

                if ($jamMulai !== '' && $jamSelesai !== '') {
                    try {
                        TimeSlots::between($jamMulai, $jamSelesai);
                    } catch (InvalidArgumentException $e) {
                        $validator->errors()->add('jam_mulai', $e->getMessage());
                    }
                }

                $errors = $validator->errors();

                if (! $errors->has('jam_mulai') && ! $errors->has('jam_selesai')) {
                    $setting = app(SettingService::class);
                    $jamBuka = substr($setting->get('jam_buka', '08:00'), 0, 5);
                    $jamTutup = substr($setting->get('jam_tutup', '22:00'), 0, 5);

                    if (TimeSlots::toMinutes($jamMulai) < TimeSlots::toMinutes($jamBuka)) {
                        $errors->add('jam_mulai', "Jam mulai paling awal adalah {$jamBuka}.");
                    }

                    if (TimeSlots::toMinutes($jamSelesai) > TimeSlots::toMinutes($jamTutup)) {
                        $errors->add('jam_selesai', "Jam selesai paling akhir adalah {$jamTutup}.");
                    }
                }

                $hari = (string) $this->input('hari', '');
                if ($hari !== '' && strcasecmp($hari, 'Setiap Hari') !== 0) {
                    $allowed = array_map('mb_strtolower', DateHelper::HARI);
                    foreach (explode(',', $hari) as $part) {
                        if (! in_array(mb_strtolower(trim($part)), $allowed, true)) {
                            $validator->errors()->add('hari', 'Hari harus berisi nama hari Indonesia yang valid atau Setiap Hari.');

                            break;
                        }
                    }
                }
            },
        ];
    }
}
