<?php

namespace App\Support;

use Illuminate\Database\QueryException;

final class UniqueRetry
{
    /**
     * Jalankan callback dan ulangi bila terjadi pelanggaran UNIQUE pada index
     * yang dimaksud (MySQL error 1062). Index lain tetap dilempar apa adanya
     * agar bug atau bentrok yang berbeda tidak tersembunyi.
     *
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function run(string $indexName, callable $callback, int $attempts = 5): mixed
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $callback();
            } catch (QueryException $e) {
                $isDuplicate = str_contains($e->getMessage(), $indexName)
                    && (($e->errorInfo[1] ?? 1062) === 1062);

                if (! $isDuplicate || $attempt >= $attempts) {
                    throw $e;
                }
            }
        }
    }
}
