<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class StrongPassword implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $password = is_string($value) ? $value : '';

        if (mb_strlen($password) < 8) {
            $fail('Kata sandi minimal 8 karakter.');

            return;
        }

        if (! preg_match('/[A-Z]/', $password)) {
            $fail('Kata sandi harus mengandung minimal 1 huruf besar.');

            return;
        }

        if (! preg_match('/[0-9]/', $password)) {
            $fail('Kata sandi harus mengandung minimal 1 angka.');
        }
    }
}
