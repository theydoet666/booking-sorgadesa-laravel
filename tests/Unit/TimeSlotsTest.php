<?php

use App\Support\TimeSlots;

test('between menghasilkan slot 30 menit setengah terbuka', function () {
    expect(TimeSlots::between('18:00', '19:30'))
        ->toBe(['18:00', '18:30', '19:00']);
});

test('between menerima format HH:MM:SS', function () {
    expect(TimeSlots::between('08:00:00', '09:00:00'))
        ->toBe(['08:00', '08:30']);
});

test('between menolak jam tidak kelipatan 30 menit', function () {
    expect(fn () => TimeSlots::between('18:10', '19:00'))
        ->toThrow(InvalidArgumentException::class);
});

test('between menolak jam selesai lebih kecil atau sama dengan jam mulai', function () {
    expect(fn () => TimeSlots::between('19:00', '18:00'))
        ->toThrow(InvalidArgumentException::class);

    expect(fn () => TimeSlots::between('18:00', '18:00'))
        ->toThrow(InvalidArgumentException::class);
});

test('durationHours menghitung durasi desimal dengan benar', function () {
    expect(TimeSlots::durationHours('18:00', '19:30'))->toBe(1.5);
    expect(TimeSlots::durationHours('08:00', '08:30'))->toBe(0.5);
});
