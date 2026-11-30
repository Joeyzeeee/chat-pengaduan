import { formatWib } from '../db';
import { esc, lateBadge, priorityBadge, statusBadge } from '../html';
import {
    canAssignReport,
    canCommentReport,
    canCompleteReport,
    canProcessReport,
    canRateReport,
    canRejectReport,
    canReopenReport,
    isReportLate,
    type SlaMap,
} from '../policies';
import {
    PRIORITIES,
    ROLES,
    STATUSES,
    type CategoryRow,
    type CommentRow,
    type LocationRow,
    type NotificationRow,
    type RatingRow,
    type ReportPhotoRow,
    type ReportRow,
    type SlaSettingRow,
    type StatusLogRow,
    type UserRow,
} from '../types';

export function renderMahasiswaHome(counts: Record<string, number>, recent: ReportRow[]): string {
    const cards = STATUSES.map((st) => {
        const cls =
            st === 'Baru'
                ? 'kpi-card-blue'
                : st === 'Ditugaskan'
                ? 'kpi-card-indigo'
                : st === 'Diproses'
                ? 'kpi-card-amber'
                : st === 'Selesai'
                ? 'kpi-card-emerald'
                : 'glass-card';
        return `<div class="${cls} p-4">
            ${statusBadge(st)}
            <div class="mt-2 text-2xl font-bold text-[#0F172A]">${counts[st] ?? 0}</div>
        </div>`;
    }).join('');

    const list =
        recent.length === 0
            ? `<div class="mt-4 rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] p-6 text-center space-y-3">
                   <p class="text-sm text-[#475569]">Belum ada laporan. Buat yang pertama untuk melaporkan kerusakan fasilitas.</p>
                   <a href="/mahasiswa/lapor" class="btn-primary">Buat Laporan</a>
               </div>`
            : `<div class="mt-4 divide-y divide-[#E2E8F0]">
                   ${recent
                       .map(
                           (r) => `<a href="/laporan/${r.id}" class="block py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2 hover:bg-blue-50/40 -mx-2 px-2 rounded-xl transition">
                               <div class="min-w-0">
                                   <div class="flex flex-wrap items-center gap-2">
                                       <span class="text-xs font-bold text-[#0F172A]">#${r.id}</span>
                                       ${statusBadge(r.status)}
                                       <span class="text-xs text-[#475569]">${esc(r.category_nama)}</span>
                                   </div>
                                   <p class="mt-1 text-sm text-[#0F172A] truncate">${esc(r.deskripsi)}</p>
                                   <p class="mt-0.5 text-xs text-[#475569]">${esc(r.gedung)} - ${esc(r.ruang)} · ${esc(formatWib(r.created_at))}</p>
                               </div>
                               <span class="text-xs font-semibold text-[#2563EB] shrink-0">Detail →</span>
                           </a>`
                       )
                       .join('')}
               </div>`;

    return `<div class="space-y-6">
        <div class="glass-hero p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-blue-100">Portal Mahasiswa</p>
                <h1 class="mt-1 text-2xl font-bold">Beranda Pelaporan</h1>
                <p class="mt-1 text-sm text-blue-100">Ada fasilitas kampus yang rusak? Laporkan agar segera ditangani teknisi.</p>
            </div>
            <a href="/mahasiswa/lapor" class="min-h-[44px] inline-flex items-center justify-center gap-2 rounded-full bg-white px-6 py-2.5 text-sm font-semibold text-[#2563EB] hover:bg-blue-50 transition shadow-sm">
                + Buat Laporan
            </a>
        </div>
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3">${cards}</div>
        <div class="glass-card p-5">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-bold text-[#0F172A]">3 Laporan Terbaru Anda</h2>
                <a href="/mahasiswa/laporan" class="text-xs font-semibold text-[#2563EB] hover:underline">Lihat semua</a>
            </div>
            ${list}
        </div>
    </div>`;
}

