<x-app-layout title="Laporan Saya">
    <div class="space-y-6" x-data="{ loading: false }">
        <div class="glass-hero p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-blue-100">Riwayat Pengaduan</p>
                <h1 class="mt-1 text-2xl font-bold">Laporan Saya</h1>
                <p class="mt-1 text-sm text-blue-100">Pantau status dan tindak lanjut setiap laporan Anda.</p>
            </div>
            <a href="{{ route('mahasiswa.reports.create') }}"
               class="min-h-[44px] px-5 inline-flex items-center justify-center rounded-full bg-white text-[#2563EB] text-sm font-semibold hover:bg-blue-50 transition">
                + Buat Laporan
            </a>
        </div>

        {{-- Filter & Search --}}
        <form method="GET" action="{{ route('mahasiswa.reports.index') }}" @submit="loading = true"
              class="glass-card p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari lokasi, kategori, atau deskripsi..."
                   aria-label="Cari laporan" class="input-field">

            <select name="status" aria-label="Filter status" class="input-field">
                <option value="">Semua Status</option>
                @foreach (\App\Models\Report::STATUSES as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                @endforeach
            </select>

            <div class="flex gap-2">
                <button type="submit" class="btn-primary flex-1">Terapkan</button>
                @if (request()->hasAny(['q', 'status']))
                    <a href="{{ route('mahasiswa.reports.index') }}" class="btn-secondary">Reset</a>
                @endif
            </div>
        </form>

        {{-- Loading Skeleton --}}
        <div x-show="loading" x-cloak class="space-y-3">
            @for ($i = 0; $i < 3; $i++)
                <div class="glass-card p-5 animate-pulse space-y-2">
                    <div class="h-4 w-32 bg-slate-200 rounded"></div>
                    <div class="h-4 w-3/4 bg-slate-200 rounded"></div>
                </div>
            @endfor
        </div>

        {{-- List --}}
        <div x-show="!loading" class="space-y-3">
            @if ($reports->isEmpty())
                <div class="glass-card p-8 text-center space-y-3">
                    <p class="text-sm text-[#475569]">Belum ada laporan yang sesuai. Buat laporan pertama Anda sekarang.</p>
                    <a href="{{ route('mahasiswa.reports.create') }}" class="btn-primary">Buat Laporan</a>
                </div>
            @else
                @foreach ($reports as $report)
                    <a href="{{ route('reports.show', $report) }}"
                       class="block glass-card p-5 hover:border-[#2563EB]/40 transition">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-bold text-[#0F172A]">#{{ $report->id }}</span>
                                <x-status-badge :status="$report->status" />
                                @if ($report->prioritas)
                                    <x-priority-badge :priority="$report->prioritas" />
                                @endif
                                @if ($report->isLate($slaMap))
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700">Terlambat</span>
                                @endif
                            </div>
                            <span class="text-xs text-[#475569]">{{ $report->created_at?->formatWib() }}</span>
                        </div>
                        <p class="mt-2 text-sm font-medium text-[#0F172A]">{{ $report->deskripsi }}</p>
                        <p class="mt-1 text-xs text-[#475569]">
                            {{ $report->location?->full_name }} · {{ $report->category?->nama }}
                            @if ($report->technician)
                                · Teknisi: {{ $report->technician->nama }}
                            @endif
                        </p>
                    </a>
                @endforeach

                <div class="pt-2">
                    {{ $reports->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
