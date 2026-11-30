<x-guest-layout>
    <h1 class="text-xl font-bold text-[#0F172A]">Daftar Akun Mahasiswa</h1>
    <p class="mt-1 text-sm text-[#475569]">Pendaftaran mandiri khusus untuk mahasiswa.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="nama" class="block text-sm font-medium text-[#0F172A]">Nama Lengkap</label>
            <input id="nama" type="text" name="nama" value="{{ old('nama') }}" required autofocus autocomplete="name"
                   class="mt-1 block w-full min-h-[44px] rounded-xl border-[#E2E8F0] text-sm text-[#0F172A] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
            @error('nama')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="email" class="block text-sm font-medium text-[#0F172A]">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                   class="mt-1 block w-full min-h-[44px] rounded-xl border-[#E2E8F0] text-sm text-[#0F172A] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
            @error('email')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-[#0F172A]">Kata Sandi</label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                   class="mt-1 block w-full min-h-[44px] rounded-xl border-[#E2E8F0] text-sm text-[#0F172A] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
            <p class="mt-1 text-xs text-[#475569]">Minimal 8 karakter.</p>
            @error('password')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-[#0F172A]">Konfirmasi Kata Sandi</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                   class="mt-1 block w-full min-h-[44px] rounded-xl border-[#E2E8F0] text-sm text-[#0F172A] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">
            @error('password_confirmation')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <button type="submit"
                class="w-full min-h-[44px] inline-flex items-center justify-center rounded-xl bg-[#2563EB] px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2563EB] transition">
            Daftar
        </button>

        <p class="text-center text-sm text-[#475569] pt-2">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-[#2563EB] hover:underline focus-visible:outline-2 focus-visible:outline-[#2563EB] rounded">
                Masuk
            </a>
        </p>
    </form>
</x-guest-layout>
