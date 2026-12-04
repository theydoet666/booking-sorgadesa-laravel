<?php

use App\Support\Rupiah;

test('Rupiah format menggunakan pemisah titik ribuan tanpa desimal', function () {
    expect(Rupiah::format(1234567))->toBe('1.234.567');
    expect(Rupiah::format('50000.00'))->toBe('50.000');
    expect(Rupiah::formatRp(75000))->toBe('Rp 75.000');
});
