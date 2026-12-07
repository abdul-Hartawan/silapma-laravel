{{-- =========================================================================
     HALAMAN 3: AUDIT BASIS PENGETAHUAN (SELARAS DENGAN BASIS PENGETAHUAN AI)
     ========================================================================= --}}
<div
    x-show="activeTab === 'knowledge_audit'"
    x-cloak
    x-data="{
        kbViewMode: 'all',
        kbDocFilter: '',
        kbDisplayedRows() {
            let rows = [...this.filteredKnowledgeRows()];
            if (this.kbDocFilter === 'with') {
                rows = rows.filter((r) => Boolean(r.has_document));
            } else if (this.kbDocFilter === 'without') {
                rows = rows.filter((r) => !r.has_document);
            }
            if (this.kbViewMode === 'top_cited') {
                rows = rows
                    .filter((r) => (r.citation_count_total || 0) > 0)
                    .sort((a, b) => (b.citation_count_total || 0) - (a.citation_count_total || 0));
            }
            return rows;
        },
        kbSourceDocumentsFiltered() {
            const docs = this.reports.knowledge_audit?.source_documents || [];
            const q = (this.kbSearch || '').trim().toLowerCase();
            if (!q) return docs;
            return docs.filter((d) =>
                (d.file_name || '').toLowerCase().includes(q)
                || (d.codes || []).join(' ').toLowerCase().includes(q)
            );
        },
        kbHasActiveFilters() {
            return this.preset !== 'all'
                || this.customStartDate !== ''
                || this.customEndDate !== ''
                || this.kbViewMode !== 'all'
                || this.kbHealthFilter !== ''
                || this.kbDocFilter !== ''
                || (this.kbSearch || '').trim() !== '';
        },
        kbFilterSummary() {
            const parts = [];
            if (this.kbViewMode === 'top_cited') parts.push('Paling Sering Dikutip');
            if (this.kbViewMode === 'documents') parts.push('Arsip Dokumen PDF');
            if (this.kbHealthFilter === 'optimal') parts.push('Optimal & Dikutip');
            if (this.kbHealthFilter === 'perlu_dokumen') parts.push('Tanpa PDF');
            if (this.kbHealthFilter === 'belum_dirujuk') parts.push('Belum Terpakai AI');
            if (this.kbHealthFilter === 'nonaktif') parts.push('Nonaktif');
            if (this.kbDocFilter === 'with') parts.push('Ada Dokumen PDF');
            if (this.kbDocFilter === 'without') parts.push('Input Manual');
            if (this.preset !== 'all') parts.push(this.meta?.period?.label || 'Periode terpilih');
            if ((this.kbSearch || '').trim() !== '') parts.push('Cari &quot;' + this.kbSearch.trim() + '&quot;');
            return parts.join(', ');
        },
        kbResetFilters() {
            const needRefetch = this.preset !== 'all'
                || this.customStartDate !== ''
                || this.customEndDate !== '';

            this.preset = 'all';
            this.customStartDate = '';
            this.customEndDate = '';
            this.kbViewMode = 'all';
            this.kbHealthFilter = '';
            this.kbDocFilter = '';
            this.kbSearch = '';

            if (needRefetch) {
                this.fetchReports(true);
            }
        },
        kbJumpToTopCited() {
            this.kbViewMode = 'top_cited';
            this.kbHealthFilter = '';
            this.kbDocFilter = '';
        },
        kbJumpToDocuments() {
            this.kbViewMode = 'documents';
            this.kbHealthFilter = '';
            this.kbDocFilter = '';
        },
        kbJumpToUnused() {
            this.kbViewMode = 'all';
            this.kbHealthFilter = 'belum_dirujuk';
            this.kbDocFilter = '';
        },
        kbHealthDot(status) {
            return {
                optimal: 'bg-[#1a6b3c]',
                perlu_dokumen: 'bg-sky-500',
                belum_dirujuk: 'bg-amber-500',
                nonaktif: 'bg-gray-400',
            }[status] || 'bg-gray-400';
        }
    }"
    class="min-w-0 space-y-6"
