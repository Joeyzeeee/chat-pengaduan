import type { FlashPayload } from '../auth';
import { esc, flashHtml, guestLayout } from '../html';
import type { CategoryRow, UserRow } from '../types';

export function renderWelcomePage(opts: {
    user: UserRow | null;
    totalReports: number;
    completionRate: number;
    avgRating: number | null;
    activeLocations: number;
    categories: CategoryRow[];
    recentRatings: Array<{ skor: number; ulasan: string | null; category_nama: string | null; gedung: string | null; ruang: string | null }>;
}): string {
    const { user, totalReports, completionRate, avgRating, activeLocations, categories, recentRatings } = opts;
    const createUrl = user ? (user.peran === 'mahasiswa' ? '/mahasiswa/lapor' : '/dashboard') : '/register';

    const palettes = [
        { bg: 'bg-indigo-50 text-indigo-600', link: 'text-indigo-600' },
        { bg: 'bg-blue-50 text-[#2563EB]', link: 'text-[#2563EB]' },
        { bg: 'bg-emerald-50 text-emerald-600', link: 'text-emerald-600' },
        { bg: 'bg-amber-50 text-amber-600', link: 'text-amber-600' },
        { bg: 'bg-teal-50 text-teal-600', link: 'text-teal-600' },
    ];

    return `<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sistem Pengaduan Fasilitas Kampus</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="font-sans antialiased bg-[#F8FAFC] text-[#0F172A]">
    <div class="fixed top-0 inset-x-0 z-40 pt-3 sm:pt-4 px-4 sm:px-6">
        <header class="max-w-6xl mx-auto rounded-full bg-white/50 backdrop-blur-2xl border border-white/45 shadow-[0_8px_32px_rgba(15,23,42,0.20)] ring-1 ring-inset ring-white/40 px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
            <a href="/" class="flex items-center gap-2.5 rounded-full">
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
                <a href="${user ? '/dashboard' : '/login'}"
                   class="min-h-[44px] px-6 inline-flex items-center justify-center rounded-full bg-gradient-to-r from-[#3B82F6] via-[#2563EB] to-[#1D4ED8] text-white text-sm font-semibold shadow-[0_4px_14px_rgba(37,99,235,0.35)] ring-1 ring-inset ring-white/30 hover:from-[#2563EB] hover:to-[#1E40AF] transition">
                    ${user ? 'Dashboard' : 'Masuk'}
                </a>
            </div>
        </header>
    </div>

    <div class="relative bg-gradient-to-br from-[#070B19] via-[#111936] to-[#0C2D3E] text-white pt-24 sm:pt-28 pb-20 sm:pb-24 overflow-hidden">
        <div class="pointer-events-none absolute -top-24 -left-24 w-96 h-96 rounded-full bg-blue-600/20 blur-3xl"></div>
        <div class="pointer-events-none absolute top-1/3 -right-24 w-96 h-96 rounded-full bg-emerald-500/15 blur-3xl"></div>

        <section id="beranda" class="relative max-w-4xl mx-auto px-4 sm:px-6 pt-12 sm:pt-16 pb-6 text-center space-y-6">
            <h1 class="text-4xl sm:text-5xl lg:text-[54px] font-extrabold tracking-[-0.025em] leading-[1.12] text-white">
                Sampaikan Laporanmu,<br>
                Wujudkan <span class="text-[#2DD4BF]">Kampus Lebih Nyaman</span>
            </h1>

            <p class="text-base sm:text-lg text-slate-300/90 font-normal leading-relaxed max-w-xl mx-auto">
                Laporkan kerusakan fasilitas kampus dan pantau perbaikannya secara transparan hingga tuntas.
            </p>

            <div class="flex flex-wrap items-center justify-center pt-2">
                <a href="${createUrl}"
                   class="min-h-[48px] px-8 inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-[#10B981] to-[#14B8A6] text-slate-950 text-sm font-bold shadow-[0_10px_28px_rgba(16,185,129,0.35)] hover:from-[#34D399] hover:to-[#2DD4BF] transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                    </svg>
                    Mulai Lapor Sekarang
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

    <div id="statistik" class="relative z-10 -mt-10 px-4 sm:px-6">
        <div class="max-w-6xl mx-auto rounded-2xl bg-white/95 backdrop-blur-xl border border-white shadow-[0_14px_40px_rgba(15,23,42,0.08)] p-5 sm:p-6 grid grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="flex items-center gap-3.5">
                <span class="w-11 h-11 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                </span>
                <div>
                    <div class="text-xl sm:text-2xl font-bold text-[#0F172A]">${totalReports}</div>
                    <div class="text-xs text-[#475569]">Total Laporan Masuk</div>
                </div>
            </div>
            <div class="flex items-center gap-3.5">
                <span class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
                </span>
                <div>
                    <div class="text-xl sm:text-2xl font-bold text-[#0F172A]">${completionRate}%</div>
                    <div class="text-xs text-[#475569]">Tingkat Penyelesaian</div>
                </div>
            </div>
            <div class="flex items-center gap-3.5">
                <span class="w-11 h-11 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m3.75 13.5 10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75Z" /></svg>
                </span>
                <div>
                    <div class="text-xl sm:text-2xl font-bold text-[#0F172A]">${avgRating ? `${avgRating} / 5` : '—'}</div>
                    <div class="text-xs text-[#475569]">Rata-rata Rating</div>
                </div>
            </div>
            <div class="flex items-center gap-3.5">
                <span class="w-11 h-11 rounded-xl bg-blue-50 text-[#2563EB] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" /></svg>
                </span>
                <div>
                    <div class="text-xl sm:text-2xl font-bold text-[#0F172A]">${activeLocations} Ruang</div>
                    <div class="text-xs text-[#475569]">Gedung &amp; Ruang Terdata</div>
                </div>
            </div>
        </div>
    </div>

    <section id="alur" class="py-16 px-4 sm:px-6">
        <div class="max-w-6xl mx-auto">
            <div class="text-center max-w-2xl mx-auto">
                <span class="inline-block px-3 py-1 rounded-full bg-indigo-50 text-indigo-600 text-[11px] font-bold uppercase tracking-widest">Transparan &amp; Terukur</span>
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

    <section id="kategori" class="py-14 px-4 sm:px-6 bg-white border-y border-[#E2E8F0]">
        <div class="max-w-6xl mx-auto">
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
                <div>
                    <span class="inline-block px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold uppercase tracking-widest">Cakupan Layanan</span>
                    <h2 class="mt-2 text-2xl sm:text-3xl font-bold text-[#0F172A]">Kategori Pengaduan Kampus</h2>
                </div>
                <p class="text-sm text-[#475569] max-w-md">Pilih kategori yang sesuai agar laporan langsung ditangani teknisi yang tepat.</p>
            </div>
            <div class="mt-8 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-5">
                ${categories
                    .map((cat, idx) => {
                        const p = palettes[idx % palettes.length];
                        return `<div class="rounded-2xl bg-gradient-to-br from-white to-slate-50/90 border border-[#E2E8F0] p-6 shadow-sm hover:shadow-md transition flex flex-col justify-between gap-4">
                            <div class="space-y-3">
                                <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl ${p.bg}">
                                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M11.42 15.17 17.25 21A2.652 2.652 0 0 0 21 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 1 1-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 0 0 4.486-6.336l-3.276 3.277a3.004 3.004 0 0 1-2.25-2.25l3.276-3.276a4.5 4.5 0 0 0-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085" /></svg>
                                </span>
                                <h3 class="text-base font-bold text-[#0F172A]">${esc(cat.nama)}</h3>
                            </div>
                            <a href="${createUrl}" class="inline-flex items-center gap-1.5 text-xs font-semibold ${p.link} hover:underline">Laporkan →</a>
                        </div>`;
                    })
                    .join('')}
            </div>
        </div>
    </section>

    <section id="ulasan" class="py-14 px-4 sm:px-6 bg-[#F8FAFC]">
        <div class="max-w-6xl mx-auto">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div>
                    <span class="inline-block px-3 py-1 rounded-full bg-amber-50 text-amber-700 text-[11px] font-bold uppercase tracking-widest">Evaluasi Layanan</span>
                    <h2 class="mt-2 text-2xl font-bold text-[#0F172A]">Ulasan Penanganan Terbaru</h2>
                </div>
                ${avgRating ? `<div class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-amber-50 border border-amber-200 text-sm font-semibold text-amber-800">Rata-rata: ${avgRating} / 5</div>` : ''}
            </div>
            ${
                recentRatings.length === 0
                    ? `<div class="mt-6 rounded-2xl border border-[#E2E8F0] bg-white p-6 text-sm text-[#475569]">Belum ada ulasan layanan yang tercatat.</div>`
                    : `<div class="mt-6 grid grid-cols-1 md:grid-cols-3 gap-5">
                        ${recentRatings
                            .map(
                                (r) => `<div class="glass-card p-5 flex flex-col justify-between gap-4">
                                    <div>
                                        <div class="flex items-center justify-between text-xs text-[#475569]">
                                            <span class="font-semibold text-[#2563EB]">${esc(r.category_nama ?? 'Fasilitas')}</span>
                                            <span class="font-bold text-amber-600">${r.skor}/5</span>
                                        </div>
                                        <p class="mt-3 text-sm text-[#0F172A] leading-relaxed">"${esc(r.ulasan || 'Penanganan laporan berjalan dengan baik.')}"</p>
                                    </div>
                                    <div class="text-xs text-[#475569]">Lokasi: ${esc(r.gedung ?? '')} - ${esc(r.ruang ?? '')}</div>
                                </div>`
                            )
                            .join('')}
                    </div>`
            }
        </div>
    </section>

    <section class="py-12 px-4 sm:px-6 bg-white">
        <div class="max-w-6xl mx-auto rounded-3xl bg-gradient-to-r from-[#2E277A] via-[#1D4ED8] to-[#0F766E] text-white p-8 sm:p-10 shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="space-y-2 max-w-xl">
                <h2 class="text-2xl sm:text-3xl font-bold leading-snug">Punya Kendala Fasilitas di Kampus?</h2>
                <p class="text-sm text-blue-100 leading-relaxed">Laporkan sekarang agar segera ditangani teknisi sarpras.</p>
            </div>
            <a href="${createUrl}" class="shrink-0 min-h-[48px] px-6 inline-flex items-center justify-center gap-2 rounded-xl bg-white text-[#1E3A8A] text-sm font-bold shadow-md hover:bg-blue-50 transition">
                Tulis Laporan Sekarang
            </a>
        </div>
    </section>

    <footer class="bg-[#060B19] text-slate-300 py-12 px-4 sm:px-6">
        <div class="max-w-6xl mx-auto flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 text-xs text-slate-400">
            <div>
                <div class="text-white font-bold text-base">SARPRAS <span class="text-[#2DD4BF]">Kampus</span></div>
                <p class="mt-1">Sistem Pengaduan Fasilitas Kampus · Zona waktu tampilan: Asia/Jakarta (WIB)</p>
            </div>
            <div class="flex gap-5">
                <a href="/login" class="hover:text-white">Masuk</a>
                <a href="/register" class="hover:text-white">Daftar Mahasiswa</a>
            </div>
        </div>
    </footer>

    <a href="${createUrl}" aria-label="Tambah Pengajuan"
       class="group fixed bottom-6 right-6 z-50 h-14 px-4 rounded-full bg-gradient-to-r from-[#3B82F6] via-[#2563EB] to-[#1D4ED8] text-white shadow-[0_12px_30px_rgba(37,99,235,0.45)] ring-1 ring-inset ring-white/30 flex items-center gap-0 hover:gap-2.5 hover:px-5 transition-all duration-300">
        <svg class="w-6 h-6 shrink-0 transition-transform duration-300 group-hover:rotate-90" fill="none" viewBox="0 0 24 24" stroke-width="2.25" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
        </svg>
        <span class="max-w-0 overflow-hidden whitespace-nowrap text-sm font-semibold transition-all duration-300 group-hover:max-w-[160px]">Tambah Pengajuan</span>
    </a>
</body>
</html>`;
}

export function renderLoginPage(csrf: string, flash: FlashPayload): string {
    const demoAccounts = [
        { initials: 'BS', color: 'from-[#3B82F6] to-[#2563EB]', name: 'Budi Santoso', role: 'Staf Sarpras', email: 'staf@kampus.ac.id' },
        { initials: 'AW', color: 'from-indigo-500 to-indigo-600', name: 'Andi Wijaya', role: 'Teknisi', email: 'teknisi1@kampus.ac.id' },
        { initials: 'SA', color: 'from-emerald-500 to-teal-600', name: 'Siti Aminah', role: 'Mahasiswa', email: 'mahasiswa1@kampus.ac.id' },
        { initials: 'RM', color: 'from-slate-700 to-slate-900', name: 'Rizky Maulana', role: 'Mahasiswa', email: 'mahasiswa2@kampus.ac.id' },
    ];

    const demoCards = demoAccounts
        .map(
            (acc) => `<button type="button" onclick="quickLogin('${acc.email}')"
                class="w-full text-left p-3 rounded-xl border border-[#E2E8F0] bg-white/90 hover:border-[#2563EB] hover:bg-blue-50/50 transition flex items-center justify-between gap-2.5 group focus-visible:outline-2 focus-visible:outline-[#2563EB]">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="w-9 h-9 rounded-full bg-gradient-to-br ${acc.color} text-white text-xs font-bold flex items-center justify-center shrink-0">${acc.initials}</span>
                    <div class="min-w-0">
                        <div class="text-xs font-bold text-[#0F172A] truncate">${esc(acc.name)} <span class="font-medium text-[#2563EB]">· ${esc(acc.role)}</span></div>
                        <div class="text-[11px] text-[#475569] truncate">${esc(acc.email)}</div>
                    </div>
                </div>
                <span class="text-[#475569] group-hover:text-[#2563EB] group-hover:translate-x-0.5 transition text-sm shrink-0">→</span>
            </button>`
        )
        .join('');

    return guestLayout(
        'Masuk',
        `<h1 class="text-xl font-bold text-[#0F172A]">Masuk ke Akun</h1>
         <p class="mt-1 text-sm text-[#475569]">Gunakan email dan kata sandi Anda untuk melanjutkan.</p>
         <div class="mt-4">${flashHtml(flash)}</div>
         <form id="login-form" method="POST" action="/login" class="mt-4 space-y-4">
            <input type="hidden" name="_csrf" value="${esc(csrf)}">
            <div>
                <label for="email" class="block text-sm font-medium text-[#0F172A]">Email</label>
                <input id="email" type="email" name="email" value="${esc(flash.old?.email ?? '')}" required autofocus class="mt-1 input-field">
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-[#0F172A]">Kata Sandi</label>
                <input id="password" type="password" name="password" required class="mt-1 input-field">
            </div>
            <button type="submit" class="w-full btn-primary">Masuk</button>
            <p class="text-center text-sm text-[#475569] pt-1">
                Belum punya akun mahasiswa? <a href="/register" class="font-semibold text-[#2563EB] hover:underline">Daftar di sini</a>
            </p>
         </form>

         <div class="mt-6 pt-5 border-t border-[#E2E8F0]">
            <h2 class="text-xs font-bold text-[#0F172A]">Masuk Cepat dengan Akun Simulasi</h2>
            <p class="mt-0.5 text-[11px] text-[#475569]">Pilih salah satu akun demo untuk langsung menguji peran Staf, Teknisi, atau Mahasiswa.</p>
            <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                ${demoCards}
            </div>
         </div>
         <script>
            function quickLogin(email) {
                document.getElementById('email').value = email;
                document.getElementById('password').value = 'password';
                document.getElementById('login-form').submit();
            }
         </script>`
    );
}

export function renderRegisterPage(csrf: string, flash: FlashPayload): string {
    return guestLayout(
        'Daftar Akun Mahasiswa',
        `<h1 class="text-xl font-bold text-[#0F172A]">Daftar Akun Mahasiswa</h1>
         <p class="mt-1 text-sm text-[#475569]">Pendaftaran mandiri khusus untuk mahasiswa.</p>
         <div class="mt-4">${flashHtml(flash)}</div>
         <form method="POST" action="/register" class="mt-4 space-y-4">
            <input type="hidden" name="_csrf" value="${esc(csrf)}">
            <div>
                <label for="nama" class="block text-sm font-medium text-[#0F172A]">Nama Lengkap</label>
                <input id="nama" type="text" name="nama" value="${esc(flash.old?.nama ?? '')}" required autofocus class="mt-1 input-field">
            </div>
            <div>
                <label for="email" class="block text-sm font-medium text-[#0F172A]">Email</label>
                <input id="email" type="email" name="email" value="${esc(flash.old?.email ?? '')}" required class="mt-1 input-field">
            </div>
            <div>
                <label for="password" class="block text-sm font-medium text-[#0F172A]">Kata Sandi</label>
                <input id="password" type="password" name="password" required minlength="8" class="mt-1 input-field">
                <p class="mt-1 text-xs text-[#475569]">Minimal 8 karakter.</p>
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-[#0F172A]">Konfirmasi Kata Sandi</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" class="mt-1 input-field">
            </div>
            <button type="submit" class="w-full btn-primary">Daftar</button>
            <p class="text-center text-sm text-[#475569] pt-2">
                Sudah punya akun? <a href="/login" class="font-semibold text-[#2563EB] hover:underline">Masuk</a>
            </p>
         </form>`
    );
}

export function renderForcePasswordPage(csrf: string, flash: FlashPayload): string {
    return guestLayout(
        'Ganti Kata Sandi Wajib',
        `<h1 class="text-xl font-bold text-[#0F172A]">Ganti Kata Sandi Wajib</h1>
         <p class="mt-1 text-sm text-[#475569]">Kata sandi Anda baru saja diatur ulang oleh staf. Silakan buat kata sandi baru sebelum melanjutkan.</p>
         <div class="mt-4">${flashHtml(flash)}</div>
         <form method="POST" action="/ganti-password-wajib" class="mt-4 space-y-4">
            <input type="hidden" name="_csrf" value="${esc(csrf)}">
            <div>
                <label for="password" class="block text-sm font-medium text-[#0F172A]">Kata Sandi Baru</label>
                <input id="password" type="password" name="password" required minlength="8" class="mt-1 input-field">
            </div>
            <div>
                <label for="password_confirmation" class="block text-sm font-medium text-[#0F172A]">Konfirmasi Kata Sandi Baru</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" class="mt-1 input-field">
            </div>
            <button type="submit" class="w-full btn-primary">Simpan Kata Sandi Baru</button>
         </form>`
    );
}
