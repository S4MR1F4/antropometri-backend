<?php

namespace App\Console\Commands;

use App\Services\NotificationService;
use Illuminate\Console\Command;

class SendSummaryReport extends Command
{
    protected $signature = 'report:send-summary
        {--period=weekly : Periode laporan (daily, weekly, monthly)}
        {--audience=all : Target penerima (all, admin, petugas)}
        {--from= : Tanggal mulai opsional (YYYY-MM-DD)}
        {--to= : Tanggal akhir opsional (YYYY-MM-DD)}';

    protected $description = 'Kirim email dan notifikasi laporan ringkasan antropometri berkala ke Admin dan Petugas.';

    public function handle(NotificationService $notificationService): int
    {
        $period = (string) $this->option('period');
        $audience = (string) $this->option('audience');
        $fromDate = $this->option('from') ?: null;
        $toDate = $this->option('to') ?: null;

        $summary = $notificationService->dispatchPeriodicSummaryReports(
            period: $period,
            fromDate: $fromDate,
            toDate: $toDate,
            audience: $audience,
        );

        $this->info('Laporan ringkasan berhasil diproses.');
        $this->line(json_encode($summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        return self::SUCCESS;
    }
}