export function renderMahasiswaCreateReport(
    csrf: string,
    locations: LocationRow[],
    categories: CategoryRow[],
    old: Record<string, string> = {}
): { html: string; scripts: string } {
    const locOptions = locations
        .map((l) => `<option value="${l.id}" ${old.location_id === String(l.id) ? 'selected' : ''}>${esc(l.gedung)} — ${esc(l.ruang)}</option>`)
        .join('');
    const catOptions = categories
        .map((c) => `<option value="${c.id}" ${old.category_id === String(c.id) ? 'selected' : ''}>${esc(c.nama)}</option>`)
        .join('');

    const html = `<div class="max-w-3xl mx-auto space-y-6" x-data="reportWizard()">
        <div class="glass-hero p-6">
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-100">Pelaporan 3 Langkah</p>
            <h1 class="mt-1 text-2xl font-bold">Buat Laporan Kerusakan</h1>
            <div class="mt-5 grid grid-cols-3 gap-2">
                <div class="rounded-xl px-3 py-2 text-xs font-semibold flex items-center gap-2 transition" :class="step >= 1 ? 'bg-white text-[#2563EB]' : 'bg-white/15 text-blue-100'">
                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[11px] font-bold" :class="step >= 1 ? 'bg-[#2563EB] text-white' : 'bg-white/20'">1</span>
                    <span class="truncate">Lokasi &amp; Kategori</span>
                </div>
                <div class="rounded-xl px-3 py-2 text-xs font-semibold flex items-center gap-2 transition" :class="step >= 2 ? 'bg-white text-[#2563EB]' : 'bg-white/15 text-blue-100'">
                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[11px] font-bold" :class="step >= 2 ? 'bg-[#2563EB] text-white' : 'bg-white/20'">2</span>
                    <span class="truncate">Detail &amp; Foto</span>
                </div>
                <div class="rounded-xl px-3 py-2 text-xs font-semibold flex items-center gap-2 transition" :class="step >= 3 ? 'bg-white text-[#2563EB]' : 'bg-white/15 text-blue-100'">
                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[11px] font-bold" :class="step >= 3 ? 'bg-[#2563EB] text-white' : 'bg-white/20'">3</span>
                    <span class="truncate">Tinjau &amp; Kirim</span>
                </div>
            </div>
        </div>

        <form method="POST" action="/mahasiswa/lapor" enctype="multipart/form-data" @submit="submitting = true" class="glass-card p-6 space-y-6">
            <input type="hidden" name="_csrf" value="${esc(csrf)}">

            <div x-show="step === 1" class="space-y-5">
                <h2 class="text-lg font-bold text-[#0F172A]">Langkah 1: Pilih Lokasi dan Kategori</h2>
                <div>
                    <label for="location_id" class="block text-sm font-medium text-[#0F172A]">Gedung &amp; Ruang *</label>
                    <select id="location_id" name="location_id" x-model="locationId" @change="fetchSimilar()" required class="mt-1 input-field">
                        <option value="">-- Pilih gedung dan ruang --</option>
                        ${locOptions}
                    </select>
                </div>
                <div>
                    <label for="category_id" class="block text-sm font-medium text-[#0F172A]">Kategori Kerusakan *</label>
                    <select id="category_id" name="category_id" x-model="categoryId" @change="fetchSimilar()" required class="mt-1 input-field">
                        <option value="">-- Pilih kategori --</option>
                        ${catOptions}
                    </select>
                </div>

                <div x-show="loadingSimilar" x-cloak class="rounded-xl border border-blue-200 bg-blue-50/70 p-4 text-xs text-[#475569]">
                    Memeriksa laporan serupa yang masih terbuka...
                </div>
                <div x-show="!loadingSimilar && similarReports.length > 0" x-cloak class="rounded-xl border border-amber-300 bg-amber-50/90 p-4 space-y-2.5">
                    <div class="text-sm font-bold text-amber-900">Ditemukan laporan terbuka yang serupa</div>
                    <p class="text-xs text-amber-800">Anda tetap boleh mengirim laporan baru jika masalah berbeda.</p>
                    <div class="space-y-2">
                        <template x-for="item in similarReports" :key="item.id">
                            <div class="rounded-lg bg-white/90 border border-amber-200 p-3 text-xs space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-bold text-[#0F172A]" x-text="'#' + item.id + ' · ' + item.status"></span>
                                    <span class="text-[#475569]" x-text="item.umur"></span>
                                </div>
                                <p class="text-[#0F172A]" x-text="item.deskripsi"></p>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="pt-2 flex justify-end">
                    <button type="button" @click="goToStep(2)" class="btn-primary">Lanjut ke Detail &amp; Foto</button>
                </div>
            </div>

            <div x-show="step === 2" x-cloak class="space-y-5">
                <h2 class="text-lg font-bold text-[#0F172A]">Langkah 2: Deskripsi, Prioritas &amp; Foto</h2>
                <div>
                    <div class="flex items-center justify-between">
                        <label for="deskripsi" class="block text-sm font-medium text-[#0F172A]">Deskripsi Kerusakan *</label>
                        <span class="text-xs text-[#475569]" x-text="deskripsi.length + ' / 1000 karakter'"></span>
                    </div>
                    <textarea id="deskripsi" name="deskripsi" rows="4" x-model="deskripsi" required minlength="10" maxlength="1000"
                              placeholder="Jelaskan kondisi kerusakan secara spesifik (minimal 10 karakter)..."
                              class="mt-1 block w-full rounded-xl border-[#E2E8F0] bg-white/90 text-sm text-[#0F172A]">${esc(old.deskripsi ?? '')}</textarea>
                </div>
                <div>
                    <span class="block text-sm font-medium text-[#0F172A]">Usulan Prioritas *</span>
                    <div class="mt-2 grid grid-cols-1 sm:grid-cols-3 gap-3">
                        ${[
                            ['rendah', 'Rendah (Tidak mendesak)'],
                            ['sedang', 'Sedang (Mengganggu)'],
                            ['tinggi', 'Tinggi (Kritis/Bahaya)'],
                        ]
                            .map(
                                ([val, lbl]) => `<label class="min-h-[44px] flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition"
                                       :class="prioritas === '${val}' ? 'border-[#2563EB] bg-blue-50/70' : 'border-[#E2E8F0] bg-white/80'">
                                    <input type="radio" name="prioritas_usulan" value="${val}" x-model="prioritas" class="text-[#2563EB]">
                                    <span class="text-xs font-semibold text-[#0F172A]">${lbl}</span>
                                </label>`
                            )
                            .join('')}
                    </div>
                </div>
                <div>
                    <label for="photos" class="block text-sm font-medium text-[#0F172A]">Foto Pendukung (Opsional, maks 2 JPG/PNG, maks 2 MB)</label>
                    <input id="photos" type="file" name="photos" accept="image/jpeg,image/png" multiple @change="handleFiles($event)"
                           class="mt-1.5 block w-full text-sm text-[#475569] file:mr-4 file:py-2.5 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-[#2563EB]">
                    <p x-show="photoError" x-text="photoError" class="mt-1 text-xs text-red-600"></p>
                    <div x-show="previews.length > 0" class="mt-3 grid grid-cols-2 gap-3">
                        <template x-for="(src, idx) in previews" :key="idx">
                            <div class="rounded-xl border border-[#E2E8F0] bg-white p-2">
                                <img :src="src" alt="Pratinjau foto laporan" class="w-full h-36 object-cover rounded-lg">
                            </div>
                        </template>
                    </div>
                </div>
                <div class="pt-2 flex items-center justify-between gap-3">
                    <button type="button" @click="step = 1" class="btn-secondary">Kembali</button>
                    <button type="button" @click="goToStep(3)" class="btn-primary">Tinjau Laporan</button>
                </div>
            </div>

            <div x-show="step === 3" x-cloak class="space-y-5">
                <h2 class="text-lg font-bold text-[#0F172A]">Langkah 3: Tinjau Sebelum Mengirim</h2>
                <div class="rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] p-4 space-y-3 text-sm">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div><div class="text-xs text-[#475569]">Lokasi</div><div class="font-semibold" x-text="selectedText('location_id')"></div></div>
                        <div><div class="text-xs text-[#475569]">Kategori</div><div class="font-semibold" x-text="selectedText('category_id')"></div></div>
                    </div>
                    <div><div class="text-xs text-[#475569]">Usulan Prioritas</div><div class="font-semibold capitalize" x-text="prioritas"></div></div>
                    <div><div class="text-xs text-[#475569]">Deskripsi</div><div class="whitespace-pre-line" x-text="deskripsi"></div></div>
                    <div><div class="text-xs text-[#475569]">Jumlah Foto</div><div class="font-semibold" x-text="previews.length + ' foto'"></div></div>
                </div>
                <div class="pt-2 flex items-center justify-between gap-3">
                    <button type="button" @click="step = 2" class="btn-secondary">Kembali</button>
                    <button type="submit" :disabled="submitting" class="btn-primary">
                        <span x-show="!submitting">Kirim Laporan</span>
                        <span x-show="submitting">Mengirim...</span>
                    </button>
                </div>
            </div>
        </form>
    </div>`;

    const scripts = `<script>
    function reportWizard() {
        return {
            step: 1,
            locationId: ${JSON.stringify(old.location_id ?? '')},
            categoryId: ${JSON.stringify(old.category_id ?? '')},
            deskripsi: ${JSON.stringify(old.deskripsi ?? '')},
            prioritas: ${JSON.stringify(old.prioritas_usulan ?? 'sedang')},
            similarReports: [],
            loadingSimilar: false,
            previews: [],
            photoError: '',
            submitting: false,
            async fetchSimilar() {
                if (!this.locationId || !this.categoryId) { this.similarReports = []; return; }
                this.loadingSimilar = true;
                try {
                    const res = await fetch('/mahasiswa/lapor/serupa?location_id=' + this.locationId + '&category_id=' + this.categoryId, { headers: { 'Accept': 'application/json' } });
                    if (res.ok) { const d = await res.json(); this.similarReports = d.items || []; }
                } catch (_) { this.similarReports = []; } finally { this.loadingSimilar = false; }
            },
            goToStep(target) {
                if (target === 2 && (!this.locationId || !this.categoryId)) { alert('Pilih lokasi dan kategori terlebih dahulu.'); return; }
                if (target === 3 && this.deskripsi.trim().length < 10) { alert('Deskripsi minimal 10 karakter.'); return; }
                this.step = target;
            },
            selectedText(id) {
                const el = document.getElementById(id);
                return el && el.selectedIndex > 0 ? el.options[el.selectedIndex].text : '-';
            },
            async handleFiles(event) {
                this.photoError = '';
                this.previews = [];
                const files = Array.from(event.target.files || []);
                if (files.length > 2) { this.photoError = 'Maksimal 2 foto yang dapat diunggah.'; event.target.value = ''; return; }
                const dt = new DataTransfer();
                for (const file of files) {
                    if (!['image/jpeg', 'image/png'].includes(file.type)) { this.photoError = 'Format foto harus JPG atau PNG.'; event.target.value = ''; return; }
                    const compressed = await this.compressImage(file);
                    dt.items.add(compressed);
                    this.previews.push(URL.createObjectURL(compressed));
                }
                event.target.files = dt.files;
            },
            compressImage(file) {
                return new Promise((resolve) => {
                    if (file.size <= 350 * 1024) { resolve(file); return; }
                    const img = new Image();
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        img.onload = () => {
                            const maxDim = 1280;
                            let { width, height } = img;
                            if (width > maxDim || height > maxDim) {
                                const r = Math.min(maxDim / width, maxDim / height);
                                width = Math.round(width * r); height = Math.round(height * r);
                            }
                            const canvas = document.createElement('canvas');
                            canvas.width = width; canvas.height = height;
                            canvas.getContext('2d').drawImage(img, 0, 0, width, height);
                            canvas.toBlob((blob) => {
                                resolve(blob ? new File([blob], file.name.replace(/\\.png$/i, '.jpg'), { type: 'image/jpeg' }) : file);
                            }, 'image/jpeg', 0.8);
                        };
                        img.src = e.target.result;
                    };
                    reader.readAsDataURL(file);
                });
            }
        };
    }
    </script>`;

    return { html, scripts };
}

