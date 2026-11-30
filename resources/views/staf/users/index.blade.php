<x-app-layout title="Kelola Pengguna">
    <div class="space-y-6">
        <div class="glass-hero p-6">
            <h1 class="text-2xl font-bold">Kelola Pengguna</h1>
            <p class="mt-1 text-sm text-blue-100">Buat akun staf/teknisi, nonaktifkan akun, atau atur ulang kata sandi sementara.</p>
        </div>

        @if ($errors->any())
            <div class="glass-card border-red-200 bg-red-50/90 p-4 text-xs text-red-800 space-y-1">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        {{-- Create User --}}
        <div class="glass-card p-6">
            <h2 class="text-base font-bold text-[#0F172A]">Tambah Pengguna Baru</h2>
            <form method="POST" action="{{ route('staf.users.store') }}" class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                @csrf
                <input type="text" name="nama" value="{{ old('nama') }}" placeholder="Nama lengkap" required aria-label="Nama lengkap" class="input-field">
                <input type="email" name="email" value="{{ old('email') }}" placeholder="Email" required aria-label="Email" class="input-field">
                <select name="peran" required aria-label="Peran" class="input-field">
                    <option value="teknisi">Teknisi</option>
                    <option value="staf">Staf Sarpras</option>
                    <option value="mahasiswa">Mahasiswa</option>
                </select>
                <input type="password" name="password" placeholder="Kata sandi (min 8)" required minlength="8" aria-label="Kata sandi" class="input-field">
                <button type="submit" class="btn-primary">Tambah Akun</button>
            </form>
        </div>

        {{-- Filter --}}
        <form method="GET" action="{{ route('staf.users.index') }}" class="glass-card p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <input type="text" name="q" value="{{ request('q') }}" placeholder="Cari nama atau email..." aria-label="Cari pengguna" class="input-field">
            <select name="peran" aria-label="Filter peran" class="input-field">
                <option value="">Semua Peran</option>
                @foreach (\App\Models\User::ROLES as $role)
                    <option value="{{ $role }}" @selected(request('peran') === $role)>{{ ucfirst($role) }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-primary">Cari</button>
        </form>

        {{-- Users List --}}
        <div class="glass-card overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
                    <thead class="bg-slate-50/80 text-xs uppercase text-[#475569]">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">Nama & Email</th>
                            <th class="px-4 py-3 text-left font-semibold">Peran</th>
                            <th class="px-4 py-3 text-left font-semibold">Status</th>
                            <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E2E8F0]">
                        @foreach ($users as $u)
                            <tr>
                                <td class="px-4 py-3">
                                    <div class="font-semibold text-[#0F172A]">{{ $u->nama }}</div>
                                    <div class="text-xs text-[#475569]">{{ $u->email }}</div>
                                </td>
                                <td class="px-4 py-3 capitalize font-medium text-[#0F172A]">{{ $u->peran }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold {{ $u->aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                                        {{ $u->aktif ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-2">
                                        <form method="POST" action="{{ route('staf.users.reset-password', $u) }}"
                                              onsubmit="return confirm('Atur ulang password sementara untuk {{ $u->nama }}?');">
                                            @csrf
                                            <button type="submit" class="min-h-[44px] px-3 rounded-full border border-[#E2E8F0] bg-white text-xs font-semibold text-[#0F172A] hover:bg-slate-50">
                                                Reset Password
                                            </button>
                                        </form>
                                        @if ($u->id !== auth()->id())
                                            <form method="POST" action="{{ route('staf.users.toggle', $u) }}"
                                                  onsubmit="return confirm('{{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }} akun {{ $u->nama }}?');">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="min-h-[44px] px-3 rounded-full text-xs font-semibold {{ $u->aktif ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                                    {{ $u->aktif ? 'Nonaktifkan' : 'Aktifkan' }}
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="p-4 border-t border-[#E2E8F0]">
                {{ $users->links() }}
            </div>
        </div>
    </div>
</x-app-layout>
