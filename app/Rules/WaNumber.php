<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class WaNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $val = is_string($value) ? trim($value) : '';

        if (! preg_match('/^62\d{8,}$/', $val)) {
            $fail('Nomor WhatsApp admin harus berupa angka dan diawali 62 (minimal 10 digit).');
        }
    }
}