export function renderMahasiswaReports(
    reports: ReportRow[],
    slaMap: SlaMap,
    q: string,
    statusFilter: string,
    page: number,
    totalPages: number
): string {
    const statusOpts = STATUSES.map(
        (s) => `<option value="${s}" ${statusFilter === s ? 'selected' : ''}>${s}</option>`
    ).join('');

    const rows =
        reports.length === 0
            ? `<div class="glass-card p-8 text-center space-y-3">
                   <p class="text-sm text-[#475569]">Belum ada laporan yang sesuai. Buat laporan pertama Anda sekarang.</p>
                   <a href="/mahasiswa/lapor" class="btn-primary">Buat Laporan</a>
               </div>`
            : reports
                  .map(
                      (r) => `<a href="/laporan/${r.id}" class="block glass-card p-5 hover:border-[#2563EB]/40 transition">
                          <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                              <div class="flex flex-wrap items-center gap-2">
                                  <span class="text-xs font-bold text-[#0F172A]">#${r.id}</span>
                                  ${statusBadge(r.status)}
                                  ${r.prioritas ? priorityBadge(r.prioritas) : ''}
                                  ${isReportLate(r, slaMap) ? lateBadge() : ''}
                              </div>
                              <span class="text-xs text-[#475569]">${esc(formatWib(r.created_at))}</span>
                          </div>
                          <p class="mt-2 text-sm font-medium text-[#0F172A]">${esc(r.deskripsi)}</p>
                          <p class="mt-1 text-xs text-[#475569]">${esc(r.gedung)} - ${esc(r.ruang)} · ${esc(r.category_nama)}${r.technician_nama ? ` · Teknisi: ${esc(r.technician_nama)}` : ''}</p>
                      </a>`
                  )
                  .join('');

    const pagination = renderPagination('/mahasiswa/laporan', page, totalPages, { q, status: statusFilter });

    return `<div class="space-y-6">
        <div class="glass-hero p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-blue-100">Riwayat Pengaduan</p>
                <h1 class="mt-1 text-2xl font-bold">Laporan Saya</h1>
            </div>
            <a href="/mahasiswa/lapor" class="min-h-[44px] px-5 inline-flex items-center justify-center rounded-full bg-white text-[#2563EB] text-sm font-semibold hover:bg-blue-50 transition">+ Buat Laporan</a>
        </div>

        <form method="GET" action="/mahasiswa/laporan" class="glass-card p-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
            <input type="text" name="q" value="${esc(q)}" placeholder="Cari lokasi, kategori, atau deskripsi..." class="input-field">
            <select name="status" class="input-field"><option value="">Semua Status</option>${statusOpts}</select>
            <div class="flex gap-2">
                <button type="submit" class="btn-primary flex-1">Terapkan</button>
                ${q || statusFilter ? `<a href="/mahasiswa/laporan" class="btn-secondary">Reset</a>` : ''}
            </div>
        </form>

        <div class="space-y-3">${rows}</div>
        ${pagination}
    </div>`;
}

