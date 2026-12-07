@php
    $exportType = $reportType ?? 'complaints';
    $exportUrlTemplate = route('super_admin.reports.export', ['type' => $exportType, 'format' => '__FORMAT__']);
@endphp

@once
<style>
    @keyframes saExpPop {
        0% { opacity: 0; transform: translateY(12px) scale(0.96); }
        100% { opacity: 1; transform: translateY(0) scale(1); }
    }
    @keyframes saExpDrop {
        0% { opacity: 0; transform: translateY(-6px) scale(0.98); }
        100% { opacity: 1; transform: translateY(0) scale(1); }
    }
    @keyframes saExpBeam {
        0% { transform: translateX(-100%); }
        60% { transform: translateX(85%); }
        100% { transform: translateX(260%); }
    }
    @keyframes saExpHalo {
        0% { transform: scale(0.88); opacity: 0.6; }
        75% { transform: scale(1.38); opacity: 0; }
        100% { transform: scale(1.38); opacity: 0; }
    }
    @keyframes saExpCheckPop {
        0% { opacity: 0; transform: scale(0.6); }
        70% { opacity: 1; transform: scale(1.08); }
        100% { opacity: 1; transform: scale(1); }
    }

    .sa-exp-dropdown {
        animation: saExpDrop 200ms cubic-bezier(0.16, 1, 0.3, 1) both !important;
    }
    .sa-exp-overlay-ease {
        transition-property: opacity !important;
        transition-duration: 240ms !important;
        transition-timing-function: ease !important;
    }
    .sa-exp-card {
        animation: saExpPop 300ms cubic-bezier(0.16, 1, 0.3, 1) both !important;
    }
    .sa-exp-beam {
        animation: saExpBeam 1.35s cubic-bezier(0.4, 0, 0.2, 1) infinite !important;
    }
    .sa-exp-halo {
        animation: saExpHalo 1.8s cubic-bezier(0.16, 1, 0.3, 1) infinite !important;
    }
    .sa-exp-check {
        animation: saExpCheckPop 360ms cubic-bezier(0.16, 1, 0.3, 1) both !important;
    }
    .sa-exp-step-ease {
        transition-property: background-color, border-color, color, opacity !important;
        transition-duration: 260ms !important;
        transition-timing-function: ease !important;
    }
</style>
@endonce

<div
    x-data="superAdminExportMenu(@js($exportUrlTemplate))"
    @keydown.escape.window="if (exportOpen && !exportingFormat) exportOpen = false"
    @scroll.window="if (exportOpen) updatePosition()"
    @resize.window="if (exportOpen) updatePosition()"
    class="relative"
