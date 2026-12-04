<?php

namespace App\Http\Requests\Admin;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class ReportFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('view-reports');
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'mulai' => ['nullable', 'date_format:Y-m-d'],
            'akhir' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:mulai'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $mulai = $this->input('mulai');
                $akhir = $this->input('akhir');

                if (is_string($mulai) && $mulai !== '' && is_string($akhir) && $akhir !== '') {
                    $start = Carbon::parse($mulai, 'Asia/Makassar')->startOfDay();
                    $end = Carbon::parse($akhir, 'Asia/Makassar')->startOfDay();

                    if ($end->greaterThanOrEqualTo($start) && ((int) $start->diffInDays($end) + 1) > 366) {
                        $validator->errors()->add('akhir', 'Rentang tanggal laporan maksimal 366 hari.');
                    }
                }
            },
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function dateRange(): array
    {
        $today = now('Asia/Makassar')->startOfDay();
        $akhirInput = $this->validated('akhir');
        $mulaiInput = $this->validated('mulai');

        $akhir = is_string($akhirInput) && $akhirInput !== ''
            ? Carbon::parse($akhirInput, 'Asia/Makassar')->startOfDay()
            : $today->copy();

        $mulai = is_string($mulaiInput) && $mulaiInput !== ''
            ? Carbon::parse($mulaiInput, 'Asia/Makassar')->startOfDay()
            : $akhir->copy()->subDays(7);

        return [$mulai, $akhir];
    }
}