export function renderReportDetail(opts: {
    user: UserRow;
    csrf: string;
    report: ReportRow;
    slaMap: SlaMap;
    photos: ReportPhotoRow[];
    logs: StatusLogRow[];
    comments: CommentRow[];
    rating: RatingRow | null;
    technicians: UserRow[];
}): string {
    const { user, csrf, report, slaMap, photos, logs, comments, rating, technicians } = opts;
    const late = isReportLate(report, slaMap);
    const initialPhotos = photos.filter((p) => p.tipe === 'awal');
    const proofPhotos = photos.filter((p) => p.tipe === 'bukti');
    const backUrl = user.peran === 'staf' ? '/staf/antrean' : user.peran === 'teknisi' ? '/teknisi/tugas' : '/mahasiswa/laporan';

    const renderPhotoGrid = (items: ReportPhotoRow[], label: string) =>
        items.length === 0
            ? ''
            : `<div class="pt-2 space-y-2">
                   <div class="text-xs font-semibold text-[#475569]">${label}</div>
                   <div class="grid grid-cols-2 gap-3">
                       ${items
                           .map(
                               (p) => `<a href="/foto/${p.id}" target="_blank" class="block rounded-xl overflow-hidden border border-[#E2E8F0]">
                                   <img src="/foto/${p.id}" alt="Foto laporan #${report.id}" class="w-full h-40 object-cover">
                               </a>`
                           )
                           .join('')}
                   </div>
               </div>`;

    const timelineHtml = logs
        .map(
            (l) => `<li class="ms-6">
                <span class="absolute -start-2.5 flex items-center justify-center w-5 h-5 rounded-full bg-[#2563EB] ring-4 ring-white text-white text-[10px] font-bold">✓</span>
                <div class="flex flex-wrap items-center gap-2">${statusBadge(l.ke_status)}<span class="text-xs text-[#475569]">${esc(formatWib(l.created_at))}</span></div>
                <p class="mt-1 text-sm text-[#0F172A]">${esc(l.catatan || '-')}</p>
                <p class="text-xs text-[#475569]">Oleh: ${esc(l.actor_nama)} (${esc(l.actor_peran)})</p>
            </li>`
        )
        .join('');

    const commentsHtml =
        comments.length === 0
            ? `<p class="text-sm text-[#475569]">Belum ada komentar pada laporan ini.</p>`
            : `<div class="space-y-3">
                   ${comments
                       .map(
                           (c) => `<div class="rounded-xl p-3.5 text-sm ${c.user_id === user.id ? 'bg-blue-50/90 border border-blue-200 ms-6' : 'bg-[#F8FAFC] border border-[#E2E8F0] me-6'}">
                               <div class="flex items-center justify-between gap-2 text-xs text-[#475569]">
                                   <span class="font-semibold text-[#0F172A]">${esc(c.author_nama)} (${esc(c.author_peran)})</span>
                                   <span>${esc(formatWib(c.created_at))}</span>
                               </div>
                               <p class="mt-1 text-[#0F172A] whitespace-pre-line">${esc(c.isi)}</p>
                           </div>`
                       )
                       .join('')}
               </div>`;

    const commentForm = canCommentReport(user, report)
        ? `<form method="POST" action="/laporan/${report.id}/komentar" class="pt-2 space-y-3">
               <input type="hidden" name="_csrf" value="${esc(csrf)}">
               <textarea name="isi" rows="2" required maxlength="1000" placeholder="Tulis pesan atau informasi tambahan..."
                         class="block w-full rounded-xl border-[#E2E8F0] bg-white/90 text-sm text-[#0F172A]"></textarea>
               <button type="submit" class="btn-primary">Kirim Komentar</button>
           </form>`
        : `<div class="rounded-xl bg-slate-100 border border-[#E2E8F0] p-3 text-xs text-[#475569]">Komentar ditutup karena laporan berstatus Ditolak atau sudah Selesai lebih dari 3 hari.</div>`;

    let actionPanels = '';
    if (user.peran === 'staf') {
        if (canAssignReport(user, report)) {
            actionPanels += `<div class="glass-card p-6 space-y-4">
                <h2 class="text-base font-bold text-[#0F172A]">${report.status === 'Baru' ? 'Tetapkan Prioritas & Tugaskan Teknisi' : 'Ganti Teknisi / Ubah Prioritas'}</h2>
                <form method="POST" action="/staf/laporan/${report.id}/tugaskan" class="space-y-4">
                    <input type="hidden" name="_csrf" value="${esc(csrf)}">
                    <div>
                        <label for="prioritas" class="block text-sm font-medium text-[#0F172A]">Prioritas</label>
                        <select id="prioritas" name="prioritas" required class="mt-1 input-field">
                            ${PRIORITIES.map((p) => `<option value="${p}" ${(report.prioritas ?? report.prioritas_usulan) === p ? 'selected' : ''}>${p.toUpperCase()} (SLA ${slaMap[p]} jam)</option>`).join('')}
                        </select>
                    </div>
                    <div>
                        <label for="teknisi_id" class="block text-sm font-medium text-[#0F172A]">Teknisi</label>
                        <select id="teknisi_id" name="teknisi_id" required class="mt-1 input-field">
                            <option value="">-- Pilih teknisi aktif --</option>
                            ${technicians.map((t) => `<option value="${t.id}" ${report.teknisi_id === t.id ? 'selected' : ''}>${esc(t.nama)}</option>`).join('')}
                        </select>
                    </div>
                    <div>
                        <label for="catatan" class="block text-sm font-medium text-[#0F172A]">Catatan (Opsional)</label>
                        <input id="catatan" type="text" name="catatan" maxlength="500" class="mt-1 input-field">
                    </div>
                    <button type="submit" class="w-full btn-primary">Simpan Penugasan</button>
                </form>
            </div>`;
        }
        if (canRejectReport(user, report)) {
            actionPanels += `<div class="glass-card p-6 space-y-4 border-red-200/80">
                <h2 class="text-base font-bold text-red-700">Tolak Laporan</h2>
                <form method="POST" action="/staf/laporan/${report.id}/tolak" onsubmit="return confirm('Yakin menolak laporan ini?');" class="space-y-4">
                    <input type="hidden" name="_csrf" value="${esc(csrf)}">
                    <textarea name="alasan_ditolak" rows="2" required minlength="5" maxlength="500" placeholder="Alasan penolakan wajib..." class="block w-full rounded-xl border-[#E2E8F0] bg-white/90 text-sm"></textarea>
                    <button type="submit" class="w-full min-h-[44px] px-5 rounded-full bg-red-600 text-white text-sm font-semibold hover:bg-red-700 transition">Tolak Laporan</button>
                </form>
            </div>`;
        }
    } else if (user.peran === 'teknisi') {
        if (canProcessReport(user, report)) {
            actionPanels += `<div class="glass-card p-6 space-y-3">
                <h2 class="text-base font-bold text-[#0F172A]">Mulai Penanganan</h2>
                <form method="POST" action="/teknisi/laporan/${report.id}/proses">
                    <input type="hidden" name="_csrf" value="${esc(csrf)}">
                    <button type="submit" class="w-full btn-primary">Mulai Kerjakan</button>
                </form>
            </div>`;
        }
        if (canCompleteReport(user, report)) {
            actionPanels += `<div class="glass-card p-6 space-y-4">
                <h2 class="text-base font-bold text-[#0F172A]">Selesaikan Tugas</h2>
                <form method="POST" action="/teknisi/laporan/${report.id}/selesai" enctype="multipart/form-data" onsubmit="return confirm('Tandai laporan ini sebagai Selesai?');" class="space-y-4">
                    <input type="hidden" name="_csrf" value="${esc(csrf)}">
                    <div>
                        <label for="catatan_selesai" class="block text-sm font-medium text-[#0F172A]">Catatan Penyelesaian *</label>
                        <textarea id="catatan_selesai" name="catatan" rows="3" required minlength="5" maxlength="1000" class="mt-1 block w-full rounded-xl border-[#E2E8F0] bg-white/90 text-sm"></textarea>
                    </div>
                    <div>
                        <label for="proof_photos" class="block text-sm font-medium text-[#0F172A]">Foto Bukti (Wajib min 1, maks 2 JPG/PNG) *</label>
                        <input id="proof_photos" type="file" name="photos" accept="image/jpeg,image/png" multiple required class="mt-1.5 block w-full text-sm text-[#475569] file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-[#2563EB]">
                    </div>
                    <button type="submit" class="w-full min-h-[44px] px-5 rounded-full bg-emerald-600 text-white text-sm font-semibold hover:bg-emerald-700 transition">Selesaikan Laporan</button>
                </form>
            </div>`;
        }
    } else if (user.peran === 'mahasiswa' && report.user_id === user.id && report.status === 'Selesai') {
        actionPanels += `<div class="glass-card p-6 space-y-4">
            <h2 class="text-base font-bold text-[#0F172A]">Penilaian Layanan</h2>
            ${
                rating
                    ? `<div class="rounded-xl bg-amber-50 border border-amber-200 p-4 space-y-1">
                           <div class="text-sm font-bold text-amber-800">Rating Anda: ${rating.skor} / 5</div>
                           ${rating.ulasan ? `<p class="text-xs text-amber-900">"${esc(rating.ulasan)}"</p>` : ''}
                       </div>`
                    : canRateReport(user, report, false)
                    ? `<form method="POST" action="/mahasiswa/laporan/${report.id}/rating" class="space-y-3">
                           <input type="hidden" name="_csrf" value="${esc(csrf)}">
                           <select name="skor" required class="input-field">
                               <option value="5">5 - Sangat Puas</option><option value="4">4 - Puas</option>
                               <option value="3">3 - Cukup</option><option value="2">2 - Kurang</option><option value="1">1 - Sangat Kurang</option>
                           </select>
                           <textarea name="ulasan" rows="2" maxlength="500" placeholder="Ulasan (opsional)..." class="block w-full rounded-xl border-[#E2E8F0] bg-white/90 text-sm"></textarea>
                           <button type="submit" class="w-full btn-primary">Kirim Rating</button>
                       </form>`
                    : ''
            }
        </div>`;

        actionPanels += `<div class="glass-card p-6 space-y-3">
            <h2 class="text-base font-bold text-[#0F172A]">Masalah Masih Terjadi?</h2>
            ${
                canReopenReport(user, report)
                    ? `<p class="text-xs text-[#475569]">Maksimal 3 hari setelah selesai dan maksimal 2 kali (sisa: ${2 - report.reopen_count}x).</p>
                       <form method="POST" action="/mahasiswa/laporan/${report.id}/reopen" class="space-y-3">
                           <input type="hidden" name="_csrf" value="${esc(csrf)}">
                           <input type="text" name="catatan" placeholder="Alasan buka ulang (opsional)..." maxlength="500" class="input-field">
                           <button type="submit" class="w-full btn-secondary border-amber-300 text-amber-800 hover:bg-amber-50">Buka Ulang Laporan</button>
                       </form>`
                    : `<p class="text-xs text-[#475569]">Batas waktu buka ulang (3 hari) atau batas maksimal (2 kali) telah terlewati. <a href="/mahasiswa/lapor" class="font-semibold text-[#2563EB] hover:underline">Buat laporan baru</a>.</p>`
            }
        </div>`;
    }

    return `<div class="space-y-6">
        <div class="glass-card p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-sm font-bold text-[#2563EB]">Laporan #${report.id}</span>
                    ${statusBadge(report.status)}
                    ${priorityBadge(report.prioritas ?? report.prioritas_usulan)}
                    ${late ? lateBadge() : ''}
                </div>
                <h1 class="text-lg font-bold text-[#0F172A]">${esc(report.gedung)} - ${esc(report.ruang)} · ${esc(report.category_nama)}</h1>
                <p class="text-xs text-[#475569]">Dilaporkan oleh <span class="font-semibold">${esc(report.reporter_nama)}</span> · ${esc(formatWib(report.created_at))}${report.technician_nama ? ` · Teknisi: <span class="font-semibold">${esc(report.technician_nama)}</span>` : ''}</p>
            </div>
            <a href="${backUrl}" class="btn-secondary shrink-0">Kembali</a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 space-y-6">
                <div class="glass-card p-6 space-y-4">
                    <h2 class="text-base font-bold text-[#0F172A]">Detail Kerusakan</h2>
                    <p class="text-sm text-[#0F172A] leading-relaxed whitespace-pre-line">${esc(report.deskripsi)}</p>
                    ${report.status === 'Ditolak' && report.alasan_ditolak ? `<div class="rounded-xl bg-slate-100 border border-slate-300 p-4 text-sm"><div class="font-bold text-xs uppercase text-slate-600">Alasan Penolakan</div><p class="mt-1">${esc(report.alasan_ditolak)}</p></div>` : ''}
                    ${renderPhotoGrid(initialPhotos, 'Foto Awal Pelapor')}
                    ${renderPhotoGrid(proofPhotos, 'Foto Bukti Penyelesaian')}
                </div>
                <div class="glass-card p-6">
                    <h2 class="text-base font-bold text-[#0F172A]">Garis Waktu Status</h2>
                    <ol class="mt-4 relative border-s border-[#E2E8F0] ms-3 space-y-5">${timelineHtml}</ol>
                </div>
                <div class="glass-card p-6 space-y-4">
                    <h2 class="text-base font-bold text-[#0F172A]">Diskusi &amp; Komentar</h2>
                    ${commentsHtml}
                    ${commentForm}
                </div>
            </div>
            <div class="lg:col-span-5 space-y-6">${actionPanels}</div>
        </div>
    </div>`;
}

