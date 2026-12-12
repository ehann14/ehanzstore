<?php

namespace App\Http\Middleware;

use App\Support\PeriodicTasks;
use Closure;
use Illuminate\Http\Request;
use Throwable;

/**
 * Pintu masuk tugas berkala (Hot Deal berakhir, booking kedaluwarsa, pengingat admin, jadwal tayang akun).
 *
 * Logika sebenarnya ada di App\Support\PeriodicTasks. Middleware ini hanya jalur cadangan untuk hosting
 * tanpa cron: pada request GET tugas dibatasi satu kali per interval (config store.housekeeping),
 * bukan lagi di setiap request.
 */
class ExpireHotDeals
{
    public function handle(Request $request, Closure $next)
    {
        try {
            PeriodicTasks::maybeRun($request);
        } catch (Throwable $e) {
            report($e); // jangan sampai situs ikut error
        }

        return $next($request);
    }
}