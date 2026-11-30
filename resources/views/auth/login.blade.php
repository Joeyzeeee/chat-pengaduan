<x-guest-layout>
    <h1 class="text-xl font-bold text-[#0F172A]">Masuk ke Akun</h1>
    <p class="mt-1 text-sm text-[#475569]">Gunakan email dan kata sandi Anda untuk melanjutkan.</p>

    @if (session('status'))
        <div class="mt-4 rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <form id="login-form" method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-[#0F172A]">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   class="mt-1 block w-full min-h-[44px] rounded-xl border-[#E2E8F0] text-sm text-[#0F172A] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
            @error('email')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-[#0F172A]">Kata Sandi</label>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                   class="mt-1 block w-full min-h-[44px] rounded-xl border-[#E2E8F0] text-sm text-[#0F172A] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
            @error('password')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="flex items-center justify-between">
            <label for="remember_me" class="inline-flex items-center gap-2 min-h-[44px] cursor-pointer">
                <input id="remember_me" type="checkbox" name="remember" class="rounded border-[#E2E8F0] text-[#2563EB] focus:ring-[#2563EB]">
                <span class="text-sm text-[#475569]">Ingat saya</span>
            </label>
        </div>

        <button type="submit"
                class="w-full min-h-[44px] inline-flex items-center justify-center rounded-xl bg-[#2563EB] px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2563EB] transition">
            Masuk
        </button>

        <p class="text-center text-sm text-[#475569] pt-2">
            Belum punya akun mahasiswa?
            <a href="{{ route('register') }}" class="font-semibold text-[#2563EB] hover:underline focus-visible:outline-2 focus-visible:outline-[#2563EB] rounded">
                Daftar di sini
            </a>
        </p>

        <p class="text-center text-xs text-[#475569]">
            Lupa kata sandi? Hubungi staf sarpras untuk atur ulang sementara.
        </p>
    </form>

    <div class="mt-6 pt-5 border-t border-[#E2E8F0]">
        <h2 class="text-xs font-bold text-[#0F172A]">Masuk Cepat dengan Akun Simulasi</h2>
        <p class="mt-0.5 text-[11px] text-[#475569]">Pilih salah satu akun demo untuk langsung menguji peran Staf, Teknisi, atau Mahasiswa.</p>
        <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            @foreach ([
                ['initials' => 'BS', 'color' => 'from-[#3B82F6] to-[#2563EB]', 'name' => 'Budi Santoso', 'role' => 'Staf Sarpras', 'email' => 'staf@kampus.ac.id'],
                ['initials' => 'AW', 'color' => 'from-indigo-500 to-indigo-600', 'name' => 'Andi Wijaya', 'role' => 'Teknisi', 'email' => 'teknisi1@kampus.ac.id'],
                ['initials' => 'SA', 'color' => 'from-emerald-500 to-teal-600', 'name' => 'Siti Aminah', 'role' => 'Mahasiswa', 'email' => 'mahasiswa1@kampus.ac.id'],
                ['initials' => 'RM', 'color' => 'from-slate-700 to-slate-900', 'name' => 'Rizky Maulana', 'role' => 'Mahasiswa', 'email' => 'mahasiswa2@kampus.ac.id'],
            ] as $acc)
                <button type="button" onclick="quickLogin('{{ $acc['email'] }}')"
                        class="w-full text-left p-3 rounded-xl border border-[#E2E8F0] bg-white/90 hover:border-[#2563EB] hover:bg-blue-50/50 transition flex items-center justify-between gap-2.5 group focus-visible:outline-2 focus-visible:outline-[#2563EB]">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="w-9 h-9 rounded-full bg-gradient-to-br {{ $acc['color'] }} text-white text-xs font-bold flex items-center justify-center shrink-0">{{ $acc['initials'] }}</span>
                        <div class="min-w-0">
                            <div class="text-xs font-bold text-[#0F172A] truncate">{{ $acc['name'] }} <span class="font-medium text-[#2563EB]">· {{ $acc['role'] }}</span></div>
                            <div class="text-[11px] text-[#475569] truncate">{{ $acc['email'] }}</div>
                        </div>
                    </div>
                    <span class="text-[#475569] group-hover:text-[#2563EB] group-hover:translate-x-0.5 transition text-sm shrink-0">→</span>
                </button>
            @endforeach
        </div>
    </div>

    <script>
        function quickLogin(email) {
            document.getElementById('email').value = email;
            document.getElementById('password').value = 'password';
            document.getElementById('login-form').submit();
        }
    </script>
</x-guest-layout>