export function renderStafDashboard(opts: {
    kpis: {
        total: number;
        baru: number;
        ditugaskan: number;
        diproses: number;
        terlambat: number;
        selesaiBulanIni: number;
        rataJam: number | null;
        rataRating: number | null;
        teknisiAktif: number;
    };
    chartCategory: { labels: string[]; values: number[] };
    chartBuilding: { labels: string[]; values: number[] };
    chartWeekly: { labels: string[]; values: number[] };
    lateReports: ReportRow[];
    latestReports: ReportRow[];
}): { html: string; scripts: string } {
    const { kpis, chartCategory, chartBuilding, chartWeekly, lateReports, latestReports } = opts;

    const html = `<div class="space-y-6">
        <div class="glass-hero p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-widest text-blue-100">Ringkasan Operasional</p>
                <h1 class="mt-1 text-2xl font-bold">Dashboard Sarpras Kampus</h1>
                <p class="mt-1 text-sm text-blue-100">Pantau antrean laporan, batas SLA, kinerja teknisi, dan kepuasan pelapor.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="/staf/antrean" class="min-h-[44px] px-5 inline-flex items-center justify-center rounded-full bg-white text-[#2563EB] text-sm font-semibold hover:bg-blue-50 transition">Buka Antrean (${kpis.baru + kpis.ditugaskan + kpis.diproses})</a>
                <a href="/staf/sla" class="min-h-[44px] px-5 inline-flex items-center justify-center rounded-full border border-white/60 text-white text-sm font-semibold hover:bg-white/10 transition">Atur SLA</a>
            </div>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-3 xl:grid-cols-6 gap-4">
            <div class="kpi-card-blue p-4"><div class="text-xs font-medium text-[#475569]">Laporan Baru</div><div class="mt-2 text-2xl font-bold text-[#2563EB]">${kpis.baru}</div><div class="mt-1 text-[11px] text-[#475569]">Menunggu verifikasi</div></div>
            <div class="kpi-card-indigo p-4"><div class="text-xs font-medium text-[#475569]">Sedang Ditangani</div><div class="mt-2 text-2xl font-bold text-indigo-600">${kpis.ditugaskan + kpis.diproses}</div><div class="mt-1 text-[11px] text-[#475569]">${kpis.ditugaskan} ditugaskan · ${kpis.diproses} diproses</div></div>
            <div class="${kpis.terlambat > 0 ? 'kpi-card-red' : 'glass-card'} p-4"><div class="text-xs font-medium ${kpis.terlambat > 0 ? 'text-red-700' : 'text-[#475569]'}">Terlambat SLA</div><div class="mt-2 text-2xl font-bold text-red-600">${kpis.terlambat}</div><div class="mt-1 text-[11px] text-[#475569]">Dihitung real-time</div></div>
            <div class="kpi-card-emerald p-4"><div class="text-xs font-medium text-[#475569]">Selesai Bulan Ini</div><div class="mt-2 text-2xl font-bold text-emerald-600">${kpis.selesaiBulanIni}</div><div class="mt-1 text-[11px] text-[#475569]">Total ${kpis.total} laporan</div></div>
            <div class="glass-card p-4"><div class="text-xs font-medium text-[#475569]">Rata-rata Selesai</div><div class="mt-2 text-2xl font-bold text-[#0F172A]">${kpis.rataJam !== null ? `${kpis.rataJam} jam` : '—'}</div><div class="mt-1 text-[11px] text-[#475569]">Sejak ditugaskan</div></div>
            <div class="kpi-card-amber p-4"><div class="text-xs font-medium text-[#475569]">Rata-rata Rating</div><div class="mt-2 text-2xl font-bold text-amber-600">${kpis.rataRating !== null ? `${kpis.rataRating} / 5` : '—'}</div><div class="mt-1 text-[11px] text-[#475569]">${kpis.teknisiAktif} teknisi aktif</div></div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="glass-card p-5"><h2 class="text-sm font-bold">Laporan per Kategori</h2><div class="mt-4 h-60"><canvas id="chartByCategory"></canvas></div></div>
            <div class="glass-card p-5"><h2 class="text-sm font-bold">Laporan per Gedung</h2><div class="mt-4 h-60"><canvas id="chartByBuilding"></canvas></div></div>
            <div class="glass-card p-5"><h2 class="text-sm font-bold">Tren Mingguan (6 Minggu)</h2><div class="mt-4 h-60"><canvas id="chartWeekly"></canvas></div></div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="glass-card p-5">
                <div class="flex items-center justify-between"><h2 class="text-base font-bold">Perlu Perhatian (Terlambat SLA)</h2>${lateBadge()}</div>
                ${
                    lateReports.length === 0
                        ? `<div class="mt-4 rounded-xl bg-[#F8FAFC] p-5 text-center text-sm text-[#475569]">Tidak ada laporan terlambat saat ini.</div>`
                        : `<div class="mt-4 divide-y divide-[#E2E8F0]">${lateReports
                              .map(
                                  (r) => `<a href="/laporan/${r.id}" class="block py-3 bg-red-50/40 -mx-2 px-2 rounded-lg hover:bg-red-50">
                                      <div class="flex items-center gap-2"><span class="text-xs font-bold">#${r.id}</span>${statusBadge(r.status)}${priorityBadge(r.prioritas)}</div>
                                      <p class="mt-1 text-sm truncate">${esc(r.deskripsi)}</p>
                                      <p class="text-xs text-[#475569]">${esc(r.gedung)} - ${esc(r.ruang)} · Teknisi: ${esc(r.technician_nama ?? '-')}</p>
                                  </a>`
                              )
                              .join('')}</div>`
                }
            </div>
            <div class="glass-card p-5">
                <div class="flex items-center justify-between"><h2 class="text-base font-bold">Laporan Terbaru</h2><a href="/staf/antrean" class="text-xs font-semibold text-[#2563EB] hover:underline">Lihat semua</a></div>
                <div class="mt-4 divide-y divide-[#E2E8F0]">
                    ${latestReports
                        .map(
                            (r) => `<a href="/laporan/${r.id}" class="block py-3 hover:bg-blue-50/30 -mx-2 px-2 rounded-lg">
                                <div class="flex items-center gap-2"><span class="text-xs font-bold">#${r.id}</span>${statusBadge(r.status)}<span class="text-xs text-[#475569]">${esc(r.category_nama)}</span></div>
                                <p class="mt-1 text-sm truncate">${esc(r.deskripsi)}</p>
                                <p class="text-xs text-[#475569]">${esc(r.gedung)} - ${esc(r.ruang)} · ${esc(formatWib(r.created_at))}</p>
                            </a>`
                        )
                        .join('')}
                </div>
            </div>
        </div>
    </div>`;

    const scripts = `<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        if (typeof Chart === 'undefined') return;
        const cat = ${JSON.stringify(chartCategory)};
        const bld = ${JSON.stringify(chartBuilding)};
        const week = ${JSON.stringify(chartWeekly)};
        new Chart(document.getElementById('chartByCategory'), { type: 'bar', data: { labels: cat.labels, datasets: [{ label: 'Laporan', data: cat.values, backgroundColor: '#2563EB', borderRadius: 6 }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
        new Chart(document.getElementById('chartByBuilding'), { type: 'bar', data: { labels: bld.labels, datasets: [{ label: 'Laporan', data: bld.values, backgroundColor: '#3B82F6', borderRadius: 6 }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
        new Chart(document.getElementById('chartWeekly'), { type: 'line', data: { labels: week.labels, datasets: [{ label: 'Laporan Masuk', data: week.values, borderColor: '#2563EB', backgroundColor: 'rgba(37,99,235,0.12)', fill: true, tension: 0.3 }] }, options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });
    });
    </script>`;

    return { html, scripts };
}

