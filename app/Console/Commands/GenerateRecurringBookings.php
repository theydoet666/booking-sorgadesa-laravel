<?php

namespace App\Console\Commands;

use App\Services\RecurringBookingGenerator;
use Illuminate\Console\Command;

class GenerateRecurringBookings extends Command
{
    protected $signature = 'schedules:generate {--days=7 : Jumlah hari ke depan (7, 30, atau 90)}';

    protected $description = 'Generate otomatis slot booking dari jadwal rutin member yang aktif (BR-20..24).';

    public function handle(RecurringBookingGenerator $generator): int
    {
        $days = max(1, (int) $this->option('days'));
        $result = $generator->generate($days);

        $this->info($result->pesan);

        return self::SUCCESS;
    }
}
