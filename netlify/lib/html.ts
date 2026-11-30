import type { FlashPayload } from './auth';
import type { Priority, ReportStatus, UserRow } from './types';

export function esc(value: unknown): string {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

export function statusBadge(status: ReportStatus | string): string {
    const styles: Record<string, string> = {
        Baru: 'bg-blue-50 text-blue-700 border-blue-200',
        Ditugaskan: 'bg-indigo-50 text-indigo-700 border-indigo-200',
        Diproses: 'bg-amber-50 text-amber-800 border-amber-200',
        Selesai: 'bg-emerald-50 text-emerald-700 border-emerald-200',
        Ditolak: 'bg-slate-100 text-slate-700 border-slate-300',
    };
    const icons: Record<string, string> = {
        Baru: '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v6m3-3H9m12 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />',
        Ditugaskan: '<path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />',
        Diproses: '<path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182" />',
        Selesai: '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />',
        Ditolak: '<path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />',
    };
    const cls = styles[status] ?? 'bg-slate-100 text-slate-700 border-slate-200';
    const icon = icons[status] ?? '';

    return `<span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold border ${cls}">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">${icon}</svg>
        <span>${esc(status)}</span>
    </span>`;
}

export function priorityBadge(priority: Priority | string | null | undefined): string {
    const p = priority || '';
    const styles: Record<string, string> = {
        tinggi: 'bg-red-50 text-red-700 border-red-200',
        sedang: 'bg-amber-50 text-amber-800 border-amber-200',
        rendah: 'bg-slate-100 text-slate-700 border-slate-300',
    };
    const cls = styles[p] ?? 'bg-slate-100 text-slate-600 border-slate-200';
    const label = p ? p.charAt(0).toUpperCase() + p.slice(1) : 'Belum ditetapkan';
    return `<span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border ${cls}">${esc(label)}</span>`;
}

export function lateBadge(): string {
    return `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700 border border-red-200">
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
        Terlambat
    </span>`;
}

export function flashHtml(flash: FlashPayload): string {
    let out = '';
    if (flash.success) {
        out += `<div x-data="{ show: true }" x-show="show" x-init="setTimeout(() => show = false, 4500)" role="status"
             class="mb-4 rounded-xl bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-800 flex items-center justify-between gap-3">
            <span>${esc(flash.success)}</span>
            <button type="button" @click="show = false" aria-label="Tutup pesan" class="text-emerald-700 hover:text-emerald-900 font-bold">&times;</button>
        </div>`;
    }
    if (flash.error) {
        out += `<div x-data="{ show: true }" x-show="show" role="alert"
             class="mb-4 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-800 flex items-center justify-between gap-3">
            <span>${esc(flash.error)}</span>
            <button type="button" @click="show = false" aria-label="Tutup pesan" class="text-red-700 hover:text-red-900 font-bold">&times;</button>
        </div>`;
    }
    if (flash.errors && flash.errors.length > 0) {
        out += `<div class="mb-4 glass-card border-red-200 bg-red-50/90 p-4 text-sm text-red-800 space-y-1" role="alert">
            ${flash.errors.map((e) => `<div>${esc(e)}</div>`).join('')}
        </div>`;
    }
    return out;
}

export function guestLayout(title: string, body: string): string {
    return `<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>${esc(title)} - Pengaduan Fasilitas Kampus</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="/assets/app.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
</head>
<body class="font-sans antialiased glass-bg text-[#0F172A] min-h-screen">
    <div class="min-h-screen flex items-center justify-center p-4 sm:p-6">
        <div class="w-full max-w-4xl glass-card overflow-hidden grid grid-cols-1 lg:grid-cols-2">
            <div class="p-6 sm:p-8 flex flex-col justify-center">
                <div class="mb-6">
                    <a href="/" class="inline-flex items-center gap-2.5 text-[#0F172A] rounded-lg">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-gradient-to-b from-[#3B82F6] to-[#2563EB] text-white shadow-sm">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                            </svg>
                        </span>
                        <div>
                            <div class="text-sm font-bold leading-tight">SARPRAS</div>
                            <div class="text-xs text-[#475569]">Pengaduan Fasilitas</div>
                        </div>
                    </a>
                </div>
                ${body}
            </div>
            <div class="hidden lg:flex flex-col justify-between bg-gradient-to-br from-[#070B19] via-[#111936] to-[#0C2D3E] text-white p-8">
                <div>
                    <span class="inline-block text-xs font-semibold uppercase tracking-wider bg-white/15 px-3 py-1 rounded-full text-[#2DD4BF]">
                        Layanan Satu Pintu
                    </span>
                    <h2 class="mt-4 text-2xl font-bold leading-snug">
                        Laporkan kerusakan fasilitas kampus lebih cepat dan transparan.
                    </h2>
                    <p class="mt-3 text-sm text-slate-300 leading-relaxed">
                        Pantau setiap tahap penanganan mulai dari verifikasi staf sarpras, penugasan teknisi, hingga bukti perbaikan selesai.
                    </p>
                </div>
                <div class="mt-8 bg-white/10 rounded-xl p-5 border border-white/15">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-emerald-500/20 text-[#2DD4BF] flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        </div>
                        <div class="text-sm">
                            <div class="font-semibold">Status Terpantau</div>
                            <div class="text-slate-300 text-xs">Notifikasi otomatis di setiap perubahan status</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>`;
}

export function appLayout(opts: {
    title: string;
    user: UserRow;
    currentPath: string;
    unreadCount: number;
    csrf: string;
    flash: FlashPayload;
    body: string;
    scripts?: string;
}): string {
    const { title, user, currentPath, unreadCount, csrf, flash, body, scripts = '' } = opts;

    const roleLabel =
        user.peran === 'staf' ? 'Panel Staf' : user.peran === 'teknisi' ? 'Panel Teknisi' : 'Panel Mahasiswa';

    const links =
        user.peran === 'staf'
            ? [
                  { href: '/staf/dashboard', label: 'Dashboard', active: currentPath === '/staf/dashboard', badge: false },
                  { href: '/staf/antrean', label: 'Antrean Laporan', active: currentPath.startsWith('/staf/antrean'), badge: false },
                  { href: '/staf/pengguna', label: 'Kelola Pengguna', active: currentPath.startsWith('/staf/pengguna'), badge: false },
                  { href: '/staf/lokasi', label: 'Kelola Lokasi', active: currentPath.startsWith('/staf/lokasi'), badge: false },
                  { href: '/staf/kategori', label: 'Kelola Kategori', active: currentPath.startsWith('/staf/kategori'), badge: false },
                  { href: '/staf/sla', label: 'Batas SLA', active: currentPath.startsWith('/staf/sla'), badge: false },
              ]
            : user.peran === 'teknisi'
            ? [
                  { href: '/teknisi/tugas', label: 'Tugas Saya', active: currentPath.startsWith('/teknisi/tugas'), badge: false },
                  { href: '/notifikasi', label: 'Notifikasi', active: currentPath.startsWith('/notifikasi'), badge: true },
              ]
            : [
                  { href: '/mahasiswa/beranda', label: 'Beranda', active: currentPath === '/mahasiswa/beranda', badge: false },
                  { href: '/mahasiswa/lapor', label: 'Buat Laporan', active: currentPath === '/mahasiswa/lapor', badge: false },
                  { href: '/mahasiswa/laporan', label: 'Laporan Saya', active: currentPath.startsWith('/mahasiswa/laporan'), badge: false },
                  { href: '/notifikasi', label: 'Notifikasi', active: currentPath.startsWith('/notifikasi'), badge: true },
              ];

    const flyingBtn =
        user.peran === 'mahasiswa'
            ? `<a href="/mahasiswa/lapor" aria-label="Tambah Pengajuan"
                 class="group fixed bottom-6 right-6 z-50 h-14 px-4 rounded-full bg-gradient-to-r from-[#3B82F6] via-[#2563EB] to-[#1D4ED8] text-white shadow-[0_12px_30px_rgba(37,99,235,0.45)] ring-1 ring-inset ring-white/30 flex items-center gap-0 hover:gap-2.5 hover:px-5 transition-all duration-300">
                  <svg class="w-6 h-6 shrink-0 transition-transform duration-300 group-hover:rotate-90" fill="none" viewBox="0 0 24 24" stroke-width="2.25" stroke="currentColor" aria-hidden="true">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                  </svg>
                  <span class="max-w-0 overflow-hidden whitespace-nowrap text-sm font-semibold transition-all duration-300 group-hover:max-w-[160px]">Tambah Pengajuan</span>
               </a>`
            : '';

    return `<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>${esc(title)} - Pengaduan Fasilitas Kampus</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet" />
    <link rel="stylesheet" href="/assets/app.css">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>
</head>
<body class="font-sans antialiased glass-bg text-[#0F172A] min-h-screen" x-data="{ sidebarOpen: false }">
<div class="min-h-screen flex">
    <div x-show="sidebarOpen" x-cloak @click="sidebarOpen = false" class="fixed inset-0 z-30 bg-slate-900/40 lg:hidden" aria-hidden="true"></div>

    <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
           class="fixed inset-y-0 left-0 z-40 w-64 bg-white/85 backdrop-blur-xl border-r border-white/80 shadow-[0_8px_30px_rgba(37,99,235,0.08)] flex flex-col transition-transform duration-200 lg:translate-x-0">
        <div class="h-16 px-5 flex items-center justify-between border-b border-[#E2E8F0]">
            <a href="/dashboard" class="flex items-center gap-2.5 rounded-lg">
                <span class="inline-flex items-center justify-center w-9 h-9 rounded-full bg-gradient-to-b from-[#3B82F6] to-[#2563EB] text-white shadow-sm ring-1 ring-inset ring-white/30">
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                    </svg>
                </span>
                <div>
                    <div class="text-sm font-bold leading-tight text-[#0F172A]">SARPRAS</div>
                    <div class="text-[11px] text-[#475569]">${esc(roleLabel)}</div>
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
            ${links
                .map(
                    (l) => `<a href="${l.href}"
                   class="flex items-center justify-between gap-2 px-3.5 min-h-[44px] rounded-xl text-sm font-medium transition ${l.active ? 'bg-blue-50 text-[#2563EB] font-semibold' : 'text-[#475569] hover:bg-slate-50/80 hover:text-[#0F172A]'}">
                    <span>${esc(l.label)}</span>
                    ${l.badge ? `<span data-notif-badge class="px-1.5 py-0.5 text-[11px] font-bold rounded-full bg-red-600 text-white ${unreadCount > 0 ? '' : 'hidden'}">${unreadCount}</span>` : ''}
                </a>`
                )
                .join('')}
        </nav>

        <div class="p-3 border-t border-[#E2E8F0]">
            <div class="px-3 py-2">
                <div class="text-sm font-semibold text-[#0F172A] truncate">${esc(user.nama)}</div>
                <div class="text-xs text-[#475569] truncate">${esc(user.email)}</div>
            </div>
            <form method="POST" action="/logout" class="mt-1">
                <input type="hidden" name="_csrf" value="${esc(csrf)}">
                <button type="submit" class="w-full min-h-[44px] flex items-center gap-2 px-3 rounded-xl text-sm font-medium text-red-600 hover:bg-red-50 transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                    </svg>
                    Keluar
                </button>
            </form>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0 lg:pl-64">
        <header class="h-16 glass-nav sticky top-0 z-20 px-4 sm:px-6 flex items-center justify-between lg:justify-end">
            <button type="button" @click="sidebarOpen = true" aria-label="Buka menu"
                    class="lg:hidden min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-xl text-[#475569] hover:bg-slate-100">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                </svg>
            </button>
            <div class="text-sm text-[#475569]">
                Halo, <span class="font-semibold text-[#0F172A]">${esc(user.nama)}</span>
            </div>
        </header>

        <main class="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto">
            ${flashHtml(flash)}
            ${body}
        </main>
    </div>
</div>

${flyingBtn}
${scripts}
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
</body>
</html>`;
}