export function renderStafQueue(opts: {
    reports: ReportRow[];
    slaMap: SlaMap;
    categories: CategoryRow[];
    buildings: string[];
    filters: { q: string; status: string; prioritas: string; category_id: string; gedung: string; terlambat: boolean };
    page: number;
    totalPages: number;
}): string {
    const { reports, slaMap, categories, buildings, filters, page, totalPages } = opts;

    const rows =
        reports.length === 0
            ? `<div class="p-8 text-center text-sm text-[#475569]">Tidak ada laporan yang cocok dengan filter saat ini.</div>`
            : `<div class="overflow-x-auto"><table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
                <thead class="bg-slate-50/80 text-xs uppercase text-[#475569]">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">ID &amp; Status</th>
                        <th class="px-4 py-3 text-left font-semibold">Lokasi &amp; Kategori</th>
                        <th class="px-4 py-3 text-left font-semibold">Ringkasan</th>
                        <th class="px-4 py-3 text-left font-semibold">Prioritas</th>
                        <th class="px-4 py-3 text-left font-semibold">Teknisi</th>
                        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E2E8F0]">
                    ${reports
                        .map((r) => {
                            const late = isReportLate(r, slaMap);
                            return `<tr class="${late ? 'bg-red-50/60' : 'hover:bg-blue-50/30'}">
                                <td class="px-4 py-3 whitespace-nowrap"><div class="flex items-center gap-2"><span class="font-bold">#${r.id}</span>${statusBadge(r.status)}</div>${late ? `<div class="mt-1">${lateBadge()}</div>` : ''}</td>
                                <td class="px-4 py-3"><div class="font-medium">${esc(r.gedung)} - ${esc(r.ruang)}</div><div class="text-xs text-[#475569]">${esc(r.category_nama)}</div></td>
                                <td class="px-4 py-3 max-w-xs"><div class="truncate">${esc(r.deskripsi)}</div><div class="text-xs text-[#475569]">${esc(r.reporter_nama)} · ${esc(formatWib(r.created_at))}</div></td>
                                <td class="px-4 py-3 whitespace-nowrap">${priorityBadge(r.prioritas ?? r.prioritas_usulan)}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-xs">${esc(r.technician_nama ?? '-')}</td>
                                <td class="px-4 py-3 whitespace-nowrap text-right"><a href="/laporan/${r.id}" class="btn-primary text-xs px-4">Detail</a></td>
                            </tr>`;
                        })
                        .join('')}
                </tbody>
            </table></div>`;

    return `<div class="space-y-6">
        <div class="glass-hero p-6"><h1 class="text-2xl font-bold">Antrean Laporan</h1><p class="mt-1 text-sm text-blue-100">Verifikasi laporan baru, tetapkan prioritas, dan tugaskan teknisi.</p></div>

        <form method="GET" action="/staf/antrean" class="glass-card p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
            <input type="text" name="q" value="${esc(filters.q)}" placeholder="Cari pelapor/ruang/deskripsi..." class="input-field lg:col-span-2">
            <select name="status" class="input-field"><option value="">Semua Status</option>${STATUSES.map((s) => `<option value="${s}" ${filters.status === s ? 'selected' : ''}>${s}</option>`).join('')}</select>
            <select name="prioritas" class="input-field"><option value="">Semua Prioritas</option>${PRIORITIES.map((p) => `<option value="${p}" ${filters.prioritas === p ? 'selected' : ''}>${p.toUpperCase()}</option>`).join('')}</select>
            <select name="category_id" class="input-field"><option value="">Semua Kategori</option>${categories.map((c) => `<option value="${c.id}" ${filters.category_id === String(c.id) ? 'selected' : ''}>${esc(c.nama)}</option>`).join('')}</select>
            <select name="gedung" class="input-field"><option value="">Semua Gedung</option>${buildings.map((b) => `<option value="${esc(b)}" ${filters.gedung === b ? 'selected' : ''}>${esc(b)}</option>`).join('')}</select>
            <div class="lg:col-span-6 flex flex-wrap items-center justify-between gap-3 pt-1">
                <label class="inline-flex items-center gap-2 min-h-[44px] cursor-pointer text-sm">
                    <input type="checkbox" name="terlambat" value="1" ${filters.terlambat ? 'checked' : ''} class="rounded border-[#E2E8F0] text-red-600">
                    <span>Hanya tampilkan yang <strong>Terlambat SLA</strong></span>
                </label>
                <div class="flex gap-2">
                    <button type="submit" class="btn-primary">Filter</button>
                    <a href="/staf/antrean" class="btn-secondary">Reset</a>
                </div>
            </div>
        </form>

        <div class="glass-card overflow-hidden">${rows}</div>
        ${renderPagination('/staf/antrean', page, totalPages, { ...filters, terlambat: filters.terlambat ? '1' : '' })}
    </div>`;
}

