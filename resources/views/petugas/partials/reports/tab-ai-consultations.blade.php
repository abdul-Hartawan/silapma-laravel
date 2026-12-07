{{-- =========================================================================
     HALAMAN 2: LAPORAN KONSULTASI AI (SELARAS DENGAN BASIS PENGETAHUAN AI)
     ========================================================================= --}}
<div
    x-show="activeTab === 'ai_consultations'"
    x-cloak
    x-data="{
        aiViewMode: 'all',
        aiDisplayedRows() {
            let rows = this.filteredAiRows();
            if (this.aiViewMode === 'gaps') {
                rows = rows.filter((r) => Boolean(r.is_knowledge_gap) || r.status_resolusi === 'tanpa_rujukan');
            }
            return rows;
        },
        aiTopCitationsFiltered() {
            const list = this.reports.ai_consultations?.charts?.top_citations || [];
            const q = (this.aiSearch || '').trim().toLowerCase();
            if (!q) return list;
            return list.filter((c) =>
                (c.code || '').toLowerCase().includes(q)
                || (c.label || '').toLowerCase().includes(q)
            );
        },
        aiHasActiveFilters() {
            return this.preset !== 'all'
                || this.customStartDate !== ''
                || this.customEndDate !== ''
                || this.aiViewMode !== 'all'
                || this.aiResolutionFilter !== ''
                || (this.aiSearch || '').trim() !== '';
        },
        aiFilterSummary() {
            const parts = [];
            if (this.aiViewMode === 'gaps') parts.push('Belum Ada Pedoman');
            if (this.aiViewMode === 'top_citations') parts.push('Pedoman Paling Sering Dikutip');
            if (this.aiResolutionFilter === 'tuntas_ai') parts.push('Tuntas di Chatbot');
            if (this.aiResolutionFilter === 'eskalasi_pengaduan') parts.push('Disarankan Melapor');
            if (this.aiResolutionFilter === 'tanpa_rujukan') parts.push('Belum Ada Pedoman');
            if (this.preset !== 'all') parts.push(this.meta?.period?.label || 'Periode terpilih');
            if ((this.aiSearch || '').trim() !== '') parts.push('Cari &quot;' + this.aiSearch.trim() + '&quot;');
            return parts.join(', ');
        },
        aiResetFilters() {
            const needRefetch = this.preset !== 'all'
                || this.customStartDate !== ''
                || this.customEndDate !== '';

            this.preset = 'all';
            this.customStartDate = '';
            this.customEndDate = '';
            this.aiViewMode = 'all';
            this.aiResolutionFilter = '';
            this.aiSearch = '';

            if (needRefetch) {
                this.fetchReports(true);
            }
        },
        aiJumpToGaps() {
            this.aiViewMode = 'gaps';
            this.aiResolutionFilter = '';
        },
        aiJumpToTopCitations() {
            this.aiViewMode = 'top_citations';
            this.aiResolutionFilter = '';
        },
        aiJumpToResolved() {
            this.aiViewMode = 'all';
            this.aiResolutionFilter = 'tuntas_ai';
        },
        aiResolutionDot(status) {
            return {
                tuntas_ai: 'bg-[#1a6b3c]',
                eskalasi_pengaduan: 'bg-amber-500',
                tanpa_rujukan: 'bg-gray-400',
            }[status] || 'bg-gray-400';
        }
    }"
    class="min-w-0 space-y-6"
