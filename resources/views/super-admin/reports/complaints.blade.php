@extends('layouts.super-admin', [
    'title' => 'Rekap Pengaduan Prodi',
    'activeMenu' => 'laporan-pengaduan',
])

@section('content')
<div
    x-data="superAdminReportComplaints(
        @js($initialPayload),
        @js(route('super_admin.reports.complaints.data')),
        @js(route('super_admin.reports.summary', ['type' => 'complaints']))
    )"
    class="min-w-0 space-y-6"
>
    {{-- =====================================================================
         1. HEADER LAPORAN + TOMBOL RINGKASAN AI (MODAL SPLIT LAYOUT KANAN)
         ===================================================================== --}}
    <div class="sa-enter flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                    Pusat Laporan Konsolidasi &middot; SILAPMA
                </p>
                <span class="rounded-full border border-[#c3e6d1] bg-[#f4faf6] px-2.5 py-0.5 text-[10px] font-semibold text-[#1a6b3c]">
                    100% Anonim
                </span>
            </div>
            <h1 class="brand mt-1 text-2xl font-bold tracking-tight text-gray-900 sm:text-[28px]">
                Rekapitulasi Pengaduan Prodi
            </h1>
            <p class="mt-1 max-w-2xl text-sm text-gray-500">
                Konsolidasi volume pengaduan, rasio penyelesaian, dan kecepatan penanganan lintas bidang pada periode terpilih.
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2.5">
            <span x-show="loading" x-cloak class="inline-flex items-center gap-1.5 rounded-xl bg-[#e8f5ee] px-3 py-2 text-xs font-semibold text-[#1a6b3c]">
                <svg class="sa-spin h-3.5 w-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path></svg>
                <span>Memuat...</span>
            </span>

            @include('super-admin.reports.partials.export-menu', ['reportType' => 'complaints'])

            <button
                type="button"
                @click="openAiDrawer()"
                class="officer-submit-btn inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm"
            >
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                </svg>
                <span>Ringkasan AI</span>
            </button>
        </div>
    </div>

    {{-- =====================================================================
         2. 4 KARTU STATISTIK (DI ATAS FILTER)
         ===================================================================== --}}
    <div class="sa-enter sa-delay-1 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="officer-surface sa-card-hover relative overflow-hidden p-5">
            <span class="absolute inset-y-0 left-0 w-1 bg-[#2563eb]"></span>
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-gray-400">Total Pengaduan</p>
            <p class="brand mt-1.5 text-[28px] font-bold leading-none tabular-nums text-gray-900" x-text="data.kpis.total"></p>
            <p class="mt-2 text-xs text-gray-500">
                <strong class="text-gray-700" x-text="data.kpis.valid"></strong> valid &middot;
                <span class="text-rose-600" x-text="data.kpis.tidak_valid + ' tidak valid'"></span>
            </p>
        </div>

        <div class="officer-surface sa-card-hover relative overflow-hidden p-5">
            <span class="absolute inset-y-0 left-0 w-1 bg-[#1a6b3c]"></span>
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-gray-400">Persentase Selesai</p>
            <p class="brand mt-1.5 text-[28px] font-bold leading-none tabular-nums text-[#1a6b3c]" x-text="data.kpis.completion_rate + '%'"></p>
            <p class="mt-2 text-xs text-gray-500">
                <strong class="text-gray-700" x-text="data.kpis.selesai"></strong> selesai dari <span x-text="data.kpis.valid"></span> valid
            </p>
        </div>

        <div class="officer-surface sa-card-hover relative overflow-hidden p-5">
            <span class="absolute inset-y-0 left-0 w-1 bg-amber-500"></span>
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-gray-400">Belum Selesai</p>
            <p class="brand mt-1.5 text-[28px] font-bold leading-none tabular-nums text-amber-700" x-text="data.kpis.belum_selesai"></p>
            <p class="mt-2 text-xs text-gray-500">
                <strong class="text-gray-700" x-text="data.kpis.pending"></strong> menunggu &middot;
                <strong class="text-gray-700" x-text="data.kpis.diproses"></strong> diproses
            </p>
        </div>

        <div class="officer-surface sa-card-hover relative overflow-hidden p-5">
            <span class="absolute inset-y-0 left-0 w-1 bg-[#c89b3c]"></span>
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-gray-400">Rata-rata Penyelesaian</p>
            <p class="brand mt-1.5 text-[28px] font-bold leading-none tabular-nums text-[#8a651a]" x-text="data.kpis.avg_days_label"></p>
            <p class="mt-2 text-xs text-gray-500">
                <strong class="text-gray-700" x-text="data.kpis.with_evidence_pct + '%'"></strong> berlampiran &middot;
                <span x-text="data.kpis.rerouted + ' dialihkan'"></span>
            </p>
        </div>
    </div>

    {{-- =====================================================================
         3. KARTU FILTER GABUNGAN (PERIODE, TANGGAL, BIDANG, STATUS)
         ===================================================================== --}}
    <div class="sa-enter sa-delay-2 officer-surface p-4 sm:p-5">
        <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-12">
            <div class="lg:col-span-3">
                <label for="rp_c_preset" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">Periode</label>
                <select id="rp_c_preset" x-model="preset" @change="onPresetChange()" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                    <option value="all">Semua Periode</option>
                    <option value="30d">30 Hari Terakhir</option>
                    <option value="this_month">Bulan Ini</option>
                    <option value="6m">6 Bulan Terakhir</option>
                    <option value="this_year">Tahun Ini</option>
                    <option value="custom">Rentang Kustom</option>
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="rp_c_start" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">Dari Tanggal</label>
                <input id="rp_c_start" type="date" x-model="startDate" @change="onDateChange()" class="officer-field w-full rounded-xl px-3 py-2.5 text-sm">
            </div>
            <div class="lg:col-span-2">
                <label for="rp_c_end" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">Sampai Tanggal</label>
                <input id="rp_c_end" type="date" x-model="endDate" @change="onDateChange()" class="officer-field w-full rounded-xl px-3 py-2.5 text-sm">
            </div>
            <div class="lg:col-span-3">
                <label for="rp_c_cat" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">Bidang Layanan</label>
                <select id="rp_c_cat" x-model="kategoriId" @change="fetchData()" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                    <option value="">Semua Bidang</option>
                    <template x-for="cat in data.categories" :key="cat.id">
                        <option :value="String(cat.id)" x-text="cat.nama"></option>
                    </template>
                </select>
            </div>
            <div class="lg:col-span-2">
                <label for="rp_c_st" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">Status</label>
                <select id="rp_c_st" x-model="statusFilter" @change="fetchData()" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                    <option value="">Semua Status</option>
                    <option value="selesai">Selesai</option>
                    <option value="diproses">Diproses</option>
                    <option value="pending">Menunggu</option>
                    <option value="tidak_valid">Tidak Valid</option>
                </select>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-3 text-xs">
            <p class="text-gray-500">
                Cakupan aktif: <strong class="text-gray-800" x-text="data.period.label"></strong>
                &middot; Pembaruan <span class="sa-mono text-gray-500" x-text="data.generated_at_label"></span>
            </p>
            <button
                type="button"
                x-show="hasActiveFilters()"
                @click="resetFilters()"
                class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 font-semibold text-gray-600 transition hover:bg-gray-50 hover:text-gray-900"
            >
                Reset Filter
            </button>
        </div>
    </div>

    {{-- =====================================================================
         4. TABEL REKAPITULASI PER BIDANG
         ===================================================================== --}}
    <section class="sa-enter sa-delay-3 officer-surface overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-5 py-4">
            <div>
                <h2 class="brand text-base font-bold text-gray-900">Rekapitulasi Kinerja per Bidang Layanan</h2>
                <p class="mt-0.5 text-xs text-gray-400">Perbandingan volume laporan, capaian penyelesaian, dan rata-rata waktu tuntas antar bidang.</p>
            </div>
            <span class="rounded-full border border-[#c3e6d1] bg-[#f4faf6] px-2.5 py-0.5 text-[11px] font-semibold text-[#1a6b3c]" x-text="data.category_rows.length + ' bidang'"></span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[780px] border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-gray-100 bg-[#f8faf9] text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                        <th class="px-5 py-3.5">Bidang Layanan</th>
                        <th class="px-3 py-3.5 text-center">Masuk</th>
                        <th class="px-3 py-3.5 text-center">Selesai</th>
                        <th class="px-3 py-3.5 text-center">Diproses</th>
                        <th class="px-3 py-3.5 text-center">Menunggu</th>
                        <th class="px-3 py-3.5 text-center">Tdk Valid</th>
                        <th class="px-4 py-3.5 text-center">% Selesai</th>
                        <th class="px-4 py-3.5 text-center">Rata-rata</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="row in data.category_rows" :key="row.id_kategori">
                        <tr class="transition hover:bg-[#fafcfb]">
                            <td class="px-5 py-3.5 align-middle">
                                <p class="brand text-sm font-bold text-gray-900" x-text="row.bidang"></p>
                                <p class="mt-0.5 text-[11px] text-gray-400">
                                    <span x-text="row.with_evidence + ' berlampiran'"></span>
                                    <span x-show="row.rerouted > 0" x-text="' · ' + row.rerouted + ' dialihkan'"></span>
                                </p>
                            </td>
                            <td class="sa-mono px-3 py-3.5 text-center align-middle text-sm font-bold text-gray-900" x-text="row.total"></td>
                            <td class="sa-mono px-3 py-3.5 text-center align-middle text-sm font-bold text-[#1a6b3c]" x-text="row.selesai"></td>
                            <td class="sa-mono px-3 py-3.5 text-center align-middle text-sm font-semibold text-sky-700" x-text="row.diproses"></td>
                            <td class="sa-mono px-3 py-3.5 text-center align-middle text-sm font-semibold text-amber-700" x-text="row.pending"></td>
                            <td class="sa-mono px-3 py-3.5 text-center align-middle text-sm text-rose-600" x-text="row.tidak_valid"></td>
                            <td class="px-4 py-3.5 text-center align-middle">
                                <span
                                    :class="{
                                        'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]': row.tier === 'optimal',
                                        'border-blue-200 bg-blue-50 text-blue-700': row.tier === 'good',
                                        'border-amber-200 bg-amber-50 text-amber-800': row.tier === 'attention',
                                        'border-gray-200 bg-gray-100 text-gray-500': row.tier === 'empty'
                                    }"
                                    class="sa-mono inline-flex rounded-full border px-2.5 py-0.5 text-xs font-bold"
                                    x-text="row.completion_rate + '%'"
                                ></span>
                            </td>
                            <td class="sa-mono px-4 py-3.5 text-center align-middle text-sm font-semibold text-gray-700" x-text="row.avg_days_label"></td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </section>

    {{-- =====================================================================
         5. DAFTAR RINGKAS PENGADUAN ANONIM PERIODE TERPILIH
         ===================================================================== --}}
    <section class="sa-enter sa-delay-4 officer-surface overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-5 py-4">
            <div>
                <h2 class="brand text-base font-bold text-gray-900">Daftar Ringkas Pengaduan (Anonim)</h2>
                <p class="mt-0.5 text-xs text-gray-400">Menampilkan hingga 50 pengaduan terbaru sesuai filter periode &amp; bidang.</p>
            </div>
            <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-bold text-gray-600" x-text="data.recent_items.length + ' baris'"></span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[740px] border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-gray-100 bg-[#f8faf9] text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                        <th class="w-32 px-5 py-3">Tanggal</th>
                        <th class="px-4 py-3">Perihal &amp; Bidang</th>
                        <th class="w-44 px-4 py-3 text-center">Penanggap</th>
                        <th class="w-32 px-4 py-3 text-center">Status</th>
                        <th class="w-32 px-5 py-3 text-center">Durasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="item in data.recent_items" :key="item.id_pengaduan">
                        <tr class="hover:bg-[#fafcfb]">
                            <td class="px-5 py-3 align-middle font-medium text-gray-600" x-text="item.tanggal_label"></td>
                            <td class="px-4 py-3 align-middle">
                                <p class="font-bold text-gray-900" x-text="item.judul"></p>
                                <p class="mt-0.5 text-[11px] text-gray-500">
                                    <span x-text="item.bidang"></span>
                                    <span x-show="item.has_evidence" class="text-[#1a6b3c]"> &middot; Berlampiran</span>
                                    <span x-show="item.is_rerouted" class="text-[#8a651a]"> &middot; Dialihkan</span>
                                </p>
                            </td>
                            <td class="px-4 py-3 text-center align-middle text-gray-600" x-text="item.penanggap"></td>
                            <td class="px-4 py-3 text-center align-middle">
                                <span
                                    :class="{
                                        'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]': item.status === 'selesai',
                                        'border-sky-200 bg-sky-50 text-sky-700': item.status === 'diproses',
                                        'border-amber-200 bg-amber-50 text-amber-800': item.status === 'pending',
                                        'border-rose-200 bg-rose-50 text-rose-700': item.status === 'tidak_valid'
                                    }"
                                    class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                    x-text="item.status_label"
                                ></span>
                            </td>
                            <td class="sa-mono px-5 py-3 text-center align-middle text-xs font-semibold text-gray-700" x-text="item.durasi_label"></td>
                        </tr>
                    </template>

                    <template x-if="data.recent_items.length === 0">
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-gray-400">Tidak ada pengaduan pada periode dan filter ini.</td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </section>

    {{-- MODAL SPLIT LAYOUT KANAN: RINGKASAN EKSEKUTIF AI --}}
    @include('super-admin.reports.partials.ai-summary-drawer', ['reportTitle' => 'Rekapitulasi Pengaduan Prodi'])
