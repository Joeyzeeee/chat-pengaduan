<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'Sistem Pengaduan Fasilitas Kampus') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased glass-bg text-[#0F172A] min-h-screen">
    <div class="min-h-screen flex items-center justify-center p-4 sm:p-6">
        <div class="w-full max-w-4xl glass-card overflow-hidden grid grid-cols-1 lg:grid-cols-2">
            <div class="p-6 sm:p-8 flex flex-col justify-center">
                <div class="mb-6">
                    <a href="/" class="inline-flex items-center gap-2.5 text-[#0F172A] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#2563EB] rounded-lg">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[#2563EB] text-white">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                            </svg>
                        </span>
                        <div>
                            <div class="text-sm font-bold leading-tight">Sarpras Kampus</div>
                            <div class="text-xs text-[#475569]">Pengaduan Fasilitas</div>
                        </div>
                    </a>
                </div>

                {{ $slot }}
            </div>

            <div class="hidden lg:flex flex-col justify-between bg-[#2563EB] text-white p-8">
                <div>
                    <span class="inline-block text-xs font-semibold uppercase tracking-wider bg-white/15 px-3 py-1 rounded-full">
                        Layanan Satu Pintu
                    </span>
                    <h2 class="mt-4 text-2xl font-bold leading-snug">
                        Laporkan kerusakan fasilitas kampus lebih cepat dan transparan.
                    </h2>
                    <p class="mt-3 text-sm text-blue-100 leading-relaxed">
                        Pantau setiap tahap penanganan mulai dari verifikasi staf sarpras, penugasan teknisi, hingga bukti perbaikan selesai.
                    </p>
                </div>

                <div class="mt-8 bg-white/10 rounded-xl p-5 border border-white/15">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-lg bg-white/20 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                        </div>
                        <div class="text-sm">
                            <div class="font-semibold">Status Terpantau</div>
                            <div class="text-blue-100 text-xs">Notifikasi otomatis di setiap perubahan status</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