export function renderStafUsers(users: UserRow[], currentUserId: number, csrf: string): string {
    return `<div class="space-y-6">
        <div class="glass-hero p-6"><h1 class="text-2xl font-bold">Kelola Pengguna</h1></div>
        <div class="glass-card p-6">
            <h2 class="text-base font-bold">Tambah Pengguna Baru</h2>
            <form method="POST" action="/staf/pengguna" class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <input type="hidden" name="_csrf" value="${esc(csrf)}">
                <input type="text" name="nama" placeholder="Nama lengkap" required class="input-field">
                <input type="email" name="email" placeholder="Email" required class="input-field">
                <select name="peran" required class="input-field">${ROLES.map((r) => `<option value="${r}">${r.toUpperCase()}</option>`).join('')}</select>
                <input type="password" name="password" placeholder="Kata sandi (min 8)" required minlength="8" class="input-field">
                <button type="submit" class="btn-primary">Tambah Akun</button>
            </form>
        </div>
        <div class="glass-card overflow-hidden"><div class="overflow-x-auto"><table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
            <thead class="bg-slate-50/80 text-xs uppercase text-[#475569]"><tr><th class="px-4 py-3 text-left">Nama &amp; Email</th><th class="px-4 py-3 text-left">Peran</th><th class="px-4 py-3 text-left">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
            <tbody class="divide-y divide-[#E2E8F0]">
                ${users
                    .map(
                        (u) => `<tr>
                            <td class="px-4 py-3"><div class="font-semibold">${esc(u.nama)}</div><div class="text-xs text-[#475569]">${esc(u.email)}</div></td>
                            <td class="px-4 py-3 capitalize font-medium">${esc(u.peran)}</td>
                            <td class="px-4 py-3"><span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold ${u.aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200 text-slate-700'}">${u.aktif ? 'Aktif' : 'Nonaktif'}</span></td>
                            <td class="px-4 py-3 text-right"><div class="inline-flex flex-wrap justify-end gap-2">
                                <form method="POST" action="/staf/pengguna/${u.id}/reset-password" onsubmit="return confirm('Atur ulang password sementara?');">
                                    <input type="hidden" name="_csrf" value="${esc(csrf)}">
                                    <button type="submit" class="min-h-[44px] px-3 rounded-full border border-[#E2E8F0] bg-white text-xs font-semibold hover:bg-slate-50">Reset Password</button>
                                </form>
                                ${
                                    u.id !== currentUserId
                                        ? `<form method="POST" action="/staf/pengguna/${u.id}/toggle" onsubmit="return confirm('${u.aktif ? 'Nonaktifkan' : 'Aktifkan'} akun ini?');">
                                               <input type="hidden" name="_csrf" value="${esc(csrf)}">
                                               <button type="submit" class="min-h-[44px] px-3 rounded-full text-xs font-semibold ${u.aktif ? 'bg-red-50 text-red-700 hover:bg-red-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100'}">${u.aktif ? 'Nonaktifkan' : 'Aktifkan'}</button>
                                           </form>`
                                        : ''
                                }
                            </div></td>
                        </tr>`
                    )
                    .join('')}
            </tbody>
        </table></div></div>
    </div>`;
}

export function renderStafLocations(locations: LocationRow[], csrf: string): string {
    return `<div class="space-y-6">
        <div class="glass-hero p-6"><h1 class="text-2xl font-bold">Kelola Lokasi</h1></div>
        <div class="glass-card p-6">
            <h2 class="text-base font-bold">Tambah Lokasi Baru</h2>
            <form method="POST" action="/staf/lokasi" class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
                <input type="hidden" name="_csrf" value="${esc(csrf)}">
                <input type="text" name="gedung" placeholder="Nama gedung" required class="input-field">
                <input type="text" name="ruang" placeholder="Nama ruang" required class="input-field">
                <button type="submit" class="btn-primary">Tambah Lokasi</button>
            </form>
        </div>
        <div class="glass-card overflow-hidden"><table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
            <thead class="bg-slate-50/80 text-xs uppercase text-[#475569]"><tr><th class="px-4 py-3 text-left">Gedung</th><th class="px-4 py-3 text-left">Ruang</th><th class="px-4 py-3 text-left">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
            <tbody class="divide-y divide-[#E2E8F0]">
                ${locations
                    .map(
                        (l) => `<tr>
                            <td class="px-4 py-3 font-medium">${esc(l.gedung)}</td>
                            <td class="px-4 py-3">${esc(l.ruang)}</td>
                            <td class="px-4 py-3"><span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold ${l.aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200 text-slate-700'}">${l.aktif ? 'Aktif' : 'Nonaktif'}</span></td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="/staf/lokasi/${l.id}/toggle"><input type="hidden" name="_csrf" value="${esc(csrf)}">
                                    <button type="submit" class="min-h-[44px] px-4 rounded-full text-xs font-semibold ${l.aktif ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700'}">${l.aktif ? 'Nonaktifkan' : 'Aktifkan'}</button>
                                </form>
                            </td>
                        </tr>`
                    )
                    .join('')}
            </tbody>
        </table></div>
    </div>`;
}

export function renderStafCategories(categories: CategoryRow[], csrf: string): string {
    return `<div class="space-y-6">
        <div class="glass-hero p-6"><h1 class="text-2xl font-bold">Kelola Kategori</h1></div>
        <div class="glass-card p-6">
            <h2 class="text-base font-bold">Tambah Kategori Baru</h2>
            <form method="POST" action="/staf/kategori" class="mt-4 flex flex-col sm:flex-row gap-3">
                <input type="hidden" name="_csrf" value="${esc(csrf)}">
                <input type="text" name="nama" placeholder="Nama kategori" required class="input-field flex-1">
                <button type="submit" class="btn-primary">Tambah Kategori</button>
            </form>
        </div>
        <div class="glass-card overflow-hidden"><table class="min-w-full divide-y divide-[#E2E8F0] text-sm">
            <thead class="bg-slate-50/80 text-xs uppercase text-[#475569]"><tr><th class="px-4 py-3 text-left">Nama Kategori</th><th class="px-4 py-3 text-left">Status</th><th class="px-4 py-3 text-right">Aksi</th></tr></thead>
            <tbody class="divide-y divide-[#E2E8F0]">
                ${categories
                    .map(
                        (c) => `<tr>
                            <td class="px-4 py-3 font-medium">${esc(c.nama)}</td>
                            <td class="px-4 py-3"><span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-semibold ${c.aktif ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200 text-slate-700'}">${c.aktif ? 'Aktif' : 'Nonaktif'}</span></td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="/staf/kategori/${c.id}/toggle"><input type="hidden" name="_csrf" value="${esc(csrf)}">
                                    <button type="submit" class="min-h-[44px] px-4 rounded-full text-xs font-semibold ${c.aktif ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700'}">${c.aktif ? 'Nonaktifkan' : 'Aktifkan'}</button>
                                </form>
                            </td>
                        </tr>`
                    )
                    .join('')}
            </tbody>
        </table></div>
    </div>`;
}

export function renderStafSla(settings: SlaSettingRow[], csrf: string): string {
    return `<div class="max-w-2xl space-y-6">
        <div class="glass-hero p-6"><h1 class="text-2xl font-bold">Batas Waktu Penanganan (SLA)</h1></div>
        <form method="POST" action="/staf/sla" class="glass-card p-6 space-y-4">
            <input type="hidden" name="_csrf" value="${esc(csrf)}">
            ${settings
                .map(
                    (s) => `<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-[#E2E8F0] last:border-b-0">
                        <div><label for="sla_${s.prioritas}" class="text-sm font-bold capitalize">Prioritas ${esc(s.prioritas)}</label><p class="text-xs text-[#475569]">Batas jam sejak ditugaskan</p></div>
                        <div class="flex items-center gap-2"><input id="sla_${s.prioritas}" type="number" min="1" max="720" required name="batas_jam_${s.prioritas}" value="${s.batas_jam}" class="input-field w-28 text-center font-bold"><span class="text-sm text-[#475569]">jam</span></div>
                    </div>`
                )
                .join('')}
            <div class="pt-2"><button type="submit" class="btn-primary">Simpan Batas SLA</button></div>
        </form>
    </div>`;
}

export function renderTeknisiTasks(
    tasks: ReportRow[],
    slaMap: SlaMap,
    summary: { ditugaskan: number; diproses: number; terlambat: number; selesai: number }
): string {
    return `<div class="space-y-6">
        <div class="glass-hero p-6"><p class="text-xs font-semibold uppercase tracking-widest text-blue-100">Panel Teknisi</p><h1 class="mt-1 text-2xl font-bold">Tugas Saya</h1><p class="mt-1 text-sm text-blue-100">Diurutkan dari tugas paling mendesak.</p></div>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            <div class="kpi-card-indigo p-4"><div class="text-xs text-[#475569]">Ditugaskan</div><div class="mt-1 text-2xl font-bold text-indigo-600">${summary.ditugaskan}</div></div>
            <div class="kpi-card-amber p-4"><div class="text-xs text-[#475569]">Diproses</div><div class="mt-1 text-2xl font-bold text-amber-600">${summary.diproses}</div></div>
            <div class="${summary.terlambat > 0 ? 'kpi-card-red' : 'glass-card'} p-4"><div class="text-xs text-[#475569]">Terlambat</div><div class="mt-1 text-2xl font-bold text-red-600">${summary.terlambat}</div></div>
            <div class="kpi-card-emerald p-4"><div class="text-xs text-[#475569]">Selesai</div><div class="mt-1 text-2xl font-bold text-emerald-600">${summary.selesai}</div></div>
        </div>
        ${
            tasks.length === 0
                ? `<div class="glass-card p-8 text-center text-sm text-[#475569]">Belum ada tugas aktif yang ditugaskan kepada Anda saat ini.</div>`
                : `<div class="space-y-3">${tasks
                      .map((t) => {
                          const late = isReportLate(t, slaMap);
                          return `<a href="/laporan/${t.id}" class="block glass-card ${late ? 'border-red-300 bg-red-50/40' : ''} p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 hover:border-[#2563EB]/40 transition">
                              <div class="space-y-1.5 min-w-0">
                                  <div class="flex flex-wrap items-center gap-2"><span class="text-xs font-bold">#${t.id}</span>${statusBadge(t.status)}${priorityBadge(t.prioritas)}${late ? lateBadge() : ''}</div>
                                  <p class="text-sm font-medium">${esc(t.deskripsi)}</p>
                                  <p class="text-xs text-[#475569]">${esc(t.gedung)} - ${esc(t.ruang)} · ${esc(t.category_nama)} · Ditugaskan ${esc(formatWib(t.ditugaskan_at))}</p>
                              </div>
                              <span class="btn-primary shrink-0">Buka Tugas</span>
                          </a>`;
                      })
                      .join('')}</div>`
        }
    </div>`;
}

export function renderNotificationsPage(notifications: NotificationRow[], csrf: string): string {
    return `<div class="space-y-6">
        <div class="glass-hero p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div><h1 class="text-2xl font-bold">Notifikasi</h1><p class="mt-1 text-sm text-blue-100">Pembaruan status laporan, penugasan, dan komentar.</p></div>
            <form method="POST" action="/notifikasi/baca-semua"><input type="hidden" name="_csrf" value="${esc(csrf)}"><button type="submit" class="min-h-[44px] px-5 rounded-full bg-white text-[#2563EB] text-sm font-semibold hover:bg-blue-50 transition">Tandai Semua Dibaca</button></form>
        </div>
        <div class="glass-card divide-y divide-[#E2E8F0]">
            ${
                notifications.length === 0
                    ? `<div class="p-8 text-center text-sm text-[#475569]">Belum ada notifikasi untuk Anda.</div>`
                    : notifications
                          .map(
                              (n) => `<form method="POST" action="/notifikasi/${n.id}/baca">
                                  <input type="hidden" name="_csrf" value="${esc(csrf)}">
                                  <button type="submit" class="w-full text-left p-4 sm:p-5 flex items-start justify-between gap-3 hover:bg-blue-50/40 transition ${!n.dibaca_at ? 'bg-blue-50/60' : ''}">
                                      <div class="space-y-1">
                                          <div class="flex items-center gap-2">${!n.dibaca_at ? '<span class="w-2.5 h-2.5 rounded-full bg-[#2563EB] shrink-0"></span>' : ''}<span class="text-sm font-medium">${esc(n.pesan)}</span></div>
                                          <div class="text-xs text-[#475569]">${esc(formatWib(n.created_at))}</div>
                                      </div>
                                      <span class="text-xs font-semibold text-[#2563EB] shrink-0">Buka</span>
                                  </button>
                              </form>`
                          )
                          .join('')
            }
        </div>
    </div>`;
}

function renderPagination(basePath: string, page: number, totalPages: number, params: Record<string, string>): string {
    if (totalPages <= 1) return '';
    const qs = (p: number) => {
        const sp = new URLSearchParams();
        for (const [k, v] of Object.entries(params)) {
            if (v) sp.set(k, v);
        }
        sp.set('page', String(p));
        return `${basePath}?${sp.toString()}`;
    };
    return `<div class="flex items-center justify-between pt-2 text-xs text-[#475569]">
        <span>Halaman ${page} dari ${totalPages}</span>
        <div class="flex gap-2">
            ${page > 1 ? `<a href="${qs(page - 1)}" class="btn-secondary px-4 text-xs">Sebelumnya</a>` : ''}
            ${page < totalPages ? `<a href="${qs(page + 1)}" class="btn-secondary px-4 text-xs">Berikutnya</a>` : ''}
        </div>
    </div>`;
}
