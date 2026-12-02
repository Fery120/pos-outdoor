<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ReportRequest;
use App\Services\RentalReportService;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(ReportRequest $request, RentalReportService $reports): View
    {
        $filters = $request->validated();
        $dateFrom = $filters['date_from'] ?? now()->startOfMonth()->toDateString();
        $dateTo = $filters['date_to'] ?? now()->toDateString();
        $period = $filters['period'] ?? 'day';
        $from = Carbon::parse($dateFrom, config('app.timezone'))->startOfDay();
        $to = Carbon::parse($dateTo, config('app.timezone'))->endOfDay();

        return view('admin.reports.index', [
            ...$reports->build($from, $to, $period),
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'period' => $period,
        ]);
    }
}
