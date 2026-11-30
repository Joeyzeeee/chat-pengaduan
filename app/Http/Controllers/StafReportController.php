<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssignReportRequest;
use App\Http\Requests\RejectReportRequest;
use App\Models\Category;
use App\Models\Location;
use App\Models\Report;
use App\Models\SlaSetting;
use App\Services\ReportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class StafReportController extends Controller
{
    public function index(Request $request): View
    {
        $slaMap = SlaSetting::mapByPriority();

        $query = Report::query()
            ->with(['location', 'category', 'reporter', 'technician']);

        if ($request->filled('status') && in_array($request->string('status')->toString(), Report::STATUSES, true)) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('prioritas') && in_array($request->string('prioritas')->toString(), Report::PRIORITIES, true)) {
            $query->where('prioritas', $request->string('prioritas')->toString());
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->integer('category_id'));
        }

        if ($request->filled('gedung')) {
            $gedung = $request->string('gedung')->toString();
            $query->whereHas('location', fn ($q) => $q->where('gedung', $gedung));
        }

        if ($request->boolean('terlambat')) {
            $query->late($slaMap);
        }

        if ($request->filled('q')) {
            $search = $request->string('q')->toString();
            $query->where(function ($sub) use ($search) {
                $sub->where('deskripsi', 'like', "%{$search}%")
                    ->orWhereHas('reporter', fn ($u) => $u->where('nama', 'like', "%{$search}%"))
                    ->orWhereHas('location', fn ($l) => $l->where('ruang', 'like', "%{$search}%")->orWhere('gedung', 'like', "%{$search}%"));
            });
        }

        $reports = $query->latest('created_at')->paginate(15)->withQueryString();

        return view('staf.reports.index', [
            'reports' => $reports,
            'slaMap' => $slaMap,
            'categories' => Category::orderBy('nama')->get(),
            'buildings' => Location::query()->select('gedung')->distinct()->orderBy('gedung')->pluck('gedung'),
        ]);
    }

    public function assign(AssignReportRequest $request, Report $report, ReportService $service): RedirectResponse
    {
        Gate::authorize('assign', $report);

        $validated = $request->validated();

        $service->assignReport(
            $report,
            Auth::user(),
            $validated['prioritas'],
            (int) $validated['teknisi_id'],
            $validated['catatan'] ?? null
        );

        return back()->with('success', 'Prioritas dan penugasan teknisi berhasil disimpan.');
    }

    public function reject(RejectReportRequest $request, Report $report, ReportService $service): RedirectResponse
    {
        Gate::authorize('reject', $report);

        $service->rejectReport(
            $report,
            Auth::user(),
            $request->validated('alasan_ditolak')
        );

        return back()->with('success', 'Laporan telah ditolak dengan alasan tercatat.');
    }
}
