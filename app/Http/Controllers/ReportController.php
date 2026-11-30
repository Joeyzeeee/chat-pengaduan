<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCommentRequest;
use App\Http\Requests\StoreRatingRequest;
use App\Http\Requests\StoreReportRequest;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Location;
use App\Models\Rating;
use App\Models\Report;
use App\Models\SlaSetting;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function index(Request $request): View
    {
        $user = Auth::user();
        $slaMap = SlaSetting::mapByPriority();

        $query = Report::query()
            ->where('user_id', $user->id)
            ->with(['location', 'category', 'technician']);

        if ($request->filled('status') && in_array($request->string('status')->toString(), Report::STATUSES, true)) {
            $query->where('status', $request->string('status')->toString());
        }

        if ($request->filled('q')) {
            $search = $request->string('q')->toString();
            $query->where(function ($sub) use ($search) {
                $sub->where('deskripsi', 'like', "%{$search}%")
                    ->orWhereHas('location', fn ($l) => $l->where('gedung', 'like', "%{$search}%")->orWhere('ruang', 'like', "%{$search}%"))
                    ->orWhereHas('category', fn ($c) => $c->where('nama', 'like', "%{$search}%"));
            });
        }

        $reports = $query->latest('created_at')->paginate(15)->withQueryString();

        return view('mahasiswa.reports.index', [
            'reports' => $reports,
            'slaMap' => $slaMap,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Report::class);

        $locations = Location::where('aktif', true)->orderBy('gedung')->orderBy('ruang')->get();
        $categories = Category::where('aktif', true)->orderBy('nama')->get();

        return view('mahasiswa.reports.create', [
            'locations' => $locations,
            'categories' => $categories,
        ]);
    }

    public function similar(Request $request): JsonResponse
    {
        $locationId = $request->integer('location_id');
        $categoryId = $request->integer('category_id');

        if (! $locationId || ! $categoryId) {
            return response()->json(['items' => []]);
        }

        $similar = Report::query()
            ->where('location_id', $locationId)
            ->where('category_id', $categoryId)
            ->whereIn('status', Report::OPEN_STATUSES)
            ->latest('created_at')
            ->take(3)
            ->get(['id', 'deskripsi', 'status', 'created_at'])
            ->map(fn (Report $r) => [
                'id' => $r->id,
                'deskripsi' => Str::limit($r->deskripsi, 110),
                'status' => $r->status,
                'umur' => $r->created_at?->locale('id')->diffForHumans() ?? '-',
            ]);

        return response()->json(['items' => $similar]);
    }

    public function store(StoreReportRequest $request, ReportService $service): RedirectResponse
    {
        $report = $service->createReport(
            Auth::user(),
            $request->validated(),
            $request->file('photos', [])
        );

        return redirect()
            ->route('reports.show', $report)
            ->with('success', "Laporan #{$report->id} berhasil dikirim dan menunggu verifikasi staf.");
    }

    public function show(Report $report): View
    {
        Gate::authorize('view', $report);

        $report->load([
            'location',
            'category',
            'reporter',
            'technician',
            'photos',
            'statusLogs.actor',
            'comments.author',
            'rating',
        ]);

        $slaMap = SlaSetting::mapByPriority();
        $technicians = Auth::user()->isStaf()
            ? User::where('peran', User::ROLE_TEKNISI)->where('aktif', true)->orderBy('nama')->get()
            : collect();

        return view('reports.show', [
            'report' => $report,
            'slaMap' => $slaMap,
            'isLate' => $report->isLate($slaMap),
            'technicians' => $technicians,
        ]);
    }

    public function comment(StoreCommentRequest $request, Report $report, ReportService $service): RedirectResponse
    {
        Gate::authorize('comment', $report);

        $user = Auth::user();

        Comment::create([
            'report_id' => $report->id,
            'user_id' => $user->id,
            'isi' => $request->validated('isi'),
        ]);

        // Notify other parties involved in this report
        $recipientIds = collect();
        if ($report->user_id !== $user->id) {
            $recipientIds->push($report->user_id);
        }
        if ($report->teknisi_id && $report->teknisi_id !== $user->id) {
            $recipientIds->push($report->teknisi_id);
        }
        if (! $user->isStaf()) {
            $staffIds = User::where('peran', User::ROLE_STAF)->where('aktif', true)->pluck('id');
            $recipientIds = $recipientIds->merge($staffIds);
        }

        foreach ($recipientIds->unique() as $recipientId) {
            $service->notify((int) $recipientId, $report->id, "Komentar baru pada laporan #{$report->id} dari {$user->nama}.");
        }

        return back()->with('success', 'Komentar berhasil dikirim.');
    }

    public function reopen(Request $request, Report $report, ReportService $service): RedirectResponse
    {
        $user = Auth::user();

        if (! $user->isMahasiswa() || $report->user_id !== $user->id) {
            abort(403);
        }

        $validated = $request->validate([
            'catatan' => ['nullable', 'string', 'max:500'],
        ], [
            'catatan.max' => 'Catatan maksimal 500 karakter.',
        ]);

        $service->reopenReport($report, $user, $validated['catatan'] ?? null);

        return back()->with('success', 'Laporan berhasil dibuka ulang dan dikirim kembali ke teknisi.');
    }

    public function rate(StoreRatingRequest $request, Report $report): RedirectResponse
    {
        $user = Auth::user();

        if (! $user->isMahasiswa() || $report->user_id !== $user->id) {
            abort(403);
        }

        if ($report->status !== Report::STATUS_SELESAI) {
            return back()->withErrors([
                'rating' => 'Rating hanya dapat diberikan setelah laporan berstatus Selesai.',
            ]);
        }

        if ($report->rating()->exists()) {
            return back()->withErrors([
                'rating' => 'Laporan ini sudah pernah diberi rating.',
            ]);
        }

        Rating::create([
            'report_id' => $report->id,
            'skor' => $request->validated('skor'),
            'ulasan' => $request->validated('ulasan'),
        ]);

        return back()->with('success', 'Terima kasih, rating Anda telah disimpan.');
    }
}
