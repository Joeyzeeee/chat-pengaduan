@props(['title' => null])

@php
    $user = auth()->user();
    $unreadCount = $user ? $user->appNotifications()->whereNull('dibaca_at')->count() : 0;

    $roleLabel = match ($user?->peran) {
        \App\Models\User::ROLE_STAF => 'Panel Staf',
        \App\Models\User::ROLE_TEKNISI => 'Panel Teknisi',
        default => 'Panel Mahasiswa',
    };

    $navLinks = match ($user?->peran) {
        \App\Models\User::ROLE_STAF => [
            ['route' => 'staf.dashboard', 'label' => 'Dashboard', 'active' => request()->routeIs('staf.dashboard'), 'badge' => false],
            ['route' => 'staf.reports.index', 'label' => 'Antrean Laporan', 'active' => request()->routeIs('staf.reports.*'), 'badge' => false],
            ['route' => 'staf.users.index', 'label' => 'Kelola Pengguna', 'active' => request()->routeIs('staf.users.*'), 'badge' => false],
            ['route' => 'staf.locations.index', 'label' => 'Kelola Lokasi', 'active' => request()->routeIs('staf.locations.*'), 'badge' => false],
            ['route' => 'staf.categories.index', 'label' => 'Kelola Kategori', 'active' => request()->routeIs('staf.categories.*'), 'badge' => false],
            ['route' => 'staf.sla.index', 'label' => 'Batas SLA', 'active' => request()->routeIs('staf.sla.*'), 'badge' => false],
        ],
        \App\Models\User::ROLE_TEKNISI => [
            ['route' => 'teknisi.tasks.index', 'label' => 'Tugas Saya', 'active' => request()->routeIs('teknisi.tasks.*'), 'badge' => false],
            ['route' => 'teknisi.notifications.index', 'label' => 'Notifikasi', 'active' => request()->routeIs('teknisi.notifications.*'), 'badge' => true],
        ],
        default => [
            ['route' => 'mahasiswa.home', 'label' => 'Beranda', 'active' => request()->routeIs('mahasiswa.home'), 'badge' => false],
            ['route' => 'mahasiswa.reports.create', 'label' => 'Buat Laporan', 'active' => request()->routeIs('mahasiswa.reports.create'), 'badge' => false],
            ['route' => 'mahasiswa.reports.index', 'label' => 'Laporan Saya', 'active' => request()->routeIs('mahasiswa.reports.index'), 'badge' => false],
            ['route' => 'mahasiswa.notifications.index', 'label' => 'Notifikasi', 'active' => request()->routeIs('mahasiswa.notifications.*'), 'badge' => true],
        ],
    };
