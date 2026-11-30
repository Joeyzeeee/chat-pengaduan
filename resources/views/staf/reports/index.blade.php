<x-app-layout title="Antrean Laporan">
    <div class="space-y-6" x-data="{ loading: false }">
        <div class="glass-hero p-6">
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-100">Manajemen Tiket</p>
            <h1 class="mt-1 text-2xl font-bold">Antrean Laporan</h1>
            <p class="mt-1 text-sm text-blue-100">Verifikasi laporan baru, tetapkan prioritas, tugaskan teknisi, atau pantau keterlambatan SLA.</p>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('staf.reports.index') }}" @submit="loading = true"
              class="glass-card p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari pelapor/ruang/deskripsi..."
                   aria-label="Cari laporan" class="input-field lg:col-span-2">

            <select name="status" aria-label="Filter status" class="input-field">
                <option value="">Semua Status</option>
                @foreach (\App\Models\Report::STATUSES as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                @endforeach
            </select>

            <select name="prioritas" aria-label="Filter prioritas" class="input-field">
                <option value="">Semua Prioritas</option>
                @foreach (\App\Models\Report::PRIORITIES as $prio)
                    <option value="{{ $prio }}" @selected(request('prioritas') === $prio)>{{ ucfirst($prio) }}</option>
                @endforeach
            </select>

            <select name="category_id" aria-label="Filter kategori" class="input-field">
                <option value="">Semua Kategori</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(request('category_id') == $cat->id)>{{ $cat->nama }}</option>
                @endforeach
            </select>

            <select name="gedung" aria-label="Filter gedung" class="input-field">
                <option value="">Semua Gedung</option>
                @foreach ($buildings as $bld)
                    <option value="{{ $bld }}" @selected(request('gedung') === $bld)>{{ $bld }}</option>
                @endforeach
            </select>

            <div class="lg:col-span-6 flex flex-wrap items-center justify-between gap-3 pt-1">
                <label class="inline-flex items-center gap-2 min-h-[44px] cursor-pointer text-sm text-[#0F172A]">
                    <input type="checkbox" name="terlambat" value="1" @checked(request()->boolean('terlambat'))
                           class="rounded border-[#E2E8F0] text-red-600 focus:ring-red-500">
                    <span>Hanya tampilkan yang <strong>Terlambat SLA</strong></span>
                </label>

                <div class="flex gap-2">
                    <button type="submit" class="btn-primary">Filter</button>
                    @if (request()->hasAny(['q', 'status', 'prioritas', 'category_id', 'gedung', 'terlambat']))
                        <a href="{{ route('staf.reports.index') }}" class="btn-secondary">Reset</a>
                    @endif
                </div>
            </div>
        </form>

        {{-- Loading Skeleton --}}
        <div x-show="loading" x-cloak class="space-y-3">
            @for ($i = 0; $i < 4; $i++)
                <div class="glass-card p-4 animate-pulse h-16"></div>
            @endfor
        </div>

        {{-- Table / Cards --}}
        <div x-show="!loading" class="glass-card overflow-hidden">
            @if ($reports->isEmpty())
                <div class="p-8 text-center text-sm text-[#475569]">
                    Tidak ada laporan yang cocok dengan filter saat ini.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
                        <thead class="bg-slate-50/80 text-xs uppercase text-[#475569]">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold">ID & Status</th>
                                <th class="px-4 py-3 text-left font-semibold">Lokasi & Kategori</th>
                                <th class="px-4 py-3 text-left font-semibold">Ringkasan</th>
                                <th class="px-4 py-3 text-left font-semibold">Prioritas</th>
                                <th class="px-4 py-3 text-left font-semibold">Teknisi</th>
                                <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E2E8F0]">
                            @foreach ($reports as $report)
                                @php $late = $report->isLate($slaMap); @endphp
                                <tr class="{{ $late ? 'bg-red-50/60' : 'hover:bg-blue-50/30' }}">
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-[#0F172A]">#{{ $report->id }}</span>
                                            <x-status-badge :status="$report->status" />
                                        </div>
                                        @if ($late)
                                            <span class="mt-1 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-semibold bg-red-100 text-red-700">
                                                Terlambat
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-medium text-[#0F172A]">{{ $report->location?->full_name }}</div>
                                        <div class="text-xs text-[#475569]">{{ $report->category?->nama }}</div>
                                    </td>
                                    <td class="px-4 py-3 max-w-xs">
                                        <div class="truncate text-[#0F172A]">{{ $report->deskripsi }}</div>
                                        <div class="text-xs text-[#475569]">{{ $report->reporter?->nama }} · {{ $report->created_at?->formatWib() }}</div>
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <x-priority-badge :priority="$report->prioritas ?? $report->prioritas_usulan" />
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-xs text-[#0F172A]">
                                        {{ $report->technician?->nama ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap text-right">
                                        <a href="{{ route('reports.show', $report) }}"
                                           class="min-h-[44px] px-4 inline-flex items-center justify-center rounded-full bg-[#2563EB] text-white text-xs font-semibold hover:bg-blue-700 transition">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-[#E2E8F0]">
                    {{ $reports->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
