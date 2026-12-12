<?php

namespace App\Console\Commands;

use App\Support\PeriodicTasks;
use Illuminate\Console\Command;

class RunHousekeeping extends Command
{
    protected $signature = 'store:housekeeping';

    protected $description = 'Jalankan tugas berkala: akhiri Hot Deal, lepas booking kedaluwarsa, kirim pengingat, terbitkan akun terjadwal';

    public function handle(): int
    {
        PeriodicTasks::run();

        $this->info('Tugas berkala selesai dijalankan.');

        return self::SUCCESS;
    }
}