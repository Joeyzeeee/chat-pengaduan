<x-app-layout title="Dashboard Staf">
    <div class="space-y-6">
        {{-- Royal Blue Header Banner matching reference UI --}}
        <div class="glass-hero p-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-blue-100">Ringkasan Operasional</p>
                <h1 class="mt-1 text-2xl font-bold">Dashboard Sarpras Kampus</h1>
                <p class="mt-1 text-sm text-blue-100">Pantau antrean laporan, batas SLA, kinerja teknisi, dan kepuasan pelapor.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('staf.reports.index') }}"
                   class="min-h-[44px] px-5 inline-flex items-center justify-center rounded-full bg-white text-[#2563EB] text-sm font-semibold hover:bg-blue-50 transition">
                    Buka Antrean ({{ $kpis['baru'] + $kpis['ditugaskan'] + $kpis['diproses'] }})
                </a>
                <a href="{{ route('staf.sla.index') }}"
                   class="min-h-[44px] px-5 inline-flex items-center justify-center rounded-full border border-white/60 text-white text-sm font-semibold hover:bg-white/10 transition">
                    Atur SLA
                </a>
            </div>
        </div>

        {{-- KPI Cards --}}
        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
            <div class="kpi-card-blue p-4">
                <div class="text-xs font-medium text-[#475569]">Laporan Baru</div>
                <div class="mt-2 text-2xl font-bold text-[#2563EB]">{{ $kpis['baru'] }}</div>
                <div class="mt-1 text-[11px] text-[#475569]">Menunggu verifikasi</div>
            </div>

            <div class="kpi-card-indigo p-4">
                <div class="text-xs font-medium text-[#475569]">Sedang Ditangani</div>
                <div class="mt-2 text-2xl font-bold text-indigo-600">{{ $kpis['ditugaskan'] + $kpis['diproses'] }}</div>
                <div class="mt-1 text-[11px] text-[#475569]">{{ $kpis['ditugaskan'] }} ditugaskan · {{ $kpis['diproses'] }} diproses</div>
            </div>

            <div class="{{ $kpis['terlambat'] > 0 ? 'kpi-card-red' : 'glass-card' }} p-4">
                <div class="text-xs font-medium {{ $kpis['terlambat'] > 0 ? 'text-red-700' : 'text-[#475569]' }}">Terlambat SLA</div>
                <div class="mt-2 text-2xl font-bold text-red-600">{{ $kpis['terlambat'] }}</div>
                <div class="mt-1 text-[11px] text-[#475569]">Dihitung real-time</div>
            </div>

            <div class="kpi-card-emerald p-4">
                <div class="text-xs font-medium text-[#475569]">Selesai Bulan Ini</div>
                <div class="mt-2 text-2xl font-bold text-emerald-600">{{ $kpis['selesai_bulan_ini'] }}</div>
                <div class="mt-1 text-[11px] text-[#475569]">Total {{ $kpis['total'] }} laporan</div>
            </div>

            <div class="glass-card p-4">
                <div class="text-xs font-medium text-[#475569]">Rata-rata Selesai</div>
                <div class="mt-2 text-2xl font-bold text-[#0F172A]">
                    {{ $kpis['rata_jam_selesai'] !== null ? $kpis['rata_jam_selesai'] . ' jam' : '—' }}
                </div>
                <div class="mt-1 text-[11px] text-[#475569]">Sejak ditugaskan</div>
            </div>

            <div class="kpi-card-amber p-4">
                <div class="text-xs font-medium text-[#475569]">Rata-rata Rating</div>
                <div class="mt-2 text-2xl font-bold text-amber-600">
                    {{ $kpis['rata_rating'] !== null ? $kpis['rata_rating'] . ' / 5' : '—' }}
                </div>
                <div class="mt-1 text-[11px] text-[#475569]">{{ $kpis['teknisi_aktif'] }} teknisi aktif</div>
            </div>
        </div>

        {{-- Charts Grid (Chart.js) --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="bg-white rounded-xl border border-[#E2E8F0] p-5 shadow-sm">
                <h2 class="text-sm font-bold text-[#0F172A]">Laporan per Kategori</h2>
                <p class="text-xs text-[#475569] mt-0.5">Distribusi jenis kerusakan fasilitas</p>
                <div class="mt-4 h-60">
                    <canvas id="chartByCategory" aria-label="Grafik laporan per kategori"></canvas>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-[#E2E8F0] p-5 shadow-sm">
                <h2 class="text-sm font-bold text-[#0F172A]">Laporan per Gedung</h2>
                <p class="text-xs text-[#475569] mt-0.5">Area dengan pengaduan terbanyak</p>
                <div class="mt-4 h-60">
                    <canvas id="chartByBuilding" aria-label="Grafik laporan per gedung"></canvas>
                </div>
            </div>

            <div class="bg-white rounded-xl border border-[#E2E8F0] p-5 shadow-sm">
                <h2 class="text-sm font-bold text-[#0F172A]">Tren Mingguan (6 Minggu)</h2>
                <p class="text-xs text-[#475569] mt-0.5">Volume laporan masuk per minggu</p>
                <div class="mt-4 h-60">
                    <canvas id="chartWeekly" aria-label="Grafik tren laporan per minggu"></canvas>
                </div>
            </div>
        </div>

        {{-- Actionable Lists: Late Reports & Latest Reports --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="bg-white rounded-xl border border-[#E2E8F0] p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-[#0F172A]">Perlu Perhatian (Terlambat SLA)</h2>
                        <p class="text-xs text-[#475569]">Laporan melewati batas jam prioritas</p>
                    </div>
                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-red-50 text-red-700 border border-red-200">
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        {{ $lateReports->count() }}
                    </span>
                </div>

                @if ($lateReports->isEmpty())
                    <div class="mt-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] p-5 text-center text-sm text-[#475569]">
                        Tidak ada laporan yang melewati batas SLA saat ini.
                    </div>
                @else
                    <div class="mt-4 divide-y divide-[#E2E8F0]">
                        @foreach ($lateReports as $report)
                            <div class="py-3 flex items-start justify-between gap-3 bg-red-50/30 -mx-2 px-2 rounded-lg">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-xs font-bold text-[#0F172A]">#{{ $report->id }}</span>
                                        <x-status-badge :status="$report->status" />
                                        <x-priority-badge :priority="$report->prioritas" />
                                    </div>
                                    <p class="mt-1 text-sm text-[#0F172A] truncate">{{ $report->deskripsi }}</p>
                                    <p class="mt-0.5 text-xs text-[#475569]">
                                        {{ $report->location?->full_name }} · Teknisi: {{ $report->technician?->nama ?? '-' }}
                                    </p>
                                </div>
                                <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-red-100 text-red-700">
                                    Terlambat
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="bg-white rounded-xl border border-[#E2E8F0] p-5 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-bold text-[#0F172A]">Laporan Terbaru</h2>
                        <p class="text-xs text-[#475569]">5 pengaduan terakhir yang masuk</p>
                    </div>
                    <a href="{{ route('staf.reports.index') }}" class="text-xs font-semibold text-[#2563EB] hover:underline">
                        Lihat semua
                    </a>
                </div>

                @if ($latestReports->isEmpty())
                    <div class="mt-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] p-5 text-center text-sm text-[#475569]">
                        Belum ada laporan yang masuk.
                    </div>
                @else
                    <div class="mt-4 divide-y divide-[#E2E8F0]">
                        @foreach ($latestReports as $report)
                            <div class="py-3 flex items-start justify-between gap-3">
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
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>

    @push('scripts')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (typeof Chart === 'undefined') return;

                const catData = @json($chartCategory);
                const bldData = @json($chartBuilding);
                const weekData = @json($chartWeekly);

                new Chart(document.getElementById('chartByCategory'), {
                    type: 'bar',
                    data: {
                        labels: catData.labels,
                        datasets: [{
                            label: 'Laporan',
                            data: catData.values,
                            backgroundColor: '#2563EB',
                            borderRadius: 6,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                    }
                });

                new Chart(document.getElementById('chartByBuilding'), {
                    type: 'bar',
                    data: {
                        labels: bldData.labels,
                        datasets: [{
                            label: 'Laporan',
                            data: bldData.values,
                            backgroundColor: '#3B82F6',
                            borderRadius: 6,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                    }
                });

                new Chart(document.getElementById('chartWeekly'), {
                    type: 'line',
                    data: {
                        labels: weekData.labels,
                        datasets: [{
                            label: 'Laporan Masuk',
                            data: weekData.values,
                            borderColor: '#2563EB',
                            backgroundColor: 'rgba(37, 99, 235, 0.12)',
                            fill: true,
                            tension: 0.3,
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: { legend: { display: false } },
                        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
                    }
                });
            });
        </script>
    @endpush
</x-app-layout>
