<?php

use App\Models\Booking;
use App\Models\BookingSlot;
use App\Models\Lapangan;
use App\Models\LogAktivitas;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Process;

uses(DatabaseTruncation::class);

test('2 proses paralel memesan slot yang sama menghasilkan tepat 1 sukses dan 1 konflik (BR-05)', function () {
    $lapangan = Lapangan::factory()->create();
    $tanggal = now('Asia/Makassar')->addDays(2)->toDateString();

    $workerCode = <<<'PHP'
$_ENV['DB_CONNECTION'] = 'mysql';
$_ENV['DB_DATABASE'] = 'sorga_test';
$_SERVER['DB_CONNECTION'] = 'mysql';
$_SERVER['DB_DATABASE'] = 'sorga_test';
putenv('DB_CONNECTION=mysql');
putenv('DB_DATABASE=sorga_test');

require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config()->set('database.connections.mysql.database', 'sorga_test');
Illuminate\Support\Facades\DB::purge('mysql');

try {
    app(App\Services\BookingService::class)->create(new App\Services\DTO\NewBooking(
        lapanganId: (int) $argv[1],
        tanggal: $argv[2],
        jamMulai: '18:00',
        jamSelesai: '19:30',
        nama: 'Parallel User '.$argv[3],
        noHp: '081234567890',
        source: App\Enums\SumberBooking::LandingPage,
    ));
    echo 'OK';
} catch (App\Exceptions\SlotConflictException $e) {
    echo 'CONFLICT';
}
PHP;

    $workerPath = base_path('storage/framework/testing/parallel_booking_worker.php');
    file_put_contents($workerPath, "<?php\n".$workerCode);

    $phpBin = PHP_BINARY;
    $results = Process::pool(function ($pool) use ($phpBin, $workerPath, $lapangan, $tanggal): void {
        for ($i = 1; $i <= 2; $i++) {
            $pool->path(base_path())
                ->command([$phpBin, $workerPath, (string) $lapangan->id, $tanggal, (string) $i]);
        }
    })->wait();

    @unlink($workerPath);

    $outputs = array_map(static fn ($r) => trim($r->output().$r->errorOutput()), $results->collect()->all());
    $okCount = count(array_filter($outputs, static fn (string $o): bool => $o === 'OK'));
    $conflictCount = count(array_filter($outputs, static fn (string $o): bool => $o === 'CONFLICT'));

    expect($okCount)->toBe(1, 'Outputs: '.implode(' | ', $outputs));
    expect($conflictCount)->toBe(1, 'Outputs: '.implode(' | ', $outputs));
    expect(Booking::query()->where('lapangan_id', $lapangan->id)->count())->toBe(1);
    expect(BookingSlot::query()->where('lapangan_id', $lapangan->id)->count())->toBe(3);

    BookingSlot::query()->delete();
    Booking::query()->delete();
    Lapangan::query()->delete();
    LogAktivitas::query()->delete();
});