@endphp

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ? $title . ' - ' : '' }}{{ config('app.name', 'Sistem Pengaduan Fasilitas Kampus') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased glass-bg text-[#0F172A] min-h-screen" x-data="{ sidebarOpen: false }">

<div class="min-h-screen flex">
    {{-- Mobile sidebar backdrop --}}
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"
         class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden" aria-hidden="true"></div>

    {{-- Left Sidebar for All Roles (fixed on desktop) --}}
    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-40 w-64 bg-white/85 backdrop-blur-xl border-r border-white/80 shadow-[0_8px_30px_rgba(37,99,235,0.08)] flex flex-col transition-transform duration-200 lg:translate-x-0">
        <div class="h-16 px-5 flex items-center justify-between border-b border-[#E2E8F0]">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 focus-visible:outline-2 focus-visible:outline-[#2563EB] rounded-lg">
                <span class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-gradient-to-b from-[#3B82F6] to-[#2563EB] text-white shadow-sm ring-1 ring-inset ring-white/30">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                    </svg>
                </span>
                <div>
                    <div class="text-sm font-bold leading-tight text-[#0F172A]">SARPRAS</div>
                    <div class="text-[11px] text-[#475569]">{{ $roleLabel }}</div>
                </div>
            </a>
            <button type="button" @click="sidebarOpen = false" aria-label="Tutup menu"
                    class="lg:hidden min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-xl text-[#475569] hover:bg-slate-100">
                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <nav aria-label="Menu Utama" class="flex-1 p-3 space-y-1 overflow-y-auto">
            @foreach ($navLinks as $link)
                <a href="{{ route($link['route']) }}"
                   class="flex items-center justify-between gap-2 px-3.5 min-h-[44px] rounded-xl text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-[#2563EB] {{ $link['active'] ? 'bg-blue-50 text-[#2563EB] font-semibold' : 'text-[#475569] hover:bg-slate-50/80 hover:text-[#0F172A]' }}">
                    <span>{{ $link['label'] }}</span>
                    @if ($link['badge'])
                        <span data-notif-badge class="px-1.5 py-0.5 text-[11px] font-bold rounded-full bg-red-600 text-white {{ $unreadCount > 0 ? '' : 'hidden' }}">{{ $unreadCount }}</span>
                    @endif
                </a>
            @endforeach
        </nav>

        <div class="p-3 border-t border-[#E2E8F0]">
            <div class="px-3 py-2">
                <div class="text-sm font-semibold text-[#0F172A] truncate">{{ $user?->nama }}</div>
                <div class="text-xs text-[#475569] truncate">{{ $user?->email }}</div>
            </div>
            <form method="POST" action="{{ route('logout') }}" class="mt-1">
                @csrf
                <button type="submit"
                        class="w-full min-h-[44px] flex items-center gap-2 px-3 rounded-xl text-sm font-medium text-red-600 hover:bg-red-50 transition focus-visible:outline-2 focus-visible:outline-red-600">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                    </svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0 lg:pl-64">
        {{-- Top Bar (Hamburger on mobile + Greeting) --}}
        <header class="h-16 glass-nav sticky top-0 z-20 px-4 sm:px-6 flex items-center justify-between lg:justify-end">
            <button type="button" @click="sidebarOpen = true" aria-label="Buka menu"
                    class="lg:hidden min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-xl text-[#475569] hover:bg-slate-100">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </button>
            <div class="text-sm text-[#475569]">
                Halo, <span class="font-semibold text-[#0F172A]">{{ $user?->nama }}</span>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto">
            @include('layouts.partials.flash')
            {{ $slot }}
        </main>
    </div>
</div>

@if ($user?->isMahasiswa())
    {{-- Flying Button Plus (Bottom-Right FAB for Mahasiswa) --}}
    <a href="{{ route('mahasiswa.reports.create') }}"
       aria-label="Tambah Pengajuan"
       class="group fixed bottom-6 right-6 z-50 h-14 px-4 rounded-full bg-gradient-to-r from-[#3B82F6] via-[#2563EB] to-[#1D4ED8] text-white shadow-[0_12px_30px_rgba(37,99,235,0.45)] ring-1 ring-inset ring-white/30 flex items-center gap-0 hover:gap-2.5 hover:px-5 transition-all duration-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2563EB]">
        <svg class="w-6 h-6 shrink-0 transition-transform duration-300 group-hover:rotate-90" fill="none" viewBox="0 0 24 24" stroke-width="2.25" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
        <span class="max-w-0 overflow-hidden whitespace-nowrap text-sm font-semibold transition-all duration-300 group-hover:max-w-[160px]">
            Tambah Pengajuan
        </span>
    </a>
@endif

@stack('scripts')
@auth
<script>
    (function () {
        const pollNotifications = async () => {
            try {
                const res = await fetch('/notifikasi/unread-count', { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                document.querySelectorAll('[data-notif-badge]').forEach((el) => {
                    el.textContent = data.count;
                    el.classList.toggle('hidden', data.count <= 0);
                });
            } catch (_) {}
        };
        setInterval(pollNotifications, 60000);
    })();
</script>
@endauth
</body>
</html>
