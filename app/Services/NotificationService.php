<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Measurement;
use App\Models\User;
use App\Notifications\PeriodicReportNotification;
use App\Notifications\SystemNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

/**
 * NotificationService - Centralized clinical alert, sync, import, and periodic report
 * dispatcher for both Administrators and Field Staff (Petugas).
 */
class NotificationService
{
    /**
     * Determine whether a measurement represents a critical clinical condition
     * across ALL age/patient categories (Balita, Remaja, Dewasa, Ibu Hamil).
     */
    public function isCriticalMeasurement(Measurement $measurement): bool
    {
        $statuses = array_filter([
            $measurement->status_bbu,
            $measurement->status_tbu,
            $measurement->status_bbtb,
            $measurement->status_imtu,
            $measurement->status_bmi,
            $measurement->status_lila,
        ]);

        foreach ($statuses as $status) {
            $normalized = strtolower(trim((string) $status));
            if (
                str_contains($normalized, 'gizi buruk') ||
                str_contains($normalized, 'gizi kurang') ||
                str_contains($normalized, 'sangat pendek') ||
                str_contains($normalized, 'pendek') ||
                str_contains($normalized, 'sangat kurang') ||
                str_contains($normalized, 'sangat kurus') ||
                str_contains($normalized, 'kurus') ||
                str_contains($normalized, 'obesitas') ||
                str_contains($normalized, 'gizi lebih') ||
                str_contains($normalized, 'risiko berat badan lebih') ||
                (str_contains($normalized, 'kek') && !str_contains($normalized, 'tidak') && !str_contains($normalized, 'normal'))
            ) {
                return true;
            }
        }

        if (!empty($measurement->has_central_obesity)) {
            return true;
        }

        return false;
    }

    /**
     * Resolve primary clinical status label for any category.
     */
    public function getStatusSummary(Measurement $measurement): string
    {
        if (!empty($measurement->is_pregnant) || $measurement->category === 'bumil') {
            return $measurement->status_lila
                ?? $measurement->status_kek
                ?? $measurement->status_bmi
                ?? 'Normal';
        }

        return match ($measurement->category) {
            'balita' => $measurement->status_bbtb
                ?? $measurement->status_bbu
                ?? $measurement->status_tbu
                ?? 'Normal',
            'remaja' => $measurement->status_imtu
                ?? $measurement->status_tbu
                ?? $measurement->status_bmi
                ?? 'Normal',
            'dewasa' => $measurement->status_bmi ?? 'Normal',
            default => $measurement->status_bbtb
                ?? $measurement->status_imtu
                ?? $measurement->status_bmi
                ?? $measurement->status_lila
                ?? 'Normal',
        };
    }