</div>
@endsection

@push('scripts')
<script>
    function superAdminReportComplaints(initialPayload, dataUrl, summaryUrl) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token());

        return {
            data: initialPayload,
            loading: false,

            preset: initialPayload?.period?.preset || 'all',
            startDate: initialPayload?.period?.start_date || '',
            endDate: initialPayload?.period?.end_date || '',
            kategoriId: initialPayload?.filters?.kategori_id ? String(initialPayload.filters.kategori_id) : '',
            statusFilter: initialPayload?.filters?.status || '',

            aiDrawerOpen: false,
            aiLoading: false,
            aiError: '',
            aiCopied: false,
            aiSummary: { paragraphs: [], report_highlights: [], recommendations: [], source: '', generated_at_label: '', stale: false },

            onPresetChange() {
                if (this.preset !== 'custom') {
                    this.startDate = '';
                    this.endDate = '';
                    this.fetchData();
                } else if (this.startDate || this.endDate) {
                    this.fetchData();
                }
            },

            onDateChange() {
                this.preset = (this.startDate || this.endDate) ? 'custom' : 'all';
                this.fetchData();
            },

            hasActiveFilters() {
                return this.preset !== 'all' || this.startDate !== '' || this.endDate !== '' || this.kategoriId !== '' || this.statusFilter !== '';
            },

            resetFilters() {
                this.preset = 'all';
                this.startDate = '';
                this.endDate = '';
                this.kategoriId = '';
                this.statusFilter = '';
                this.fetchData();
            },

            async fetchData() {
                this.loading = true;
                try {
                    const params = new URLSearchParams();
                    params.set('preset', this.preset);
                    if (this.preset === 'custom') {
                        if (this.startDate) params.set('start_date', this.startDate);
                        if (this.endDate) params.set('end_date', this.endDate);
                    }
                    if (this.kategoriId) params.set('kategori_id', this.kategoriId);
                    if (this.statusFilter) params.set('status', this.statusFilter);

                    const res = await fetch(dataUrl + '?' + params.toString(), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    if (res.ok) {
                        this.data = await res.json();
                        if (this.aiSummary.paragraphs.length > 0) this.aiSummary.stale = true;
                    }
                } finally {
                    this.loading = false;
                }
            },

            openAiDrawer() {
                this.aiDrawerOpen = true;
                document.body.classList.add('overflow-hidden');
                if (this.aiSummary.paragraphs.length === 0 || this.aiSummary.stale) {
                    this.generateAiSummary(this.aiSummary.stale);
                }
            },

            closeAiDrawer() {
                this.aiDrawerOpen = false;
                document.body.classList.remove('overflow-hidden');
            },

            async generateAiSummary(forceRefresh = false) {
                if (this.aiLoading) return;
                this.aiLoading = true;
                this.aiError = '';

                try {
                    const res = await fetch(summaryUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            preset: this.preset,
                            start_date: this.preset === 'custom' ? this.startDate : null,
                            end_date: this.preset === 'custom' ? this.endDate : null,
                            kategori_id: this.kategoriId || null,
                            status: this.statusFilter || null,
                            force_refresh: forceRefresh,
                        }),
                    });

                    const json = await res.json();
                    if (!res.ok) {
                        this.aiError = json?.message || 'Gagal menyusun Ringkasan Eksekutif AI.';
                        return;
                    }
                    this.aiSummary = {
                        paragraphs: json.paragraphs || [],
                        report_highlights: json.report_highlights || [],
                        recommendations: json.recommendations || [],
                        source: json.source || 'gemini',
                        generated_at_label: json.generated_at_label || '',
                        stale: false,
                    };
                } catch (e) {
                    this.aiError = 'Koneksi terputus saat menghubungi layanan ringkasan AI.';
                } finally {
                    this.aiLoading = false;
                }
            },

            async copyAiSummary() {
                if (!this.aiSummary.paragraphs.length) return;
                const lines = [
                    'RINGKASAN EKSEKUTIF — REKAPITULASI PENGADUAN PRODI (' + this.data.period.label + ')',
                    '',
                    ...this.aiSummary.paragraphs,
                    '',
                    'RANGKUMAN ISI LAPORAN:',
                    ...this.aiSummary.report_highlights.map((h) => '- ' + h),
                    '',
                    'SOLUSI & SARAN UNTUK PIHAK PRODI:',
                    ...this.aiSummary.recommendations.map((r, i) => (i + 1) + '. ' + r),
                ];
                await navigator.clipboard.writeText(lines.join('\n'));
                this.aiCopied = true;
                setTimeout(() => { this.aiCopied = false; }, 2200);
            },
        };
    }
</script>
@endpush