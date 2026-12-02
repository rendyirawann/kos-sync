<?php

namespace App\Console\Commands;

use App\Services\BillingService;
use Illuminate\Console\Command;

/**
 * Siklus penagihan harian: buat tagihan yang mendekati jatuh tempo, kirim
 * pengingat otomatis ke penghuni, lalu ringkasan ke pemilik kos.
 * Dijadwalkan tiap pagi di routes/console.php.
 */
class RunBilling extends Command
{
    protected $signature = 'billing:run {--no-remind : Hanya buat tagihan tanpa mengirim pengingat} {--no-digest : Jangan kirim ringkasan ke pemilik}';

    protected $description = 'Buat tagihan bulanan, kirim pengingat jatuh tempo, dan ringkasan harian pemilik';

    public function handle(BillingService $billing): int
    {
        $created = $billing->generateDue();
        $this->info("Tagihan baru: {$created}");

        if (! $this->option('no-remind')) {
            $this->info('Pengingat terkirim: ' . $billing->sendScheduledReminders());
        }

        if (! $this->option('no-digest')) {
            $this->info('Ringkasan pemilik: ' . ($billing->sendOwnerDigest() ? 'terkirim' : 'tidak perlu'));
        }

        return self::SUCCESS;
    }
}
