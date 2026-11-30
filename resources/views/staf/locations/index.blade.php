<x-app-layout title="Kelola Lokasi">
    <div class="space-y-6">
        <div class="glass-hero p-6">
            <h1 class="text-2xl font-bold">Kelola Lokasi</h1>
            <p class="mt-1 text-sm text-blue-100">Daftar gedung dan ruang kampus yang tersedia pada form pelaporan.</p>
        </div>

        @if ($errors->any())
            <div class="glass-card border-red-200 bg-red-50/90 p-4 text-xs text-red-800 space-y-1">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="glass-card p-6">
            <h2 class="text-base font-bold text-[#0F172A]">Tambah Lokasi Baru</h2>
            <form method="POST" action="{{ route('staf.locations.store') }}" class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
                @csrf
                <input type="text" name="gedung" value="{{ old('gedung') }}" placeholder="Nama gedung (misal: Gedung TI)" required aria-label="Nama gedung" class="input-field">
                <input type="text" name="ruang" value="{{ old('ruang') }}" placeholder="Nama ruang (misal: TI-5)" required aria-label="Nama ruang" class="input-field">
                <button type="submit" class="btn-primary">Tambah Lokasi</button>
            </form>
        </div>

        <div class="glass-card overflow-hidden">
            <table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
                <thead class="bg-slate-50/80 text-xs uppercase text-[#475569]">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Gedung</th>
                        <th class="px-4 py-3 text-left font-semibold">Ruang</th>
                        <th class="px-4 py-3 text-left font-semibold">Status</th>
                        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    @foreach ($locations as $loc)
                        <tr>
                            <td class="px-4 py-3 font-medium text-[#0F172A]">{{ $loc->gedung }}</td>
                            <td class="px-4 py-3 text-[#0F172A]">{{ $loc->ruang }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $loc->aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                                    {{ $loc->aktif ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('staf.locations.toggle', $loc) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="min-h-[44px] px-4 rounded-full text-xs font-semibold {{ $loc->aktif ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                        {{ $loc->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="p-4 border-t border-[#E2E8F0]">
                {{ $locations->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
