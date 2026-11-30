@php
    $user = auth()->user();
    $initialPhotos = $report->photos->where('tipe', \App\Models\ReportPhoto::TYPE_AWAL);
    $proofPhotos = $report->photos->where('tipe', \App\Models\ReportPhoto::TYPE_BUKTI);
    $canComment = $user->can('comment', $report);
@endphp

<x-app-layout :title="'Detail Laporan #' . $report->id">
    <div class="space-y-6">
        {{-- Header --}}
        <div class="glass-card p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-sm font-bold text-[#2563EB]">Laporan #{{ $report->id }}</span>
                    <x-status-badge :status="$report->status" />
                    <x-priority-badge :priority="$report->prioritas ?? $report->prioritas_usulan" />
                    @if ($isLate)
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-700 border border-red-200">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                            Terlambat
                        </span>
                    @endif
                </div>
                <h1 class="text-lg font-bold text-[#0F172A]">{{ $report->location?->full_name }} · {{ $report->category?->nama }}</h1>
                <p class="text-xs text-[#475569]">
                    Dilaporkan oleh <span class="font-semibold">{{ $report->reporter?->nama }}</span> · {{ $report->created_at?->formatWib() }}
                    @if ($report->technician)
                        · Teknisi: <span class="font-semibold">{{ $report->technician->nama }}</span>
                    @endif
                </p>
            </div>

            <a href="{{ $user->isStaf() ? route('staf.reports.index') : ($user->isTeknisi() ? route('teknisi.tasks.index') : route('mahasiswa.reports.index')) }}"
               class="btn-secondary shrink-0">
                Kembali
            </a>
        </div>

        @if ($errors->any())
            <div class="glass-card border-red-200 bg-red-50/90 p-4 text-sm text-red-800 space-y-1" role="alert">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            {{-- Left: Description, Photos, Timeline, Comments --}}
            <div class="lg:col-span-7 space-y-6">
                <div class="glass-card p-6 space-y-4">
                    <h2 class="text-base font-bold text-[#0F172A]">Detail Kerusakan</h2>
                    <p class="text-sm text-[#0F172A] leading-relaxed whitespace-pre-line">{{ $report->deskripsi }}</p>

                    <div class="grid grid-cols-2 gap-3 pt-2 text-xs text-[#475569]">
                        <div>Usulan Prioritas: <span class="font-semibold text-[#0F172A] capitalize">{{ $report->prioritas_usulan }}</span></div>
                        <div>Prioritas Staf: <span class="font-semibold text-[#0F172A] capitalize">{{ $report->prioritas ?? 'Belum ditetapkan' }}</span></div>
                        @if ($report->ditugaskan_at)
                            <div>Ditugaskan: <span class="font-semibold text-[#0F172A]">{{ $report->ditugaskan_at->formatWib() }}</span></div>
                        @endif
                        @if ($report->selesai_at)
                            <div>Selesai: <span class="font-semibold text-[#0F172A]">{{ $report->selesai_at->formatWib() }}</span></div>
                        @endif
                    </div>

                    @if ($report->status === \App\Models\Report::STATUS_DITOLAK && $report->alasan_ditolak)
                        <div class="rounded-xl bg-slate-100 border border-slate-300 p-4 text-sm text-[#0F172A]">
                            <div class="font-bold text-xs uppercase tracking-wider text-slate-600">Alasan Penolakan</div>
                            <p class="mt-1">{{ $report->alasan_ditolak }}</p>
                        </div>
                    @endif

                    @if ($initialPhotos->isNotEmpty())
                        <div class="pt-2 space-y-2">
                            <div class="text-xs font-semibold text-[#475569]">Foto Awal Pelapor</div>
                            <div class="grid grid-cols-2 gap-3">
                                @foreach ($initialPhotos as $photo)
                                    <a href="{{ route('photos.show', $photo) }}" target="_blank" class="block rounded-xl overflow-hidden border border-[#E2E8F0]">
                                        <img src="{{ route('photos.show', $photo) }}" alt="Foto kondisi awal laporan #{{ $report->id }}" class="w-full h-40 object-cover">
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($proofPhotos->isNotEmpty())
                        <div class="pt-2 space-y-2">
                            <div class="text-xs font-semibold text-emerald-700">Foto Bukti Penyelesaian</div>
                            <div class="grid grid-cols-2 gap-3">
                                @foreach ($proofPhotos as $photo)
                                    <a href="{{ route('photos.show', $photo) }}" target="_blank" class="block rounded-xl overflow-hidden border border-emerald-200">
                                        <img src="{{ route('photos.show', $photo) }}" alt="Foto bukti penyelesaian laporan #{{ $report->id }}" class="w-full h-40 object-cover">
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Vertical Status Timeline --}}
                <div class="glass-card p-6">
                    <h2 class="text-base font-bold text-[#0F172A]">Garis Waktu Status</h2>
                    <ol class="mt-4 relative border-s border-[#E2E8F0] ms-3 space-y-5">
                        @foreach ($report->statusLogs as $log)
                            <li class="ms-6">
                                <span class="absolute -start-2.5 flex items-center justify-center w-5 h-5 rounded-full bg-[#2563EB] ring-4 ring-white text-white text-[10px] font-bold">
                                    ✓
                                </span>
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-status-badge :status="$log->ke_status" />
                                    <span class="text-xs text-[#475569]">{{ $log->created_at?->formatWib() }}</span>
                                </div>
                                <p class="mt-1 text-sm text-[#0F172A]">{{ $log->catatan ?: '-' }}</p>
                                <p class="text-xs text-[#475569]">Oleh: {{ $log->actor?->nama }} ({{ ucfirst($log->actor?->peran ?? '') }})</p>
                            </li>
                        @endforeach
                    </ol>
                </div>

                {{-- Comments --}}
                <div class="glass-card p-6 space-y-4">
                    <h2 class="text-base font-bold text-[#0F172A]">Diskusi & Komentar</h2>

                    @if ($report->comments->isEmpty())
                        <p class="text-sm text-[#475569]">Belum ada komentar pada laporan ini.</p>
                    @else
                        <div class="space-y-3">
                            @foreach ($report->comments as $comment)
                                <div class="rounded-xl p-3.5 text-sm {{ $comment->user_id === $user->id ? 'bg-blue-50/90 border border-blue-200 ms-6' : 'bg-[#F8FAFC] border border-[#E2E8F0] me-6' }}">
                                    <div class="flex items-center justify-between gap-2 text-xs text-[#475569]">
                                        <span class="font-semibold text-[#0F172A]">{{ $comment->author?->nama }} ({{ ucfirst($comment->author?->peran ?? '') }})</span>
                                        <span>{{ $comment->created_at?->formatWib() }}</span>
                                    </div>
                                    <p class="mt-1 text-[#0F172A] whitespace-pre-line">{{ $comment->isi }}</p>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($canComment)
                        <form method="POST" action="{{ route('reports.comment', $report) }}" class="pt-2 space-y-3">
                            @csrf
                            <div>
                                <label for="isi" class="sr-only">Tulis komentar</label>
                                <textarea id="isi" name="isi" rows="2" required maxlength="1000"
                                          placeholder="Tulis pesan atau informasi tambahan..."
                                          class="block w-full rounded-xl border-[#E2E8F0] bg-white/90 text-sm text-[#0F172A] focus:border-[#2563EB] focus:ring-[#2563EB]">{{ old('isi') }}</textarea>
                            </div>
                            <button type="submit" class="btn-primary">Kirim Komentar</button>
                        </form>
                    @else
                        <div class="rounded-xl bg-slate-100 border border-[#E2E8F0] p-3 text-xs text-[#475569]">
                            Komentar ditutup karena laporan berstatus Ditolak atau sudah Selesai lebih dari 3 hari.
                        </div>
                    @endif
                </div>
            </div>

            {{-- Right: Role Action Panel --}}
            <div class="lg:col-span-5 space-y-6">
                {{-- STAF ACTIONS --}}
                @if ($user->isStaf())
                    @if ($user->can('assign', $report))
                        <div class="glass-card p-6 space-y-4">
                            <h2 class="text-base font-bold text-[#0F172A]">
                                {{ $report->status === \App\Models\Report::STATUS_BARU ? 'Tetapkan Prioritas & Tugaskan Teknisi' : 'Ganti Teknisi / Ubah Prioritas' }}
                            </h2>
                            <form method="POST" action="{{ route('staf.reports.assign', $report) }}" class="space-y-4">
                                @csrf
                                <div>
                                    <label for="prioritas" class="block text-sm font-medium text-[#0F172A]">Prioritas</label>
                                    <select id="prioritas" name="prioritas" required class="mt-1 input-field">
                                        @foreach (\App\Models\Report::PRIORITIES as $prio)
                                            <option value="{{ $prio }}" @selected(($report->prioritas ?? $report->prioritas_usulan) === $prio)>
                                                {{ ucfirst($prio) }} (SLA {{ $slaMap[$prio] ?? '-' }} jam)
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="teknisi_id" class="block text-sm font-medium text-[#0F172A]">Teknisi</label>
                                    <select id="teknisi_id" name="teknisi_id" required class="mt-1 input-field">
                                        <option value="">-- Pilih teknisi aktif --</option>
                                        @foreach ($technicians as $tek)
                                            <option value="{{ $tek->id }}" @selected($report->teknisi_id === $tek->id)>{{ $tek->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="assign_catatan" class="block text-sm font-medium text-[#0F172A]">Catatan (Opsional)</label>
                                    <input id="assign_catatan" type="text" name="catatan" maxlength="500" class="mt-1 input-field">
                                </div>
                                <button type="submit" class="w-full btn-primary">Simpan Penugasan</button>
                            </form>
                        </div>
                    @endif

                    @if ($user->can('reject', $report))
                        <div class="glass-card p-6 space-y-4 border-red-200/80">
                            <h2 class="text-base font-bold text-red-700">Tolak Laporan</h2>
                            <form method="POST" action="{{ route('staf.reports.reject', $report) }}"
                                  onsubmit="return confirm('Yakin menolak laporan ini? Aksi ini tidak dapat dibatalkan.');"
                                  class="space-y-4">
                                @csrf
                                <div>
                                    <label for="alasan_ditolak" class="block text-sm font-medium text-[#0F172A]">Alasan Penolakan <span class="text-red-600">*</span></label>
                                    <textarea id="alasan_ditolak" name="alasan_ditolak" rows="2" required minlength="5" maxlength="500"
                                              placeholder="Contoh: Duplikat laporan #12 atau di luar wewenang sarpras..."
                                              class="mt-1 block w-full rounded-xl border-[#E2E8F0] bg-white/90 text-sm text-[#0F172A] focus:border-red-500 focus:ring-red-500"></textarea>
                                </div>
                                <button type="submit" class="w-full min-h-[44px] px-5 rounded-full bg-red-600 text-white text-sm font-semibold hover:bg-red-700 transition">
                                    Tolak Laporan
                                </button>
                            </form>
                        </div>
                    @endif
                @endif

                {{-- TEKNISI ACTIONS --}}
                @if ($user->isTeknisi())
                    @if ($user->can('process', $report))
                        <div class="glass-card p-6 space-y-3">
                            <h2 class="text-base font-bold text-[#0F172A]">Mulai Penanganan</h2>
                            <p class="text-xs text-[#475569]">Tekan tombol di bawah saat Anda mulai memeriksa/memperbaiki fasilitas ini.</p>
                            <form method="POST" action="{{ route('teknisi.reports.process', $report) }}">
                                @csrf
                                <button type="submit" class="w-full btn-primary">Mulai Kerjakan</button>
                            </form>
                        </div>
                    @endif

                    @if ($user->can('complete', $report))
                        <div class="glass-card p-6 space-y-4">
                            <h2 class="text-base font-bold text-[#0F172A]">Selesaikan Tugas</h2>
                            <form method="POST" action="{{ route('teknisi.reports.complete', $report) }}" enctype="multipart/form-data"
                                  onsubmit="return confirm('Tandai laporan ini sebagai Selesai?');"
                                  class="space-y-4">
                                @csrf
                                <div>
                                    <label for="catatan_selesai" class="block text-sm font-medium text-[#0F172A]">Catatan Penyelesaian <span class="text-red-600">*</span></label>
                                    <textarea id="catatan_selesai" name="catatan" rows="3" required minlength="5" maxlength="1000"
                                              placeholder="Jelaskan tindakan perbaikan yang sudah dilakukan..."
                                              class="mt-1 block w-full rounded-xl border-[#E2E8F0] bg-white/90 text-sm text-[#0F172A] focus:border-[#2563EB] focus:ring-[#2563EB]">{{ old('catatan') }}</textarea>
                                </div>
                                <div>
                                    <label for="proof_photos" class="block text-sm font-medium text-[#0F172A]">Foto Bukti (Wajib min 1, maks 2 JPG/PNG) <span class="text-red-600">*</span></label>
                                    <input id="proof_photos" type="file" name="photos[]" accept="image/jpeg,image/png" multiple required
                                           class="mt-1.5 block w-full text-sm text-[#475569] file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-[#2563EB]">
                                </div>
                                <button type="submit" class="w-full min-h-[44px] px-5 rounded-full bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition">
                                    Selesaikan Laporan
                                </button>
                            </form>
                        </div>
                    @endif
                @endif

                {{-- MAHASISWA ACTIONS (Reopen & Rating) --}}
                @if ($user->isMahasiswa() && $report->user_id === $user->id)
                    @if ($report->status === \App\Models\Report::STATUS_SELESAI)
                        <div class="glass-card p-6 space-y-4">
                            <h2 class="text-base font-bold text-[#0F172A]">Penilaian Layanan</h2>
                            @if ($report->rating)
                                <div class="rounded-xl bg-amber-50 border border-amber-200 p-4 space-y-1">
                                    <div class="text-sm font-bold text-amber-800">Rating Anda: {{ $report->rating->skor }} / 5</div>
                                    @if ($report->rating->ulasan)
                                        <p class="text-xs text-amber-900">"{{ $report->rating->ulasan }}"</p>
                                    @endif
                                </div>
                            @else
                                <form method="POST" action="{{ route('mahasiswa.reports.rate', $report) }}" class="space-y-3">
                                    @csrf
                                    <div>
                                        <label for="skor" class="block text-sm font-medium text-[#0F172A]">Skor (1–5)</label>
                                        <select id="skor" name="skor" required class="mt-1 input-field">
                                            <option value="5">5 - Sangat Puas</option>
                                            <option value="4">4 - Puas</option>
                                            <option value="3">3 - Cukup</option>
                                            <option value="2">2 - Kurang</option>
                                            <option value="1">1 - Sangat Kurang</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label for="ulasan" class="block text-sm font-medium text-[#0F172A]">Ulasan (Opsional)</label>
                                        <textarea id="ulasan" name="ulasan" rows="2" maxlength="500"
                                                  class="mt-1 block w-full rounded-xl border-[#E2E8F0] bg-white/90 text-sm text-[#0F172A]"></textarea>
                                    </div>
                                    <button type="submit" class="w-full btn-primary">Kirim Rating</button>
                                </form>
                            @endif
                        </div>

                        <div class="glass-card p-6 space-y-3">
                            <h2 class="text-base font-bold text-[#0F172A]">Masalah Masih Terjadi?</h2>
                            @if ($user->can('reopen', $report))
                                <p class="text-xs text-[#475569]">Anda dapat membuka ulang laporan maksimal 3 hari setelah selesai dan maksimal 2 kali (sisa: {{ 2 - $report->reopen_count }}x).</p>
                                <form method="POST" action="{{ route('mahasiswa.reports.reopen', $report) }}" class="space-y-3">
                                    @csrf
                                    <input type="text" name="catatan" placeholder="Alasan buka ulang (opsional)..." maxlength="500" class="input-field">
                                    <button type="submit" class="w-full btn-secondary border-amber-300 text-amber-800 hover:bg-amber-50">
                                        Buka Ulang Laporan
                                    </button>
                                </form>
                            @else
                                <p class="text-xs text-[#475569]">
                                    Batas waktu buka ulang (3 hari) atau batas maksimal (2 kali) telah terlewati.
                                    <a href="{{ route('mahasiswa.reports.create') }}" class="font-semibold text-[#2563EB] hover:underline">Buat laporan baru</a> jika masih bermasalah.
                                </p>
                            @endif
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
