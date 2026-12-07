{{-- =========================================================================
     HALAMAN 1: REKAPITULASI PENGADUAN (SELARAS DENGAN BASIS PENGETAHUAN AI)
     ========================================================================= --}}
<div x-show="activeTab === 'complaints'" x-cloak class="min-w-0 space-y-6">

    {{-- =====================================================================
         1. STRIP RINGKASAN KPI (ISTILAH SEDERHANA + OPSI 2 ADA BUKTI LAMPIRAN)
         ===================================================================== --}}
    <div class="grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
        {{-- KPI 1: Total Pengaduan --}}
        <button
            type="button"
            @click="resetComplaintFilters()"
            :class="!hasActiveComplaintFilters() ? 'border-[#1a6b3c]/45 ring-1 ring-[#1a6b3c]/15' : 'hover:border-gray-300'"
            class="officer-surface flex items-center justify-between gap-3 p-4 text-left transition hover:shadow-md"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Total Pengaduan</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-gray-900" x-text="reports.complaints?.kpis?.total ?? 0"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="Math.max(0, (reports.complaints?.kpis?.total ?? 0) - (reports.complaints?.kpis?.tidak_valid ?? 0))"></span> valid &middot;
                    <span x-text="(reports.complaints?.kpis?.tidak_valid ?? 0) + ' tidak valid'"></span>
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#e8f5ee] text-[#1a6b3c]">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                </svg>
            </span>
        </button>

        {{-- KPI 2: Persentase Selesai --}}
        <button
            type="button"
            @click="jumpToResolvedComplaints()"
            :class="complaintsStatusFilter === 'selesai' && complaintsViewMode === 'all' ? 'border-[#1a6b3c]/45 ring-1 ring-[#1a6b3c]/15' : 'hover:border-[#1a6b3c]/35'"
            class="officer-surface flex items-center justify-between gap-3 p-4 text-left transition hover:shadow-md"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Persentase Selesai</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-[#1a6b3c]" x-text="(reports.complaints?.kpis?.completion_rate ?? 0) + '%'"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="reports.complaints?.kpis?.selesai ?? 0"></span> dari
                    <span x-text="Math.max(0, (reports.complaints?.kpis?.total ?? 0) - (reports.complaints?.kpis?.tidak_valid ?? 0))"></span> pengaduan valid
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </span>
        </button>

        {{-- KPI 3: Ada Bukti Lampiran (Opsi 2) --}}
        <button
            type="button"
            @click="jumpToWithEvidence()"
            :class="complaintsEvidenceFilter === 'with' && complaintsViewMode === 'all' ? 'border-sky-400 ring-1 ring-sky-200' : 'hover:border-sky-300'"
            class="officer-surface flex items-center justify-between gap-3 p-4 text-left transition hover:shadow-md"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Ada Bukti Lampiran</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-sky-700" x-text="complaintsWithEvidenceCount()"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="(reports.complaints?.kpis?.with_evidence_pct ?? 0) + '%'"></span> melampirkan bukti
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                </svg>
            </span>
        </button>

        {{-- KPI 4: Belum Selesai --}}
        <button
            type="button"
            @click="jumpToOldestQueue()"
            :class="complaintsViewMode === 'oldest_open' ? 'border-amber-400 ring-1 ring-amber-200' : 'hover:border-amber-300'"
            class="officer-surface flex items-center justify-between gap-3 p-4 text-left transition hover:shadow-md"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Belum Selesai</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-amber-700" x-text="reports.complaints?.kpis?.active_backlog ?? 0"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="reports.complaints?.kpis?.pending ?? 0"></span> menunggu &middot;
                    <span x-text="reports.complaints?.kpis?.diproses ?? 0"></span> diproses
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
            </span>
        </button>
    </div>

    {{-- =====================================================================
         2. KARTU FILTER TERPISAH (GRID 12-KOLOM SELARAS BASIS PENGETAHUAN AI)
         ===================================================================== --}}
    <div class="officer-surface p-4 sm:p-5">
        <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-12">
            {{-- Baris 1: Kata Kunci, Tampilan Laporan, Status --}}
            <div class="sm:col-span-2 lg:col-span-5">
                <label for="rep_complaints_search" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Kata Kunci
                </label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-gray-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </span>
                    <input
                        id="rep_complaints_search"
                        type="text"
                        x-model="complaintsSearch"
                        :placeholder="complaintsViewMode === 'petugas_workload' ? 'Cari nama atau jabatan petugas...' : 'Cari kode pengaduan, perihal, uraian, atau penanggap...'"
                        class="officer-field w-full rounded-xl py-2.5 pl-10 pr-9 text-sm placeholder:text-gray-400"
                    >
                    <button
                        type="button"
                        x-show="complaintsSearch.length > 0"
                        @click="complaintsSearch = ''"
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
                <label for="rep_view_mode" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Tampilan Laporan
                </label>
                <select
                    id="rep_view_mode"
                    x-model="complaintsViewMode"
                    @change="onComplaintsViewModeChange()"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                >
                    <option value="all">Semua Pengaduan</option>
                    <option value="oldest_open">Antrean Paling Lama Tertahan</option>
                    <option value="petugas_workload">Kontribusi Tim Petugas</option>
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="rep_status_filter" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Status Pengaduan
                </label>
                <select
                    id="rep_status_filter"
                    x-model="complaintsStatusFilter"
                    @change="onComplaintsStatusChange()"
                    :disabled="complaintsViewMode === 'petugas_workload'"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-400"
                >
                    <option value="">Semua Status</option>
                    <option value="pending">Menunggu</option>
                    <option value="diproses">Diproses</option>
                    <option value="selesai">Selesai</option>
                    <option value="tidak_valid">Tidak Valid</option>
                </select>
            </div>

            {{-- Baris 2: Periode, Dari Tanggal, Sampai Tanggal, Bukti Lampiran --}}
            <div class="lg:col-span-3">
                <label for="rep_period_preset" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Periode
                </label>
                <select
                    id="rep_period_preset"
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
                <label for="rep_date_start" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Dari Tanggal
                </label>
                <input
                    id="rep_date_start"
                    type="date"
                    x-model="customStartDate"
                    @change="onDateInputChange()"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                >
            </div>

            <div class="lg:col-span-3">
                <label for="rep_date_end" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Sampai Tanggal
                </label>
                <input
                    id="rep_date_end"
                    type="date"
                    x-model="customEndDate"
                    @change="onDateInputChange()"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                >
            </div>

            <div class="lg:col-span-3">
                <label for="rep_evidence_filter" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Bukti Lampiran
                </label>
                <select
                    id="rep_evidence_filter"
                    x-model="complaintsEvidenceFilter"
                    :disabled="complaintsViewMode === 'petugas_workload'"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-400"
                >
                    <option value="">Semua Kelengkapan</option>
                    <option value="with">Dengan Lampiran</option>
                    <option value="without">Tanpa Lampiran</option>
                </select>
            </div>
        </div>

        {{-- Footer Filter: Ringkasan Jumlah Data & Reset --}}
        <div class="mt-4 flex flex-wrap items-center justify-between gap-2.5 border-t border-gray-100 pt-3.5 text-xs">
            <div class="flex flex-wrap items-center gap-2 text-gray-500">
                <p>
                    Menampilkan
                    <strong
                        class="font-semibold tabular-nums text-gray-900"
                        x-text="complaintsViewMode === 'petugas_workload' ? filteredPetugasWorkload().length : displayedComplaintRows().length"
                    ></strong>
                    <span x-text="complaintsViewMode === 'petugas_workload' ? 'petugas' : ('dari ' + (reports.complaints?.rows?.length ?? 0) + ' pengaduan')"></span>
                    <span x-show="complaintFilterSummary()" class="text-gray-400">
                        &middot; <span x-text="complaintFilterSummary()"></span>
                    </span>
                </p>

                <template x-if="complaintsPetugasFilter !== ''">
                    <span class="inline-flex items-center gap-1 rounded-full border border-[#c3e6d1] bg-[#e8f5ee] px-2.5 py-0.5 text-[11px] font-semibold text-[#1a6b3c]">
                        <span x-text="'Penanggap: ' + complaintsPetugasFilter"></span>
                        <button
                            type="button"
                            @click="clearComplaintsPetugasFilter()"
                            class="hover:text-rose-600"
                            aria-label="Hapus filter penanggap"
                        >&times;</button>
                    </span>
                </template>
            </div>

            <button
                type="button"
                x-show="hasActiveComplaintFilters()"
                @click="resetComplaintFilters()"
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
        {{-- Bar Kepala Kartu Tabel + Tombol Ringkasan AI --}}
        <div class="flex flex-col justify-between gap-3 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center">
            <div class="min-w-0">
                <h3
                    class="brand text-base font-bold text-gray-900"
                    x-text="complaintsViewMode === 'oldest_open'
                        ? 'Antrean Paling Lama Tertahan'
                        : (complaintsViewMode === 'petugas_workload' ? 'Kontribusi Penanganan Tim Petugas' : 'Daftar Rincian Pengaduan')"
                ></h3>
                <p class="mt-0.5 text-xs text-gray-400">
                    Seluruh pengaduan ditampilkan tanpa identitas mahasiswa pelapor.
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

        {{-- Info Mode Antrean Terlama --}}
        <div
            x-show="complaintsViewMode === 'oldest_open'"
            class="flex flex-wrap items-center justify-between gap-2 border-b border-amber-200/70 bg-amber-50/70 px-5 py-2.5 text-xs text-amber-900"
        >
            <span>Menampilkan pengaduan aktif (<strong>Menunggu</strong> &amp; <strong>Diproses</strong>) diurutkan dari usia tunggu paling lama.</span>
            <span class="font-semibold text-amber-800">Prioritas Tindak Lanjut</span>
        </div>

        {{-- MODE 1 & 2: TABEL DESKTOP LEGA (lg ke atas) --}}
        <div x-show="complaintsViewMode !== 'petugas_workload'" class="hidden lg:block">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="border-b border-gray-100 bg-[#f8faf9] text-[11px] font-bold uppercase tracking-[0.1em] text-gray-500">
                        <th class="px-5 py-3.5">Pengaduan &amp; Informasi</th>
                        <th class="w-36 px-4 py-3.5 text-center">Status</th>
                        <th class="w-40 px-4 py-3.5 text-center" x-text="complaintsViewMode === 'oldest_open' ? 'Usia Antrean' : 'Lama Penanganan'"></th>
                        <th class="w-32 px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="row in displayedComplaintRows()" :key="row.id_pengaduan">
                        <tr class="align-top transition hover:bg-[#fafcfb]">
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="inline-flex items-center rounded-md border border-[#c3e6d1] bg-[#e8f5ee] px-2 py-0.5 font-mono text-[11px] font-bold text-[#1a6b3c]"
                                        x-text="row.kode_tiket"
                                    ></span>

                                    <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-medium text-gray-600" x-text="row.tanggal_label"></span>

                                    <template x-if="row.has_evidence">
                                        <span class="inline-flex items-center gap-1 rounded-full border border-[#c3e6d1] bg-[#f4faf6] px-2.5 py-0.5 text-[11px] font-semibold text-[#1a6b3c]">
                                            <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                                            </svg>
                                            <span>Lampiran</span>
                                        </span>
                                    </template>
                                </div>

                                <button
                                    type="button"
                                    @click="openComplaintDetail(row)"
                                    class="brand mt-2 block text-left text-[15px] font-bold leading-snug text-gray-900 transition hover:text-[#1a6b3c]"
                                    x-text="row.judul"
                                ></button>

                                <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-gray-500" x-text="row.isi_ringkas"></p>

                                <div class="mt-2.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-gray-400">
                                    <span class="font-medium text-gray-500" x-text="row.petugas_penanggap ? ('Ditanggapi ' + row.petugas_penanggap) : 'Belum ada tanggapan resmi'"></span>
                                    <template x-if="row.tanggal_tanggapan_label && row.tanggal_tanggapan_label !== '–'">
                                        <span class="inline-flex items-center gap-2.5">
                                            <span>&middot;</span>
                                            <span x-text="row.tanggal_tanggapan_label"></span>
                                        </span>
                                    </template>
                                </div>
                            </td>

                            <td class="px-4 py-4 text-center">
                                <span
                                    :class="statusBadgeClass(row.status)"
                                    class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold"
                                >
                                    <span :class="statusDotClass(row.status)" class="h-1.5 w-1.5 rounded-full"></span>
                                    <span x-text="row.status_label"></span>
                                </span>
                            </td>

                            <td class="px-4 py-4 text-center">
                                <span
                                    :class="complaintsViewMode === 'oldest_open'
                                        ? 'inline-flex rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-800'
                                        : 'text-xs font-semibold text-gray-700'"
                                    class="tabular-nums"
                                    x-text="row.durasi_label"
                                ></span>
                            </td>

                            <td class="px-5 py-4 text-right">
                                <button
                                    type="button"
                                    @click="openComplaintDetail(row)"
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

                    <template x-if="displayedComplaintRows().length === 0">
                        <tr>
                            <td colspan="4" class="px-6 py-14 text-center">
                                <p class="brand text-base font-bold text-gray-700">Tidak ada pengaduan yang cocok</p>
                                <p class="mx-auto mt-1 max-w-md text-xs text-gray-400">
                                    Coba ubah rentang tanggal, status, atau klik "Reset Filter" pada kotak filter di atas.
                                </p>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- MODE 3: TABEL KONTRIBUSI TIM PETUGAS --}}
        <div x-show="complaintsViewMode === 'petugas_workload'" x-cloak class="overflow-x-auto">
            <table class="w-full min-w-[640px] border-collapse text-left">
                <thead>
                    <tr class="border-b border-gray-100 bg-[#f8faf9] text-[11px] font-bold uppercase tracking-[0.1em] text-gray-500">
                        <th class="px-5 py-3.5">Petugas Bidang</th>
                        <th class="w-32 px-4 py-3.5 text-center">Ditangani</th>
                        <th class="w-28 px-4 py-3.5 text-center">Selesai</th>
                        <th class="w-28 px-4 py-3.5 text-center">Tdk Valid</th>
                        <th class="w-44 px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="member in filteredPetugasWorkload()" :key="member.nama">
                        <tr class="transition hover:bg-[#fafcfb]">
                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#e8f5ee] text-xs font-bold text-[#1a6b3c]"
                                        x-text="petugasInitials(member.nama)"
                                    ></span>
                                    <div class="min-w-0">
                                        <p class="brand text-sm font-bold text-gray-900" x-text="member.nama"></p>
                                        <p class="text-xs text-gray-400" x-text="member.jabatan"></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4 text-center font-mono text-sm font-bold text-gray-900" x-text="member.total_ditangani"></td>
                            <td class="px-4 py-4 text-center font-mono text-sm font-bold text-[#1a6b3c]" x-text="member.selesai"></td>
                            <td class="px-4 py-4 text-center font-mono text-sm font-semibold text-rose-600" x-text="member.tidak_valid"></td>
                            <td class="px-5 py-4 text-right">
                                <button
                                    type="button"
                                    @click="inspectStaffComplaints(member.nama)"
                                    class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                                >
                                    Lihat Pengaduan &rarr;
                                </button>
                            </td>
                        </tr>
                    </template>

                    <template x-if="filteredPetugasWorkload().length === 0">
                        <tr>
                            <td colspan="5" class="px-6 py-14 text-center">
                                <p class="brand text-base font-bold text-gray-700">Belum ada tanggapan petugas pada periode ini</p>
                                <p class="mt-1 text-xs text-gray-400">Rekap kontribusi muncul otomatis setelah petugas menanggapi pengaduan.</p>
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
    <div x-show="complaintsViewMode !== 'petugas_workload'" class="space-y-3.5 lg:hidden">
        <template x-for="row in displayedComplaintRows()" :key="'mc-' + row.id_pengaduan">
            <article class="officer-surface min-w-0 p-4 sm:p-5">
                <div class="flex items-start justify-between gap-2.5">
                    <div class="flex min-w-0 flex-wrap items-center gap-1.5">
                        <span
                            class="inline-flex items-center rounded-md border border-[#c3e6d1] bg-[#e8f5ee] px-2 py-0.5 font-mono text-[11px] font-bold text-[#1a6b3c]"
                            x-text="row.kode_tiket"
                        ></span>
                        <span class="text-[11px] text-gray-400" x-text="row.tanggal_label"></span>
                    </div>

                    <span
                        :class="statusBadgeClass(row.status)"
                        class="inline-flex shrink-0 items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                    >
                        <span :class="statusDotClass(row.status)" class="h-1.5 w-1.5 rounded-full"></span>
                        <span x-text="row.status_label"></span>
                    </span>
                </div>

                <h3
                    @click="openComplaintDetail(row)"
                    class="brand mt-2.5 cursor-pointer break-words text-base font-bold leading-snug text-gray-900"
                    x-text="row.judul"
                ></h3>

                <p class="mt-1.5 line-clamp-3 break-words text-xs leading-relaxed text-gray-600" x-text="row.isi_ringkas"></p>

                <div class="mt-3 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-gray-400">
                    <span class="font-medium text-gray-500" x-text="'Lama: ' + row.durasi_label"></span>
                    <span>&middot;</span>
                    <span x-text="row.petugas_penanggap || 'Belum ditanggapi'"></span>
                </div>

                <div class="mt-3.5 border-t border-gray-100 pt-3">
                    <button
                        type="button"
                        @click="openComplaintDetail(row)"
                        class="w-full rounded-xl border border-gray-200 bg-white px-3 py-2 text-center text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                    >
                        Lihat Detail
                    </button>
                </div>
            </article>
        </template>

        <template x-if="displayedComplaintRows().length === 0">
            <div class="officer-surface px-6 py-12 text-center">
                <p class="brand text-base font-bold text-gray-700">Tidak ada data ditemukan</p>
                <p class="mt-1 text-xs text-gray-400">Coba ubah filter periode atau kata kunci pencarian.</p>
            </div>
        </template>
    </div>
</div>