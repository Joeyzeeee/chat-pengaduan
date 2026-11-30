<x-app-layout title="Beranda Mahasiswa">
    <div class="space-y-6">
        {{-- Royal Blue Greeting Card matching reference UI --}}
        <div class="glass-hero p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-blue-100">Portal Mahasiswa</p>
                <h1 class="mt-1 text-2xl font-bold">Halo, {{ auth()->user()->nama }}</h1>
                <p class="mt-1 text-sm text-blue-100">Ada fasilitas kampus yang rusak? Laporkan agar segera ditangani teknisi.</p>
            </div>
            <a href="{{ route('mahasiswa.reports.create') }}"
               class="min-h-[44px] inline-flex items-center justify-center gap-2 rounded-full bg-white px-6 py-2.5 text-sm font-semibold text-[#2563EB] hover:bg-blue-50 transition shadow-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                Buat Laporan
            </a>
        </div>

        {{-- Status Summary --}}
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">
            @foreach ($counts as $status => $total)
                @php
                    $cardClass = match ($status) {
                        'Baru' => 'kpi-card-blue',
                        'Ditugaskan' => 'kpi-card-indigo',
                        'Diproses' => 'kpi-card-amber',
                        'Selesai' => 'kpi-card-emerald',
                        default => 'glass-card',
                    };
                @endphp
                <div class="{{ $cardClass }} p-4">
                    <x-status-badge :status="$status" />
                    <div class="mt-2 text-2xl font-bold text-[#0F172A]">{{ $total }}</div>
                </div>
            @endforeach
        </div>

        {{-- 3 Latest Reports --}}
        <div class="glass-card p-5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-bold text-[#0F172A]">3 Laporan Terbaru Anda</h2>
                <a href="{{ route('mahasiswa.reports.index') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">
                    Lihat semua
                </a>
            </div>

            @if ($recentReports->isEmpty())
                <div class="mt-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] p-6 text-center space-y-3">
                    <p class="text-sm text-[#475569]">Belum ada laporan. Buat yang pertama untuk melaporkan kerusakan fasilitas.</p>
                    <a href="{{ route('mahasiswa.reports.create') }}"
                       class="min-h-[44px] px-5 inline-flex items-center justify-center rounded-full bg-[#2563EB] text-white text-sm font-semibold hover:bg-blue-700 transition">
                        Buat Laporan
                    </a>
                </div>
            @else
                <div class="mt-4 divide-y divide-[#E2E8F0]">
                    @foreach ($recentReports as $report)
                        <a href="{{ route('reports.show', $report) }}" class="block py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-blue-50/40 -mx-2 px-2 rounded-xl transition">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-bold text-[#0F172A]">#{{ $report->id }}</span>
                                    <x-status-badge :status="$report->status" />
                                    <span class="text-xs text-[#475569]">{{ $report->category?->nama }}</span>
                                </div>
                                <p class="mt-1 text-sm text-[#0F172A] truncate">{{ $report->deskripsi }}</p>
                                <p class="mt-0.5 text-xs text-[#475569]">
                                    {{ $report->location?->full_name }} · {{ $report->created_at?->formatWib() }}
                                </p>
                            </div>
                            <span class="text-xs font-semibold text-[#2563EB] shrink-0">Detail →</span>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
