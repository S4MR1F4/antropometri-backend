<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ExportService;
use Illuminate\Http\Request;

/**
 * ExportController per 07_api_specification.md §5
 */
class ExportController extends Controller
{
    public function __construct(
        protected ExportService $exportService
    ) {
    }

    /**
     * Export examination data to Excel.
     * GET /api/export/excel
     */
    public function exportExcel(Request $request)
    {
        $filters = $this->resolveFilters($request);

        return $this->exportService->exportToExcel($filters);
    }

    /**
     * Export summary report to PDF.
     * GET /api/export/pdf
     */
    public function exportPdf(Request $request)
    {
        $filters = $this->resolveFilters($request);

        return $this->exportService->exportToPdf($filters);
    }

    /**
     * Normalize category aliases (e.g. "Ibu Hamil" -> "bumil") and enforce
     * role-based scoping so Petugas only exports their own records.
     */
    private function resolveFilters(Request $request): array
    {
        $filters = $request->only(['from_date', 'to_date', 'category']);

        if (isset($filters['category'])) {
            $cat = strtolower(trim((string) $filters['category']));
            if ($cat === '' || $cat === 'semua' || $cat === 'all') {
                unset($filters['category']);
            } elseif (in_array($cat, ['ibu hamil', 'ibu_hamil', 'hamil'], true)) {
                $filters['category'] = 'bumil';
            } else {
                $filters['category'] = $cat;
            }
        }

        $user = $request->user();
        if ($user && !$user->isAdmin()) {
            $filters['user_id'] = $user->id;
            $filters['scope_user_name'] = $user->name;
        }

        return $filters;
    }
}
