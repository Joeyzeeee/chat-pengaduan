<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(): View
    {
        $notifications = AppNotification::query()
            ->where('user_id', Auth::id())
            ->with('report')
            ->latest('created_at')
            ->paginate(15);

        return view('notifications.index', [
            'notifications' => $notifications,
        ]);
    }

    public function unreadCount(): JsonResponse
    {
        $count = AppNotification::query()
            ->where('user_id', Auth::id())
            ->whereNull('dibaca_at')
            ->count();

        return response()->json(['count' => $count]);
    }

    public function markRead(AppNotification $notification): RedirectResponse
    {
        if ($notification->user_id !== Auth::id()) {
            abort(403);
        }

        if ($notification->dibaca_at === null) {
            $notification->dibaca_at = now();
            $notification->save();
        }

        if ($notification->report_id) {
            return redirect()->route('reports.show', $notification->report_id);
        }

        return back();
    }

    public function markAllRead(): RedirectResponse
    {
        AppNotification::query()
            ->where('user_id', Auth::id())
            ->whereNull('dibaca_at')
            ->update(['dibaca_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