    /**
     * Dispatch clinical/save notification to Admins (DB always, Email if critical)
     * AND to Petugas actor/owner (DB + Email if critical for clinical follow-up).
     */
    public function notifyOnSave(Measurement $measurement, ?User $actor = null): void
    {
        $measurement->loadMissing(['subject.user', 'user']);
        $subject = $measurement->subject;
        if (!$subject) {
            return;
        }

        $actor = $actor ?? $measurement->user ?? auth()->user();
        $actorName = $actor?->name ?? 'Petugas Posyandu';
        $primaryStatus = $this->getStatusSummary($measurement);
        $isCritical = $this->isCriticalMeasurement($measurement);

        ActivityLog::log(
            'notification_triggered',
            'Measurement',
            $measurement->id,
            [
                'subject_id' => $measurement->subject_id,
                'category' => $measurement->category,
                'status' => $primaryStatus,
                'is_critical' => $isCritical,
            ]
        );

        try {
            $categoryLabel = $this->formatCategoryLabel($measurement);
            $details = $this->buildMeasurementDetails($measurement, $actorName, $primaryStatus, $categoryLabel);
            $cardUrl = route('patient.card', ['subject' => $subject->getSecureCardToken()]);

            $title = $isCritical
                ? "[PERINGATAN GIZI] {$subject->name} — {$primaryStatus}"
                : "Pemeriksaan Baru: {$subject->name}";

            $meta = [
                'type' => $isCritical ? 'clinical_alert' : 'measurement_saved',
                'severity' => $isCritical ? 'critical' : 'info',
                'is_critical' => $isCritical,
                'category' => $measurement->category,
                'primary_status' => $primaryStatus,
                'measurement_id' => $measurement->id,
                'subject_id' => $subject->id,
                'subject_name' => $subject->name,
                'petugas_name' => $actorName,
                'measured_at' => $measurement->measurement_date?->toDateString(),
                'card_url' => $cardUrl,
                'details' => $details,
                'recommendation' => $measurement->recommendation,
            ];

            $admins = User::where('role', 'admin')->get();
            if ($admins->isNotEmpty()) {
                Notification::send($admins, new SystemNotification(
                    $title,
                    "Pemeriksaan antropometri ({$categoryLabel}) untuk pasien {$subject->name} telah dicatat oleh {$actorName} dengan status {$primaryStatus}.",
                    $meta
                ));
            }

            // Notify Petugas (actor and/or subject owner) on critical cases so they get
            // actionable clinical follow-up in both Mobile Notification Center & Email
            if ($isCritical) {
                $adminIds = $admins->pluck('id')->all();
                $petugasRecipients = collect([$actor, $subject->user])
                    ->filter(fn ($u) => $u instanceof User && !in_array($u->id, $adminIds, true))
                    ->unique('id');

                if ($petugasRecipients->isNotEmpty()) {
                    Notification::send($petugasRecipients, new SystemNotification(
                        "[TINDAK LANJUT GIZI] {$subject->name} — {$primaryStatus}",
                        "Catatan tindak lanjut klinis: pasien {$subject->name} ({$categoryLabel}) terdeteksi berstatus {$primaryStatus}. Mohon lakukan pemantauan berkala dan edukasi/rujukan sesuai rekomendasi.",
                        $meta
                    ));
                }
            }
        } catch (\Throwable $e) {
            Log::error('NotificationService::notifyOnSave error: ' . $e->getMessage());
        }
    }

