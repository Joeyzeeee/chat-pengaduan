<x-app-layout title="Tugas Saya">
    <div class="space-y-6">
        <div class="glass-hero p-6">
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-100">Panel Teknisi</p>
            <h1 class="mt-1 text-2xl font-bold">Tugas Saya</h1>
            <p class="mt-1 text-sm text-blue-100">Diurutkan dari tugas paling mendesak dan mendekati batas SLA.</p>
        </div>

        {{-- Summary Cards --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="kpi-card-indigo p-4">
                <div class="text-xs text-[#475569]">Ditugaskan</div>
                <div class="mt-1 text-2xl font-bold text-indigo-600">{{ $summary['ditugaskan'] }}</div>
            </div>
            <div class="kpi-card-amber p-4">
                <div class="text-xs text-[#475569]">Diproses</div>
                <div class="mt-1 text-2xl font-bold text-amber-600">{{ $summary['diproses'] }}</div>
            </div>
            <div class="{{ $summary['terlambat'] > 0 ? 'kpi-card-red' : 'glass-card' }} p-4">
                <div class="text-xs text-[#475569]">Terlambat</div>
                <div class="mt-1 text-2xl font-bold text-red-600">{{ $summary['terlambat'] }}</div>
            </div>
            <div class="kpi-card-emerald p-4">
                <div class="text-xs text-[#475569]">Selesai</div>
                <div class="mt-1 text-2xl font-bold text-emerald-600">{{ $summary['selesai'] }}</div>
            </div>
        </div>

        {{-- Task Cards --}}
        @if ($tasks->isEmpty())
            <div class="bg-white rounded-xl border border-[#E2E8F0] p-8 text-center text-sm text-[#475569]">
                Belum ada tugas aktif yang ditugaskan kepada Anda saat ini.
            </div>
        @else
            <div class="space-y-3">
                @foreach ($tasks as $task)
                    @php $late = $task->isLate($slaMap); @endphp
                    <a href="{{ route('reports.show', $task) }}"
                       class="block glass-card {{ $late ? 'border-red-300 bg-red-50/40' : '' }} p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:border-[#2563EB]/40 transition">
                        <div class="space-y-1.5 min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-bold text-[#0F172A]">#{{ $task->id }}</span>
                                <x-status-badge :status="$task->status" />
                                <x-priority-badge :priority="$task->prioritas" />
                                @if ($late)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700 border border-red-200">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                        </svg>
                                        Terlambat
                                    </span>
                                @endif
                            </div>
                            <p class="text-sm font-medium text-[#0F172A]">{{ $task->deskripsi }}</p>
                            <p class="text-xs text-[#475569]">
                                {{ $task->location?->full_name }} · {{ $task->category?->nama }} · Ditugaskan {{ $task->ditugaskan_at?->formatWib() }}
                            </p>
                        </div>
                        <span class="btn-primary shrink-0">Buka Tugas</span>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>
