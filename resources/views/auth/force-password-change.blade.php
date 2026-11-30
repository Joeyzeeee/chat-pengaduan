<x-guest-layout>
    <h1 class="text-xl font-bold text-[#0F172A]">Ganti Kata Sandi Wajib</h1>
    <p class="mt-1 text-sm text-[#475569]">Kata sandi Anda baru saja diatur ulang oleh staf. Silakan buat kata sandi baru sebelum melanjutkan.</p>

    <form method="POST" action="{{ route('password.force.update') }}" class="mt-6 space-y-4">
        @csrf

        <div>
            <label for="password" class="block text-sm font-medium text-[#0F172A]">Kata Sandi Baru</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" class="mt-1 input-field">
            <p class="mt-1 text-xs text-[#475569]">Minimal 8 karakter.</p>
            @error('password')
                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
            @enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-[#0F172A]">Konfirmasi Kata Sandi Baru</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="mt-1 input-field">
        </div>

        <button type="submit" class="w-full btn-primary">Simpan Kata Sandi Baru</button>
    </form>
</x-guest-layout>