    /**
     * Dispatch clinical alert when an updated measurement is critical (anti-spam).
     */
    public function notifyOnUpdate(Measurement $measurement, ?User $actor = null): void
    {
        $measurement->loadMissing(['subject.user', 'user']);
        $subject = $measurement->subject;
        if (!$subject || !$this->isCriticalMeasurement($measurement)) {
            return;
        }

        $actor = $actor ?? auth()->user();
        $actorName = $actor?->name ?? 'Petugas Posyandu';
        $primaryStatus = $this->getStatusSummary($measurement);
        $categoryLabel = $this->formatCategoryLabel($measurement);

        try {
            $details = $this->buildMeasurementDetails($measurement, $actorName, $primaryStatus, $categoryLabel);
            $cardUrl = route('patient.card', ['subject' => $subject->getSecureCardToken()]);

            $recipients = User::where('role', 'admin')->get();
            foreach ([$actor, $subject->user] as $candidate) {
                if ($candidate instanceof User && !$recipients->contains('id', $candidate->id)) {
                    $recipients->push($candidate);
                }
            }

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new SystemNotification(
                    "[PERINGATAN GIZI - PEMBARUAN] {$subject->name} — {$primaryStatus}",
                    "Pembaruan data pemeriksaan oleh {$actorName} menunjukkan pasien {$subject->name} ({$categoryLabel}) berada pada status {$primaryStatus}.",
                    [
                        'type' => 'clinical_alert',
                        'severity' => 'critical',
                        'is_critical' => true,
                        'category' => $measurement->category,
                        'primary_status' => $primaryStatus,
                        'measurement_id' => $measurement->id,
                        'subject_id' => $subject->id,
                        'subject_name' => $subject->name,
                        'petugas_name' => $actorName,
                        'measured_at' => $measurement->measurement_date?->toDateString(),
                        'card_url' => $cardUrl,
                        'details' => $details,
                        'recommendation' => $measurement->recommendation,
                    ]
                ));
            }
        } catch (\Throwable $e) {
            Log::error('NotificationService::notifyOnUpdate error: ' . $e->getMessage());
        }
    }

    /**
     * Summarize batch offline sync and send ONE consolidated notification to Admins
     * AND to the syncing Petugas (email escalated if any critical cases exist).
     *
     * @param array<Measurement> $measurements
     */
    public function summarizeBatch(array $measurements, ?User $actor = null): void
    {
        if (empty($measurements)) {
            return;
        }

        $actor = $actor ?? auth()->user();
        $actorName = $actor?->name ?? 'Petugas Lapangan';

        $categories = [];
        $statuses = [];
        $criticalItems = [];

        foreach ($measurements as $measurement) {
            $measurement->loadMissing('subject');
            $category = $measurement->category ?? 'lainnya';
            $status = $this->getStatusSummary($measurement);

            $categories[$category] = ($categories[$category] ?? 0) + 1;
            $statuses[$status] = ($statuses[$status] ?? 0) + 1;

            if ($this->isCriticalMeasurement($measurement)) {
                $subjectName = $measurement->subject?->name ?? ('Pasien #' . $measurement->subject_id);
                $criticalItems[] = "{$subjectName} ({$status})";
            }
        }

        $total = count($measurements);
        $criticalCount = count($criticalItems);
        $hasCritical = $criticalCount > 0;

        ActivityLog::log(
            'notification_batch',
            null,
            null,
            [
                'total' => $total,
                'critical_count' => $criticalCount,
                'categories' => $categories,
                'statuses' => $statuses,
            ]
        );

        try {
            $categoryBreakdown = collect($categories)
                ->map(fn ($count, $cat) => ucfirst((string) $cat) . ': ' . $count)
                ->implode(', ');

            $title = $hasCritical
                ? "[SYNC OFFLINE - {$criticalCount} KASUS KRITIS] {$total} Pemeriksaan Disinkronkan"
                : "Sinkronisasi Offline Selesai: {$total} Pemeriksaan";

            $message = $hasCritical
                ? "{$actorName} menyinkronkan {$total} data pemeriksaan offline. Ditemukan {$criticalCount} kasus yang memerlukan perhatian klinis segera."
                : "{$actorName} berhasil menyinkronkan {$total} data pemeriksaan offline ke server.";

            $details = [
                'Petugas Pengirim' => $actorName,
                'Total Data Tersinkron' => "{$total} pemeriksaan",
                'Distribusi Kategori' => $categoryBreakdown,
                'Kasus Perlu Perhatian' => $hasCritical ? "{$criticalCount} pasien" : 'Tidak ada (Semua Normal)',
                'Waktu Sinkronisasi' => now()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB',
            ];

            if ($hasCritical) {
                $preview = array_slice($criticalItems, 0, 5);
                $extra = $criticalCount > 5 ? ' dan ' . ($criticalCount - 5) . ' lainnya' : '';
                $details['Daftar Kasus Kritis'] = implode('; ', $preview) . $extra;
            }

            $latestMeasurement = end($measurements);
            $meta = [
                'type' => 'sync_summary',
                'severity' => $hasCritical ? 'critical' : 'info',
                'is_critical' => $hasCritical,
                'primary_status' => $hasCritical ? "{$criticalCount} Kasus Kritis" : 'Normal',
                'measurement_id' => $latestMeasurement instanceof Measurement ? $latestMeasurement->id : null,
                'subject_id' => $latestMeasurement instanceof Measurement ? $latestMeasurement->subject_id : null,
                'petugas_name' => $actorName,
                'details' => $details,
                'recommendation' => $hasCritical
                    ? 'Segera tinjau daftar pasien berisiko tinggi pada aplikasi Antropometri untuk menentukan rencana rujukan atau konseling gizi.'
                    : null,
                'action_label' => 'Tinjau Notifikasi & Riwayat di Aplikasi',
            ];

            $recipients = User::where('role', 'admin')->get();
            if ($actor instanceof User && !$recipients->contains('id', $actor->id)) {
                $recipients->push($actor);
            }

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new SystemNotification($title, $message, $meta));
            }
        } catch (\Throwable $e) {
            Log::error('NotificationService::summarizeBatch error: ' . $e->getMessage());
        }
    }

    /**
     * Notify uploader and admins after bulk Excel import completes.
     */
    public function notifyImportCompleted(?User $actor, int $importedCount, int $skippedCount): void
    {
        if ($importedCount <= 0 && $skippedCount <= 0) {
            return;
        }

        $actorName = $actor?->name ?? 'Petugas';
        $timestamp = now()->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') . ' WIB';

        try {
            $recipients = User::where('role', 'admin')->get();
            if ($actor instanceof User && !$recipients->contains('id', $actor->id)) {
                $recipients->push($actor);
            }

            if ($recipients->isEmpty()) {
                return;
            }

            Notification::send($recipients, new SystemNotification(
                "Import Excel Selesai: {$importedCount} Data Tersimpan",
                "{$actorName} menyelesaikan import berkas Excel Antropometri dengan {$importedCount} pemeriksaan baru tersimpan dan {$skippedCount} baris dilewati.",
                [
                    'type' => 'sync_summary',
                    'severity' => 'info',
                    'is_critical' => false,
                    'send_mail' => $importedCount > 0,
                    'petugas_name' => $actorName,
                    'details' => [
                        'Pengunggah' => $actorName,
                        'Berhasil Diimpor' => "{$importedCount} pemeriksaan",
                        'Dilewati (Duplikat / Tidak Valid)' => "{$skippedCount} baris",
                        'Waktu Proses' => $timestamp,
                    ],
                    'action_label' => 'Lihat Riwayat di Aplikasi',
                ]
            ));
        } catch (\Throwable $e) {
            Log::error('NotificationService::notifyImportCompleted error: ' . $e->getMessage());
        }
    }

    /**
     * Build and dispatch periodic summary report emails & DB notifications
     * to Administrators (system-wide) and/or Petugas (personalized staff scope).
     *
     * @return array<string, mixed>
     */
    public function dispatchPeriodicSummaryReports(
        string $period = 'weekly',
        ?string $fromDate = null,
        ?string $toDate = null,
        string $audience = 'all'
    ): array {
        $end = $toDate ? Carbon::parse($toDate)->endOfDay() : now()->endOfDay();
        $start = $fromDate
            ? Carbon::parse($fromDate)->startOfDay()
            : match ($period) {
                'daily' => now()->subDay()->startOfDay(),
                'monthly' => now()->subDays(30)->startOfDay(),
                default => now()->subDays(7)->startOfDay(),
            };

        $periodLabel = $start->timezone('Asia/Jakarta')->translatedFormat('d M Y')
            . ' - ' . $end->timezone('Asia/Jakarta')->translatedFormat('d M Y');

        $periodTitle = match ($period) {
            'daily' => 'Laporan Harian Antropometri',
            'monthly' => 'Laporan Bulanan Antropometri',
            default => 'Laporan Mingguan Antropometri',
        };

        $sentAdmins = 0;
        $sentPetugas = 0;
        $failed = 0;

        // 1. Send system-wide report to Administrators
        if (in_array($audience, ['all', 'admin'], true)) {
            $admins = User::where('role', 'admin')->get();
            if ($admins->isNotEmpty()) {
                $adminReport = $this->compileReportMetrics(
                    start: $start,
                    end: $end,
                    periodLabel: $periodLabel,
                    reportTitle: "{$periodTitle} (Ringkasan Nasional / Sistem)",
                    scopeLabel: 'Seluruh Fasilitas & Petugas',
                    userId: null,
                    includeTopContributors: true,
                );

                foreach ($admins as $admin) {
                    try {
                        $admin->notify(new PeriodicReportNotification($adminReport));
                        $sentAdmins++;
                    } catch (\Throwable $e) {
                        $failed++;
                        Log::error("Failed sending admin periodic report to {$admin->email}: " . $e->getMessage());
                    }
                }
            }
        }

        // 2. Send personalized staff report to Petugas
        if (in_array($audience, ['all', 'petugas'], true)) {
            $petugasList = User::where('role', 'petugas')->get();
            foreach ($petugasList as $petugas) {
                $staffReport = $this->compileReportMetrics(
                    start: $start,
                    end: $end,
                    periodLabel: $periodLabel,
                    reportTitle: "{$periodTitle} (Kinerja Petugas)",
                    scopeLabel: "Data Pemeriksaan oleh {$petugas->name}",
                    userId: $petugas->id,
                    includeTopContributors: false,
                );

                // Skip emailing inactive petugas with 0 records during automated scheduled runs
                if ($staffReport['total_measurements'] === 0 && $audience === 'all' && $fromDate === null) {
                    continue;
                }

                try {
                    $petugas->notify(new PeriodicReportNotification($staffReport));
                    $sentPetugas++;
                } catch (\Throwable $e) {
                    $failed++;
                    Log::error("Failed sending petugas periodic report to {$petugas->email}: " . $e->getMessage());
                }
            }
        }

        ActivityLog::log('periodic_report_dispatched', null, null, [
            'period' => $period,
            'period_label' => $periodLabel,
            'audience' => $audience,
            'sent_admins' => $sentAdmins,
            'sent_petugas' => $sentPetugas,
            'failed' => $failed,
        ]);

        return [
            'period' => $period,
            'period_label' => $periodLabel,
            'audience' => $audience,
            'sent_admins' => $sentAdmins,
            'sent_petugas' => $sentPetugas,
            'total_sent' => $sentAdmins + $sentPetugas,
            'failed' => $failed,
        ];
    }

    /**
     * Compile structured clinical metrics for a report period.
     *
     * @return array<string, mixed>
     */
    protected function compileReportMetrics(
        Carbon $start,
        Carbon $end,
        string $periodLabel,
        string $reportTitle,
        string $scopeLabel,
        ?int $userId,
        bool $includeTopContributors
    ): array {
        $query = Measurement::withoutGlobalScope('user')
            ->with(['subject', 'user'])
            ->whereBetween('measurement_date', [$start->toDateString(), $end->toDateString()]);

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        $measurements = $query->latest('measurement_date')->latest('id')->get();
        $total = $measurements->count();
        $uniqueSubjects = $measurements->pluck('subject_id')->unique()->count();

        $criticalCount = 0;
        $criticalPreview = [];
        $categoryBreakdown = [
            'Balita' => 0,
            'Remaja' => 0,
            'Dewasa' => 0,
            'Ibu Hamil' => 0,
        ];
        $staffMap = [];

        foreach ($measurements as $m) {
            if (!empty($m->is_pregnant) || $m->category === 'bumil') {
                $categoryBreakdown['Ibu Hamil']++;
            } elseif ($m->category === 'balita') {
                $categoryBreakdown['Balita']++;
            } elseif ($m->category === 'remaja') {
                $categoryBreakdown['Remaja']++;
            } elseif ($m->category === 'dewasa') {
                $categoryBreakdown['Dewasa']++;
            }

            if ($this->isCriticalMeasurement($m)) {
                $criticalCount++;
                if (count($criticalPreview) < 5) {
                    $pName = $m->subject?->name ?? ('Pasien #' . $m->subject_id);
                    $status = $this->getStatusSummary($m);
                    $dateStr = $m->measurement_date?->format('d M Y') ?? '-';
                    $criticalPreview[] = "{$pName} — {$status} ({$dateStr})";
                }
            }

            if ($includeTopContributors && $m->user) {
                $uName = $m->user->name;
                $staffMap[$uName] = ($staffMap[$uName] ?? 0) + 1;
            }
        }

        $normalCount = max(0, $total - $criticalCount);
        $normalPercent = $total > 0 ? round(($normalCount / $total) * 100, 1) : 0.0;

        $topContributors = [];
        if ($includeTopContributors && !empty($staffMap)) {
            arsort($staffMap);
            foreach (array_slice($staffMap, 0, 5, true) as $name => $count) {
                $topContributors[] = ['name' => $name, 'count' => $count];
            }
        }

        return [
            'report_title' => $reportTitle,
            'period_label' => $periodLabel,
            'scope_label' => $scopeLabel,
            'total_measurements' => $total,
            'unique_subjects' => $uniqueSubjects,
            'normal_count' => $normalCount,
            'normal_percent' => $normalPercent,
            'critical_count' => $criticalCount,
            'category_breakdown' => array_filter($categoryBreakdown, fn ($c) => $c > 0),
            'top_contributors' => $topContributors,
            'critical_preview' => $criticalPreview,
        ];
    }

    /**
     * Build key-value detail table for measurement emails & mobile sheets.
     *
     * @return array<string, string>
     */
    protected function buildMeasurementDetails(
        Measurement $measurement,
        string $actorName,
        string $primaryStatus,
        string $categoryLabel
    ): array {
        $weight = $measurement->weight !== null
            ? rtrim(rtrim(number_format((float) $measurement->weight, 2, '.', ''), '0'), '.')
            : '-';
        $height = $measurement->height !== null
            ? rtrim(rtrim(number_format((float) $measurement->height, 2, '.', ''), '0'), '.')
            : '-';

        $details = [
            'Nama Pasien' => $measurement->subject?->name ?? '-',
            'Kategori' => $categoryLabel,
            'Berat / Tinggi' => "{$weight} kg / {$height} cm",
            'Status Gizi Utama' => $primaryStatus,
        ];

        if ($measurement->category === 'balita') {
            if (!empty($measurement->status_bbu)) {
                $details['Berat menurut Umur (BB/U)'] = $measurement->status_bbu;
            }
            if (!empty($measurement->status_tbu)) {
                $details['Tinggi menurut Umur (TB/U)'] = $measurement->status_tbu;
            }
            if (!empty($measurement->status_bbtb)) {
                $details['Berat menurut Tinggi (BB/TB)'] = $measurement->status_bbtb;
            }
        } elseif ($measurement->category === 'remaja') {
            if ($measurement->bmi !== null) {
                $details['IMT (BMI)'] = number_format((float) $measurement->bmi, 2) . ' kg/m2';
            }
            if (!empty($measurement->status_imtu)) {
                $details['Status IMT/U'] = $measurement->status_imtu;
            }
        } elseif ($measurement->category === 'dewasa') {
            if ($measurement->bmi !== null) {
                $details['IMT (BMI)'] = number_format((float) $measurement->bmi, 2) . ' kg/m2';
            }
            if (!empty($measurement->has_central_obesity)) {
                $details['Obesitas Sentral'] = 'Ya (Risiko Lingkar Pinggang)';
            }
        }

        if (!empty($measurement->is_pregnant) || $measurement->category === 'bumil') {
            if ($measurement->arm_circumference !== null) {
                $details['LILA'] = $measurement->arm_circumference . ' cm';
            }
            if (!empty($measurement->status_lila ?? $measurement->status_kek)) {
                $details['Status KEK / LILA'] = $measurement->status_lila ?? $measurement->status_kek;
            }
        }

        $details['Petugas Pemeriksa'] = $actorName;
        $details['Tanggal Pemeriksaan'] = $measurement->measurement_date?->format('d M Y') ?? now()->format('d M Y');

        return $details;
    }

    protected function formatCategoryLabel(Measurement $measurement): string
    {
        if (!empty($measurement->is_pregnant) || $measurement->category === 'bumil') {
            return 'Ibu Hamil';
        }

        return match ($measurement->category) {
            'balita' => 'Balita (0-60 Bulan)',
            'remaja' => 'Remaja (5-18 Tahun)',
            'dewasa' => 'Dewasa (>18 Tahun)',
            default => ucfirst((string) ($measurement->category ?? 'Umum')),
        };
    }
}