>
    <button
        type="button"
        x-ref="exportBtn"
        @click.stop="toggleExport()"
        :disabled="Boolean(exportingFormat)"
        class="inline-flex items-center justify-center gap-2 rounded-xl border border-[#1a6b3c]/35 bg-[#f4faf6] px-4 py-2.5 text-sm font-semibold text-[#1a6b3c] transition hover:border-[#1a6b3c] hover:bg-[#e8f5ee] disabled:opacity-60"
    >
        <svg x-show="!exportingFormat" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
        </svg>
        <svg x-show="Boolean(exportingFormat)" x-cloak class="sa-spin h-4 w-4 shrink-0 text-[#1a6b3c]" fill="none" viewBox="0 0 24 24" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
        </svg>
        <span x-text="exportingFormat ? ('Mengekspor ' + exportingFormat.toUpperCase() + '...') : 'Ekspor Laporan'"></span>
        <svg
            :class="exportOpen ? 'rotate-180' : ''"
            class="h-3.5 w-3.5 shrink-0 opacity-75 transition-transform duration-150"
            fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"
        >
            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
        </svg>
    </button>

    {{-- 1. DROPDOWN MENU EKSPOR (TELEPORT KE BODY) --}}
    <template x-teleport="body">
        <div
            x-show="exportOpen"
            x-cloak
            :style="menuStyle"
            @click.outside="if (!exportingFormat) exportOpen = false"
            class="sa-exp-dropdown fixed w-72 overflow-hidden rounded-2xl border border-[#d6e7dd] bg-white shadow-2xl"
        >
            <div class="border-b border-gray-100 bg-[#f8fbf9] px-4 py-3">
                <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">Dokumen Resmi FST UINSU</p>
                <p class="mt-0.5 text-[11px] text-gray-500">Kop surat &amp; tanda tangan otomatis dari Pengaturan Sistem.</p>
            </div>

            <label class="flex cursor-pointer items-start gap-2.5 border-b border-gray-100 bg-white px-4 py-3 text-xs hover:bg-[#fafcfa]">
                <input
                    type="checkbox"
                    x-model="includeAi"
                    :disabled="Boolean(exportingFormat)"
                    class="mt-0.5 h-4 w-4 rounded border-gray-300 text-[#1a6b3c] focus:ring-[#1a6b3c]"
                >
                <div>
                    <p class="font-bold text-gray-800">Sertakan Ringkasan &amp; Saran AI</p>
                    <p class="mt-0.5 text-[10.5px] leading-snug text-gray-500">Memuat 2 paragraf analisis, rangkuman, dan rekomendasi Prodi.</p>
                </div>
            </label>

            <div class="divide-y divide-gray-100 p-1.5">
                <button
                    type="button"
                    @click="triggerExport('pdf')"
                    :disabled="Boolean(exportingFormat)"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition hover:bg-[#f4faf6] disabled:opacity-50"
                >
                    <span class="sa-mono flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-[10px] font-bold text-rose-700">PDF</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-gray-900">Dokumen PDF (.pdf)</p>
                        <p class="text-[10.5px] text-gray-500">Siap cetak A4 &amp; arsip pimpinan</p>
                    </div>
                </button>

                <button
                    type="button"
                    @click="triggerExport('docx')"
                    :disabled="Boolean(exportingFormat)"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition hover:bg-[#f4faf6] disabled:opacity-50"
                >
                    <span class="sa-mono flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-sky-200 bg-sky-50 text-[10px] font-bold text-sky-700">DOC</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-gray-900">Microsoft Word (.docx)</p>
                        <p class="text-[10.5px] text-gray-500">Dapat disunting ulang sebelum cetak</p>
                    </div>
                </button>

                <button
                    type="button"
                    @click="triggerExport('xlsx')"
                    :disabled="Boolean(exportingFormat)"
                    class="flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition hover:bg-[#f4faf6] disabled:opacity-50"
                >
                    <span class="sa-mono flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-[#c3e6d1] bg-[#e8f5ee] text-[10px] font-bold text-[#1a6b3c]">XLS</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-bold text-gray-900">Microsoft Excel (.xlsx)</p>
                        <p class="text-[10.5px] text-gray-500">Workbook multi-sheet siap olah</p>
                    </div>
                </button>
            </div>
        </div>
    </template>

    {{-- 2. OVERLAY MODAL ANIMASI PROSES CETAK / EKSPOR LAPORAN --}}
    <template x-teleport="body">
        <div
            x-show="exportModalOpen"
            x-transition:enter="sa-exp-overlay-ease"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="sa-exp-overlay-ease"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            x-cloak
            class="fixed inset-0 z-[105] !m-0 flex items-center justify-center bg-[#0d2318]/55 p-4 backdrop-blur-[2.5px]"
            role="dialog"
            aria-modal="true"
            aria-label="Proses Ekspor Laporan"
        >
            <div class="sa-exp-card w-full max-w-md overflow-hidden rounded-2xl border border-[#cce3d5] bg-white shadow-2xl">
                {{-- Bilah Animasi Atas --}}
                <div class="h-1.5 w-full overflow-hidden bg-[#e8f5ee]">
                    <div
                        x-show="exportState === 'working'"
                        class="sa-exp-beam h-full w-2/5 rounded-full bg-gradient-to-r from-[#1a6b3c] via-emerald-400 to-[#1a6b3c]"
                    ></div>
                    <div
                        x-show="exportState === 'done'"
                        x-cloak
                        class="h-full w-full bg-[#1a6b3c]"
                    ></div>
                    <div
                        x-show="exportState === 'error'"
                        x-cloak
                        class="h-full w-full bg-rose-500"
                    ></div>
                </div>

                <div class="p-6">
                    {{-- Header Visual + Penghitung Detik --}}
                    <div class="flex items-center gap-4">
                        <div class="relative flex h-16 w-16 shrink-0 items-center justify-center">
                            {{-- State Sedang Memproses --}}
                            <template x-if="exportState === 'working'">
                                <div class="relative flex h-16 w-16 items-center justify-center">
                                    <span class="sa-exp-halo absolute inset-0 rounded-full bg-[#1a6b3c]/20"></span>
                                    <span class="sa-spin absolute inset-0 rounded-full border-[2.5px] border-[#d4e9dd] border-t-[#1a6b3c]"></span>
                                    <span
                                        :class="formatBadgeClass(activeFormat)"
                                        class="sa-mono relative flex h-10 w-10 items-center justify-center rounded-xl border text-[10px] font-extrabold shadow-2xs"
                                        x-text="formatShortLabel(activeFormat)"
                                    ></span>
                                </div>
                            </template>

                            {{-- State Selesai --}}
                            <template x-if="exportState === 'done'">
                                <div class="sa-exp-check flex h-14 w-14 items-center justify-center rounded-full border-2 border-[#a7dec0] bg-[#e8f5ee] text-[#1a6b3c]">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                </div>
                            </template>

                            {{-- State Error --}}
                            <template x-if="exportState === 'error'">
                                <div class="sa-exp-check flex h-14 w-14 items-center justify-center rounded-full border-2 border-rose-200 bg-rose-50 text-rose-600">
                                    <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                                    </svg>
                                </div>
                            </template>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span
                                    :class="exportState === 'error'
                                        ? 'border-rose-200 bg-rose-50 text-rose-700'
                                        : 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]'"
                                    class="rounded-full border px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider"
                                    x-text="exportState === 'done' ? 'Unduhan Dimulai' : (exportState === 'error' ? 'Ekspor Gagal' : ('Format ' + activeFormat.toUpperCase()))"
                                ></span>
                                <span
                                    class="sa-mono rounded-full border border-gray-200 bg-[#f8faf9] px-2 py-0.5 text-[11px] font-bold text-[#1a6b3c]"
                                    x-text="elapsedSec.toFixed(1).replace('.', ',') + ' dtk'"
                                ></span>
                            </div>

                            <h3
                                class="brand mt-1.5 text-base font-bold text-gray-900"
                                x-text="exportState === 'done'
                                    ? 'Dokumen Laporan Berhasil Dibuat!'
                                    : (exportState === 'error'
                                        ? 'Gagal Memproses Dokumen'
                                        : 'Menyiapkan Dokumen Laporan...')"
                            ></h3>
                            <p class="mt-0.5 truncate text-xs text-gray-500" x-text="exportState === 'done' ? downloadedName : activePeriodLabel"></p>
                        </div>
                    </div>

                    {{-- Daftar Tahapan Progres --}}
                    <div x-show="exportState !== 'error'" class="mt-5 space-y-2">
                        <template x-for="(step, idx) in exportSteps" :key="idx">
                            <div
                                :class="exportStepIndex > idx
                                    ? 'border-[#c3e6d1] bg-[#f4faf6] text-[#0f3d23]'
                                    : (exportStepIndex === idx
                                        ? 'border-[#1a6b3c]/45 bg-white text-gray-900 shadow-2xs'
                                        : 'border-gray-100 bg-gray-50/70 text-gray-400')"
                                class="sa-exp-step-ease flex items-center gap-3 rounded-xl border px-3.5 py-2.5 text-xs"
                            >
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center">
                                    <svg x-show="exportStepIndex > idx" class="h-4 w-4 text-[#1a6b3c]" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                    </svg>
                                    <svg x-show="exportStepIndex === idx && exportState === 'working'" class="sa-spin h-4 w-4 text-[#1a6b3c]" fill="none" viewBox="0 0 24 24">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                                    </svg>
                                    <span x-show="exportStepIndex < idx" class="h-2 w-2 rounded-full bg-gray-300"></span>
                                </span>
                                <span class="font-semibold" x-text="step"></span>
                            </div>
                        </template>
                    </div>

                    {{-- Pesan Error Jika Gagal --}}
                    <div x-show="exportState === 'error'" x-cloak class="mt-4 space-y-4">
                        <div class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-3 text-xs leading-relaxed text-rose-800" x-text="exportError"></div>
                        <div class="flex justify-end">
                            <button
                                type="button"
                                @click="closeExportModal()"
                                class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                            >
                                Tutup
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>

@once
<script>
    function superAdminExportMenu(exportUrlTemplate) {
        return {
            exportOpen: false,
            includeAi: true,
            exportingFormat: '',
            activeFormat: 'pdf',
            activePeriodLabel: 'Semua Periode',
            exportModalOpen: false,
            exportState: 'working', // working | done | error
            exportSteps: [],
            exportStepIndex: 0,
            exportError: '',
            downloadedName: '',
            elapsedSec: 0,
            elapsedTimer: null,
            stepTimers: [],
            menuStyle: 'top:0px;left:0px;z-index:99;',

            toggleExport() {
                if (this.exportingFormat) return;
                this.exportError = '';
                this.exportOpen = !this.exportOpen;
                if (this.exportOpen) {
                    this.updatePosition();
                }
            },

            updatePosition() {
                const btn = this.$refs.exportBtn;
                if (!btn) return;
                const rect = btn.getBoundingClientRect();

                if (rect.bottom < 0 || rect.top > window.innerHeight) {
                    if (!this.exportingFormat) this.exportOpen = false;
                    return;
                }

                const menuWidth = 288;
                const margin = 12;
                const top = Math.round(rect.bottom + 8);
                const left = Math.round(
                    Math.max(margin, Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - margin))
                );

                this.menuStyle = `top:${top}px;left:${left}px;z-index:99;`;
            },

            getParentFilters() {
                const parentEl = this.$el?.parentElement?.closest('[x-data]');
                const parent = (parentEl && window.Alpine && typeof Alpine.$data === 'function')
                    ? Alpine.$data(parentEl)
                    : null;

                return {
                    preset: parent?.preset || 'all',
                    startDate: parent?.startDate || '',
                    endDate: parent?.endDate || '',
                    kategoriId: parent?.kategoriId || '',
                    statusFilter: parent?.statusFilter || '',
                    periodLabel: parent?.data?.period?.label || 'Semua Periode',
                };
            },

            formatShortLabel(fmt) {
                return { pdf: 'PDF', docx: 'DOC', xlsx: 'XLS' }[fmt] || 'DOC';
            },

            formatBadgeClass(fmt) {
                return {
                    pdf: 'border-rose-200 bg-rose-50 text-rose-700',
                    docx: 'border-sky-200 bg-sky-50 text-sky-700',
                    xlsx: 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]',
                }[fmt] || 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]';
            },

            startTimers(withAi) {
                this.clearTimers();
                this.elapsedSec = 0;
                const t0 = performance.now();
                this.elapsedTimer = setInterval(() => {
                    this.elapsedSec = (performance.now() - t0) / 1000;
                }, 100);

                if (withAi) {
                    this.stepTimers.push(setTimeout(() => {
                        if (this.exportState === 'working') this.exportStepIndex = 1;
                    }, 550));
                    this.stepTimers.push(setTimeout(() => {
                        if (this.exportState === 'working') this.exportStepIndex = 2;
                    }, 3600));
                } else {
                    this.stepTimers.push(setTimeout(() => {
                        if (this.exportState === 'working') this.exportStepIndex = 1;
                    }, 500));
                }
            },

            clearTimers() {
                if (this.elapsedTimer) {
                    clearInterval(this.elapsedTimer);
                    this.elapsedTimer = null;
                }
                for (const id of this.stepTimers) clearTimeout(id);
                this.stepTimers = [];
            },

            closeExportModal() {
                this.clearTimers();
                this.exportModalOpen = false;
                document.body.classList.remove('overflow-hidden');
            },

            async triggerExport(format) {
                if (this.exportingFormat) return;

                const filters = this.getParentFilters();
                this.exportOpen = false;
                this.exportingFormat = format;
                this.activeFormat = format;
                this.activePeriodLabel = 'Periode: ' + filters.periodLabel;
                this.exportError = '';
                this.downloadedName = '';
                this.exportState = 'working';
                this.exportStepIndex = 0;

                const fmtName = { pdf: 'PDF A4', docx: 'Microsoft Word (.docx)', xlsx: 'Microsoft Excel (.xlsx)' }[format] || format.toUpperCase();
                this.exportSteps = this.includeAi
                    ? [
                        'Mengumpulkan data laporan & kop surat FST UINSU',
                        'Menyusun Ringkasan Eksekutif & Saran AI',
                        'Merakit dokumen ' + fmtName + ' & menyiapkan unduhan',
                    ]
                    : [
                        'Mengumpulkan data laporan & kop surat FST UINSU',
                        'Merakit dokumen ' + fmtName + ' & menyiapkan unduhan',
                    ];

                this.exportModalOpen = true;
                document.body.classList.add('overflow-hidden');
                this.startTimers(this.includeAi);

                try {
                    const params = new URLSearchParams();
                    params.set('preset', filters.preset);
                    if (filters.preset === 'custom') {
                        if (filters.startDate) params.set('start_date', filters.startDate);
                        if (filters.endDate) params.set('end_date', filters.endDate);
                    }
                    if (filters.kategoriId) params.set('kategori_id', filters.kategoriId);
                    if (filters.statusFilter) params.set('status', filters.statusFilter);
                    params.set('include_ai', this.includeAi ? '1' : '0');

                    const url = exportUrlTemplate.replace('__FORMAT__', format) + '?' + params.toString();

                    const res = await fetch(url, {
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });

                    if (!res.ok) {
                        let msg = 'Gagal membuat berkas ekspor laporan.';
                        try {
                            const errJson = await res.json();
                            if (errJson?.message) msg = errJson.message;
                        } catch (e) {}
                        this.clearTimers();
                        this.exportState = 'error';
                        this.exportError = msg;
                        return;
                    }

                    const blob = await res.blob();
                    const disp = res.headers.get('Content-Disposition') || '';
                    const match = disp.match(/filename\*?=(?:UTF-8''|"?)([^";]+)/i);
                    const filename = match
                        ? decodeURIComponent(match[1].replace(/"/g, '').trim())
                        : ('Laporan-SILAPMA.' + format);

                    this.clearTimers();
                    this.exportStepIndex = this.exportSteps.length;
                    this.downloadedName = filename;
                    this.exportState = 'done';

                    const blobUrl = URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = blobUrl;
                    link.download = filename;
                    document.body.appendChild(link);
                    link.click();
                    link.remove();
                    setTimeout(() => URL.revokeObjectURL(blobUrl), 3500);

                    setTimeout(() => {
                        this.exportModalOpen = false;
                        document.body.classList.remove('overflow-hidden');
                    }, 1150);
                } catch (err) {
                    this.clearTimers();
                    this.exportState = 'error';
                    this.exportError = 'Koneksi terputus saat mengunduh dokumen laporan.';
                } finally {
                    this.exportingFormat = '';
                }
            },
        };
    }
</script>
@endonce