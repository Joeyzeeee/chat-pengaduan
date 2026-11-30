@if (session('success'))
    <div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4000)"
         role="status"
         class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between gap-3">
        <span>{{ session('success') }}</span>
        <button type="button" @click="show = false" aria-label="Tutup pesan" class="text-emerald-700 hover:text-emerald-900 font-bold">&times;</button>
    </div>
@endif

@if (session('error'))
    <div x-data="{ show: true }" x-show="show"
         role="alert"
         class="mb-4 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800 flex items-center justify-between gap-3">
        <span>{{ session('error') }}</span>
        <button type="button" @click="show = false" aria-label="Tutup pesan" class="text-red-700 hover:text-red-900 font-bold">&times;</button>
    </div>
@endif
