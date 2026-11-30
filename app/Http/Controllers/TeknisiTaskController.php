<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompleteReportRequest;
use App\Models\Report;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class TeknisiTaskController extends Controller
{
    public function process(Report $report, ReportService $service): RedirectResponse
    {
        Gate::authorize('process', $report);

        $service->startProcessing($report, Auth::user());

        return back()->with('success', 'Status laporan diubah menjadi Diproses.');
    }

    public function complete(CompleteReportRequest $request, Report $report, ReportService $service): RedirectResponse
    {
        Gate::authorize('complete', $report);

        $service->completeReport(
            $report,
            Auth::user(),
            $request->validated('catatan'),
            $request->file('photos', [])
        );

        return back()->with('success', 'Laporan telah diselesaikan dan foto bukti tersimpan.');
    }
}
