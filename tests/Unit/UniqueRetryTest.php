<?php

use App\Support\UniqueRetry;
use Illuminate\Database\QueryException;

function uniqueRetryDuplicate(string $index): QueryException
{
    return new QueryException(
        'mysql',
        'insert into tabel (kode) values (?)',
        ['X'],
        new PDOException("SQLSTATE[23000]: Integrity constraint violation: 1062 Duplicate entry 'X' for key 'tabel.{$index}'")
    );
}

test('mengulang callback saat terjadi duplicate pada index yang sama', function () {
    $attempts = 0;

    $result = UniqueRetry::run('uq_booking_kode', function () use (&$attempts) {
        $attempts++;

        if ($attempts === 1) {
            throw uniqueRetryDuplicate('uq_booking_kode');
        }

        return 'ok';
    });

    expect($result)->toBe('ok')
        ->and($attempts)->toBe(2);
});

test('tidak mengulang duplicate pada index lain', function () {
    $attempts = 0;

    expect(function () use (&$attempts): void {
        UniqueRetry::run('uq_booking_kode', function () use (&$attempts): void {
            $attempts++;
            throw uniqueRetryDuplicate('uq_booking_jadwal_tanggal');
        });
    })->toThrow(QueryException::class);

    expect($attempts)->toBe(1);
});

test('melempar error setelah batas percobaan habis', function () {
    $attempts = 0;

    expect(function () use (&$attempts): void {
        UniqueRetry::run('uq_booking_kode', function () use (&$attempts): void {
            $attempts++;
            throw uniqueRetryDuplicate('uq_booking_kode');
        }, 5);
    })->toThrow(QueryException::class);

    expect($attempts)->toBe(5);
});
