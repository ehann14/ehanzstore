<?php

namespace App\Console\Commands;

use App\Support\SessionPruner;
use Illuminate\Console\Command;

class PruneGuestSessions extends Command
{
    protected $signature = 'sessions:prune-guests {--days= : Hapus sesi tamu yang tidak aktif lebih dari sekian hari (bawaan: GUEST_SESSION_DAYS)} {--dry-run : Hanya hitung, jangan hapus}';

    protected $description = 'Hapus sesi tamu (belum login) yang sudah lama tidak aktif. Sesi admin tidak disentuh.';

    public function handle(): int
    {
        $days = $this->option('days') !== null ? (int) $this->option('days') : SessionPruner::retentionDays();

        if ($days <= 0) {
            $this->warn('Masa simpan sesi tamu 0 hari: pembersihan dimatikan.');

            return self::SUCCESS;
        }

        if ($this->option('dry-run')) {
            $this->info(SessionPruner::countPrunable($days) . " sesi tamu lebih tua dari {$days} hari (tidak dihapus: --dry-run).");

            return self::SUCCESS;
        }

        $this->info(SessionPruner::pruneGuests($days) . " sesi tamu lebih tua dari {$days} hari dihapus.");

        return self::SUCCESS;
    }
}