>
    {{-- =====================================================================
         1. STRIP RINGKASAN KPI (ISTILAH SEDERHANA & MUDAH DIPAHAMI)
         ===================================================================== --}}
    <div class="grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
        {{-- KPI 1: Total Pertanyaan --}}
        <button
            type="button"
            @click="aiResetFilters()"
            :class="!aiHasActiveFilters() ? 'border-[#1a6b3c]/45 ring-1 ring-[#1a6b3c]/15' : 'hover:border-gray-300'"
            class="officer-surface flex items-center justify-between gap-3 p-4 text-left transition hover:shadow-md"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Total Pertanyaan</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-gray-900" x-text="reports.ai_consultations?.kpis?.total_turns ?? 0"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="reports.ai_consultations?.kpis?.total_sessions ?? 0"></span> sesi &middot;
                    rata-rata <span x-text="reports.ai_consultations?.kpis?.avg_turns_per_session ?? 0"></span>/sesi
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#e8f5ee] text-[#1a6b3c]">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                </svg>
            </span>
        </button>

        {{-- KPI 2: Tuntas di Chatbot --}}
        <button
            type="button"
            @click="aiJumpToResolved()"
            :class="aiViewMode === 'all' && aiResolutionFilter === 'tuntas_ai' ? 'border-[#1a6b3c]/45 ring-1 ring-[#1a6b3c]/15' : 'hover:border-[#1a6b3c]/35'"
            class="officer-surface flex items-center justify-between gap-3 p-4 text-left transition hover:shadow-md"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Tuntas di Chatbot</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-[#1a6b3c]" x-text="(reports.ai_consultations?.kpis?.deflection_rate ?? 0) + '%'"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="reports.ai_consultations?.kpis?.deflection_count ?? 0"></span> selesai tanpa perlu melapor
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                </svg>
            </span>
        </button>

        {{-- KPI 3: Sesuai Pedoman --}}
        <button
            type="button"
            @click="aiJumpToTopCitations()"
            :class="aiViewMode === 'top_citations' ? 'border-sky-400 ring-1 ring-sky-200' : 'hover:border-sky-300'"
            class="officer-surface flex items-center justify-between gap-3 p-4 text-left transition hover:shadow-md"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Sesuai Pedoman</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-sky-700" x-text="(reports.ai_consultations?.kpis?.citation_coverage_rate ?? 0) + '%'"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="reports.ai_consultations?.kpis?.cited_turns_count ?? 0"></span> mengutip pedoman atau FAQ
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                </svg>
            </span>
        </button>

        {{-- KPI 4: Belum Ada Pedoman --}}
        <button
            type="button"
            @click="aiJumpToGaps()"
            :class="aiViewMode === 'gaps' ? 'border-amber-400 ring-1 ring-amber-200' : 'hover:border-amber-300'"
            class="officer-surface flex items-center justify-between gap-3 p-4 text-left transition hover:shadow-md"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Belum Ada Pedoman</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-amber-700" x-text="reports.ai_consultations?.kpis?.knowledge_gap_count ?? 0"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="reports.ai_consultations?.kpis?.escalated_count ?? 0"></span> diarahkan melapor
                    (<span x-text="(reports.ai_consultations?.kpis?.escalation_rate ?? 0) + '%'"></span>)
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                </svg>
            </span>
        </button>
    </div>

    {{-- =====================================================================
         2. KARTU FILTER TERPISAH (GRID 12-KOLOM SELARAS BASIS PENGETAHUAN AI)
         ===================================================================== --}}
    <div class="officer-surface p-4 sm:p-5">
        <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-12">
            {{-- Baris 1: Kata Kunci, Tampilan, Resolusi --}}
            <div class="sm:col-span-2 lg:col-span-5">
                <label for="rep_ai_search" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Kata Kunci
                </label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-gray-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </span>
                    <input
                        id="rep_ai_search"
                        type="text"
                        x-model="aiSearch"
                        :placeholder="aiViewMode === 'top_citations' ? 'Cari kode atau judul pedoman...' : 'Cari kode sesi, pertanyaan mahasiswa, atau kode pedoman...'"
                        class="officer-field w-full rounded-xl py-2.5 pl-10 pr-9 text-sm placeholder:text-gray-400"
                    >
                    <button
                        type="button"
                        x-show="aiSearch.length > 0"
                        @click="aiSearch = ''"
                        class="absolute inset-y-0 right-0 flex w-9 items-center justify-center text-gray-400 transition hover:text-gray-700"
                        aria-label="Hapus kata kunci"
                    >
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="lg:col-span-4">
                <label for="rep_ai_view_mode" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Tampilan Laporan
                </label>
                <select
                    id="rep_ai_view_mode"
                    x-model="aiViewMode"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                >
                    <option value="all">Semua Riwayat Konsultasi</option>
                    <option value="gaps">Belum Ada Pedoman (Tanpa Rujukan)</option>
                    <option value="top_citations">Pedoman Paling Sering Dikutip</option>
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="rep_ai_resolution" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Hasil Konsultasi
                </label>
                <select
                    id="rep_ai_resolution"
                    x-model="aiResolutionFilter"
                    :disabled="aiViewMode !== 'all'"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-400"
                >
                    <option value="">Semua Hasil</option>
                    <option value="tuntas_ai">Tuntas di Chatbot</option>
                    <option value="eskalasi_pengaduan">Disarankan Melapor</option>
                    <option value="tanpa_rujukan">Belum Ada Pedoman</option>
                </select>
            </div>

            {{-- Baris 2: Periode, Dari Tanggal, Sampai Tanggal --}}
            <div class="lg:col-span-4">
                <label for="rep_ai_period" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Periode
                </label>
                <select
                    id="rep_ai_period"
                    x-model="preset"
                    @change="onPeriodPresetChange()"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                >
                    <option value="all">Semua Periode</option>
                    <option value="30d">30 Hari Terakhir</option>
                    <option value="this_month">Bulan Ini</option>
                    <option value="6m">6 Bulan Terakhir</option>
                    <option value="this_year">Tahun Ini</option>
                    <option value="custom">Rentang Kustom</option>
                </select>
            </div>

            <div class="lg:col-span-4">
                <label for="rep_ai_date_start" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Dari Tanggal
                </label>
                <input
                    id="rep_ai_date_start"
                    type="date"
                    x-model="customStartDate"
                    @change="onDateInputChange()"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                >
            </div>

            <div class="lg:col-span-4">
                <label for="rep_ai_date_end" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Sampai Tanggal
                </label>
                <input
                    id="rep_ai_date_end"
                    type="date"
                    x-model="customEndDate"
                    @change="onDateInputChange()"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                >
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2.5 border-t border-gray-100 pt-3.5 text-xs">
            <p class="text-gray-500">
                Menampilkan
                <strong
                    class="font-semibold tabular-nums text-gray-900"
                    x-text="aiViewMode === 'top_citations' ? aiTopCitationsFiltered().length : aiDisplayedRows().length"
                ></strong>
                <span x-text="aiViewMode === 'top_citations' ? 'pedoman dikutip' : ('dari ' + (reports.ai_consultations?.rows?.length ?? 0) + ' percakapan')"></span>
                <span x-show="aiFilterSummary()" class="text-gray-400">
                    &middot; <span x-html="aiFilterSummary()"></span>
                </span>
            </p>

            <button
                type="button"
                x-show="aiHasActiveFilters()"
                @click="aiResetFilters()"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-600 transition hover:border-gray-300 hover:bg-gray-50 hover:text-gray-900"
            >
                <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
                <span>Reset Filter</span>
            </button>
        </div>
    </div>

    {{-- =====================================================================
         3. KARTU TABEL LAPORAN TERPISAH (+ TOMBOL RINGKASAN AI DI KEPALA KARTU)
         ===================================================================== --}}
    <div class="officer-surface overflow-hidden">
        <div class="flex flex-col justify-between gap-3 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center">
            <div class="min-w-0">
                <h3
                    class="brand text-base font-bold text-gray-900"
                    x-text="aiViewMode === 'gaps'
                        ? 'Pertanyaan Belum Memiliki Pedoman'
                        : (aiViewMode === 'top_citations' ? 'Pedoman & FAQ Paling Sering Dikutip' : 'Riwayat Konsultasi Chatbot AI')"
                ></h3>
                <p class="mt-0.5 text-xs text-gray-400">
                    Nama lengkap, NIM, email, dan kontak mahasiswa dalam transkrip otomatis disensor.
                </p>
            </div>

            <button
                type="button"
                @click="openAiDrawer()"
                :disabled="loading || !loaded"
                class="inline-flex w-fit shrink-0 items-center gap-2 rounded-xl border border-[#1a6b3c]/35 bg-[#f4faf6] px-3.5 py-2 text-xs font-semibold text-[#1a6b3c] transition hover:border-[#1a6b3c] hover:bg-[#e8f5ee] disabled:cursor-not-allowed disabled:opacity-50"
            >
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                </svg>
                <span>Ringkasan AI</span>
                <span
                    x-show="hasActiveSummary()"
                    class="rounded-full bg-white px-2 py-0.5 text-[10px] font-bold text-[#1a6b3c] ring-1 ring-[#c3e6d1]"
                >Siap</span>
            </button>
        </div>

        <div
            x-show="aiViewMode === 'gaps'"
            class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-200/70 bg-amber-50/70 px-5 py-2.5 text-xs text-amber-900"
        >
            <span>Pertanyaan berikut belum memiliki rujukan pedoman atau FAQ. Gunakan untuk melengkapi <strong>Basis Pengetahuan AI</strong>.</span>
            <span class="font-semibold text-amber-800">Rekomendasi Pedoman Baru</span>
        </div>

        {{-- MODE 1 & 2: TABEL DESKTOP LEGA (lg ke atas) --}}
        <div x-show="aiViewMode !== 'top_citations'" class="hidden lg:block">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="border-b border-gray-100 bg-[#f8faf9] text-[11px] font-bold uppercase tracking-[0.1em] text-gray-500">
                        <th class="px-5 py-3.5">Percakapan &amp; Pedoman Dikutip</th>
                        <th class="w-44 px-4 py-3.5 text-center">Hasil</th>
                        <th class="w-32 px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="row in aiDisplayedRows()" :key="row.id">
                        <tr class="align-top transition hover:bg-[#fafcfb]">
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="inline-flex items-center rounded-md border border-[#c3e6d1] bg-[#e8f5ee] px-2 py-0.5 font-mono text-[11px] font-bold text-[#1a6b3c]"
                                        x-text="row.kode_sesi"
                                    ></span>

                                    <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-medium text-gray-600" x-text="row.waktu_label"></span>

                                    <template x-for="code in (row.citations || [])" :key="code">
                                        <span class="inline-flex items-center rounded-full border border-[#c3e6d1] bg-[#f4faf6] px-2 py-0.5 font-mono text-[10px] font-bold text-[#1a6b3c]" x-text="code"></span>
                                    </template>

                                    <template x-if="(row.citations || []).length === 0">
                                        <span class="inline-flex items-center rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[10px] font-semibold text-amber-800">
                                            Belum Ada Pedoman
                                        </span>
                                    </template>
                                </div>

                                <button
                                    type="button"
                                    @click="openAiDetail(row)"
                                    class="brand mt-2 block text-left text-[15px] font-bold leading-snug text-gray-900 transition hover:text-[#1a6b3c]"
                                    x-text="row.pertanyaan_ringkas"
                                ></button>

                                <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-gray-500" x-text="row.jawaban_ringkas"></p>

                                <div class="mt-2.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-gray-400">
                                    <span class="font-medium text-gray-500" x-text="row.match_source_label"></span>
                                    <template x-if="row.suggest_complaint && row.suggested_title">
                                        <span class="inline-flex items-center gap-2.5 text-amber-700">
                                            <span>&middot;</span>
                                            <span x-text="'Saran Pengaduan: ' + row.suggested_title"></span>
                                        </span>
                                    </template>
                                </div>
                            </td>

                            <td class="px-4 py-4 text-center">
                                <span
                                    :class="aiResolutionBadgeClass(row.status_resolusi)"
                                    class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold"
                                >
                                    <span :class="aiResolutionDot(row.status_resolusi)" class="h-1.5 w-1.5 rounded-full"></span>
                                    <span x-text="row.status_label"></span>
                                </span>
                            </td>

                            <td class="px-5 py-4 text-right">
                                <button
                                    type="button"
                                    @click="openAiDetail(row)"
                                    class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <span>Detail</span>
                                </button>
                            </td>
                        </tr>
                    </template>

                    <template x-if="aiDisplayedRows().length === 0">
                        <tr>
                            <td colspan="3" class="px-6 py-14 text-center">
                                <p class="brand text-base font-bold text-gray-700" x-text="aiViewMode === 'gaps' ? 'Semua pertanyaan sudah memiliki pedoman' : 'Tidak ada riwayat konsultasi yang cocok'"></p>
                                <p class="mx-auto mt-1 max-w-md text-xs text-gray-400">
                                    Coba ubah kata kunci atau klik "Reset Filter" pada kotak filter di atas.
                                </p>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- MODE 3: TABEL PEDOMAN PALING SERING DIKUTIP --}}
        <div x-show="aiViewMode === 'top_citations'" x-cloak class="overflow-x-auto">
            <table class="w-full min-w-[560px] border-collapse text-left">
                <thead>
                    <tr class="border-b border-gray-100 bg-[#f8faf9] text-[11px] font-bold uppercase tracking-[0.1em] text-gray-500">
                        <th class="w-20 px-5 py-3.5 text-center">Rank</th>
                        <th class="px-5 py-3.5">Kode &amp; Judul Pedoman</th>
                        <th class="w-36 px-5 py-3.5 text-center">Jumlah Dikutip</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="(cite, idx) in aiTopCitationsFiltered()" :key="cite.code">
                        <tr class="transition hover:bg-[#fafcfb]">
                            <td class="px-5 py-4 text-center font-mono text-xs font-bold text-[#1a6b3c]" x-text="'0' + (idx + 1)"></td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="rounded-md border border-[#c3e6d1] bg-[#e8f5ee] px-2 py-0.5 font-mono text-[11px] font-bold text-[#1a6b3c]" x-text="cite.code"></span>
                                    <span class="brand text-sm font-bold text-gray-900" x-text="cite.label"></span>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-center font-mono text-sm font-bold text-gray-900" x-text="cite.count + 'x'"></td>
                        </tr>
                    </template>

                    <template x-if="aiTopCitationsFiltered().length === 0">
                        <tr>
                            <td colspan="3" class="px-6 py-14 text-center">
                                <p class="brand text-base font-bold text-gray-700">Belum ada pedoman dikutip pada periode ini</p>
                                <p class="mt-1 text-xs text-gray-400">Peringkat muncul otomatis saat AI menjawab menggunakan pedoman atau FAQ.</p>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    {{-- =====================================================================
         4. KARTU MOBILE / TABLET (< lg, SELARAS BASIS PENGETAHUAN AI)
         ===================================================================== --}}
    <div x-show="aiViewMode !== 'top_citations'" class="space-y-3.5 lg:hidden">
        <template x-for="row in aiDisplayedRows()" :key="'ma-' + row.id">
            <article class="officer-surface min-w-0 p-4 sm:p-5">
                <div class="flex items-start justify-between gap-2.5">
                    <div class="flex min-w-0 flex-wrap items-center gap-1.5">
                        <span
                            class="inline-flex items-center rounded-md border border-[#c3e6d1] bg-[#e8f5ee] px-2 py-0.5 font-mono text-[11px] font-bold text-[#1a6b3c]"
                            x-text="row.kode_sesi"
                        ></span>
                        <span class="text-[11px] text-gray-400" x-text="row.waktu_label"></span>
                    </div>

                    <span
                        :class="aiResolutionBadgeClass(row.status_resolusi)"
                        class="inline-flex shrink-0 items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                    >
                        <span :class="aiResolutionDot(row.status_resolusi)" class="h-1.5 w-1.5 rounded-full"></span>
                        <span x-text="row.status_label"></span>
                    </span>
                </div>

                <h3
                    @click="openAiDetail(row)"
                    class="brand mt-2.5 cursor-pointer break-words text-base font-bold leading-snug text-gray-900"
                    x-text="row.pertanyaan_ringkas"
                ></h3>

                <p class="mt-1.5 line-clamp-3 break-words text-xs leading-relaxed text-gray-600" x-text="row.jawaban_ringkas"></p>

                <div class="mt-3 flex flex-wrap items-center gap-1.5 text-[11px] text-gray-400">
                    <span class="font-medium text-gray-500" x-text="row.citations_label"></span>
                </div>

                <div class="mt-3.5 border-t border-gray-100 pt-3">
                    <button
                        type="button"
                        @click="openAiDetail(row)"
                        class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-center text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                    >
                        Lihat Transkrip
                    </button>
                </div>
            </article>
        </template>

        <template x-if="aiDisplayedRows().length === 0">
            <div class="officer-surface px-6 py-12 text-center">
                <p class="brand text-base font-bold text-gray-700">Tidak ada data ditemukan</p>
                <p class="mt-1 text-xs text-gray-400">Coba ubah filter periode atau hasil konsultasi di atas.</p>
            </div>
        </template>
    </div>
</div>