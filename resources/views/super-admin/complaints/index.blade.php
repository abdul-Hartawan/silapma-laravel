@extends('layouts.super-admin', [
    'title' => 'Pantauan Pengaduan',
    'activeMenu' => 'pengaduan',
])

@section('content')
<style>
    @keyframes saModalPop {
        0% {
            opacity: 0;
            transform: translateY(10px) scale(0.985);
        }
        100% {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .sa-modal-panel {
        animation: saModalPop 260ms cubic-bezier(0.16, 1, 0.3, 1) both !important;
    }

    .sa-row-hover {
        transition: background-color 160ms ease !important;
    }
</style>

<div
    x-data="superAdminComplaintsModule(
        @js($initialPayload),
        @js(route('super_admin.complaints.data')),
        @js(url('/super-admin/pengaduan'))
    )"
    class="min-w-0 space-y-6"
>
    {{-- =====================================================================
         1. HEADER SEKSI (SELARAS BASIS PENGETAHUAN AI)
         ===================================================================== --}}
    <div class="sa-enter flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                    Pengawasan Lintas Bidang &middot; SILAPMA
                </p>
                <span class="inline-flex items-center gap-1 rounded-full border border-[#c3e6d1] bg-[#f4faf6] px-2.5 py-0.5 text-[10px] font-semibold text-[#1a6b3c]">
                    <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                    <span>Anonim &middot; Hanya Pantau</span>
                </span>
            </div>

            <h1 class="brand mt-1 text-2xl font-bold tracking-tight text-gray-900 sm:text-[28px]">
                Pantauan Pengaduan Lintas Bidang
            </h1>
            <p class="mt-1 max-w-2xl text-sm text-gray-500">
                Pantau progres penanganan pengaduan seluruh bidang secara anonim dan alihkan pengaduan yang salah bidang agar tepat sasaran.
            </p>
        </div>

        {{-- Indikator Loading Halus saat Sinkronisasi Filter --}}
        <div x-show="loading" x-cloak class="inline-flex shrink-0 items-center gap-2 rounded-xl border border-[#c3e6d1] bg-[#f4faf6] px-3.5 py-2 text-xs font-semibold text-[#1a6b3c]">
            <svg class="sa-spin h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
            </svg>
            <span>Memuat data...</span>
        </div>
    </div>

    {{-- Alert Feedback Aksi (misal Alih Bidang Berhasil) --}}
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
        <button type="button" @click="feedbackMessage = ''" class="rounded-lg p-1 opacity-70 hover:opacity-100" aria-label="Tutup">&times;</button>
    </div>

    {{-- =====================================================================
         2. 4 KARTU STATISTIK INTERAKTIF (ISTILAH SEDERHANA & SERAGAM)
         ===================================================================== --}}
    <div class="sa-enter sa-delay-1 grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
        {{-- KPI 1: Total Pengaduan --}}
        <button
            type="button"
            @click="resetAllFilters()"
            :class="!hasActiveFilters() ? 'border-[#1a6b3c]/45 ring-1 ring-[#1a6b3c]/15' : 'hover:border-gray-300'"
            class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Total Pengaduan</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-gray-900" x-text="data.kpis.total"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="data.kpis.valid"></span> valid &middot;
                    <span x-text="data.kpis.tidak_valid + ' tidak valid'"></span>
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
            @click="jumpToStatus('selesai')"
            :class="statusFilter === 'selesai' && !oldestOnly ? 'border-[#1a6b3c]/45 ring-1 ring-[#1a6b3c]/15' : 'hover:border-[#1a6b3c]/35'"
            class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Persentase Selesai</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-[#1a6b3c]" x-text="data.kpis.completion_rate + '%'"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="data.kpis.selesai"></span> dari <span x-text="data.kpis.valid"></span> pengaduan valid
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </span>
        </button>

        {{-- KPI 3: Ada Bukti Lampiran --}}
        <button
            type="button"
            @click="jumpToWithEvidence()"
            :class="evidenceFilter === 'with' ? 'border-sky-400 ring-1 ring-sky-200' : 'hover:border-sky-300'"
            class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Ada Bukti Lampiran</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-sky-700" x-text="data.kpis.with_evidence"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="data.kpis.with_evidence_pct + '%'"></span> melampirkan bukti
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
            @click="jumpToOldestOpen()"
            :class="oldestOnly ? 'border-amber-400 ring-1 ring-amber-200' : 'hover:border-amber-300'"
            class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Belum Selesai</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-amber-700" x-text="data.kpis.belum_selesai"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="data.kpis.pending"></span> menunggu &middot;
                    <span x-text="data.kpis.diproses"></span> diproses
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
         3. KARTU FILTER TERPISAH (GRID 12-KOLOM SELARAS BASIS PENGETAHUAN AI)
         ===================================================================== --}}
    <div class="sa-enter sa-delay-2 officer-surface p-4 sm:p-5">
        <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-12">
            {{-- Baris 1: Kata Kunci, Bidang, Status --}}
            <div class="sm:col-span-2 lg:col-span-5">
                <label for="sa_c_search" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Kata Kunci
                </label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-gray-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </span>
                    <input
                        id="sa_c_search"
                        type="text"
                        x-model="searchQuery"
                        placeholder="Cari kode pengaduan, perihal, uraian, bidang, atau penanggap..."
                        class="officer-field w-full rounded-xl py-2.5 pl-10 pr-9 text-sm placeholder:text-gray-400"
                    >
                    <button
                        type="button"
                        x-show="searchQuery.length > 0"
                        @click="searchQuery = ''"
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
                <label for="sa_c_kategori" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Bidang Layanan
                </label>
                <select
                    id="sa_c_kategori"
                    x-model="kategoriFilter"
                    @change="fetchData()"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                >
                    <option value="">Semua Bidang</option>
                    <template x-for="cat in data.categories" :key="cat.id">
                        <option :value="String(cat.id)" x-text="cat.nama + (cat.is_active ? '' : ' (Nonaktif)')"></option>
                    </template>
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="sa_c_status" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Status Pengaduan
                </label>
                <select
                    id="sa_c_status"
                    x-model="statusFilter"
                    @change="onStatusSelectChange()"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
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
                <label for="sa_c_preset" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Periode
                </label>
                <select
                    id="sa_c_preset"
                    x-model="preset"
                    @change="onPresetChange()"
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
                <label for="sa_c_start" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Dari Tanggal
                </label>
                <input
                    id="sa_c_start"
                    type="date"
                    x-model="startDate"
                    @change="onDateChange()"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                >
            </div>

            <div class="lg:col-span-3">
                <label for="sa_c_end" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Sampai Tanggal
                </label>
                <input
                    id="sa_c_end"
                    type="date"
                    x-model="endDate"
                    @change="onDateChange()"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                >
            </div>

            <div class="lg:col-span-3">
                <label for="sa_c_evidence" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Bukti Lampiran
                </label>
                <select
                    id="sa_c_evidence"
                    x-model="evidenceFilter"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                >
                    <option value="">Semua Kelengkapan</option>
                    <option value="with">Dengan Lampiran</option>
                    <option value="without">Tanpa Lampiran</option>
                    <option value="rerouted">Pernah Dialihkan Bidang</option>
                </select>
            </div>
        </div>

        {{-- Footer Filter --}}
        <div class="mt-4 flex flex-wrap items-center justify-between gap-2.5 border-t border-gray-100 pt-3.5 text-xs">
            <p class="text-gray-500">
                Menampilkan
                <strong class="font-semibold tabular-nums text-gray-900" x-text="displayedRows().length"></strong>
                dari
                <strong class="font-semibold tabular-nums text-gray-900" x-text="data.rows.length"></strong>
                pengaduan
                <span x-show="filterSummaryText() !== ''" class="text-gray-400">
                    &middot; <span x-text="filterSummaryText()"></span>
                </span>
            </p>

            <button
                type="button"
                x-show="hasActiveFilters()"
                @click="resetAllFilters()"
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
         4. KARTU TABEL DESKTOP LEGA (SELARAS BASIS PENGETAHUAN AI)
         ===================================================================== --}}
    <div class="sa-enter sa-delay-3 officer-surface hidden overflow-hidden lg:block">
        {{-- Strip Peringatan Saat Mode Antrean Belum Selesai Aktif --}}
        <div
            x-show="oldestOnly"
            x-cloak
            class="flex items-center justify-between gap-3 border-b border-amber-200/70 bg-amber-50/75 px-5 py-2.5 text-xs text-amber-900"
        >
            <span>Menampilkan pengaduan <strong>Belum Selesai</strong> (Menunggu &amp; Diproses), diurutkan dari usia tunggu paling lama.</span>
            <button type="button" @click="oldestOnly = false" class="font-semibold text-amber-800 hover:underline">
                Tampilkan urutan terbaru &rarr;
            </button>
        </div>

        <table class="w-full border-collapse text-left">
            <thead>
                <tr class="border-b border-gray-100 bg-[#f8faf9] text-[11px] font-bold uppercase tracking-[0.1em] text-gray-500">
                    <th class="px-5 py-3.5">Pengaduan &amp; Bidang</th>
                    <th class="w-36 px-4 py-3.5 text-center">Status</th>
                    <th class="w-44 px-4 py-3.5 text-center" x-text="oldestOnly ? 'Usia Antrean' : 'Lama Penanganan'"></th>
                    <th class="w-44 px-5 py-3.5 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <template x-for="row in displayedRows()" :key="row.id_pengaduan">
                    <tr class="sa-row-hover hover:bg-[#fafcfb]">
                        {{-- Kolom 1: Pengaduan & Bidang (Rata Atas, Tanpa Nomor Pengaduan) --}}
                        <td class="px-5 py-4 align-top">
                            {{-- Baris Lencana Atas: Bidang, Foto/PDF, & Dialihkan --}}
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    class="inline-flex items-center rounded-full border border-gray-200 bg-gray-100/90 px-2.5 py-0.5 text-[11px] font-semibold text-gray-700"
                                    x-text="row.bidang_nama"
                                ></span>

                                <template x-if="row.has_evidence">
                                    <span
                                        :class="row.evidence_is_pdf
                                            ? 'border-rose-200 bg-rose-50 text-rose-700'
                                            : 'border-[#c3e6d1] bg-[#f4faf6] text-[#1a6b3c]'"
                                        class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                    >
                                        <template x-if="row.evidence_is_image">
                                            <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909m-18 3.75h16.5a1.5 1.5 0 0 0 1.5-1.5V6a1.5 1.5 0 0 0-1.5-1.5H3.75A1.5 1.5 0 0 0 2.25 6v12a1.5 1.5 0 0 0 1.5 1.5Zm10.5-11.25h.008v.008h-.008V8.25Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Z" />
                                            </svg>
                                        </template>
                                        <template x-if="!row.evidence_is_image">
                                            <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                            </svg>
                                        </template>
                                        <span x-text="row.evidence_is_pdf ? 'PDF' : (row.evidence_is_image ? 'Foto' : 'Lampiran')"></span>
                                    </span>
                                </template>

                                <template x-if="row.is_rerouted">
                                    <span
                                        :title="'Dialihkan pada ' + row.rerouted_at_label + (row.reroute_note ? ' — ' + row.reroute_note : '')"
                                        class="inline-flex items-center gap-1 rounded-full border border-[#e6d7b1] bg-[#fcf8ee] px-2.5 py-0.5 text-[10px] font-bold text-[#8a651a]"
                                    >
                                        <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                                        </svg>
                                        <span>Dialihkan</span>
                                    </span>
                                </template>
                            </div>

                            {{-- Judul & Ringkasan --}}
                            <button
                                type="button"
                                @click="openDetailModal(row)"
                                class="brand mt-2 block text-left text-[15px] font-bold leading-snug text-gray-900 transition hover:text-[#1a6b3c]"
                                x-text="row.judul"
                            ></button>

                            <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-gray-500" x-text="row.isi_ringkas"></p>

                            {{-- Baris Metadata Bawah: Tanggal Masuk & Informasi Penanggap --}}
                            <div class="mt-2.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-gray-400">
                                <span class="inline-flex items-center gap-1 font-medium text-gray-600">
                                    <svg class="h-3.5 w-3.5 shrink-0 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                    </svg>
                                    <span x-text="row.tanggal_label"></span>
                                </span>
                                <span>&middot;</span>
                                <span
                                    class="font-medium text-gray-500"
                                    x-text="row.petugas_penanggap ? ('Ditanggapi ' + row.petugas_penanggap) : 'Belum ada tanggapan resmi'"
                                ></span>
                                <template x-if="row.tanggapan">
                                    <span class="inline-flex items-center gap-2.5">
                                        <span>&middot;</span>
                                        <span x-text="row.tanggal_tanggapan_label"></span>
                                    </span>
                                </template>
                            </div>
                        </td>

                        {{-- Kolom 2: Status (Rata Tengah Horizontal & Vertikal) --}}
                        <td class="px-4 py-4 text-center align-middle">
                            <span
                                :class="statusBadgeClass(row.status)"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold"
                            >
                                <span :class="statusDotClass(row.status)" class="h-1.5 w-1.5 rounded-full"></span>
                                <span x-text="row.status_label"></span>
                            </span>
                        </td>

                        {{-- Kolom 3: Lama Penanganan (Teks Diperbesar + Rata Tengah Horizontal & Vertikal) --}}
                        <td class="px-4 py-4 text-center align-middle">
                            <span
                                :class="oldestOnly
                                    ? 'inline-flex rounded-full border border-amber-200 bg-amber-50 px-3 py-1 text-sm font-bold text-amber-800'
                                    : 'text-sm font-semibold text-gray-800'"
                                class="tabular-nums"
                                x-text="row.durasi_label"
                            ></span>
                        </td>

                        {{-- Kolom 4: Aksi (Rata Tengah Horizontal & Vertikal) --}}
                        <td class="px-5 py-4 text-center align-middle">
                            <div class="inline-flex items-center justify-center gap-1.5">
                                <button
                                    type="button"
                                    @click="openDetailModal(row)"
                                    class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                    </svg>
                                    <span>Detail</span>
                                </button>

                                <template x-if="row.can_reroute">
                                    <button
                                        type="button"
                                        @click="openRerouteModal(row)"
                                        title="Alihkan pengaduan ke bidang lain"
                                        class="inline-flex items-center gap-1 rounded-lg border border-[#e6d7b1] bg-[#fcf8ee] px-2.5 py-1.5 text-xs font-semibold text-[#8a651a] transition hover:border-[#c89b3c] hover:bg-[#f7edd2]"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                                        </svg>
                                        <span>Alih</span>
                                    </button>
                                </template>
                            </div>
                        </td>
                    </tr>
                </template>

                <template x-if="displayedRows().length === 0">
                    <tr>
                        <td colspan="4" class="px-6 py-14 text-center">
                            <p class="brand text-base font-bold text-gray-700">Tidak ada pengaduan yang cocok</p>
                            <p class="mx-auto mt-1 max-w-md text-xs text-gray-400">
                                Coba ubah bidang layanan, status, periode, atau klik "Reset Filter" di atas.
                            </p>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    {{-- =====================================================================
         5. KARTU MOBILE / TABLET (< lg)
         ===================================================================== --}}
    <div class="space-y-3.5 lg:hidden">
        <template x-for="row in displayedRows()" :key="'mob-' + row.id_pengaduan">
            <article class="officer-surface min-w-0 p-4 sm:p-5">
                <div class="flex items-start justify-between gap-2.5">
                    <div class="flex min-w-0 flex-wrap items-center gap-1.5">
                        <span class="rounded-full border border-gray-200 bg-gray-100/90 px-2.5 py-0.5 text-[11px] font-semibold text-gray-700" x-text="row.bidang_nama"></span>

                        <template x-if="row.has_evidence">
                            <span
                                :class="row.evidence_is_pdf
                                    ? 'border-rose-200 bg-rose-50 text-rose-700'
                                    : 'border-[#c3e6d1] bg-[#f4faf6] text-[#1a6b3c]'"
                                class="rounded-full border px-2 py-0.5 text-[10px] font-semibold"
                                x-text="row.evidence_is_pdf ? 'PDF' : (row.evidence_is_image ? 'Foto' : 'Lampiran')"
                            ></span>
                        </template>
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
                    @click="openDetailModal(row)"
                    class="brand mt-2.5 cursor-pointer break-words text-base font-bold leading-snug text-gray-900"
                    x-text="row.judul"
                ></h3>

                <p class="mt-1.5 line-clamp-3 break-words text-xs leading-relaxed text-gray-600" x-text="row.isi_ringkas"></p>

                <div class="mt-3 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-gray-400">
                    <span class="font-medium text-gray-600" x-text="row.tanggal_label"></span>
                    <span>&middot;</span>
                    <span class="font-semibold text-gray-800" x-text="row.durasi_label"></span>
                    <template x-if="row.is_rerouted">
                        <span class="font-semibold text-[#8a651a]">&middot; Dialihkan</span>
                    </template>
                </div>

                <div class="mt-3.5 flex items-center gap-2 border-t border-gray-100 pt-3">
                    <button
                        type="button"
                        @click="openDetailModal(row)"
                        class="flex-1 rounded-xl border border-gray-200 bg-white px-3 py-2 text-center text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                    >
                        Lihat Detail
                    </button>
                    <template x-if="row.can_reroute">
                        <button
                            type="button"
                            @click="openRerouteModal(row)"
                            class="rounded-xl border border-[#e6d7b1] bg-[#fcf8ee] px-3.5 py-2 text-xs font-semibold text-[#8a651a] transition hover:bg-[#f7edd2]"
                        >
                            Alih Bidang
                        </button>
                    </template>
                </div>
            </article>
        </template>

        <template x-if="displayedRows().length === 0">
            <div class="officer-surface px-6 py-12 text-center">
                <p class="brand text-base font-bold text-gray-700">Tidak ada data ditemukan</p>
                <p class="mt-1 text-xs text-gray-400">Coba ubah filter bidang, periode, atau kata kunci pencarian.</p>
            </div>
        </template>
    </div>

    {{-- =====================================================================
         6. MODAL DETAIL ANONIM, LIGHTBOX LAMPIRAN, & MODAL ALIH BIDANG
         ===================================================================== --}}
    @include('super-admin.complaints.partials.modals')
