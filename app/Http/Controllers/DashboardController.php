<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Location;
use App\Models\Rating;
use App\Models\Report;
use App\Models\SlaSetting;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function welcome(): View
    {
        $totalReports = Report::count();
        $completedReports = Report::where('status', Report::STATUS_SELESAI)->count();
        $completionRate = $totalReports > 0 ? round(($completedReports / $totalReports) * 100, 1) : 0;
        $activeLocations = Location::where('aktif', true)->count();
        $categories = Category::where('aktif', true)->orderBy('nama')->get();
        $avgRating = Rating::avg('skor');

        $recentRatings = Rating::query()
            ->with(['report.location', 'report.category'])
            ->latest('created_at')
            ->take(3)
            ->get();

        return view('welcome', [
            'totalReports' => $totalReports,
            'completedReports' => $completedReports,
            'completionRate' => $completionRate,
            'activeLocations' => $activeLocations,
            'activeCategories' => $categories->count(),
            'categories' => $categories,
            'avgRating' => $avgRating ? round((float) $avgRating, 1) : null,
            'recentRatings' => $recentRatings,
        ]);
    }

    public function stafDashboard(): View
    {
        $slaMap = SlaSetting::mapByPriority();

        $totalReports = Report::count();
        $newCount = Report::where('status', Report::STATUS_BARU)->count();
        $assignedCount = Report::where('status', Report::STATUS_DITUGASKAN)->count();
        $inProgressCount = Report::where('status', Report::STATUS_DIPROSES)->count();
        $lateCount = Report::query()->late($slaMap)->count();

        $completedThisMonth = Report::where('status', Report::STATUS_SELESAI)
            ->where('selesai_at', '>=', now()->startOfMonth())
            ->count();

        $avgRating = Rating::avg('skor');
        $avgRatingFormatted = $avgRating ? round((float) $avgRating, 1) : null;

        // Average resolution time in hours (ditugaskan_at -> selesai_at)
        $completedDurations = Report::query()
            ->where('status', Report::STATUS_SELESAI)
            ->whereNotNull('ditugaskan_at')
            ->whereNotNull('selesai_at')
            ->get(['ditugaskan_at', 'selesai_at']);

        $avgResolutionHours = null;
        if ($completedDurations->isNotEmpty()) {
            $totalHours = $completedDurations->sum(
                fn (Report $r) => max(0, $r->ditugaskan_at->diffInMinutes($r->selesai_at) / 60)
            );
            $avgResolutionHours = round($totalHours / $completedDurations->count(), 1);
        }

        // Chart 1: Reports per Category
        $byCategory = Report::query()
            ->join('categories', 'reports.category_id', '=', 'categories.id')
            ->select('categories.nama as label', DB::raw('COUNT(reports.id) as total'))
            ->groupBy('categories.id', 'categories.nama')
            ->orderByDesc('total')
            ->get();

        // Chart 2: Reports per Building (gedung)
        $byBuilding = Report::query()
            ->join('locations', 'reports.location_id', '=', 'locations.id')
            ->select('locations.gedung as label', DB::raw('COUNT(reports.id) as total'))
            ->groupBy('locations.gedung')
            ->orderByDesc('total')
            ->get();

        // Chart 3: Weekly trend (last 6 weeks)
        $weeksStart = now()->copy()->startOfWeek()->subWeeks(5);
        $recentDates = Report::query()
            ->where('created_at', '>=', $weeksStart)
            ->pluck('created_at');

        $weeklyBuckets = [];
        for ($i = 5; $i >= 0; $i--) {
            $weekStart = now()->copy()->startOfWeek()->subWeeks($i);
            $key = $weekStart->format('Y-m-d');
            $weeklyBuckets[$key] = [
                'label' => $weekStart->toWib()->format('d M'),
                'total' => 0,
            ];
        }

        foreach ($recentDates as $createdAt) {
            $key = Carbon::parse($createdAt)->startOfWeek()->format('Y-m-d');
            if (isset($weeklyBuckets[$key])) {
                $weeklyBuckets[$key]['total']++;
            }
        }

        // Late reports list for immediate action
        $lateReports = Report::query()
            ->late($slaMap)
            ->with(['location', 'category', 'technician'])
            ->orderBy('ditugaskan_at')
            ->take(5)
            ->get();

        // Latest reports
        $latestReports = Report::query()
            ->with(['location', 'category', 'reporter', 'technician'])
            ->latest('created_at')
            ->take(5)
            ->get();

        $activeTechnicians = User::where('peran', User::ROLE_TEKNISI)->where('aktif', true)->count();

        return view('staf.dashboard', [
            'slaMap' => $slaMap,
            'kpis' => [
                'total' => $totalReports,
                'baru' => $newCount,
                'ditugaskan' => $assignedCount,
                'diproses' => $inProgressCount,
                'terlambat' => $lateCount,
                'selesai_bulan_ini' => $completedThisMonth,
                'rata_rating' => $avgRatingFormatted,
                'rata_jam_selesai' => $avgResolutionHours,
                'teknisi_aktif' => $activeTechnicians,
            ],
            'chartCategory' => [
                'labels' => $byCategory->pluck('label')->values(),
                'values' => $byCategory->pluck('total')->map(fn ($v) => (int) $v)->values(),
            ],
            'chartBuilding' => [
                'labels' => $byBuilding->pluck('label')->values(),
                'values' => $byBuilding->pluck('total')->map(fn ($v) => (int) $v)->values(),
            ],
            'chartWeekly' => [
                'labels' => collect($weeklyBuckets)->pluck('label')->values(),
                'values' => collect($weeklyBuckets)->pluck('total')->values(),
            ],
            'lateReports' => $lateReports,
            'latestReports' => $latestReports,
        ]);
    }

    public function mahasiswaHome(): View
    {
        $user = Auth::user();

        $counts = Report::query()
            ->where('user_id', $user->id)
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $recentReports = Report::query()
            ->where('user_id', $user->id)
            ->with(['location', 'category'])
            ->latest('created_at')
            ->take(3)
            ->get();

        return view('mahasiswa.home', [
            'counts' => [
                'Baru' => (int) ($counts[Report::STATUS_BARU] ?? 0),
                'Ditugaskan' => (int) ($counts[Report::STATUS_DITUGASKAN] ?? 0),
                'Diproses' => (int) ($counts[Report::STATUS_DIPROSES] ?? 0),
                'Selesai' => (int) ($counts[Report::STATUS_SELESAI] ?? 0),
                'Ditolak' => (int) ($counts[Report::STATUS_DITOLAK] ?? 0),
            ],
            'recentReports' => $recentReports,
        ]);
    }

    public function teknisiTasks(): View
    {
        $user = Auth::user();
        $slaMap = SlaSetting::mapByPriority();

        $tasks = Report::query()
            ->where('teknisi_id', $user->id)
            ->whereIn('status', [Report::STATUS_DITUGASKAN, Report::STATUS_DIPROSES])
            ->with(['location', 'category', 'reporter'])
            ->get()
            ->sortBy(function (Report $report) use ($slaMap) {
                $lateRank = $report->isLate($slaMap) ? 0 : 1;
                $priorityRank = match ($report->prioritas) {
                    Report::PRIORITY_TINGGI => 0,
                    Report::PRIORITY_SEDANG => 1,
                    default => 2,
                };
                $assignedTimestamp = $report->ditugaskan_at?->timestamp ?? PHP_INT_MAX;

                return [$lateRank, $priorityRank, $assignedTimestamp];
            })
            ->values();

        $completedCount = Report::query()
            ->where('teknisi_id', $user->id)
            ->where('status', Report::STATUS_SELESAI)
            ->count();

        return view('teknisi.tasks', [
            'tasks' => $tasks,
            'slaMap' => $slaMap,
            'summary' => [
                'ditugaskan' => $tasks->where('status', Report::STATUS_DITUGASKAN)->count(),
                'diproses' => $tasks->where('status', Report::STATUS_DIPROSES)->count(),
                'terlambat' => $tasks->filter(fn (Report $r) => $r->isLate($slaMap))->count(),
                'selesai' => $completedCount,
            ],
        ]);
    }
}
