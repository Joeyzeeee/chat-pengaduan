<x-app-layout title="Notifikasi">
    <div class="space-y-6">
        <div class="glass-hero p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold">Notifikasi</h1>
                <p class="mt-1 text-sm text-blue-100">Pembaruan status laporan, penugasan, dan komentar.</p>
            </div>
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="min-h-[44px] px-5 rounded-full bg-white text-[#2563EB] text-sm font-semibold hover:bg-blue-50 transition">
                    Tandai Semua Dibaca
                </button>
            </form>
        </div>

        <div class="glass-card divide-y divide-[#E2E8F0]">
            @if ($notifications->isEmpty())
                <div class="p-8 text-center text-sm text-[#475569]">
                    Belum ada notifikasi untuk Anda.
                </div>
            @else
                @foreach ($notifications as $notif)
                    <form method="POST" action="{{ route('notifications.read', $notif) }}">
                        @csrf
                        <button type="submit"
                                class="w-full text-left p-4 sm:p-5 flex items-start justify-between gap-3 hover:bg-blue-50/40 transition {{ $notif->dibaca_at === null ? 'bg-blue-50/60' : '' }}">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    @if ($notif->dibaca_at === null)
                                        <span class="w-2.5 h-2.5 rounded-full bg-[#2563EB] shrink-0" aria-label="Belum dibaca"></span>
                                    @endif
                                    <span class="text-sm font-medium text-[#0F172A]">{{ $notif->pesan }}</span>
                                </div>
                                <div class="text-xs text-[#475569]">{{ $notif->created_at?->formatWib() }}</div>
                            </div>
                            <span class="text-xs font-semibold text-[#2563EB] shrink-0">Buka</span>
                        </button>
                    </form>
                @endforeach
            @endif
        </div>

        <div>
            {{ $notifications->links() }}
        </div>
    </div>
</x-app-layout>
