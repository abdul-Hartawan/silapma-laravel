@php
    $reportCategoryName = $category?->nama_kategori ?? ($user->kategori?->nama_kategori ?? 'Umum');
    $reportDataUrl = route('petugas.reports.data');
    $reportAiGenerateUrl = route('petugas.reports.ai.generate');
    $reportAiUpdateUrl = route('petugas.reports.ai.update');
    $reportExportPdfUrl = route('petugas.reports.export.pdf');
    $reportExportExcelUrl = route('petugas.reports.export.excel');
    $reportExportWordUrl = route('petugas.reports.export.word');
@endphp

<style>
    @keyframes silapmaExportSpin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }

    @keyframes silapmaExportSlide {
        0% { transform: translateX(-100%); }
        50% { transform: translateX(65%); }
        100% { transform: translateX(260%); }
    }

    .silapma-export-spin {
        animation: silapmaExportSpin 0.9s linear infinite !important;
    }

    .silapma-export-bar {
        animation: silapmaExportSlide 1.45s cubic-bezier(0.4, 0, 0.2, 1) infinite !important;
    }
</style>

<section
    x-show="['laporan-pengaduan', 'laporan-ai', 'laporan-pengetahuan'].includes(page)"
    x-cloak
    x-data="petugasReportsModule()"
    x-init="init()"
    class="fade-in min-w-0 space-y-6"
