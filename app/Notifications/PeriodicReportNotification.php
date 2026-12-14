<?php

namespace App\Notifications;

use App\Support\MobileLink;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PeriodicReportNotification extends Notification
{
    public function __construct(public array $reportData)
    {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $title = $this->reportData['report_title'] ?? 'Laporan Ringkasan Antropometri';
        $criticalCount = (int) ($this->reportData['critical_count'] ?? 0);

        $mail = (new MailMessage)
            ->subject($title)
            ->markdown('emails.periodic-report', [
                'reportTitle' => $title,
                'recipientName' => $notifiable->name ?? 'Pengguna',
                'roleLabel' => ($notifiable->role ?? 'petugas') === 'admin' ? 'Administrator' : 'Petugas Lapangan',
                'periodLabel' => $this->reportData['period_label'] ?? '-',
                'scopeLabel' => $this->reportData['scope_label'] ?? 'Seluruh Sistem',
                'totalMeasurements' => (int) ($this->reportData['total_measurements'] ?? 0),
                'uniqueSubjects' => (int) ($this->reportData['unique_subjects'] ?? 0),
                'normalCount' => (int) ($this->reportData['normal_count'] ?? 0),
                'normalPercent' => $this->reportData['normal_percent'] ?? 0,
                'criticalCount' => $criticalCount,
                'categoryBreakdown' => $this->reportData['category_breakdown'] ?? [],
                'topContributors' => $this->reportData['top_contributors'] ?? [],
                'criticalPreview' => $this->reportData['critical_preview'] ?? [],
                'actionUrl' => MobileLink::url('/notifications'),
                'generatedAt' => now()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i'),
            ]);

        if ($criticalCount > 0) {
            $mail->error();
        }

        return $mail;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $title = $this->reportData['report_title'] ?? 'Laporan Ringkasan Antropometri';
        $total = (int) ($this->reportData['total_measurements'] ?? 0);
        $critical = (int) ($this->reportData['critical_count'] ?? 0);
        $period = $this->reportData['period_label'] ?? '-';

        return [
            'title' => $title,
            'message' => "Ringkasan periode {$period}: {$total} pemeriksaan tercatat dengan {$critical} kasus perlu perhatian klinis.",
            'type' => 'periodic_report',
            'severity' => $critical > 0 ? 'warning' : 'info',
            'is_critical' => $critical > 0,
            'primary_status' => $critical > 0 ? "{$critical} Kasus Kritis" : 'Normal',
            'details' => [
                'Periode' => $period,
                'Cakupan' => $this->reportData['scope_label'] ?? '-',
                'Total Pemeriksaan' => "{$total} data",
                'Pasien Unik' => ((int) ($this->reportData['unique_subjects'] ?? 0)) . ' pasien',
                'Kasus Kritis' => "{$critical} kasus",
            ],
            'recommendation' => $critical > 0
                ? 'Tinjau daftar pasien berisiko tinggi pada menu Riwayat untuk tindak lanjut konseling dan pemantauan gizi.'
                : 'Pertahankan pencatatan rutin dan sinkronisasi data lapangan secara berkala.',
        ];
    }
}
