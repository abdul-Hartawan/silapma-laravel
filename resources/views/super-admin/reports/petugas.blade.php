@extends('layouts.super-admin', [
    'title' => 'Kinerja Petugas',
    'activeMenu' => 'laporan-petugas',
])

@section('content')
<div
    x-data="superAdminReportPetugas(
        @js($initialPayload),
        @js(route('super_admin.reports.petugas.data')),
        @js(route('super_admin.reports.summary', ['type' => 'petugas']))
    )"
    class="min-w-0 space-y-6"
>
    {{-- =====================================================================
         1. HEADER + TOMBOL RINGKASAN AI (MODAL SPLIT LAYOUT KANAN)
         ===================================================================== --}}
    <div class="sa-enter flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                Pusat Laporan Konsolidasi &middot; SILAPMA
            </p>
            <h1 class="brand mt-1 text-2xl font-bold tracking-tight text-gray-900 sm:text-[28px]">
                Laporan Kinerja Petugas
            </h1>
            <p class="mt-1 max-w-2xl text-sm text-gray-500">
                Evaluasi produktivitas tanggapan resmi, jumlah pengaduan tuntas, dan kecepatan respon petugas pada setiap bidang layanan.
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2.5">
            <span x-show="loading" x-cloak class="inline-flex items-center gap-1.5 rounded-xl bg-[#e8f5ee] px-3 py-2 text-xs font-semibold text-[#1a6b3c]">
                <svg class="sa-spin h-3.5 w-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path></svg>
                <span>Memuat...</span>
            </span>

            @include('super-admin.reports.partials.export-menu', ['reportType' => 'petugas'])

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
            <span class="absolute inset-y-0 left-0 w-1 bg-[#1a6b3c]"></span>
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-gray-400">Petugas Aktif</p>
            <p class="brand mt-1.5 text-[28px] font-bold leading-none tabular-nums text-gray-900" x-text="data.kpis.petugas_aktif"></p>
            <p class="mt-2 text-xs text-gray-500">
                <strong class="text-[#1a6b3c]" x-text="data.kpis.petugas_produktif"></strong> aktif menanggapi periode ini
            </p>
        </div>

        <div class="officer-surface sa-card-hover relative overflow-hidden p-5">
            <span class="absolute inset-y-0 left-0 w-1 bg-[#2563eb]"></span>
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-gray-400">Total Tanggapan Resmi</p>
            <p class="brand mt-1.5 text-[28px] font-bold leading-none tabular-nums text-[#2563eb]" x-text="data.kpis.total_tanggapan"></p>
            <p class="mt-2 text-xs text-gray-500" x-text="data.period.label"></p>
        </div>

        <div class="officer-surface sa-card-hover relative overflow-hidden p-5">
            <span class="absolute inset-y-0 left-0 w-1 bg-emerald-600"></span>
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-gray-400">Kasus Diselesaikan</p>
            <p class="brand mt-1.5 text-[28px] font-bold leading-none tabular-nums text-[#1a6b3c]" x-text="data.kpis.total_selesai"></p>
            <p class="mt-2 text-xs text-gray-500">Pengaduan tuntas oleh petugas</p>
        </div>

        <div class="officer-surface sa-card-hover relative overflow-hidden p-5">
            <span class="absolute inset-y-0 left-0 w-1 bg-[#c89b3c]"></span>
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-gray-400">Rata-rata Respon</p>
            <p class="brand mt-1.5 text-[28px] font-bold leading-none tabular-nums text-[#8a651a]" x-text="data.kpis.avg_response_label"></p>
            <p class="mt-2 text-xs text-gray-500">Sejak masuk hingga tanggapan</p>
        </div>
    </div>

    {{-- =====================================================================
         3. KARTU FILTER GABUNGAN (PERIODE, TANGGAL, BIDANG)
         ===================================================================== --}}
    <div class="sa-enter sa-delay-2 officer-surface p-4 sm:p-5">
        <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-12">
            <div class="lg:col-span-3">
                <label for="rp_p_preset" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">Periode</label>
                <select id="rp_p_preset" x-model="preset" @change="onPresetChange()" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                    <option value="all">Semua Periode</option>
                    <option value="30d">30 Hari Terakhir</option>
                    <option value="this_month">Bulan Ini</option>
                    <option value="6m">6 Bulan Terakhir</option>
                    <option value="this_year">Tahun Ini</option>
                    <option value="custom">Rentang Kustom</option>
                </select>
            </div>
            <div class="lg:col-span-3">
                <label for="rp_p_start" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">Dari Tanggal Tanggapan</label>
                <input id="rp_p_start" type="date" x-model="startDate" @change="onDateChange()" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
            </div>
            <div class="lg:col-span-3">
                <label for="rp_p_end" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">Sampai Tanggal</label>
                <input id="rp_p_end" type="date" x-model="endDate" @change="onDateChange()" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
            </div>
            <div class="lg:col-span-3">
                <label for="rp_p_cat" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">Bidang Layanan</label>
                <select id="rp_p_cat" x-model="kategoriId" @change="fetchData()" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                    <option value="">Semua Bidang</option>
                    <template x-for="cat in data.categories" :key="cat.id">
                        <option :value="String(cat.id)" x-text="cat.nama"></option>
                    </template>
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
         4. GRAFIK PERBANDINGAN PRODUKTIVITAS PETUGAS (1 GRAFIK TUNGGAL)
         ===================================================================== --}}
    <section class="sa-enter sa-delay-3 officer-surface overflow-hidden p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 pb-4">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#1a6b3c]">Produktivitas Layanan</p>
                <h2 class="brand mt-1 text-base font-bold text-gray-900">Perbandingan Tanggapan &amp; Penyelesaian Petugas</h2>
            </div>
            <div class="flex items-center gap-3 text-xs font-semibold">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-0.5 text-[#1d4ed8]">
                    <span class="h-2 w-2 rounded-full bg-[#2563eb]"></span> Tanggapan Resmi
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full border border-[#c3e6d1] bg-[#e8f5ee] px-2.5 py-0.5 text-[#145931]">
                    <span class="h-2 w-2 rounded-full bg-[#1a6b3c]"></span> Kasus Selesai
                </span>
            </div>
        </div>
        <div class="mt-4 h-[290px] w-full" x-ref="officersChartEl"></div>
    </section>

    {{-- =====================================================================
         5. TABEL EVALUASI KINERJA PETUGAS
         ===================================================================== --}}
    <section class="sa-enter sa-delay-4 officer-surface overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-5 py-4">
            <div>
                <h2 class="brand text-base font-bold text-gray-900">Evaluasi Kinerja Individu Petugas</h2>
                <p class="mt-0.5 text-xs text-gray-400">Diurutkan berdasarkan jumlah kasus selesai dan total tanggapan resmi.</p>
            </div>
            <span class="rounded-full border border-[#c3e6d1] bg-[#f4faf6] px-2.5 py-0.5 text-[11px] font-semibold text-[#1a6b3c]" x-text="data.rows.length + ' petugas'"></span>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-gray-100 bg-[#f8faf9] text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                        <th class="px-5 py-3.5">Petugas &amp; NIP</th>
                        <th class="px-4 py-3.5 text-center">Bidang</th>
                        <th class="px-3 py-3.5 text-center">Tanggapan</th>
                        <th class="px-3 py-3.5 text-center">Selesai</th>
                        <th class="px-3 py-3.5 text-center">Tdk Valid</th>
                        <th class="px-4 py-3.5 text-center">Rata Respon</th>
                        <th class="px-5 py-3.5 text-center">Kategori Kinerja</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="row in data.rows" :key="row.id_petugas">
                        <tr class="hover:bg-[#fafcfb]">
                            <td class="px-5 py-3.5 align-middle">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl border border-[#c3e6d1] bg-[#e8f5ee] text-xs font-bold text-[#1a6b3c]" x-text="row.initials"></span>
                                    <div class="min-w-0">
                                        <p class="brand text-sm font-bold text-gray-900" x-text="row.nama_petugas"></p>
                                        <p class="mt-0.5 text-[11px] text-gray-400">
                                            <span class="sa-mono text-gray-500" x-text="row.nip"></span>
                                            &middot; <span x-text="row.jabatan"></span>
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 text-center align-middle">
                                <span class="inline-flex rounded-full border border-gray-200 bg-gray-100/90 px-2.5 py-0.5 text-[11px] font-semibold text-gray-700" x-text="row.bidang"></span>
                            </td>
                            <td class="sa-mono px-3 py-3.5 text-center align-middle text-sm font-bold text-[#2563eb]" x-text="row.total_tanggapan"></td>
                            <td class="sa-mono px-3 py-3.5 text-center align-middle text-sm font-bold text-[#1a6b3c]" x-text="row.kasus_selesai"></td>
                            <td class="sa-mono px-3 py-3.5 text-center align-middle text-sm text-rose-600" x-text="row.kasus_tidak_valid"></td>
                            <td class="sa-mono px-4 py-3.5 text-center align-middle text-sm font-semibold text-gray-700" x-text="row.avg_days_label"></td>
                            <td class="px-5 py-3.5 text-center align-middle">
                                <span
                                    :class="{
                                        'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]': row.rating_key === 'excellent',
                                        'border-blue-200 bg-blue-50 text-blue-700': row.rating_key === 'good',
                                        'border-amber-200 bg-amber-50 text-amber-800': row.rating_key === 'attention',
                                        'border-gray-200 bg-gray-100 text-gray-500': row.rating_key === 'idle'
                                    }"
                                    class="inline-flex rounded-full border px-2.5 py-1 text-[11px] font-semibold"
                                    x-text="row.rating_label"
                                ></span>
                            </td>
                        </tr>
                    </template>

                    <template x-if="data.rows.length === 0">
                        <tr>
                            <td colspan="7" class="px-6 py-12 text-center text-gray-400">Belum ada data petugas pada filter ini.</td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </section>

    {{-- MODAL SPLIT LAYOUT KANAN: RINGKASAN EKSEKUTIF AI --}}
    @include('super-admin.reports.partials.ai-summary-drawer', ['reportTitle' => 'Laporan Kinerja Petugas'])
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.49.2/dist/apexcharts.min.js"></script>
<script>
    function superAdminReportPetugas(initialPayload, dataUrl, summaryUrl) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token());

        return {
            data: initialPayload,
            loading: false,
            chartsReady: false,
            officersChart: null,

            preset: initialPayload?.period?.preset || 'all',
            startDate: initialPayload?.period?.start_date || '',
            endDate: initialPayload?.period?.end_date || '',
            kategoriId: initialPayload?.filters?.kategori_id ? String(initialPayload.filters.kategori_id) : '',

            aiDrawerOpen: false,
            aiLoading: false,
            aiError: '',
            aiCopied: false,
            aiSummary: { paragraphs: [], report_highlights: [], recommendations: [], source: '', generated_at_label: '', stale: false },

            init() {
                if (this.chartsReady) return;
                this.chartsReady = true;
                this.$nextTick(() => this.renderCharts());
            },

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
                return this.preset !== 'all' || this.startDate !== '' || this.endDate !== '' || this.kategoriId !== '';
            },

            resetFilters() {
                this.preset = 'all';
                this.startDate = '';
                this.endDate = '';
                this.kategoriId = '';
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

                    const res = await fetch(dataUrl + '?' + params.toString(), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    if (res.ok) {
                        this.data = await res.json();
                        if (this.aiSummary.paragraphs.length > 0) this.aiSummary.stale = true;
                        this.updateCharts();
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
                    this.aiError = 'Koneksi terputus saat menyusun ringkasan AI.';
                } finally {
                    this.aiLoading = false;
                }
            },

            async copyAiSummary() {
                if (!this.aiSummary.paragraphs.length) return;
                const lines = [
                    'RINGKASAN EKSEKUTIF — LAPORAN KINERJA PETUGAS (' + this.data.period.label + ')',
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

            renderCharts() {
                if (typeof ApexCharts === 'undefined' || !this.$refs.officersChartEl) return;
                if (this.officersChart) { this.officersChart.destroy(); this.officersChart = null; }
                this.$refs.officersChartEl.innerHTML = '';

                const top = this.data.charts.top_officers;
                const labels = top.labels.length ? top.labels : ['Belum ada data'];

                this.officersChart = new ApexCharts(this.$refs.officersChartEl, {
                    chart: { type: 'bar', height: 290, fontFamily: 'Plus Jakarta Sans, system-ui, sans-serif', toolbar: { show: false } },
                    series: [
                        { name: 'Tanggapan Resmi', data: top.tanggapan.length ? top.tanggapan : [0] },
                        { name: 'Kasus Selesai', data: top.selesai.length ? top.selesai : [0] },
                    ],
                    colors: ['#2563eb', '#1a6b3c'],
                    plotOptions: { bar: { horizontal: false, columnWidth: '46%', borderRadius: 5 } },
                    dataLabels: { enabled: false },
                    legend: { show: false },
                    grid: { borderColor: '#edf3ef', strokeDashArray: 4 },
                    xaxis: { categories: labels, labels: { style: { colors: '#475569', fontSize: '11px', fontWeight: 600 } } },
                    yaxis: { min: 0, forceNiceScale: true, labels: { style: { colors: '#64748b', fontSize: '11px' }, formatter: (v) => Math.round(v) } },
                    tooltip: { shared: true, intersect: false },
                });
                this.officersChart.render();
            },

            updateCharts() {
                if (!this.officersChart) return;
                const top = this.data.charts.top_officers;
                this.officersChart.updateOptions({
                    xaxis: { categories: top.labels.length ? top.labels : ['Belum ada data'] },
                });
                this.officersChart.updateSeries([
                    { name: 'Tanggapan Resmi', data: top.tanggapan.length ? top.tanggapan : [0] },
                    { name: 'Kasus Selesai', data: top.selesai.length ? top.selesai : [0] },
                ]);
            },
        };
    }
</script>
@endpush