</div>
@endsection

@push('scripts')
<script>
    function superAdminComplaintsModule(initialPayload, dataUrl, baseComplaintUrl) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token());

        return {
            data: initialPayload,
            loading: false,
            feedbackMessage: '',
            feedbackType: 'success',

            // Filter Server
            preset: initialPayload?.period?.preset || 'all',
            startDate: initialPayload?.period?.start_date || '',
            endDate: initialPayload?.period?.end_date || '',
            kategoriFilter: initialPayload?.filters?.kategori_id ? String(initialPayload.filters.kategori_id) : '',
            statusFilter: initialPayload?.filters?.status || '',

            // Filter Client Instan
            searchQuery: '',
            evidenceFilter: '',
            oldestOnly: false,

            // Modal State
            detailModal: null,
            evidenceLightbox: null,
            rerouteModal: null,
            rerouteTargetId: '',
            rerouteNote: '',
            rerouteError: '',
            rerouteSubmitting: false,

            syncBodyLock() {
                const locked = Boolean(this.detailModal || this.evidenceLightbox || this.rerouteModal);
                document.body.classList.toggle('overflow-hidden', locked);
            },

            showFeedback(msg, type = 'success') {
                this.feedbackMessage = msg;
                this.feedbackType = type;
            },

            // =================================================================
            // FILTER & PENGAMBILAN DATA
            // =================================================================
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
                if (this.startDate || this.endDate) {
                    this.preset = 'custom';
                    this.fetchData();
                } else if (this.preset === 'custom') {
                    this.preset = 'all';
                    this.fetchData();
                }
            },

            onStatusSelectChange() {
                if (this.oldestOnly && this.statusFilter && !['pending', 'diproses'].includes(this.statusFilter)) {
                    this.oldestOnly = false;
                }
                this.fetchData();
            },

            jumpToStatus(status) {
                this.oldestOnly = false;
                this.evidenceFilter = '';
                if (this.statusFilter !== status) {
                    this.statusFilter = status;
                    this.fetchData();
                }
            },

            jumpToWithEvidence() {
                this.oldestOnly = false;
                this.evidenceFilter = 'with';
            },

            jumpToOldestOpen() {
                this.oldestOnly = true;
                this.evidenceFilter = '';
                if (this.statusFilter && !['pending', 'diproses'].includes(this.statusFilter)) {
                    this.statusFilter = '';
                    this.fetchData();
                }
            },

            hasActiveFilters() {
                return this.preset !== 'all'
                    || this.startDate !== ''
                    || this.endDate !== ''
                    || this.kategoriFilter !== ''
                    || this.statusFilter !== ''
                    || this.evidenceFilter !== ''
                    || this.oldestOnly
                    || this.searchQuery.trim() !== '';
            },

            filterSummaryText() {
                const parts = [];
                if (this.oldestOnly) parts.push('Antrean Belum Selesai Terlama');
                if (this.kategoriFilter) {
                    const cat = (this.data.categories || []).find((c) => String(c.id) === this.kategoriFilter);
                    if (cat) parts.push('Bidang ' + cat.nama);
                }
                if (this.statusFilter) parts.push('Status ' + this.statusFilter.replace('_', ' '));
                if (this.evidenceFilter === 'with') parts.push('Dengan Lampiran');
                if (this.evidenceFilter === 'without') parts.push('Tanpa Lampiran');
                if (this.evidenceFilter === 'rerouted') parts.push('Pernah Dialihkan');
                if (this.preset !== 'all') parts.push(this.data?.period?.label || 'Periode terpilih');
                if (this.searchQuery.trim() !== '') parts.push('Cari "' + this.searchQuery.trim() + '"');
                return parts.join(', ');
            },

            resetAllFilters() {
                const needRefetch = this.preset !== 'all'
                    || this.startDate !== ''
                    || this.endDate !== ''
                    || this.kategoriFilter !== ''
                    || this.statusFilter !== '';

                this.preset = 'all';
                this.startDate = '';
                this.endDate = '';
                this.kategoriFilter = '';
                this.statusFilter = '';
                this.evidenceFilter = '';
                this.oldestOnly = false;
                this.searchQuery = '';

                if (needRefetch) {
                    this.fetchData();
                }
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
                    if (this.kategoriFilter) params.set('kategori_id', this.kategoriFilter);
                    if (this.statusFilter) params.set('status', this.statusFilter);

                    const res = await fetch(dataUrl + '?' + params.toString(), {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (!res.ok) {
                        this.showFeedback('Gagal memuat data pengaduan dari server.', 'error');
                        return;
                    }

                    this.data = await res.json();
                } catch (e) {
                    this.showFeedback('Koneksi terputus saat memperbarui data pengaduan.', 'error');
                } finally {
                    this.loading = false;
                }
            },

            displayedRows() {
                let rows = [...(this.data?.rows || [])];

                if (this.oldestOnly) {
                    rows = rows
                        .filter((r) => r.status === 'pending' || r.status === 'diproses')
                        .sort((a, b) => (b.durasi_hari ?? 0) - (a.durasi_hari ?? 0));
                }

                if (this.evidenceFilter === 'with') {
                    rows = rows.filter((r) => Boolean(r.has_evidence));
                } else if (this.evidenceFilter === 'without') {
                    rows = rows.filter((r) => !r.has_evidence);
                } else if (this.evidenceFilter === 'rerouted') {
                    rows = rows.filter((r) => Boolean(r.is_rerouted));
                }

                const q = this.searchQuery.trim().toLowerCase();
                if (!q) return rows;

                return rows.filter((r) =>
                    (r.kode_pengaduan || '').toLowerCase().includes(q)
                    || (r.judul || '').toLowerCase().includes(q)
                    || (r.isi_lengkap || '').toLowerCase().includes(q)
                    || (r.bidang_nama || '').toLowerCase().includes(q)
                    || (r.petugas_penanggap || '').toLowerCase().includes(q)
                );
            },

            // =================================================================
            // MODAL DETAIL & LIGHTBOX LAMPIRAN
            // =================================================================
            openDetailModal(row) {
                this.detailModal = row;
                this.syncBodyLock();
            },

            closeDetailModal() {
                this.detailModal = null;
                this.evidenceLightbox = null;
                this.syncBodyLock();
            },

            openEvidenceLightbox(item) {
                if (!item || !item.evidence_exists || !item.evidence_preview_url) return;
                this.evidenceLightbox = {
                    name: item.evidence_name || 'Lampiran Pengaduan',
                    meta: [item.evidence_ext, item.evidence_size_label].filter(Boolean).join(' · '),
                    isPdf: Boolean(item.evidence_is_pdf),
                    isImage: Boolean(item.evidence_is_image),
                    previewUrl: item.evidence_preview_url,
                    downloadUrl: item.evidence_download_url,
                };
                this.syncBodyLock();
            },

            closeEvidenceLightbox() {
                this.evidenceLightbox = null;
                this.syncBodyLock();
            },

            // =================================================================
            // MODAL ALIH BIDANG (KHUSUS SUPER ADMIN)
            // =================================================================
            availableTargetCategories() {
                if (!this.rerouteModal) return [];
                return (this.data?.categories || []).filter(
                    (c) => c.is_active && Number(c.id) !== Number(this.rerouteModal.id_kategori)
                );
            },

            openRerouteModal(row) {
                if (!row || !row.can_reroute) return;
                this.rerouteModal = row;
                this.rerouteTargetId = '';
                this.rerouteNote = '';
                this.rerouteError = '';
                this.rerouteSubmitting = false;
                this.syncBodyLock();
            },

            closeRerouteModal() {
                if (this.rerouteSubmitting) return;
                this.rerouteModal = null;
                this.rerouteError = '';
                this.syncBodyLock();
            },

            async submitReroute() {
                if (!this.rerouteModal || this.rerouteSubmitting) return;
                if (!this.rerouteTargetId) {
                    this.rerouteError = 'Pilih bidang tujuan terlebih dahulu.';
                    return;
                }
                if (this.rerouteNote.trim().length < 5) {
                    this.rerouteError = 'Tuliskan alasan pemindahan minimal 5 karakter.';
                    return;
                }

                this.rerouteSubmitting = true;
                this.rerouteError = '';

                try {
                    const targetId = this.rerouteModal.id_pengaduan;
                    const res = await fetch(baseComplaintUrl + '/' + targetId + '/reroute', {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            id_kategori: Number(this.rerouteTargetId),
                            reroute_note: this.rerouteNote.trim(),
                        }),
                    });

                    const payload = await res.json();
                    if (!res.ok) {
                        const firstErr = payload?.errors ? Object.values(payload.errors).flat()[0] : null;
                        this.rerouteError = firstErr || payload?.message || 'Gagal mengalihkan bidang pengaduan.';
                        return;
                    }

                    const wasDetailOpenForSame = this.detailModal && this.detailModal.id_pengaduan === targetId;
                    this.rerouteModal = null;
                    this.rerouteSubmitting = false;

                    await this.fetchData();

                    if (wasDetailOpenForSame) {
                        const updatedRow = (this.data?.rows || []).find((r) => r.id_pengaduan === targetId) || null;
                        this.detailModal = updatedRow;
                    }

                    this.syncBodyLock();
                    this.showFeedback(payload?.message || 'Bidang pengaduan berhasil dialihkan.');
                } catch (e) {
                    this.rerouteError = 'Koneksi terputus saat menyimpan pengalihan bidang.';
                } finally {
                    this.rerouteSubmitting = false;
                }
            },

            // =================================================================
            // BADGE HELPER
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
        };
    }
</script>
@endpush