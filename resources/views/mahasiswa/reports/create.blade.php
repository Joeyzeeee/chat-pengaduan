<x-app-layout title="Buat Laporan">
    <div class="max-w-3xl mx-auto space-y-6" x-data="reportWizard()">
        <div class="glass-hero p-6">
            <p class="text-xs font-semibold uppercase tracking-widest text-blue-100">Pelaporan 3 Langkah</p>
            <h1 class="mt-1 text-2xl font-bold">Buat Laporan Kerusakan</h1>
            <p class="mt-1 text-sm text-blue-100">Lengkapi lokasi, detail kerusakan, dan foto pendukung agar teknisi cepat menangani.</p>

            {{-- Stepper Indicator --}}
            <div class="mt-5 grid grid-cols-3 gap-2">
                <div class="rounded-xl px-3 py-2 text-xs font-semibold flex items-center gap-2 transition"
                     :class="step >= 1 ? 'bg-white text-[#2563EB]' : 'bg-white/15 text-blue-100'">
                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[11px] font-bold"
                          :class="step >= 1 ? 'bg-[#2563EB] text-white' : 'bg-white/20'">1</span>
                    <span class="truncate">Lokasi & Kategori</span>
                </div>
                <div class="rounded-xl px-3 py-2 text-xs font-semibold flex items-center gap-2 transition"
                     :class="step >= 2 ? 'bg-white text-[#2563EB]' : 'bg-white/15 text-blue-100'">
                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[11px] font-bold"
                          :class="step >= 2 ? 'bg-[#2563EB] text-white' : 'bg-white/20'">2</span>
                    <span class="truncate">Detail & Foto</span>
                </div>
                <div class="rounded-xl px-3 py-2 text-xs font-semibold flex items-center gap-2 transition"
                     :class="step >= 3 ? 'bg-white text-[#2563EB]' : 'bg-white/15 text-blue-100'">
                    <span class="w-5 h-5 rounded-full flex items-center justify-center text-[11px] font-bold"
                          :class="step >= 3 ? 'bg-[#2563EB] text-white' : 'bg-white/20'">3</span>
                    <span class="truncate">Tinjau & Kirim</span>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="glass-card border-red-200 bg-red-50/90 p-4 text-sm text-red-800 space-y-1" role="alert">
                <div class="font-semibold">Mohon periksa kembali isian Anda:</div>
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('mahasiswa.reports.store') }}" enctype="multipart/form-data"
              @submit="submitting = true" class="glass-card p-6 space-y-6">
            @csrf

            {{-- STEP 1: Lokasi & Kategori --}}
            <div x-show="step === 1" class="space-y-5">
                <h2 class="text-lg font-bold text-[#0F172A]">Langkah 1: Pilih Lokasi dan Kategori</h2>

                <div>
                    <label for="location_id" class="block text-sm font-medium text-[#0F172A]">Gedung & Ruang <span class="text-red-600">*</span></label>
                    <select id="location_id" name="location_id" x-model="locationId" @change="fetchSimilar()" required class="mt-1 input-field">
                        <option value="">-- Pilih gedung dan ruang --</option>
                        @foreach ($locations as $loc)
                            <option value="{{ $loc->id }}" @selected(old('location_id') == $loc->id)>{{ $loc->gedung }} — {{ $loc->ruang }}</option>
                        @endforeach
                    </select>
                    @error('location_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="category_id" class="block text-sm font-medium text-[#0F172A]">Kategori Kerusakan <span class="text-red-600">*</span></label>
                    <select id="category_id" name="category_id" x-model="categoryId" @change="fetchSimilar()" required class="mt-1 input-field">
                        <option value="">-- Pilih kategori --</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected(old('category_id') == $cat->id)>{{ $cat->nama }}</option>
                        @endforeach
                    </select>
                    @error('category_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Similar Reports Warning (without reporter name) --}}
                <div x-show="loadingSimilar" x-cloak class="rounded-xl border border-blue-200 bg-blue-50/70 p-4 text-xs text-[#475569]">
                    Memeriksa laporan serupa yang masih terbuka...
                </div>

                <div x-show="!loadingSimilar && similarReports.length > 0" x-cloak
                     class="rounded-xl border border-amber-300 bg-amber-50/90 p-4 space-y-2.5">
                    <div class="flex items-start gap-2">
                        <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                        </svg>
                        <div>
                            <div class="text-sm font-bold text-amber-900">Ditemukan laporan terbuka yang serupa</div>
                            <p class="text-xs text-amber-800">Anda tetap boleh mengirim laporan baru jika masalah berbeda atau perlu tambahan detail.</p>
                        </div>
                    </div>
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
                    <button type="button" @click="goToStep(2)" class="btn-primary">
                        Lanjut ke Detail & Foto
                    </button>
                </div>
            </div>

            {{-- STEP 2: Detail, Prioritas & Foto --}}
            <div x-show="step === 2" x-cloak class="space-y-5">
                <h2 class="text-lg font-bold text-[#0F172A]">Langkah 2: Deskripsi, Prioritas & Foto</h2>

                <div>
                    <div class="flex items-center justify-between">
                        <label for="deskripsi" class="block text-sm font-medium text-[#0F172A]">Deskripsi Kerusakan <span class="text-red-600">*</span></label>
                        <span class="text-xs text-[#475569]" x-text="deskripsi.length + ' / 1000 karakter'"></span>
                    </div>
                    <textarea id="deskripsi" name="deskripsi" rows="4" x-model="deskripsi" required minlength="10" maxlength="1000"
                              placeholder="Jelaskan kondisi kerusakan secara spesifik (minimal 10 karakter)..."
                              class="mt-1 block w-full rounded-xl border-[#E2E8F0] bg-white/90 text-sm text-[#0F172A] shadow-sm focus:border-[#2563EB] focus:ring-[#2563EB]">{{ old('deskripsi') }}</textarea>
                    @error('deskripsi')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <span class="block text-sm font-medium text-[#0F172A]">Usulan Prioritas <span class="text-red-600">*</span></span>
                    <div class="mt-2 grid grid-cols-1 sm:grid-cols-3 gap-3">
                        @foreach (['rendah' => 'Rendah (Tidak mendesak)', 'sedang' => 'Sedang (Mengganggu)', 'tinggi' => 'Tinggi (Kritis/Bahaya)'] as $val => $label)
                            <label class="min-h-[44px] flex items-center gap-2.5 p-3 rounded-xl border cursor-pointer transition"
                                   :class="prioritas === '{{ $val }}' ? 'border-[#2563EB] bg-blue-50/70' : 'border-[#E2E8F0] bg-white/80'">
                                <input type="radio" name="prioritas_usulan" value="{{ $val }}" x-model="prioritas" class="text-[#2563EB] focus:ring-[#2563EB]">
                                <span class="text-xs font-semibold text-[#0F172A]">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('prioritas_usulan')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="photos" class="block text-sm font-medium text-[#0F172A]">Foto Pendukung (Opsional, maks 2 foto JPG/PNG, maks 2 MB)</label>
                    <input id="photos" type="file" name="photos[]" accept="image/jpeg,image/png" multiple
                           @change="handleFiles($event)"
                           class="mt-1.5 block w-full text-sm text-[#475569] file:mr-4 file:py-2.5 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-[#2563EB] hover:file:bg-blue-100">
                    <p class="mt-1 text-xs text-[#475569]">Foto akan dikompres otomatis di browser agar hemat kuota.</p>
                    <p x-show="photoError" x-text="photoError" class="mt-1 text-xs text-red-600"></p>
                    @error('photos')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                    @error('photos.*')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror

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

            {{-- STEP 3: Tinjau & Kirim --}}
            <div x-show="step === 3" x-cloak class="space-y-5">
                <h2 class="text-lg font-bold text-[#0F172A]">Langkah 3: Tinjau Sebelum Mengirim</h2>

                <div class="rounded-xl bg-[#F8FAFC] border border-[#E2E8F0] p-4 space-y-3 text-sm">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <div class="text-xs text-[#475569]">Lokasi</div>
                            <div class="font-semibold text-[#0F172A]" x-text="selectedText('location_id')"></div>
                        </div>
                        <div>
                            <div class="text-xs text-[#475569]">Kategori</div>
                            <div class="font-semibold text-[#0F172A]" x-text="selectedText('category_id')"></div>
                        </div>
                    </div>
                    <div>
                        <div class="text-xs text-[#475569]">Usulan Prioritas</div>
                        <div class="font-semibold text-[#0F172A] capitalize" x-text="prioritas"></div>
                    </div>
                    <div>
                        <div class="text-xs text-[#475569]">Deskripsi</div>
                        <div class="text-[#0F172A] whitespace-pre-line" x-text="deskripsi"></div>
                    </div>
                    <div>
                        <div class="text-xs text-[#475569]">Jumlah Foto</div>
                        <div class="font-semibold text-[#0F172A]" x-text="previews.length + ' foto'"></div>
                    </div>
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
    </div>

    @push('scripts')
        <script>
            function reportWizard() {
                return {
                    step: {{ $errors->hasAny(['deskripsi', 'prioritas_usulan', 'photos', 'photos.*']) ? 2 : 1 }},
                    locationId: @json(old('location_id', '')),
                    categoryId: @json(old('category_id', '')),
                    deskripsi: @json(old('deskripsi', '')),
                    prioritas: @json(old('prioritas_usulan', 'sedang')),
                    similarReports: [],
                    loadingSimilar: false,
                    previews: [],
                    photoError: '',
                    submitting: false,

                    async fetchSimilar() {
                        if (!this.locationId || !this.categoryId) {
                            this.similarReports = [];
                            return;
                        }
                        this.loadingSimilar = true;
                        try {
                            const url = `{{ route('mahasiswa.reports.similar') }}?location_id=${this.locationId}&category_id=${this.categoryId}`;
                            const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
                            if (res.ok) {
                                const data = await res.json();
                                this.similarReports = data.items || [];
                            }
                        } catch (_) {
                            this.similarReports = [];
                        } finally {
                            this.loadingSimilar = false;
                        }
                    },

                    goToStep(target) {
                        if (target === 2 && (!this.locationId || !this.categoryId)) {
                            alert('Pilih lokasi dan kategori terlebih dahulu.');
                            return;
                        }
                        if (target === 3 && this.deskripsi.trim().length < 10) {
                            alert('Deskripsi minimal 10 karakter.');
                            return;
                        }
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
                        if (files.length > 2) {
                            this.photoError = 'Maksimal 2 foto yang dapat diunggah.';
                            event.target.value = '';
                            return;
                        }

                        const dt = new DataTransfer();
                        for (const file of files) {
                            if (!['image/jpeg', 'image/png'].includes(file.type)) {
                                this.photoError = 'Format foto harus JPG atau PNG.';
                                event.target.value = '';
                                return;
                            }
                            const compressed = await this.compressImage(file);
                            dt.items.add(compressed);
                            this.previews.push(URL.createObjectURL(compressed));
                        }
                        event.target.files = dt.files;
                    },

                    compressImage(file) {
                        return new Promise((resolve) => {
                            if (file.size <= 350 * 1024) {
                                resolve(file);
                                return;
                            }
                            const img = new Image();
                            const reader = new FileReader();
                            reader.onload = (e) => {
                                img.onload = () => {
                                    const maxDim = 1280;
                                    let { width, height } = img;
                                    if (width > maxDim || height > maxDim) {
                                        const ratio = Math.min(maxDim / width, maxDim / height);
                                        width = Math.round(width * ratio);
                                        height = Math.round(height * ratio);
                                    }
                                    const canvas = document.createElement('canvas');
                                    canvas.width = width;
                                    canvas.height = height;
                                    canvas.getContext('2d').drawImage(img, 0, 0, width, height);
                                    canvas.toBlob((blob) => {
                                        if (!blob) {
                                            resolve(file);
                                            return;
                                        }
                                        resolve(new File([blob], file.name.replace(/\.png$/i, '.jpg'), { type: 'image/jpeg' }));
                                    }, 'image/jpeg', 0.8);
                                };
                                img.src = e.target.result;
                            };
                            reader.readAsDataURL(file);
                        });
                    }
                };
            }
        </script>
    @endpush
</x-app-layout>
