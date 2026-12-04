<?php

use App\Rules\StrongPassword;

test('StrongPassword memvalidasi panjang minimal 8, huruf besar, dan angka', function () {
    $rule = new StrongPassword;

    $passes = function (string $value) use ($rule): bool {
        $failed = false;
        $rule->validate('password', $value, function () use (&$failed): void {
            $failed = true;
        });

        return ! $failed;
    };

    expect($passes('abcdefgh'))->toBeFalse();
    expect($passes('Abcdefgh'))->toBeFalse();
    expect($passes('abcdefg1'))->toBeFalse();
    expect($passes('Abc1'))->toBeFalse();
    expect($passes('Abcdefg1'))->toBeTrue();
});
