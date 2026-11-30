<?php

namespace App\Http\Controllers\Kasir;

use App\Http\Controllers\Controller;
use App\Http\Requests\Report\ReportFilterRequest;
use App\Services\ReportService;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(ReportFilterRequest $request, ReportService $reportService): View
    {
        $validated = $request->validated();
        $timezone = config('app.display_timezone', 'Asia/Jakarta');
        $today = now($timezone)->toDateString();

        $hasStartDate = filled($validated['tanggal_mulai'] ?? null);
        $hasEndDate = filled($validated['tanggal_akhir'] ?? null);
        $hasAnyDateInput = $hasStartDate || $hasEndDate;

        $startDate = $hasStartDate
            ? (string) $validated['tanggal_mulai']
            : ($hasAnyDateInput ? null : $today);

        $endDate = $hasEndDate
            ? (string) $validated['tanggal_akhir']
            : ($hasAnyDateInput ? null : $today);

        return view('kasir.reports.index', [
            'report' => $reportService->salesReport($startDate, $endDate),
            'filters' => [
                'tanggal_mulai' => $startDate,
                'tanggal_akhir' => $endDate,
            ],
            'hasCustomDates' => $startDate !== $today || $endDate !== $today,
        ]);
    }
}
