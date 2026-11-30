<x-guest-layout>
    <h1 class="text-xl font-bold text-[#0F172A]">Masuk ke Akun</h1>
    <p class="mt-1 text-sm text-[#475569]">Gunakan email dan kata sandi Anda untuk melanjutkan.</p>

    @if (session('status'))
        <div class="mt-4 rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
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
</x-guest-layout>