>
    {{-- =====================================================================
         1. STRIP RINGKASAN KPI (ISTILAH SEDERHANA & SELARAS BASIS PENGETAHUAN)
         ===================================================================== --}}
    <div class="grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
        {{-- KPI 1: Total Pedoman --}}
        <button
            type="button"
            @click="kbResetFilters()"
            :class="!kbHasActiveFilters() ? 'border-[#1a6b3c]/45 ring-1 ring-[#1a6b3c]/15' : 'hover:border-gray-300'"
            class="officer-surface flex items-center justify-between gap-3 p-4 text-left transition hover:shadow-md"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Total Pedoman</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-gray-900" x-text="reports.knowledge_audit?.kpis?.total_items ?? 0"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="reports.knowledge_audit?.kpis?.active_items ?? 0"></span> aktif &middot;
                    <span x-text="reports.knowledge_audit?.kpis?.locked_items ?? 0"></span> terkunci
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#e8f5ee] text-[#1a6b3c]">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                </svg>
            </span>
        </button>

        {{-- KPI 2: Pedoman Terpakai AI --}}
        <button
            type="button"
            @click="kbJumpToTopCited()"
            :class="kbViewMode === 'top_cited' ? 'border-[#1a6b3c]/45 ring-1 ring-[#1a6b3c]/15' : 'hover:border-[#1a6b3c]/35'"
            class="officer-surface flex items-center justify-between gap-3 p-4 text-left transition hover:shadow-md"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Pedoman Terpakai AI</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-[#1a6b3c]" x-text="(reports.knowledge_audit?.kpis?.utilization_pct ?? 0) + '%'"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="reports.knowledge_audit?.kpis?.total_citations_period ?? 0"></span> kali dikutip periode ini
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                </svg>
            </span>
        </button>

        {{-- KPI 3: Ada Dokumen PDF --}}
        <button
            type="button"
            @click="kbJumpToDocuments()"
            :class="kbViewMode === 'documents' ? 'border-sky-400 ring-1 ring-sky-200' : 'hover:border-sky-300'"
            class="officer-surface flex items-center justify-between gap-3 p-4 text-left transition hover:shadow-md"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Ada Dokumen PDF</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-sky-700" x-text="(reports.knowledge_audit?.kpis?.document_coverage_pct ?? 0) + '%'"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="reports.knowledge_audit?.kpis?.with_document_items ?? 0"></span> pedoman dari
                    <span x-text="reports.knowledge_audit?.kpis?.unique_source_documents ?? 0"></span> berkas
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                </svg>
            </span>
        </button>

        {{-- KPI 4: Belum Terpakai AI --}}
        <button
            type="button"
            @click="kbJumpToUnused()"
            :class="kbHealthFilter === 'belum_dirujuk' && kbViewMode === 'all' ? 'border-amber-400 ring-1 ring-amber-200' : 'hover:border-amber-300'"
            class="officer-surface flex items-center justify-between gap-3 p-4 text-left transition hover:shadow-md"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Belum Terpakai AI</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-amber-700" x-text="reports.knowledge_audit?.kpis?.unused_active_items ?? 0"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    Pedoman aktif belum dikutip AI
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
            </span>
        </button>
    </div>

    {{-- =====================================================================
         2. KARTU FILTER TERPISAH (GRID 12-KOLOM SELARAS BASIS PENGETAHUAN AI)
         ===================================================================== --}}
    <div class="officer-surface p-4 sm:p-5">
        <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-12">
            {{-- Baris 1: Kata Kunci, Tampilan Audit, Status Audit --}}
            <div class="sm:col-span-2 lg:col-span-5">
                <label for="rep_kb_search" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Kata Kunci
                </label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-gray-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </span>
                    <input
                        id="rep_kb_search"
                        type="text"
                        x-model="kbSearch"
                        :placeholder="kbViewMode === 'documents' ? 'Cari nama berkas PDF atau kode pedoman...' : 'Cari kode, judul pedoman, atau sumber...'"
                        class="officer-field w-full rounded-xl py-2.5 pl-10 pr-9 text-sm placeholder:text-gray-400"
                    >
                    <button
                        type="button"
                        x-show="kbSearch.length > 0"
                        @click="kbSearch = ''"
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
                <label for="rep_kb_view_mode" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Tampilan Audit
                </label>
                <select
                    id="rep_kb_view_mode"
                    x-model="kbViewMode"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                >
                    <option value="all">Semua Pedoman</option>
                    <option value="top_cited">Paling Sering Dikutip AI</option>
                    <option value="documents">Arsip Dokumen Sumber (PDF)</option>
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="rep_kb_health" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Status Audit
                </label>
                <select
                    id="rep_kb_health"
                    x-model="kbHealthFilter"
                    :disabled="kbViewMode === 'documents'"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-400"
                >
                    <option value="">Semua Status</option>
                    <option value="optimal">Optimal &amp; Dikutip</option>
                    <option value="perlu_dokumen">Aktif (Tanpa PDF)</option>
                    <option value="belum_dirujuk">Belum Terpakai AI</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
            </div>

            {{-- Baris 2: Periode, Dari Tanggal, Sampai Tanggal, Lampiran Dokumen --}}
            <div class="lg:col-span-3">
                <label for="rep_kb_period" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Periode Pemakaian AI
                </label>
                <select
                    id="rep_kb_period"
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

            <div class="lg:col-span-3">
                <label for="rep_kb_date_start" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Dari Tanggal
                </label>
                <input
                    id="rep_kb_date_start"
                    type="date"
                    x-model="customStartDate"
                    @change="onDateInputChange()"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                >
            </div>

            <div class="lg:col-span-3">
                <label for="rep_kb_date_end" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Sampai Tanggal
                </label>
                <input
                    id="rep_kb_date_end"
                    type="date"
                    x-model="customEndDate"
                    @change="onDateInputChange()"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                >
            </div>

            <div class="lg:col-span-3">
                <label for="rep_kb_doc_filter" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Lampiran Dokumen
                </label>
                <select
                    id="rep_kb_doc_filter"
                    x-model="kbDocFilter"
                    :disabled="kbViewMode === 'documents'"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-400"
                >
                    <option value="">Semua Pedoman</option>
                    <option value="with">Ada Dokumen PDF</option>
                    <option value="without">Tanpa Dokumen PDF</option>
                </select>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2.5 border-t border-gray-100 pt-3.5 text-xs">
            <p class="text-gray-500">
                Menampilkan
                <strong
                    class="font-semibold tabular-nums text-gray-900"
                    x-text="kbViewMode === 'documents' ? kbSourceDocumentsFiltered().length : kbDisplayedRows().length"
                ></strong>
                <span x-text="kbViewMode === 'documents' ? 'berkas sumber' : ('dari ' + (reports.knowledge_audit?.rows?.length ?? 0) + ' pedoman')"></span>
                <span x-show="kbFilterSummary()" class="text-gray-400">
                    &middot; <span x-html="kbFilterSummary()"></span>
                </span>
            </p>

            <button
                type="button"
                x-show="kbHasActiveFilters()"
                @click="kbResetFilters()"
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
         3. KARTU TABEL AUDIT TERPISAH (DESKTOP LEGA lg ke atas)
         ===================================================================== --}}
    <div x-show="kbViewMode !== 'documents'" class="officer-surface hidden overflow-hidden lg:block">
        <table class="w-full border-collapse text-left">
            <thead>
                <tr class="border-b border-gray-100 bg-[#f8faf9] text-[11px] font-bold uppercase tracking-[0.1em] text-gray-500">
                    <th class="px-5 py-3.5">Pedoman &amp; Sumber</th>
                    <th class="w-40 px-4 py-3.5 text-center">Status Audit</th>
                    <th class="w-32 px-4 py-3.5 text-center">Dikutip AI</th>
                    <th class="w-32 px-5 py-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <template x-for="row in kbDisplayedRows()" :key="row.id">
                    <tr class="align-top transition hover:bg-[#fafcfb]">
                        <td class="px-5 py-4">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    :class="row.is_locked
                                        ? 'border-amber-200 bg-amber-50 text-amber-800'
                                        : 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]'"
                                    class="inline-flex items-center rounded-md border px-2 py-0.5 font-mono text-[11px] font-bold"
                                    x-text="row.kode_butir"
                                ></span>

                                <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-medium text-gray-600" x-text="row.pengelola_label"></span>

                                <template x-if="row.has_document">
                                    <span
                                        :title="row.source_file_name"
                                        class="inline-flex max-w-[240px] items-center gap-1 truncate rounded-full border border-[#c3e6d1] bg-[#f4faf6] px-2.5 py-0.5 text-[11px] font-semibold text-[#1a6b3c]"
                                    >
                                        <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                        </svg>
                                        <span class="truncate" x-text="row.source_file_name"></span>
                                    </span>
                                </template>
                            </div>

                            <button
                                type="button"
                                @click="openKnowledgeDetail(row)"
                                class="brand mt-2 block text-left text-[15px] font-bold leading-snug text-gray-900 transition hover:text-[#1a6b3c]"
                                x-text="row.judul"
                            ></button>

                            <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-gray-500" x-text="row.konten_ringkas"></p>

                            <div class="mt-2.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-gray-400">
                                <span class="font-medium text-gray-500" x-text="row.sumber_pedoman"></span>
                                <span>&middot;</span>
                                <span x-text="'Diperbarui ' + row.updated_at_label"></span>
                                <template x-if="row.last_cited_label && row.last_cited_label !== '–'">
                                    <span class="inline-flex items-center gap-2.5">
                                        <span>&middot;</span>
                                        <span x-text="'Terakhir dikutip ' + row.last_cited_label"></span>
                                    </span>
                                </template>
                            </div>
                        </td>

                        <td class="px-4 py-4 text-center">
                            <span
                                :class="kbHealthBadgeClass(row.health_status)"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold"
                            >
                                <span :class="kbHealthDot(row.health_status)" class="h-1.5 w-1.5 rounded-full"></span>
                                <span x-text="row.health_label"></span>
                            </span>
                        </td>

                        <td class="px-4 py-4 text-center">
                            <p class="font-mono text-sm font-bold text-gray-900" x-text="row.citation_count_total + 'x'"></p>
                            <p class="mt-0.5 text-[10px] text-gray-400" x-text="'Periode: ' + row.citation_count_period + 'x'"></p>
                        </td>

                        <td class="px-5 py-4 text-right">
                            <button
                                type="button"
                                @click="openKnowledgeDetail(row)"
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

                <template x-if="kbDisplayedRows().length === 0">
                    <tr>
                        <td colspan="4" class="px-6 py-14 text-center">
                            <p class="brand text-base font-bold text-gray-700">Tidak ada pedoman yang cocok</p>
                            <p class="mx-auto mt-1 max-w-md text-xs text-gray-400">
                                Coba ubah filter status audit, dokumen, atau klik "Reset Filter".
                            </p>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    {{-- MODE 3: KARTU TABEL ARSIP DOKUMEN SUMBER PDF --}}
    <div x-show="kbViewMode === 'documents'" x-cloak class="officer-surface overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] border-collapse text-left">
                <thead>
                    <tr class="border-b border-gray-100 bg-[#f8faf9] text-[11px] font-bold uppercase tracking-[0.1em] text-gray-500">
                        <th class="px-5 py-3.5">Nama Berkas Sumber</th>
                        <th class="w-28 px-4 py-3.5 text-center">Ukuran</th>
                        <th class="w-36 px-4 py-3.5 text-center">Jumlah Pedoman</th>
                        <th class="px-4 py-3.5">Kode Terkait</th>
                        <th class="w-36 px-5 py-3.5 text-right">Tanggal Unggah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="doc in kbSourceDocumentsFiltered()" :key="doc.file_name + doc.uploaded_at_label">
                        <tr class="transition hover:bg-[#fafcfb]">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-[10px] font-extrabold text-rose-700">
                                        PDF
                                    </span>
                                    <p class="brand truncate text-sm font-bold text-gray-900" :title="doc.file_name" x-text="doc.file_name"></p>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-center font-mono text-xs text-gray-600" x-text="doc.size_label"></td>
                            <td class="px-4 py-4 text-center font-mono text-sm font-bold text-[#1a6b3c]" x-text="doc.items_count + ' pedoman'"></td>
                            <td class="px-4 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    <template x-for="code in (doc.codes || [])" :key="code">
                                        <span class="rounded-md border border-[#c3e6d1] bg-[#e8f5ee] px-2 py-0.5 font-mono text-[10px] font-bold text-[#1a6b3c]" x-text="code"></span>
                                    </template>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-right text-xs text-gray-500" x-text="doc.uploaded_at_label"></td>
                        </tr>
                    </template>

                    <template x-if="kbSourceDocumentsFiltered().length === 0">
                        <tr>
                            <td colspan="5" class="px-6 py-14 text-center">
                                <p class="brand text-base font-bold text-gray-700">Belum ada dokumen sumber terlampir</p>
                                <p class="mt-1 text-xs text-gray-400">Impor berkas PDF atau gambar pada menu Basis Pengetahuan AI untuk melengkapi arsip.</p>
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
    <div x-show="kbViewMode !== 'documents'" class="space-y-3.5 lg:hidden">
        <template x-for="row in kbDisplayedRows()" :key="'mk-' + row.id">
            <article class="officer-surface min-w-0 p-4 sm:p-5">
                <div class="flex items-start justify-between gap-2.5">
                    <span
                        :class="row.is_locked
                            ? 'border-amber-200 bg-amber-50 text-amber-800'
                            : 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]'"
                        class="inline-flex items-center rounded-md border px-2 py-0.5 font-mono text-[11px] font-bold"
                        x-text="row.kode_butir"
                    ></span>

                    <span
                        :class="kbHealthBadgeClass(row.health_status)"
                        class="inline-flex shrink-0 items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                    >
                        <span :class="kbHealthDot(row.health_status)" class="h-1.5 w-1.5 rounded-full"></span>
                        <span x-text="row.health_label"></span>
                    </span>
                </div>

                <h3
                    @click="openKnowledgeDetail(row)"
                    class="brand mt-2.5 cursor-pointer break-words text-base font-bold leading-snug text-gray-900"
                    x-text="row.judul"
                ></h3>

                <p class="mt-1.5 line-clamp-2 break-words text-xs leading-relaxed text-gray-600" x-text="row.konten_ringkas"></p>

                <div class="mt-3 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-gray-400">
                    <span class="font-medium text-gray-500" x-text="'Dikutip ' + row.citation_count_total + 'x'"></span>
                    <span>&middot;</span>
                    <span x-text="row.pengelola_label"></span>
                </div>

                <div class="mt-3.5 border-t border-gray-100 pt-3">
                    <button
                        type="button"
                        @click="openKnowledgeDetail(row)"
                        class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-center text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                    >
                        Lihat Audit
                    </button>
                </div>
            </article>
        </template>

        <template x-if="kbDisplayedRows().length === 0">
            <div class="officer-surface px-6 py-12 text-center">
                <p class="brand text-base font-bold text-gray-700">Tidak ada data ditemukan</p>
                <p class="mt-1 text-xs text-gray-400">Coba ubah filter status audit atau kata kunci pencarian.</p>
            </div>
        </template>
    </div>
</div>