>
    {{-- =====================================================================
         1. HEADER SEKSI (BERSIH: TANPA TOMBOL SEGARKAN & TEKS PERIODE ATAS)
         ===================================================================== --}}
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                    Laporan Layanan &middot; Bidang {{ $reportCategoryName }}
                </p>
                <span class="inline-flex items-center gap-1 rounded-full border border-[#c3e6d1] bg-[#f4faf6] px-2.5 py-0.5 text-[10px] font-semibold text-[#1a6b3c]">
                    <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                    <span>Data Anonim</span>
                </span>
            </div>

            <h2 class="brand mt-1 text-2xl font-bold text-gray-900" x-text="currentHeader().title"></h2>

            <p class="mt-1 max-w-2xl text-sm text-gray-500" x-text="currentHeader().subtitle"></p>
        </div>

        {{-- Aksi Kanan: Ekspor Laporan --}}
        <div class="flex shrink-0 flex-wrap items-center gap-2.5">
            <div class="relative" @click.outside="exportMenuOpen = false">
                <button
                    type="button"
                    @click="exportMenuOpen = !exportMenuOpen"
                    :disabled="loading || !loaded || exporting"
                    class="officer-submit-btn inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-60"
                >
                    <svg x-show="!exporting" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                    <svg x-show="exporting" x-cloak class="silapma-export-spin h-4 w-4 shrink-0 text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                    </svg>
                    <span x-text="exporting ? ('Menyiapkan ' + exportFormatMeta().short + '...') : 'Ekspor Laporan'"></span>
                    <svg
                        x-show="!exporting"
                        :class="exportMenuOpen ? 'rotate-180' : ''"
                        class="h-3.5 w-3.5 opacity-80 transition-transform duration-150"
                        fill="none"
                        stroke="currentColor"
                        stroke-width="2.2"
                        viewBox="0 0 24 24"
                        aria-hidden="true"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                    </svg>
                </button>

                <div
                    x-show="exportMenuOpen && !exporting"
                    x-transition.origin.top.right
                    x-cloak
                    class="absolute right-0 z-40 mt-2 w-72 overflow-hidden rounded-2xl border border-gray-200 bg-white text-gray-800 shadow-xl"
                >
                    <div class="border-b border-gray-100 bg-[#f8faf9] px-4 py-2.5">
                        <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">Pilih Format Dokumen</p>
                        <p class="mt-0.5 truncate text-xs font-semibold text-gray-700" x-text="currentHeader().title"></p>
                    </div>

                    <div class="divide-y divide-gray-100 p-1.5">
                        <button
                            type="button"
                            @click="downloadExport('pdf')"
                            class="flex w-full items-start gap-3 rounded-xl px-3 py-2.5 text-left transition hover:bg-[#f4faf6]"
                        >
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-[10px] font-extrabold text-rose-700">
                                PDF
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-gray-900">Dokumen PDF Cetak</p>
                                <p class="mt-0.5 text-[11px] leading-snug text-gray-500">Header resmi SILAPMA &amp; tabel siap cetak.</p>
                            </div>
                        </button>

                        <button
                            type="button"
                            @click="downloadExport('excel')"
                            class="flex w-full items-start gap-3 rounded-xl px-3 py-2.5 text-left transition hover:bg-[#f4faf6]"
                        >
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-[10px] font-extrabold text-emerald-700">
                                XLSX
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-gray-900">Spreadsheet Excel (.xlsx)</p>
                                <p class="mt-0.5 text-[11px] leading-snug text-gray-500">Multi-sheet KPI &amp; rincian data siap olah.</p>
                            </div>
                        </button>

                        <button
                            type="button"
                            @click="downloadExport('word')"
                            class="flex w-full items-start gap-3 rounded-xl px-3 py-2.5 text-left transition hover:bg-[#f4faf6]"
                        >
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-[10px] font-extrabold text-sky-700">
                                DOCX
                            </span>
                            <div class="min-w-0">
                                <p class="text-xs font-bold text-gray-900">Dokumen Word (.docx)</p>
                                <p class="mt-0.5 text-[11px] leading-snug text-gray-500">Narasi eksekutif &amp; tabel siap sunting.</p>
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Alert Feedback Inline --}}
    <div
        x-show="feedbackMessage !== ''"
        x-transition
        x-cloak
        :class="feedbackType === 'error'
            ? 'border-rose-200 bg-rose-50 text-rose-800'
            : 'border-[#c3e6d1] bg-[#e8f5ee] text-[#0f3d23]'"
        class="flex items-center gap-3 rounded-xl border px-4 py-3 text-sm font-medium"
        role="status"
    >
        <svg x-show="feedbackType !== 'error'" class="h-5 w-5 shrink-0 text-[#1a6b3c]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
        <svg x-show="feedbackType === 'error'" x-cloak class="h-5 w-5 shrink-0 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
        </svg>
        <span class="min-w-0 flex-1 break-words" x-text="feedbackMessage"></span>
        <button
            type="button"
            @click="feedbackMessage = ''"
            class="rounded-lg p-1 opacity-70 transition hover:opacity-100"
            aria-label="Tutup notifikasi"
        >
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
            </svg>
        </button>
    </div>

    {{-- Error Muat Data --}}
    <div
        x-show="errorMessage !== ''"
        x-cloak
        class="flex flex-col items-start justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800 sm:flex-row sm:items-center"
    >
        <p x-text="errorMessage"></p>
        <button
            type="button"
            @click="fetchReports(true)"
            class="shrink-0 rounded-lg bg-rose-600 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-rose-700"
        >
            Coba Lagi
        </button>
    </div>

    {{-- Skeleton Loading Awal (Selaras Kartu KPI + Kartu Filter + Kartu Tabel) --}}
    <div x-show="loading && !loaded" x-cloak class="space-y-6">
        <div class="grid animate-pulse gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
            <template x-for="i in 4" :key="i">
                <div class="officer-surface flex items-center justify-between gap-3 p-4">
                    <div class="space-y-2">
                        <div class="h-2.5 w-24 rounded bg-gray-200"></div>
                        <div class="h-7 w-16 rounded bg-gray-200"></div>
                        <div class="h-2.5 w-28 rounded bg-gray-100"></div>
                    </div>
                    <div class="h-10 w-10 rounded-xl bg-gray-100"></div>
                </div>
            </template>
        </div>

        <div class="officer-surface animate-pulse p-5">
            <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-12">
                <div class="h-10 rounded-xl bg-gray-100 lg:col-span-5"></div>
                <div class="h-10 rounded-xl bg-gray-100 lg:col-span-4"></div>
                <div class="h-10 rounded-xl bg-gray-100 lg:col-span-3"></div>
            </div>
        </div>

        <div class="officer-surface animate-pulse p-6">
            <div class="space-y-3">
                <div class="h-12 w-full rounded-xl bg-gray-100"></div>
                <div class="h-12 w-full rounded-xl bg-gray-50"></div>
                <div class="h-12 w-full rounded-xl bg-gray-50"></div>
            </div>
        </div>
    </div>

    {{-- =====================================================================
         2. KONTEN HALAMAN LAPORAN AKTIF (3 HALAMAN MANDIRI)
         ===================================================================== --}}
    <div x-show="loaded" x-cloak class="min-w-0 space-y-6">
        @include('petugas.partials.reports.tab-complaints')
        @include('petugas.partials.reports.tab-ai-consultations')
        @include('petugas.partials.reports.tab-knowledge-audit')
    </div>

    {{-- =====================================================================
         3. SLIDE-OVER DRAWER RINGKASAN EKSEKUTIF AI & MODAL DETAIL ANONIM
         ===================================================================== --}}
    @include('petugas.partials.reports.ai-summary-drawer')
    @include('petugas.partials.reports.detail-modal')

    {{-- =====================================================================
         4. OVERLAY ANIMASI LOADING CETAK LAPORAN (PDF, EXCEL, & WORD)
         ===================================================================== --}}
    <template x-teleport="body">
        <div
            x-show="exporting"
            x-transition.opacity
            x-cloak
            class="fixed inset-0 z-[104] !m-0 flex items-center justify-center bg-[#0f2419]/55 p-4 backdrop-blur-[2px]"
            role="status"
            aria-live="polite"
            aria-label="Sedang menyiapkan dokumen laporan"
        >
            <div class="w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
                {{-- Garis Aksen Atas --}}
                <div class="h-1.5 w-full overflow-hidden bg-[#e8f5ee]">
                    <div class="silapma-export-bar h-full w-2/5 rounded-full bg-gradient-to-r from-[#1a6b3c] via-emerald-500 to-[#1a6b3c]"></div>
                </div>

                <div class="px-6 py-7 text-center">
                    {{-- Animasi Dual Ring + Lencana Format --}}
                    <div class="relative mx-auto flex h-16 w-16 items-center justify-center">
                        <span class="silapma-export-spin absolute inset-0 rounded-full border-[3px] border-[#d7ebe0] border-t-[#1a6b3c]"></span>
                        <span
                            :class="exportFormatMeta().badgeClass"
                            class="inline-flex h-11 w-11 items-center justify-center rounded-full border text-[11px] font-extrabold tracking-wide shadow-2xs"
                            x-text="exportFormatMeta().short"
                        ></span>
                    </div>

                    <p class="mt-4 text-[10px] font-bold uppercase tracking-[0.16em] text-[#1a6b3c]">
                        Ekspor Laporan SILAPMA
                    </p>
                    <h3 class="brand mt-1 text-lg font-bold text-gray-900" x-text="'Menyiapkan ' + exportFormatMeta().title"></h3>
                    <p class="mt-1.5 text-xs leading-relaxed text-gray-500" x-text="exportStatusText()"></p>

                    {{-- Metadata Laporan yang Sedang Dicetak --}}
                    <div class="mt-5 rounded-xl border border-gray-200/80 bg-[#f8faf9] px-4 py-3 text-left text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-gray-400">Laporan</span>
                            <span class="truncate font-semibold text-gray-800" x-text="currentHeader().title"></span>
                        </div>
                        <div class="mt-1.5 flex items-center justify-between gap-2">
                            <span class="text-gray-400">Periode</span>
                            <span class="truncate font-semibold text-gray-800" x-text="meta?.period?.label || 'Semua Periode'"></span>
                        </div>
                        <div class="mt-1.5 flex items-center justify-between gap-2">
                            <span class="text-gray-400">Waktu Proses</span>
                            <span class="font-mono font-bold tabular-nums text-[#1a6b3c]" x-text="exportElapsedSec.toFixed(1).replace('.', ',') + ' detik'"></span>
                        </div>
                    </div>

                    <p class="mt-4 text-[11px] text-gray-400">
                        Mohon tunggu, berkas akan terunduh otomatis begitu selesai disusun.
                    </p>
                </div>
            </div>
        </div>
    </template>
