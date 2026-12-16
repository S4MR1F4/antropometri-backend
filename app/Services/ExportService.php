<?php

namespace App\Services;

use App\Exports\DualSheetExport;
use App\Models\ActivityLog;
use App\Models\Measurement;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Export service for Excel and PDF.
 * Per 07_api_specification.md §5 and 09_security_access.md §7
 */
class ExportService
{
    public function __construct(
        protected StatisticsService $statisticsService
    ) {
    }

    /**
     * Export examination data to Excel (Round-Trip 25-column raw sheet + Summary & Charts sheet).
     */
    public function exportToExcel(array $filters = [])
    {
        $filename = 'antropometri_export_' . now()->format('Ymd_His') . '.xlsx';

        ActivityLog::log(
            action: 'export_excel',
            newValues: ['filters' => $filters, 'filename' => $filename]
        );

        return Excel::download(new DualSheetExport($filters), $filename);
    }

    /**
     * Export summary report to PDF.
     */
    public function exportToPdf(array $filters = [])
    {
        $stats = $this->statisticsService->getDashboardStats($filters);
        $period = $this->getPeriodString($filters);

        $filename = 'antropometri_summary_' . now()->format('Ymd_His') . '.pdf';

        ActivityLog::log(
            action: 'export_pdf',
            newValues: ['filters' => $filters, 'filename' => $filename]
        );

        // Exclude measurements whose subject was soft-deleted to avoid null dereferences
        $query = Measurement::query()
            ->with(['subject', 'user'])
            ->whereHas('subject');

        if (!empty($filters['from_date'])) {
            $query->where('measurement_date', '>=', $filters['from_date']);
        }
        if (!empty($filters['to_date'])) {
            $query->where('measurement_date', '<=', $filters['to_date']);
        }
        if (!empty($filters['category'])) {
            $query->filterCategory($filters['category']);
        }
        if (!empty($filters['user_id'])) {
            $query->where('user_id', $filters['user_id']);
        }

        $allMeasurements = (clone $query)->orderBy('measurement_date', 'desc')->get();

        // 1. Gender Distribution
        $byGender = $allMeasurements
            ->groupBy(fn($m) => $m->subject?->gender ?? 'Tidak Diketahui')
            ->map->count();

        // 2. Monthly Trend (null-safe)
        $monthlyTrend = $allMeasurements
            ->filter(fn($m) => !empty($m->measurement_date))
            ->groupBy(fn($m) => Carbon::parse($m->measurement_date)->format('Y-m'))
            ->map->count()
            ->sortKeys();

        // 3. Detailed Status Counts (aligned with SummaryExport & reports/summary.blade.php)
        $statusCounts = [
            'Sangat Kurus / Gizi Buruk' => 0,
            'Kurus / Gizi Kurang' => 0,
            'Normal / Gizi Baik' => 0,
            'Gemuk / Gizi Lebih' => 0,
            'Obesitas' => 0,
            'Sangat Pendek' => 0,
            'Pendek' => 0,
            'Tinggi' => 0,
            'Risiko KEK (Bumil)' => 0,
        ];

        foreach ($allMeasurements as $m) {
            $sList = [
                $m->status_bbu,
                $m->status_tbu,
                $m->status_bbtb,
                $m->status_imtu,
                $m->status_bmi,
                $m->status_lila,
            ];
            foreach ($sList as $s) {
                if (!$s) {
                    continue;
                }
                $lowS = strtolower((string) $s);
                if (str_contains($lowS, 'kek') && !str_contains($lowS, 'tidak') && !str_contains($lowS, 'normal')) {
                    $statusCounts['Risiko KEK (Bumil)']++;
                } elseif (str_contains($lowS, 'buruk') || str_contains($lowS, 'tingkat berat') || str_contains($lowS, 'sangat kurus')) {
                    $statusCounts['Sangat Kurus / Gizi Buruk']++;
                } elseif (str_contains($lowS, 'kurang') || str_contains($lowS, 'tingkat ringan') || (str_contains($lowS, 'kurus') && !str_contains($lowS, 'sangat'))) {
                    $statusCounts['Kurus / Gizi Kurang']++;
                } elseif (str_contains($lowS, 'baik') || str_contains($lowS, 'normal')) {
                    $statusCounts['Normal / Gizi Baik']++;
                } elseif (str_contains($lowS, 'lebih') || str_contains($lowS, 'gemuk')) {
                    $statusCounts['Gemuk / Gizi Lebih']++;
                } elseif (str_contains($lowS, 'obesitas')) {
                    $statusCounts['Obesitas']++;
                } elseif (str_contains($lowS, 'sangat pendek')) {
                    $statusCounts['Sangat Pendek']++;
                } elseif (str_contains($lowS, 'pendek')) {
                    $statusCounts['Pendek']++;
                } elseif (str_contains($lowS, 'tinggi')) {
                    $statusCounts['Tinggi']++;
                }
            }
        }

        $pdf = Pdf::loadView('reports.summary', [
            'stats' => $stats,
            'period' => $period,
            'filters' => $filters,
            'date' => now()->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d F Y'),
            'measurements' => $allMeasurements,
            'byGender' => $byGender,
            'monthlyTrend' => $monthlyTrend,
            'statusCounts' => $statusCounts,
        ]);

        return $pdf->download($filename);
    }

    protected function getPeriodString(array $filters): string
    {
        if (!empty($filters['from_date']) && !empty($filters['to_date'])) {
            return "Periode: {$filters['from_date']} s/d {$filters['to_date']}";
        } elseif (!empty($filters['from_date'])) {
            return "Sejak: {$filters['from_date']}";
        } elseif (!empty($filters['to_date'])) {
            return "Hingga: {$filters['to_date']}";
        }

        return 'Semua Waktu';
    }
}
