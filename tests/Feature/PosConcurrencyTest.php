<?php

use App\Models\LogAktivitas;
use App\Models\Produk;
use App\Models\TransaksiPos;
use App\Models\TransaksiPosItem;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Process;

uses(DatabaseTruncation::class);

test('2 checkout paralel pada stok 1 menghasilkan tepat 1 sukses dan stok tidak pernah negatif (BR-45)', function () {
    $kasir = User::factory()->create();
    $produk = Produk::factory()->create(['stok' => 1, 'harga_jual' => 15000, 'harga_modal' => 10000]);

    $workerCode = <<<'PHP'
$_ENV['DB_CONNECTION'] = 'mysql';
$_ENV['DB_DATABASE'] = 'sorga_test';
require __DIR__.'/../../../vendor/autoload.php';
$app = require __DIR__.'/../../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
config()->set('database.connections.mysql.database', 'sorga_test');
Illuminate\Support\Facades\DB::purge('mysql');

$user = App\Models\User::query()->findOrFail((int) $argv[1]);
try {
    app(App\Services\PosService::class)->checkout(
        items: [['produk_id' => (int) $argv[2], 'qty' => 1]],
        metodeBayar: App\Enums\MetodeBayar::Tunai,
        actor: $user,
    );
    echo 'OK';
} catch (App\Exceptions\InsufficientStockException) {
    echo 'NO_STOCK';
}
PHP;

    $workerPath = base_path('storage/framework/testing/parallel_pos_worker.php');
    file_put_contents($workerPath, "<?php\n".$workerCode);

    $results = Process::pool(function ($pool) use ($workerPath, $kasir, $produk): void {
        for ($i = 1; $i <= 2; $i++) {
            $pool->path(base_path())->command([PHP_BINARY, $workerPath, (string) $kasir->id, (string) $produk->id]);
        }
    })->wait();

    @unlink($workerPath);

    $outputs = array_map(static fn ($r) => trim($r->output().$r->errorOutput()), $results->collect()->all());
    $okCount = count(array_filter($outputs, static fn (string $o): bool => $o === 'OK'));
    $noStockCount = count(array_filter($outputs, static fn (string $o): bool => $o === 'NO_STOCK'));

    expect($okCount)->toBe(1, 'Outputs: '.implode(' | ', $outputs));
    expect($noStockCount)->toBe(1, 'Outputs: '.implode(' | ', $outputs));
    expect($produk->fresh()->stok)->toBe(0);
    expect(TransaksiPos::query()->count())->toBe(1);

    TransaksiPosItem::query()->delete();
    TransaksiPos::query()->delete();
    Produk::query()->delete();
    LogAktivitas::query()->delete();
    User::query()->delete();
});