</section>

<script>
    function petugasReportsModule() {
        const endpoints = {
            data: @js($reportDataUrl),
            aiGenerate: @js($reportAiGenerateUrl),
            aiUpdate: @js($reportAiUpdateUrl),
            exportPdf: @js($reportExportPdfUrl),
            exportExcel: @js($reportExportExcelUrl),
            exportWord: @js($reportExportWordUrl),
        };
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token());
        const initialPageFromServer = @js($initialPage ?? 'dashboard');

        const pageToTabMap = {
            'laporan-pengaduan': 'complaints',
            'laporan-ai': 'ai_consultations',
            'laporan-pengetahuan': 'knowledge_audit',
        };

        return {
            loaded: false,
            loading: false,
            wasOnReportPage: Boolean(pageToTabMap[initialPageFromServer]),
            lastFetchedAt: 0,
            errorMessage: '',
            feedbackMessage: '',
            feedbackType: 'success',
            exportMenuOpen: false,

            // State Animasi Loading Ekspor (PDF, Excel, Word)
            exporting: false,
            exportFormat: 'pdf',
            exportElapsedSec: 0,
            exportTimer: null,

            activeTab: pageToTabMap[initialPageFromServer] || 'complaints',
            preset: 'all',
            customStartDate: '',
            customEndDate: '',

            // Filter Halaman 1: Rekapitulasi Pengaduan
            complaintsViewMode: 'all', // 'all' | 'oldest_open' | 'petugas_workload'
            complaintsStatusFilter: '',
            complaintsEvidenceFilter: '', // '' | 'with' | 'without'
            complaintsPetugasFilter: '',
            complaintsSearch: '',

            // Filter Halaman 2: Konsultasi AI
            aiSearch: '',
            aiResolutionFilter: '',

            // Filter Halaman 3: Audit Pengetahuan
            kbSearch: '',
            kbHealthFilter: '',

            // Payload dari Server
            meta: null,
            petugasInfo: null,
            aiConfigured: false,
            reports: {
                complaints: null,
                ai_consultations: null,
                knowledge_audit: null,
            },
            summaries: {
                complaints: null,
                ai_consultations: null,
            },

            // State Slide-Over Drawer Ringkasan AI
            aiDrawerOpen: false,
            aiLoading: {
                complaints: false,
                ai_consultations: false,
            },
            aiError: {
                complaints: '',
                ai_consultations: '',
            },
            editingSummaryType: null,
            savingSummaryEdit: false,
            summaryDraft: {
                ringkasan_umum: '',
                pola_dominan: [],
                rekomendasi_tindak_lanjut: [],
            },

            // Modal Detail Anonim
            detailModal: null,

            init() {
                window.addEventListener('silapma:petugas-page-changed', (event) => {
                    const nextPage = event?.detail?.page || '';
                    if (pageToTabMap[nextPage]) {
                        const returningFromOtherMenu = !this.wasOnReportPage;
                        this.wasOnReportPage = true;
                        this.activateReportPage(pageToTabMap[nextPage], returningFromOtherMenu);
                    } else {
                        this.wasOnReportPage = false;
                        this.exportMenuOpen = false;
                        if (this.aiDrawerOpen) this.closeAiDrawer();
                    }
                });

                if (pageToTabMap[initialPageFromServer]) {
                    this.activateReportPage(pageToTabMap[initialPageFromServer], false);
                }
            },

            activateReportPage(tabKey, returningFromOtherMenu = false) {
                this.activeTab = tabKey;
                this.exportMenuOpen = false;
                if (this.editingSummaryType && this.editingSummaryType !== tabKey) {
                    this.cancelEditSummary();
                }
                if (!this.supportsAiSummary() && this.aiDrawerOpen) {
                    this.closeAiDrawer();
                }
                const isStale = (Date.now() - this.lastFetchedAt) > 15000;
                if ((!this.loaded || (returningFromOtherMenu && isStale)) && !this.loading) {
                    this.fetchReports(false);
                }
            },

            currentHeader() {
                return {
                    complaints: {
                        title: 'Rekapitulasi Pengaduan',
                        subtitle: 'Evaluasi penyelesaian pengaduan, bukti lampiran, dan kontribusi petugas',
                    },
                    ai_consultations: {
                        title: 'Laporan Konsultasi AI',
                        subtitle: 'Efektivitas jawaban chatbot, topik pedoman, dan pertanyaan belum ada pedoman',
                    },
                    knowledge_audit: {
                        title: 'Audit Basis Pengetahuan',
                        subtitle: 'Pemakaian pedoman oleh Asisten AI dan kelengkapan dokumen sumber resmi',
                    },
                }[this.activeTab] || {
                    title: 'Laporan Bidang',
                    subtitle: 'Ringkasan data operasional layanan SILAPMA',
                };
            },

            exportFormatMeta() {
                return {
                    pdf: {
                        short: 'PDF',
                        ext: 'pdf',
                        title: 'Dokumen PDF Cetak',
                        badgeClass: 'border-rose-200 bg-rose-50 text-rose-700',
                    },
                    excel: {
                        short: 'XLSX',
                        ext: 'xlsx',
                        title: 'Spreadsheet Excel (.xlsx)',
                        badgeClass: 'border-emerald-200 bg-emerald-50 text-emerald-700',
                    },
                    word: {
                        short: 'DOCX',
                        ext: 'docx',
                        title: 'Dokumen Word (.docx)',
                        badgeClass: 'border-sky-200 bg-sky-50 text-sky-700',
                    },
                }[this.exportFormat] || {
                    short: 'FILE',
                    ext: 'pdf',
                    title: 'Dokumen Laporan',
                    badgeClass: 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]',
                };
            },

            exportStatusText() {
                if (this.exportElapsedSec < 2.0) {
                    return 'Mengumpulkan data laporan anonim, KPI, dan ringkasan eksekutif periode aktif...';
                }
                if (this.exportElapsedSec < 6.0) {
                    return 'Menyusun tabel, lampiran bukti, dan tata letak dokumen ' + this.exportFormatMeta().short + '...';
                }
                return 'Data laporan berukuran besar sedang dikompilasi oleh server. Proses masih berjalan normal...';
            },

            extractFilenameFromHeader(disposition, fallbackName) {
                if (!disposition) return fallbackName;

                const utf8Match = disposition.match(/filename\*\s*=\s*UTF-8''([^;\r\n]+)/i);
                if (utf8Match && utf8Match[1]) {
                    try {
                        return decodeURIComponent(utf8Match[1].trim());
                    } catch (e) {
                        // fallback ke regex standar
                    }
                }

                const asciiMatch = disposition.match(/filename\s*=\s*"?([^";\r\n]+)"?/i);
                if (asciiMatch && asciiMatch[1]) {
                    return asciiMatch[1].trim();
                }

                return fallbackName;
            },

            async downloadExport(format) {
                if (this.exporting || this.loading || !this.loaded) return;

                this.exportMenuOpen = false;
                this.exportFormat = format;
                this.exporting = true;
                this.exportElapsedSec = 0;
                this.feedbackMessage = '';
                this.syncBodyScrollLock();

                const startedAt = performance.now();
                if (this.exportTimer) clearInterval(this.exportTimer);
                this.exportTimer = setInterval(() => {
                    this.exportElapsedSec = (performance.now() - startedAt) / 1000;
                }, 100);

                try {
                    const url = this.buildExportUrl(format);
                    const response = await fetch(url, {
                        method: 'GET',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    const contentType = (response.headers.get('content-type') || '').toLowerCase();

                    if (response.status === 401 || response.status === 419) {
                        this.showFeedback('Sesi login Anda telah berakhir. Muat ulang halaman lalu coba ekspor kembali.', 'error');
                        return;
                    }

                    if (!response.ok) {
                        let errMsg = 'Gagal menyusun dokumen ' + this.exportFormatMeta().short + ' (HTTP ' + response.status + ').';
                        if (contentType.includes('application/json')) {
                            try {
                                const errJson = await response.json();
                                if (errJson?.message) errMsg = errJson.message;
                            } catch (e) {
                                // gunakan pesan default
                            }
                        }
                        this.showFeedback(errMsg, 'error');
                        return;
                    }

                    if (contentType.includes('text/html')) {
                        this.showFeedback('Sesi login mungkin telah berakhir. Muat ulang halaman lalu ulangi ekspor laporan.', 'error');
                        return;
                    }

                    const blob = await response.blob();
                    const disposition = response.headers.get('content-disposition') || '';
                    const fallbackName = 'SILAPMA-' + this.activeTab + '.' + this.exportFormatMeta().ext;
                    const filename = this.extractFilenameFromHeader(disposition, fallbackName);

                    const blobUrl = URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = blobUrl;
                    link.download = filename;
                    link.style.display = 'none';
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);

                    setTimeout(() => URL.revokeObjectURL(blobUrl), 15000);

                    const durationLabel = ((performance.now() - startedAt) / 1000).toFixed(1).replace('.', ',');
                    this.showFeedback(
                        this.exportFormatMeta().title + ' (' + filename + ') berhasil diunduh dalam ' + durationLabel + ' detik.'
                    );
                } catch (error) {
                    this.showFeedback('Koneksi terputus saat mengunduh laporan. Pastikan koneksi stabil lalu coba lagi.', 'error');
                } finally {
                    if (this.exportTimer) {
                        clearInterval(this.exportTimer);
                        this.exportTimer = null;
                    }
                    this.exporting = false;
                    this.syncBodyScrollLock();
                }
            },

            supportsAiSummary() {
                return this.activeTab === 'complaints' || this.activeTab === 'ai_consultations';
            },

            activeSummaryType() {
                return this.activeTab === 'ai_consultations' ? 'ai_consultations' : 'complaints';
            },

            activeSummary() {
                return this.summaries[this.activeSummaryType()] || null;
            },

            hasActiveSummary() {
                return Boolean(this.activeSummary());
            },

            activeSummaryDataCount() {
                if (this.activeSummaryType() === 'ai_consultations') {
                    return this.reports.ai_consultations?.kpis?.total_turns ?? 0;
                }
                return this.reports.complaints?.kpis?.total ?? 0;
            },

            syncBodyScrollLock() {
                const locked = Boolean(this.aiDrawerOpen || this.detailModal || this.exporting);
                document.body.classList.toggle('overflow-hidden', locked);
            },

            openAiDrawer() {
                if (!this.supportsAiSummary()) return;
                this.exportMenuOpen = false;
                this.aiDrawerOpen = true;
                this.syncBodyScrollLock();
            },

            closeAiDrawer() {
                this.aiDrawerOpen = false;
                this.cancelEditSummary();
                this.syncBodyScrollLock();
            },

            showFeedback(message, type = 'success') {
                this.feedbackMessage = message;
                this.feedbackType = type;
            },

            // =================================================================
            // KONTROL FILTER TERPADU (SELECT PERIODE + TANGGAL + STATUS + MODE)
            // =================================================================
            onPeriodPresetChange() {
                if (this.preset !== 'custom') {
                    this.customStartDate = '';
                    this.customEndDate = '';
                    this.fetchReports(true);
                } else if (this.customStartDate || this.customEndDate) {
                    this.fetchReports(true);
                }
            },

            onDateInputChange() {
                if (this.customStartDate || this.customEndDate) {
                    this.preset = 'custom';
                    this.fetchReports(true);
                } else if (this.preset === 'custom') {
                    this.preset = 'all';
                    this.fetchReports(true);
                }
            },

            onComplaintsStatusChange() {
                if (this.complaintsViewMode === 'oldest_open' && this.complaintsStatusFilter && !['pending', 'diproses'].includes(this.complaintsStatusFilter)) {
                    this.complaintsViewMode = 'all';
                }
                this.fetchReports(true);
            },

            onComplaintsViewModeChange() {
                if (this.complaintsViewMode !== 'all') {
                    this.complaintsPetugasFilter = '';
                }
                if (this.complaintsViewMode === 'oldest_open' && this.complaintsStatusFilter && !['pending', 'diproses'].includes(this.complaintsStatusFilter)) {
                    this.complaintsStatusFilter = '';
                    this.fetchReports(false);
                }
            },

            jumpToResolvedComplaints() {
                this.complaintsViewMode = 'all';
                this.complaintsPetugasFilter = '';
                if (this.complaintsStatusFilter !== 'selesai') {
                    this.complaintsStatusFilter = 'selesai';
                    this.fetchReports(false);
                }
            },

            complaintsWithEvidenceCount() {
                const kpiCount = this.reports.complaints?.kpis?.with_evidence;
                if (kpiCount !== null && kpiCount !== undefined) {
                    return kpiCount;
                }
                return (this.reports.complaints?.rows || []).filter((r) => Boolean(r.has_evidence)).length;
            },

            jumpToWithEvidence() {
                this.complaintsViewMode = 'all';
                this.complaintsPetugasFilter = '';
                this.complaintsEvidenceFilter = 'with';
            },

            jumpToOldestQueue() {
                this.complaintsViewMode = 'oldest_open';
                this.complaintsPetugasFilter = '';
                if (this.complaintsStatusFilter && !['pending', 'diproses'].includes(this.complaintsStatusFilter)) {
                    this.complaintsStatusFilter = '';
                    this.fetchReports(false);
                }
            },

            jumpToPetugasWorkload() {
                this.complaintsViewMode = 'petugas_workload';
                this.complaintsPetugasFilter = '';
            },

            inspectStaffComplaints(staffName) {
                this.complaintsPetugasFilter = staffName;
                this.complaintsViewMode = 'all';
            },

            clearComplaintsPetugasFilter() {
                this.complaintsPetugasFilter = '';
            },

            hasActiveComplaintFilters() {
                return this.preset !== 'all'
                    || this.customStartDate !== ''
                    || this.customEndDate !== ''
                    || this.complaintsViewMode !== 'all'
                    || this.complaintsStatusFilter !== ''
                    || this.complaintsEvidenceFilter !== ''
                    || this.complaintsPetugasFilter !== ''
                    || this.complaintsSearch.trim() !== '';
            },

            complaintFilterSummary() {
                const parts = [];
                if (this.complaintsViewMode === 'oldest_open') parts.push('Antrean Terlama');
                if (this.complaintsViewMode === 'petugas_workload') parts.push('Kontribusi Tim Petugas');
                if (this.complaintsStatusFilter) parts.push('Status ' + this.complaintsStatusFilter.replace('_', ' '));
                if (this.complaintsEvidenceFilter === 'with') parts.push('Dengan Lampiran');
                if (this.complaintsEvidenceFilter === 'without') parts.push('Tanpa Lampiran');
                if (this.complaintsPetugasFilter) parts.push('Penanggap ' + this.complaintsPetugasFilter);
                if (this.preset !== 'all') parts.push(this.meta?.period?.label || 'Periode terpilih');
                if (this.complaintsSearch.trim() !== '') parts.push('Cari "' + this.complaintsSearch.trim() + '"');
                return parts.join(', ');
            },

            resetComplaintFilters() {
                const needRefetch = this.preset !== 'all'
                    || this.customStartDate !== ''
                    || this.customEndDate !== ''
                    || this.complaintsStatusFilter !== '';

                this.preset = 'all';
                this.customStartDate = '';
                this.customEndDate = '';
                this.complaintsViewMode = 'all';
                this.complaintsStatusFilter = '';
                this.complaintsEvidenceFilter = '';
                this.complaintsPetugasFilter = '';
                this.complaintsSearch = '';

                if (needRefetch) {
                    this.fetchReports(true);
                }
            },

            buildQueryParams(includeTab = false) {
                const params = new URLSearchParams();
                if (includeTab) {
                    params.set('tab', this.activeTab);
                }
                params.set('preset', this.preset);
                if (this.preset === 'custom') {
                    if (this.customStartDate) params.set('start_date', this.customStartDate);
                    if (this.customEndDate) params.set('end_date', this.customEndDate);
                }
                if (this.complaintsStatusFilter) {
                    params.set('status', this.complaintsStatusFilter);
                }
                return params.toString();
            },

            buildExportUrl(format) {
                const base = {
                    pdf: endpoints.exportPdf,
                    excel: endpoints.exportExcel,
                    word: endpoints.exportWord,
                }[format] || endpoints.exportPdf;

                return base + '?' + this.buildQueryParams(true);
            },

            async fetchReports(isRefresh = false) {
                if (this.loading) return;
                this.loading = true;
                this.errorMessage = '';
                this.cancelEditSummary();

                try {
                    const url = endpoints.data + '?' + this.buildQueryParams(false);
                    const response = await fetch(url, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (!response.ok) {
                        throw new Error('Gagal memuat data laporan dari server (HTTP ' + response.status + ').');
                    }

                    const payload = await response.json();
                    this.meta = payload.meta || null;
                    this.petugasInfo = payload.petugas || null;
                    this.aiConfigured = Boolean(payload.ai_configured);
                    this.reports = payload.reports || {
                        complaints: null,
                        ai_consultations: null,
                        knowledge_audit: null,
                    };
                    this.summaries = payload.summaries || {
                        complaints: null,
                        ai_consultations: null,
                    };
                    this.loaded = true;
                    this.lastFetchedAt = Date.now();

                    if (isRefresh) {
                        this.showFeedback('Laporan diperbarui — ' + (this.meta?.period?.label || 'Semua Periode') + '.');
                    }
                } catch (error) {
                    this.errorMessage = error?.message || 'Terjadi kendala saat mengambil data laporan.';
                } finally {
                    this.loading = false;
                }
            },

            // =================================================================
            // FILTER BARIS DATA PER HALAMAN
            // =================================================================
            displayedComplaintRows() {
                let rows = [...(this.reports.complaints?.rows || [])];

                if (this.complaintsViewMode === 'oldest_open') {
                    rows = rows
                        .filter((r) => r.status === 'pending' || r.status === 'diproses')
                        .sort((a, b) => (b.durasi_hari ?? 0) - (a.durasi_hari ?? 0));
                }

                if (this.complaintsPetugasFilter) {
                    rows = rows.filter((r) => (r.petugas_penanggap || '') === this.complaintsPetugasFilter);
                }

                if (this.complaintsEvidenceFilter === 'with') {
                    rows = rows.filter((r) => Boolean(r.has_evidence));
                } else if (this.complaintsEvidenceFilter === 'without') {
                    rows = rows.filter((r) => !r.has_evidence);
                }

                const q = this.complaintsSearch.trim().toLowerCase();
                if (!q) return rows;

                return rows.filter((row) =>
                    (row.kode_tiket || '').toLowerCase().includes(q)
                    || (row.judul || '').toLowerCase().includes(q)
                    || (row.isi_lengkap || '').toLowerCase().includes(q)
                    || (row.tanggapan || '').toLowerCase().includes(q)
                    || (row.petugas_penanggap || '').toLowerCase().includes(q)
                );
            },

            filteredPetugasWorkload() {
                const list = this.reports.complaints?.charts?.petugas_workload || [];
                const q = this.complaintsSearch.trim().toLowerCase();
                if (!q) return list;

                return list.filter((s) =>
                    (s.nama || '').toLowerCase().includes(q)
                    || (s.jabatan || '').toLowerCase().includes(q)
                );
            },

            petugasInitials(name) {
                return String(name || 'P')
                    .trim()
                    .split(/\s+/)
                    .slice(0, 2)
                    .map((p) => p.charAt(0).toUpperCase())
                    .join('') || 'P';
            },

            filteredAiRows() {
                const rows = this.reports.ai_consultations?.rows || [];
                const q = this.aiSearch.trim().toLowerCase();
                const resFilter = this.aiResolutionFilter;

                return rows.filter((row) => {
                    if (resFilter && row.status_resolusi !== resFilter) return false;
                    if (!q) return true;
                    return (row.kode_sesi || '').toLowerCase().includes(q)
                        || (row.pertanyaan || '').toLowerCase().includes(q)
                        || (row.jawaban_lengkap || '').toLowerCase().includes(q)
                        || (row.citations_label || '').toLowerCase().includes(q);
                });
            },

            filteredKnowledgeRows() {
                const rows = this.reports.knowledge_audit?.rows || [];
                const q = this.kbSearch.trim().toLowerCase();
                const health = this.kbHealthFilter;

                return rows.filter((row) => {
                    if (health && row.health_status !== health) return false;
                    if (!q) return true;
                    return (row.kode_butir || '').toLowerCase().includes(q)
                        || (row.judul || '').toLowerCase().includes(q)
                        || (row.sumber_pedoman || '').toLowerCase().includes(q);
                });
            },

            // =================================================================
            // RINGKASAN EKSEKUTIF AI (ON-DEMAND + HUMAN-IN-THE-LOOP)
            // =================================================================
            async generateAiSummary(type, forceRefresh = false) {
                if (this.aiLoading[type]) return;
                this.aiLoading[type] = true;
                this.aiError[type] = '';
                this.cancelEditSummary();

                try {
                    const body = {
                        type,
                        preset: this.preset,
                        start_date: this.preset === 'custom' && this.customStartDate ? this.customStartDate : null,
                        end_date: this.preset === 'custom' && this.customEndDate ? this.customEndDate : null,
                        status: type === 'complaints' && this.complaintsStatusFilter ? this.complaintsStatusFilter : null,
                        force_refresh: forceRefresh,
                    };

                    const response = await fetch(endpoints.aiGenerate, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify(body),
                    });

                    const payload = await response.json();
                    if (!response.ok) {
                        this.aiError[type] = payload?.message || 'Gagal menyusun ringkasan AI.';
                        return;
                    }

                    this.summaries[type] = payload.summary || null;
                    this.showFeedback(payload?.message || 'Ringkasan Eksekutif AI berhasil disusun.');
                } catch (error) {
                    this.aiError[type] = 'Koneksi terputus saat menghubungi layanan Gemini AI. Silakan coba lagi.';
                } finally {
                    this.aiLoading[type] = false;
                }
            },

            startEditSummary(type) {
                const current = this.summaries[type];
                if (!current) return;

                this.editingSummaryType = type;
                this.summaryDraft = {
                    ringkasan_umum: current.ringkasan_umum || '',
                    pola_dominan: (current.pola_dominan || []).map((p) => ({
                        judul: p.judul || '',
                        uraian: p.uraian || '',
                    })),
                    rekomendasi_tindak_lanjut: (current.rekomendasi_tindak_lanjut || []).map((r) => ({
                        aksi: r.aksi || '',
                        solusi: r.solusi || '',
                        prioritas: r.prioritas || 'Sedang',
                    })),
                };
            },

            cancelEditSummary() {
                this.editingSummaryType = null;
                this.savingSummaryEdit = false;
            },

            addDraftPattern() {
                if (this.summaryDraft.pola_dominan.length >= 6) return;
                this.summaryDraft.pola_dominan.push({ judul: '', uraian: '' });
            },

            removeDraftPattern(index) {
                if (this.summaryDraft.pola_dominan.length <= 1) return;
                this.summaryDraft.pola_dominan.splice(index, 1);
            },

            addDraftRecommendation() {
                if (this.summaryDraft.rekomendasi_tindak_lanjut.length >= 6) return;
                this.summaryDraft.rekomendasi_tindak_lanjut.push({ aksi: '', solusi: '', prioritas: 'Sedang' });
            },

            removeDraftRecommendation(index) {
                if (this.summaryDraft.rekomendasi_tindak_lanjut.length <= 1) return;
                this.summaryDraft.rekomendasi_tindak_lanjut.splice(index, 1);
            },

            async saveEditedSummary(type) {
                if (this.savingSummaryEdit) return;
                this.savingSummaryEdit = true;
                this.aiError[type] = '';

                try {
                    const response = await fetch(endpoints.aiUpdate, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            type,
                            preset: this.preset,
                            start_date: this.preset === 'custom' && this.customStartDate ? this.customStartDate : null,
                            end_date: this.preset === 'custom' && this.customEndDate ? this.customEndDate : null,
                            status: type === 'complaints' && this.complaintsStatusFilter ? this.complaintsStatusFilter : null,
                            ringkasan_umum: this.summaryDraft.ringkasan_umum,
                            pola_dominan: this.summaryDraft.pola_dominan,
                            rekomendasi_tindak_lanjut: this.summaryDraft.rekomendasi_tindak_lanjut,
                        }),
                    });

                    const payload = await response.json();
                    if (!response.ok) {
                        const firstErr = payload?.errors ? Object.values(payload.errors).flat()[0] : null;
                        this.aiError[type] = firstErr || payload?.message || 'Gagal menyimpan suntingan ringkasan.';
                        return;
                    }

                    this.summaries[type] = payload.summary || this.summaries[type];
                    this.editingSummaryType = null;
                    this.showFeedback(payload?.message || 'Suntingan ringkasan berhasil disimpan.');
                } catch (error) {
                    this.aiError[type] = 'Gagal menyimpan perubahan karena koneksi terputus.';
                } finally {
                    this.savingSummaryEdit = false;
                }
            },

            // =================================================================
            // MODAL DETAIL ANONIM
            // =================================================================
            openComplaintDetail(row) {
                this.detailModal = { type: 'complaint', item: row };
                this.syncBodyScrollLock();
            },

            openAiDetail(row) {
                this.detailModal = { type: 'ai', item: row };
                this.syncBodyScrollLock();
            },

            openKnowledgeDetail(row) {
                this.detailModal = { type: 'knowledge', item: row };
                this.syncBodyScrollLock();
            },

            closeDetailModal() {
                this.detailModal = null;
                this.syncBodyScrollLock();
            },

            // =================================================================
            // BADGE & DOT HELPER
            // =================================================================
            statusBadgeClass(status) {
                return {
                    selesai: 'bg-[#e8f5ee] text-[#1a6b3c] border-[#c3e6d1]',
                    diproses: 'bg-sky-50 text-sky-700 border-sky-200',
                    pending: 'bg-amber-50 text-amber-800 border-amber-200',
                    tidak_valid: 'bg-rose-50 text-rose-700 border-rose-200',
                }[status] || 'bg-gray-100 text-gray-700 border-gray-200';
            },

            statusDotClass(status) {
                return {
                    selesai: 'bg-[#1a6b3c]',
                    diproses: 'bg-sky-500',
                    pending: 'bg-amber-500',
                    tidak_valid: 'bg-rose-500',
                }[status] || 'bg-gray-400';
            },

            aiResolutionBadgeClass(status) {
                return {
                    tuntas_ai: 'bg-[#e8f5ee] text-[#1a6b3c] border-[#c3e6d1]',
                    eskalasi_pengaduan: 'bg-amber-50 text-amber-800 border-amber-200',
                    tanpa_rujukan: 'bg-gray-100 text-gray-600 border-gray-200',
                }[status] || 'bg-gray-100 text-gray-600 border-gray-200';
            },

            kbHealthBadgeClass(status) {
                return {
                    optimal: 'bg-[#e8f5ee] text-[#1a6b3c] border-[#c3e6d1]',
                    perlu_dokumen: 'bg-sky-50 text-sky-700 border-sky-200',
                    belum_dirujuk: 'bg-amber-50 text-amber-800 border-amber-200',
                    nonaktif: 'bg-gray-100 text-gray-500 border-gray-200',
                }[status] || 'bg-gray-100 text-gray-600 border-gray-200';
            },

            priorityBadgeClass(prioritas) {
                return {
                    Tinggi: 'bg-rose-50 text-rose-700 border-rose-200',
                    Sedang: 'bg-amber-50 text-amber-800 border-amber-200',
                    Normal: 'bg-[#e8f5ee] text-[#1a6b3c] border-[#c3e6d1]',
                }[prioritas] || 'bg-gray-100 text-gray-600 border-gray-200';
            },
        };
    }
</script>