<x-app-layout title="Batas SLA">
    <div class="max-w-2xl space-y-6">
        <div class="glass-hero p-6">
            <h1 class="text-2xl font-bold">Batas Waktu Penanganan (SLA)</h1>
            <p class="mt-1 text-sm text-blue-100">Menentukan batas jam sejak penugasan sebelum laporan ditandai Terlambat secara otomatis.</p>
        </div>

        <form method="POST" action="{{ route('staf.sla.update') }}" class="glass-card p-6 space-y-4">
            @csrf
            @method('PUT')

            @foreach ($settings as $setting)
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#E2E8F0] last:border-b-0">
                    <div>
                        <label for="sla_{{ $setting->prioritas }}" class="text-sm font-bold text-[#0F172A] capitalize">
                            Prioritas {{ $setting->prioritas }}
                        </label>
                        <p class="text-xs text-[#475569]">Batas jam sejak ditugaskan</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <input id="sla_{{ $setting->prioritas }}" type="number" min="1" max="720" required
                               name="batas_jam[{{ $setting->prioritas }}]"
                               value="{{ old('batas_jam.' . $setting->prioritas, $setting->batas_jam) }}"
                               class="input-field w-28 text-center font-bold">
                        <span class="text-sm text-[#475569]">jam</span>
                    </div>
                </div>
            @endforeach

            <div class="pt-2">
                <button type="submit" class="btn-primary">Simpan Batas SLA</button>
            </div>
        </form>
    </div>
</x-app-layout>
