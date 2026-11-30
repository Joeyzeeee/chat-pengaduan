<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ config('app.name', 'Sistem Pengaduan Fasilitas Kampus') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-[#F8FAFC] text-[#0F172A]">
    @php
        $createUrl = auth()->check()
            ? (auth()->user()->isMahasiswa() ? route('mahasiswa.reports.create') : route('dashboard'))
            : route('register');
    @endphp

    {{-- Fixed Floating Pill Glass Navbar (always visible on scroll) --}}
    <div class="fixed top-0 inset-x-0 z-40 pt-3 sm:pt-4 px-4 sm:px-6">
        <header class="max-w-6xl mx-auto rounded-full bg-white/50 backdrop-blur-2xl border border-white/45 shadow-[0_8px_32px_rgba(15,23,42,0.20)] ring-1 ring-inset ring-white/40 px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 focus-visible:outline-2 focus-visible:outline-[#2563EB] rounded-full">
                <span class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-gradient-to-b from-[#3B82F6] to-[#2563EB] text-white shadow-sm ring-1 ring-inset ring-white/30">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                    </svg>
                </span>
                <div>
                    <div class="text-sm font-bold tracking-tight text-[#0F172A] leading-tight">SARPRAS</div>
                    <div class="text-[11px] text-[#475569] leading-tight">Pengaduan Fasilitas</div>
                </div>
            </a>

            <nav aria-label="Navigasi Publik" class="hidden md:flex items-center gap-7 text-sm font-medium text-[#475569]">
                <a href="#beranda" class="h-16 inline-flex items-center border-b-2 border-[#2563EB] text-[#2563EB] font-semibold">Beranda</a>
                <a href="#alur" class="h-16 inline-flex items-center border-b-2 border-transparent hover:text-[#2563EB] transition">Alur</a>
                <a href="#kategori" class="h-16 inline-flex items-center border-b-2 border-transparent hover:text-[#2563EB] transition">Kategori</a>
                <a href="#ulasan" class="h-16 inline-flex items-center border-b-2 border-transparent hover:text-[#2563EB] transition">Ulasan</a>
            </nav>

            <div class="flex items-center gap-2">
                @auth
                    <a href="{{ route('dashboard') }}"
                       class="min-h-[44px] px-6 inline-flex items-center justify-center rounded-full bg-gradient-to-r from-[#3B82F6] via-[#2563EB] to-[#1D4ED8] text-white text-sm font-semibold shadow-[0_4px_14px_rgba(37,99,235,0.35)] ring-1 ring-inset ring-white/30 hover:from-[#2563EB] hover:to-[#1E40AF] transition">
                        Dashboard
                    </a>
                @else
                    <a href="{{ route('login') }}"
                       class="min-h-[44px] px-6 inline-flex items-center justify-center rounded-full bg-gradient-to-r from-[#3B82F6] via-[#2563EB] to-[#1D4ED8] text-white text-sm font-semibold shadow-[0_4px_14px_rgba(37,99,235,0.35)] ring-1 ring-inset ring-white/30 hover:from-[#2563EB] hover:to-[#1E40AF] transition">
                        Masuk
                    </a>
                @endauth
            </div>
        </header>
    </div>

    {{-- Dark Midnight Hero Section --}}
    <div class="relative bg-gradient-to-br from-[#070B19] via-[#111936] to-[#0C2D3E] text-white pt-24 sm:pt-28 pb-20 sm:pb-24 overflow-hidden">
        {{-- Ambient glow effects --}}
        <div class="pointer-events-none absolute -top-24 -left-24 w-96 h-96 rounded-full bg-blue-600/20 blur-3xl"></div>
        <div class="pointer-events-none absolute top-1/3 -right-24 w-96 h-96 rounded-full bg-emerald-500/15 blur-3xl"></div>

        {{-- Hero Content (Centered & Aesthetic) --}}
        <section id="beranda" class="relative max-w-4xl mx-auto px-4 sm:px-6 pt-12 sm:pt-16 pb-6 text-center space-y-6">
            <h1 class="text-4xl sm:text-5xl lg:text-[54px] font-extrabold tracking-[-0.025em] leading-[1.12] text-white">
                Sampaikan Laporanmu,<br>
                Wujudkan <span class="text-[#2DD4BF]">Kampus Lebih Nyaman</span>
            </h1>

            <p class="text-base sm:text-lg text-slate-300/90 font-normal leading-relaxed max-w-xl mx-auto">
                Laporkan kerusakan fasilitas kampus dan pantau perbaikannya secara transparan hingga tuntas.
            </p>

            <div class="flex flex-wrap items-center justify-center gap-3.5 pt-2">
                <a href="{{ $createUrl }}"
                   class="min-h-[48px] px-7 inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[#10B981] to-[#14B8A6] text-slate-950 text-sm font-bold shadow-[0_10px_28px_rgba(16,185,129,0.35)] hover:from-[#34D399] hover:to-[#2DD4BF] transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                    </svg>
                    Mulai Lapor Sekarang
                </a>
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}"
                   class="min-h-[48px] px-7 inline-flex items-center gap-2 rounded-xl bg-white/10 border border-white/15 backdrop-blur-md text-white text-sm font-semibold hover:bg-white/15 transition">
                    <svg class="w-4 h-4 text-[#2DD4BF]" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z" />
                    </svg>
                    Pantau Status Tiket
                </a>
            </div>

            <div class="pt-4 flex justify-center">
                <a href="#statistik" aria-label="Gulir ke statistik"
                   class="w-10 h-10 rounded-full bg-white/10 border border-white/15 text-slate-200 hover:bg-white/20 hover:text-white inline-flex items-center justify-center transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 13.5 12 21m0 0-7.5-7.5M12 21V3" />
                    </svg>
                </a>
            </div>
        </section>
    </div>

    {{-- Floating Overlap Stats Strip --}}
    <div id="statistik" class="relative z-10 -mt-10 px-4 sm:px-6">
        <div class="max-w-6xl mx-auto rounded-2xl bg-white/95 backdrop-blur-xl border border-white shadow-[0_14px_40px_rgba(15,23,42,0.08)] p-5 sm:p-6 grid grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="flex items-center gap-3.5">
                <span class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                </span>
                <div>
                    <div class="text-xl sm:text-2xl font-bold text-[#0F172A]">{{ $totalReports }}</div>
                    <div class="text-xs text-[#475569]">Total Laporan Masuk</div>
                </div>
            </div>

            <div class="flex items-center gap-3.5">
                <span class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </span>
                <div>
                    <div class="text-xl sm:text-2xl font-bold text-[#0F172A]">{{ $completionRate }}%</div>
                    <div class="text-xs text-[#475569]">Tingkat Penyelesaian</div>
                </div>
            </div>

            <div class="flex items-center gap-3.5">
                <span class="w-11 h-11 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m3.75 13.5 10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75Z" />
                    </svg>
                </span>
                <div>
                    <div class="text-xl sm:text-2xl font-bold text-[#0F172A]">{{ $avgRating ? $avgRating . ' / 5' : '—' }}</div>
                    <div class="text-xs text-[#475569]">Rata-rata Rating</div>
                </div>
            </div>

            <div class="flex items-center gap-3.5">
                <span class="w-11 h-11 rounded-xl bg-blue-50 text-[#2563EB] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                    </svg>
                </span>
                <div>
                    <div class="text-xl sm:text-2xl font-bold text-[#0F172A]">{{ $activeLocations }} Ruang</div>
                    <div class="text-xs text-[#475569]">Gedung &amp; Ruang Terdata</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Bagaimana Sistem Bekerja --}}
    <section id="alur" class="py-16 px-4 sm:px-6">
        <div class="max-w-6xl mx-auto">
            <div class="text-center max-w-2xl mx-auto">
                <span class="inline-block px-3 py-1 rounded-full bg-indigo-50 text-indigo-600 text-[11px] font-bold uppercase tracking-widest">
                    Transparan &amp; Terukur
                </span>
                <h2 class="mt-3 text-2xl sm:text-3xl font-bold text-[#0F172A]">Alur Pengaduan</h2>
            </div>

            <div class="mt-10 grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="kpi-card-blue p-6 space-y-2.5">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-b from-[#3B82F6] to-[#2563EB] text-white font-bold flex items-center justify-center shadow-sm">1</div>
                    <h3 class="text-base font-bold text-[#0F172A]">Buat Laporan</h3>
                    <p class="text-sm text-[#475569]">Pilih lokasi, kategori, dan unggah foto kerusakan.</p>
                </div>
                <div class="kpi-card-indigo p-6 space-y-2.5">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-b from-indigo-500 to-indigo-600 text-white font-bold flex items-center justify-center shadow-sm">2</div>
                    <h3 class="text-base font-bold text-[#0F172A]">Ditugaskan ke Teknisi</h3>
                    <p class="text-sm text-[#475569]">Staf menetapkan prioritas SLA dan menugaskan teknisi.</p>
                </div>
                <div class="kpi-card-emerald p-6 space-y-2.5">
                    <div class="w-10 h-10 rounded-xl bg-gradient-to-b from-emerald-500 to-teal-600 text-white font-bold flex items-center justify-center shadow-sm">3</div>
                    <h3 class="text-base font-bold text-[#0F172A]">Selesai &amp; Rating</h3>
                    <p class="text-sm text-[#475569]">Teknisi melampirkan foto bukti, lalu pelapor memberi rating.</p>
                </div>
            </div>
        </div>
    </section>

    {{-- Kategori Pengaduan Kampus (Dynamic from DB) --}}
    <section id="kategori" class="py-14 px-4 sm:px-6 bg-white border-y border-[#E2E8F0]">
        <div class="max-w-6xl mx-auto">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div>
                    <span class="inline-block px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold uppercase tracking-widest">
                        Cakupan Layanan
                    </span>
                    <h2 class="mt-2 text-2xl sm:text-3xl font-bold text-[#0F172A]">Kategori Pengaduan Kampus</h2>
                </div>
                <p class="text-sm text-[#475569] max-w-md">
                    Pilih kategori yang paling sesuai agar laporanmu langsung diterima dan ditangani oleh teknisi yang tepat.
                </p>
            </div>

            <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                @php
                    $cardPalettes = [
                        ['bg' => 'bg-indigo-50 text-indigo-600', 'link' => 'text-indigo-600'],
                        ['bg' => 'bg-blue-50 text-[#2563EB]', 'link' => 'text-[#2563EB]'],
                        ['bg' => 'bg-emerald-50 text-emerald-600', 'link' => 'text-emerald-600'],
                        ['bg' => 'bg-amber-50 text-amber-600', 'link' => 'text-amber-600'],
                        ['bg' => 'bg-teal-50 text-teal-600', 'link' => 'text-teal-600'],
                    ];
                @endphp
                @foreach ($categories as $idx => $category)
                    @php $palette = $cardPalettes[$idx % count($cardPalettes)]; @endphp
                    <div class="rounded-2xl bg-gradient-to-br from-white to-slate-50/90 border border-[#E2E8F0] p-6 shadow-sm hover:shadow-md hover:border-[#2563EB]/30 transition flex flex-col justify-between gap-4">
                        <div class="space-y-3">
                            <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl {{ $palette['bg'] }}">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085" />
                                </svg>
                            </span>
                            <h3 class="text-base font-bold text-[#0F172A]">{{ $category->nama }}</h3>
                        </div>
                        <a href="{{ $createUrl }}" class="inline-flex items-center gap-1.5 text-xs font-semibold {{ $palette['link'] }} hover:underline">
                            Laporkan →
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Ulasan Penanganan Terbaru --}}
    <section id="ulasan" class="py-14 px-4 sm:px-6 bg-[#F8FAFC]">
        <div class="max-w-6xl mx-auto">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <span class="inline-block px-3 py-1 rounded-full bg-amber-50 text-amber-700 text-[11px] font-bold uppercase tracking-widest">
                        Evaluasi Layanan
                    </span>
                    <h2 class="mt-2 text-2xl font-bold text-[#0F172A]">Ulasan Penanganan Terbaru</h2>
                </div>
                @if ($avgRating)
                    <div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-amber-50 border border-amber-200 text-sm font-semibold text-amber-800">
                        Rata-rata: {{ $avgRating }} / 5
                    </div>
                @endif
            </div>

            @if ($recentRatings->isEmpty())
                <div class="mt-6 rounded-2xl border border-[#E2E8F0] bg-white p-6 text-sm text-[#475569]">
                    Belum ada ulasan layanan yang tercatat.
                </div>
            @else
                <div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-5">
                    @foreach ($recentRatings as $rating)
                        <div class="glass-card p-5 flex flex-col justify-between gap-4">
                            <div>
                                <div class="flex items-center justify-between text-xs text-[#475569]">
                                    <span class="font-semibold text-[#2563EB]">{{ $rating->report?->category?->nama ?? 'Fasilitas' }}</span>
                                    <span class="font-bold text-amber-600">{{ $rating->skor }}/5</span>
                                </div>
                                <p class="mt-3 text-sm text-[#0F172A] leading-relaxed">
                                    "{{ $rating->ulasan ?: 'Penanganan laporan berjalan dengan baik.' }}"
                                </p>
                            </div>
                            <div class="text-xs text-[#475569]">
                                Lokasi: {{ $rating->report?->location?->full_name ?? '-' }}
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Gradient CTA Banner --}}
    <section class="py-12 px-4 sm:px-6 bg-white">
        <div class="max-w-6xl mx-auto rounded-3xl bg-gradient-to-r from-[#2E277A] via-[#1D4ED8] to-[#0F766E] text-white p-8 sm:p-10 shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="space-y-2 max-w-xl">
                <h2 class="text-2xl sm:text-3xl font-bold leading-snug">Punya Kendala Fasilitas di Kampus atau Ruang Kelas?</h2>
                <p class="text-sm text-blue-100 leading-relaxed">
                    Jangan ragu melapor. Satu laporan darimu membantu menciptakan lingkungan belajar yang nyaman dan aman bagi seluruh sivitas akademika.
                </p>
            </div>
            <a href="{{ $createUrl }}"
               class="shrink-0 min-h-[48px] px-6 inline-flex items-center justify-center gap-2 rounded-xl bg-white text-[#1E3A8A] text-sm font-bold shadow-md hover:bg-blue-50 transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L6.832 19.82a4.5 4.5 0 0 1-1.897 1.13l-2.685.8.8-2.685a4.5 4.5 0 0 1 1.13-1.897L16.863 4.487Zm0 0L19.5 7.125" />
                </svg>
                Tulis Laporan Sekarang
            </a>
        </div>
    </section>

    {{-- Dark Midnight Footer --}}
    <footer class="bg-[#060B19] text-slate-300 py-14 px-4 sm:px-6">
        <div class="max-w-6xl mx-auto grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-8 text-sm">
            <div class="space-y-3">
                <div class="flex items-center gap-2 text-white font-bold text-lg">
                    <span class="w-8 h-8 rounded-lg bg-gradient-to-b from-[#3B82F6] to-[#2563EB] flex items-center justify-center text-white">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18" />
                        </svg>
                    </span>
                    <span>SARPRAS <span class="text-[#2DD4BF]">Kampus</span></span>
                </div>
                <p class="text-xs text-slate-400 leading-relaxed">
                    Sistem layanan pengaduan dan pemeliharaan fasilitas kampus terpadu yang dikelola oleh Unit Sarana &amp; Prasarana.
                </p>
            </div>

            <div class="space-y-2.5">
                <div class="text-xs font-bold uppercase tracking-wider text-white">Navigasi Cepat</div>
                <ul class="space-y-1.5 text-xs text-slate-400">
                    <li><a href="#beranda" class="hover:text-white transition">Beranda</a></li>
                    <li><a href="#alur" class="hover:text-white transition">Alur Pengaduan</a></li>
                    <li><a href="#kategori" class="hover:text-white transition">Kategori Layanan</a></li>
                    <li><a href="#ulasan" class="hover:text-white transition">Ulasan Terbaru</a></li>
                </ul>
            </div>

            <div class="space-y-2.5">
                <div class="text-xs font-bold uppercase tracking-wider text-white">Akses Pengguna</div>
                <ul class="space-y-1.5 text-xs text-slate-400">
                    <li><a href="{{ route('login') }}" class="hover:text-white transition">Masuk Akun</a></li>
                    <li><a href="{{ route('register') }}" class="hover:text-white transition">Daftar Mahasiswa</a></li>
                    <li><a href="{{ $createUrl }}" class="hover:text-white transition">Tambah Pengajuan</a></li>
                </ul>
            </div>

            <div class="space-y-2.5">
                <div class="text-xs font-bold uppercase tracking-wider text-white">Kontak Layanan</div>
                <ul class="space-y-1.5 text-xs text-slate-400">
                    <li>Unit Sarana &amp; Prasarana Kampus</li>
                    <li>Senin – Jumat, 08:00 – 16:00 WIB</li>
                    <li>Zona waktu tampilan: Asia/Jakarta</li>
                </ul>
            </div>
        </div>
        <div class="max-w-6xl mx-auto mt-10 pt-6 border-t border-slate-800 text-xs text-slate-500 flex flex-col sm:flex-row justify-between gap-2">
            <span>&copy; {{ date('Y') }} Sistem Pengaduan Fasilitas Kampus.</span>
            <span>Semua hak dilindungi.</span>
        </div>
    </footer>

    {{-- Flying Button Plus (Bottom-Right FAB with rotate-on-hover + "Tambah Pengajuan") --}}
    <a href="{{ $createUrl }}"
       aria-label="Tambah Pengajuan"
       class="group fixed bottom-6 right-6 z-50 h-14 px-4 rounded-full bg-gradient-to-r from-[#3B82F6] via-[#2563EB] to-[#1D4ED8] text-white shadow-[0_12px_30px_rgba(37,99,235,0.45)] ring-1 ring-inset ring-white/30 flex items-center gap-0 hover:gap-2.5 hover:px-5 transition-all duration-300 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2563EB]">
        <svg class="w-6 h-6 shrink-0 transition-transform duration-300 group-hover:rotate-90" fill="none" viewBox="0 0 24 24" stroke-width="2.25" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
        <span class="max-w-0 overflow-hidden whitespace-nowrap text-sm font-semibold transition-all duration-300 group-hover:max-w-[160px]">
            Tambah Pengajuan
        </span>
    </a>
</body>
</html>
