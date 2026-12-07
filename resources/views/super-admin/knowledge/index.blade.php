@extends('layouts.super-admin', [
    'title' => 'Basis Pengetahuan AI',
    'activeMenu' => 'pengetahuan',
])

@section('content')
<style>
    @keyframes saModalPop {
        0% { opacity: 0; transform: translateY(10px) scale(0.985); }
        100% { opacity: 1; transform: translateY(0) scale(1); }
    }
    @keyframes saKbSlide {
        0% { transform: translateX(-100%); }
        55% { transform: translateX(70%); }
        100% { transform: translateX(260%); }
    }
    @keyframes saKbScanBeam {
        0%, 100% { top: 10%; opacity: 0.9; }
        50% { top: 84%; opacity: 1; }
    }
    @keyframes saKbHalo {
        0% { transform: scale(0.9); opacity: 0.65; }
        75% { transform: scale(1.34); opacity: 0; }
        100% { transform: scale(1.34); opacity: 0; }
    }
    @keyframes saKbSkeleton {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }

    .sa-modal-panel { animation: saModalPop 260ms cubic-bezier(0.16, 1, 0.3, 1) both !important; }
    .sa-kb-shimmer { animation: saKbSlide 1.35s cubic-bezier(0.4, 0, 0.2, 1) infinite !important; }
    .sa-kb-scan-beam { animation: saKbScanBeam 1.65s ease-in-out infinite !important; }
    .sa-kb-halo { animation: saKbHalo 1.9s cubic-bezier(0.16, 1, 0.3, 1) infinite !important; }
    .sa-kb-skel {
        background: linear-gradient(90deg, #edf3ef 25%, #dfece4 50%, #edf3ef 75%);
        background-size: 200% 100%;
        animation: saKbSkeleton 1.4s ease-in-out infinite !important;
    }
</style>

<div
    x-data="superAdminKnowledgeModule(
        @js($initialPayload),
        @js(url('/super-admin/pengetahuan')),
        @js(route('super_admin.knowledge.import.extract')),
        @js(route('super_admin.knowledge.import.commit'))
    )"
    class="min-w-0 space-y-6"
>
    {{-- =====================================================================
         1. HEADER SEKSI + AKSI UTAMA (IMPOR DOKUMEN & TAMBAH PEDOMAN)
         ===================================================================== --}}
    <div class="sa-enter flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                    Otoritas Pedoman &middot; SILAPMA AI
                </p>
                <span class="inline-flex items-center gap-1 rounded-full border border-[#e6d7b1] bg-[#fcf8ee] px-2.5 py-0.5 text-[10px] font-bold text-[#8a651a]">
                    Global &amp; Lintas Bidang
                </span>
            </div>
            <h1 class="brand mt-1 text-2xl font-bold tracking-tight text-gray-900 sm:text-[28px]">
                Basis Pengetahuan AI
            </h1>
            <p class="mt-1 max-w-2xl text-sm text-gray-500">
                Kelola pedoman resmi lintas bidang, kunci aturan baku institusi agar tidak diubah petugas, serta impor dokumen SK/SOP ke memori Asisten AI.
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2.5">
            <button
                type="button"
                @click="openImportModal()"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-[#1a6b3c]/35 bg-[#f4faf6] px-4 py-2.5 text-sm font-semibold text-[#1a6b3c] transition hover:border-[#1a6b3c] hover:bg-[#e8f5ee]"
            >
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                </svg>
                <span>Impor Dokumen</span>
            </button>

            <button
                type="button"
                @click="openCreateModal()"
                class="officer-submit-btn inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm"
            >
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Tambah Pedoman</span>
            </button>
        </div>
    </div>

    {{-- Feedback Inline --}}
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
         2. 4 KARTU STATISTIK INTERAKTIF
         ===================================================================== --}}
    <div class="sa-enter sa-delay-1 grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
        <button
            type="button"
            @click="resetFilters()"
            :class="!hasActiveFilters() ? 'border-[#1a6b3c]/45 ring-1 ring-[#1a6b3c]/15' : 'hover:border-gray-300'"
            class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Total Pedoman</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-gray-900" x-text="data.kpis.total"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="data.kpis.aktif"></span> aktif &middot;
                    <span x-text="data.kpis.nonaktif + ' nonaktif'"></span>
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#e8f5ee] text-[#1a6b3c]">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                </svg>
            </span>
        </button>

        <button
            type="button"
            @click="scopeFilter = 'global'; statusFilter = ''; sourceFilter = ''"
            :class="scopeFilter === 'global' ? 'border-[#1a6b3c]/45 ring-1 ring-[#1a6b3c]/15' : 'hover:border-[#1a6b3c]/35'"
            class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Pedoman Global</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-[#1a6b3c]" x-text="data.kpis.global"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    Berlaku semua bidang &middot; <span x-text="data.kpis.bidang + ' per bidang'"></span>
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582m15.686 0A11.953 11.953 0 0 1 12 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0 1 21 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0 1 12 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 0 1 3 12c0-1.605.42-3.113 1.157-4.418" />
                </svg>
            </span>
        </button>

        <button
            type="button"
            @click="statusFilter = 'locked'; scopeFilter = ''; sourceFilter = ''"
            :class="statusFilter === 'locked' ? 'border-[#c89b3c] ring-1 ring-[#e6d7b1]' : 'hover:border-[#c89b3c]/60'"
            class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Aturan Terkunci</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-[#8a651a]" x-text="data.kpis.locked"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">Terlindung dari ubah petugas</p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#fcf6e8] text-[#b38322]">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                </svg>
            </span>
        </button>

        <button
            type="button"
            @click="sourceFilter = 'with'; scopeFilter = ''; statusFilter = ''"
            :class="sourceFilter === 'with' ? 'border-sky-400 ring-1 ring-sky-200' : 'hover:border-sky-300'"
            class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Ada Dokumen Sumber</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-sky-700" x-text="data.kpis.with_source"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="data.kpis.with_source_pct + '%'"></span> dilengkapi arsip asli
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                </svg>
            </span>
        </button>
    </div>

    {{-- =====================================================================
         3. KARTU FILTER TERPISAH (12-KOLOM)
         ===================================================================== --}}
    <div class="sa-enter sa-delay-2 officer-surface p-4 sm:p-5">
        <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-12">
            <div class="sm:col-span-2 lg:col-span-5">
                <label for="sa_kb_search" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Kata Kunci
                </label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-gray-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </span>
                    <input
                        id="sa_kb_search"
                        type="text"
                        x-model="searchQuery"
                        placeholder="Cari kode butir, judul pedoman, isi aturan, atau sumber SK..."
                        class="officer-field w-full rounded-xl py-2.5 pl-10 pr-9 text-sm placeholder:text-gray-400"
                    >
                    <button
                        type="button"
                        x-show="searchQuery.length > 0"
                        @click="searchQuery = ''"
                        class="absolute inset-y-0 right-0 flex w-9 items-center justify-center text-gray-400 hover:text-gray-700"
                        aria-label="Hapus kata kunci"
                    >&times;</button>
                </div>
            </div>

            <div class="lg:col-span-3">
                <label for="sa_kb_scope" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Cakupan Bidang
                </label>
                <select id="sa_kb_scope" x-model="scopeFilter" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                    <option value="">Semua Cakupan</option>
                    <option value="global">Global (Semua Bidang)</option>
                    <template x-for="cat in data.categories" :key="cat.id">
                        <option :value="String(cat.id)" x-text="cat.nama"></option>
                    </template>
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="sa_kb_status" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Status &amp; Kunci
                </label>
                <select id="sa_kb_status" x-model="statusFilter" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                    <option value="">Semua</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                    <option value="locked">Terkunci (Baku)</option>
                    <option value="unlocked">Terbuka</option>
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="sa_kb_source" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Dokumen Sumber
                </label>
                <select id="sa_kb_source" x-model="sourceFilter" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                    <option value="">Semua</option>
                    <option value="with">Ada Dokumen</option>
                    <option value="without">Tanpa Dokumen</option>
                </select>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-3.5 text-xs">
            <p class="text-gray-500">
                Menampilkan <strong class="font-semibold tabular-nums text-gray-900" x-text="displayedRows().length"></strong>
                dari <strong class="font-semibold tabular-nums text-gray-900" x-text="data.rows.length"></strong> butir pengetahuan AI
            </p>

            <button
                type="button"
                x-show="hasActiveFilters()"
                @click="resetFilters()"
                class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 hover:text-gray-900"
            >
                Reset Filter
            </button>
        </div>
    </div>

    {{-- =====================================================================
         4. TABEL DESKTOP LEGA (lg ke atas)
         ===================================================================== --}}
    <div class="sa-enter sa-delay-3 officer-surface hidden overflow-hidden lg:block">
        <table class="w-full border-collapse text-left">
            <thead>
                <tr class="border-b border-gray-100 bg-[#f8faf9] text-[11px] font-bold uppercase tracking-[0.1em] text-gray-500">
                    <th class="px-5 py-3.5">Pedoman &amp; Cakupan</th>
                    <th class="w-32 px-4 py-3.5 text-center">Status</th>
                    <th class="w-36 px-4 py-3.5 text-center">Proteksi</th>
                    <th class="w-56 px-5 py-3.5 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <template x-for="row in displayedRows()" :key="row.id">
                    <tr class="transition hover:bg-[#fafcfb]">
                        <td class="px-5 py-4 align-top">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="sa-mono rounded-md border border-[#c3e6d1] bg-[#e8f5ee] px-2 py-0.5 text-[11px] font-bold text-[#1a6b3c]" x-text="row.kode_butir"></span>

                                <span
                                    :class="row.is_global
                                        ? 'border-[#e6d7b1] bg-[#fcf8ee] text-[#8a651a]'
                                        : 'border-gray-200 bg-gray-100/90 text-gray-700'"
                                    class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                    x-text="row.scope_label"
                                ></span>

                                <template x-if="row.has_source">
                                    <button
                                        type="button"
                                        @click="row.source_exists ? openSourceLightbox(row) : openDetailModal(row)"
                                        :class="row.source_is_pdf
                                            ? 'border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100'
                                            : 'border-[#c3e6d1] bg-[#f4faf6] text-[#1a6b3c] hover:bg-[#e8f5ee]'"
                                        class="inline-flex items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold transition"
                                        title="Lihat dokumen sumber"
                                    >
                                        <span x-text="row.source_is_pdf ? 'PDF' : (row.source_is_image ? 'Foto' : row.source_ext)"></span>
                                    </button>
                                </template>
                            </div>

                            <button
                                type="button"
                                @click="openDetailModal(row)"
                                class="brand mt-2 block text-left text-[15px] font-bold leading-snug text-gray-900 transition hover:text-[#1a6b3c]"
                                x-text="row.judul"
                            ></button>

                            <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-gray-500" x-text="row.konten_ringkas"></p>

                            <div class="mt-2.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-gray-400">
                                <template x-if="row.sumber_pedoman">
                                    <span class="font-medium text-gray-600" x-text="'Sumber: ' + row.sumber_pedoman"></span>
                                </template>
                                <span x-show="row.sumber_pedoman">&middot;</span>
                                <span x-text="row.created_by_label"></span>
                                <span>&middot;</span>
                                <span x-text="row.updated_at_label"></span>
                            </div>
                        </td>

                        <td class="px-4 py-4 text-center align-middle">
                            <span
                                :class="row.is_active
                                    ? 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]'
                                    : 'border-gray-200 bg-gray-100 text-gray-600'"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold"
                            >
                                <span :class="row.is_active ? 'bg-[#1a6b3c]' : 'bg-gray-400'" class="h-1.5 w-1.5 rounded-full"></span>
                                <span x-text="row.is_active ? 'Aktif' : 'Nonaktif'"></span>
                            </span>
                        </td>

                        <td class="px-4 py-4 text-center align-middle">
                            <button
                                type="button"
                                @click="toggleLock(row)"
                                :disabled="busyId === row.id"
                                :title="row.is_locked ? 'Klik untuk membuka kunci (izinkan petugas mengedit)' : 'Klik untuk mengunci sebagai Aturan Baku'"
                                :class="row.is_locked
                                    ? 'border-[#e6d7b1] bg-[#fcf8ee] text-[#8a651a] hover:bg-[#f6ebd0]'
                                    : 'border-gray-200 bg-white text-gray-600 hover:border-[#c89b3c] hover:text-[#8a651a]'"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold transition disabled:opacity-50"
                            >
                                <svg x-show="row.is_locked" class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                </svg>
                                <svg x-show="!row.is_locked" x-cloak class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5V6.75a4.5 4.5 0 1 1 9 0v3.75M3.75 21.75h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H3.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                </svg>
                                <span x-text="row.is_locked ? 'Terkunci' : 'Terbuka'"></span>
                            </button>
                        </td>

                        <td class="px-5 py-4 text-center align-middle">
                            <div class="inline-flex items-center justify-center gap-1.5">
                                <button
                                    type="button"
                                    @click="openDetailModal(row)"
                                    class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                                >
                                    Detail
                                </button>
                                <button
                                    type="button"
                                    @click="openEditModal(row)"
                                    class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                                >
                                    Edit
                                </button>
                                <button
                                    type="button"
                                    @click="toggleActive(row)"
                                    :disabled="busyId === row.id"
                                    :class="row.is_active
                                        ? 'border-amber-200 bg-amber-50/70 text-amber-800 hover:bg-amber-100'
                                        : 'border-[#c3e6d1] bg-[#f4faf6] text-[#1a6b3c] hover:bg-[#e8f5ee]'"
                                    class="rounded-lg border px-2 py-1.5 text-xs font-semibold transition disabled:opacity-50"
                                    x-text="row.is_active ? 'Off' : 'On'"
                                ></button>
                                <button
                                    type="button"
                                    @click="openDeleteModal(row)"
                                    title="Hapus butir pedoman"
                                    class="rounded-lg border border-rose-200 bg-white p-1.5 text-rose-600 transition hover:bg-rose-50"
                                    aria-label="Hapus pedoman"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                    </svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                </template>

                <template x-if="displayedRows().length === 0">
                    <tr>
                        <td colspan="4" class="px-6 py-14 text-center">
                            <p class="brand text-base font-bold text-gray-700">Belum ada pedoman pengetahuan yang cocok</p>
                            <p class="mt-1 text-xs text-gray-400">Tambahkan pedoman baru atau impor dokumen SK/SOP agar Asisten AI menjawab lebih akurat.</p>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    {{-- =====================================================================
         5. KARTU MOBILE (< lg)
         ===================================================================== --}}
    <div class="space-y-3.5 lg:hidden">
        <template x-for="row in displayedRows()" :key="'mkb-' + row.id">
            <article class="officer-surface p-4 sm:p-5">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="sa-mono rounded-md border border-[#c3e6d1] bg-[#e8f5ee] px-2 py-0.5 text-[11px] font-bold text-[#1a6b3c]" x-text="row.kode_butir"></span>
                        <span
                            :class="row.is_global ? 'border-[#e6d7b1] bg-[#fcf8ee] text-[#8a651a]' : 'border-gray-200 bg-gray-100 text-gray-700'"
                            class="rounded-full border px-2 py-0.5 text-[10px] font-semibold"
                            x-text="row.scope_label"
                        ></span>
                    </div>
                    <span
                        :class="row.is_active ? 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]' : 'border-gray-200 bg-gray-100 text-gray-600'"
                        class="shrink-0 rounded-full border px-2.5 py-0.5 text-[10px] font-semibold"
                        x-text="row.is_active ? 'Aktif' : 'Nonaktif'"
                    ></span>
                </div>

                <h3 @click="openDetailModal(row)" class="brand mt-2.5 cursor-pointer text-base font-bold text-gray-900" x-text="row.judul"></h3>
                <p class="mt-1 line-clamp-3 text-xs leading-relaxed text-gray-600" x-text="row.konten_ringkas"></p>

                <div class="mt-3.5 grid grid-cols-4 gap-2 border-t border-gray-100 pt-3">
                    <button type="button" @click="openDetailModal(row)" class="rounded-xl border border-gray-200 bg-white py-2 text-xs font-semibold text-gray-700">Detail</button>
                    <button type="button" @click="openEditModal(row)" class="rounded-xl border border-gray-200 bg-white py-2 text-xs font-semibold text-gray-700">Edit</button>
                    <button type="button" @click="toggleLock(row)" class="rounded-xl border border-[#e6d7b1] bg-[#fcf8ee] py-2 text-xs font-semibold text-[#8a651a]" x-text="row.is_locked ? 'Buka' : 'Kunci'"></button>
                    <button type="button" @click="openDeleteModal(row)" class="rounded-xl border border-rose-200 bg-white py-2 text-xs font-semibold text-rose-600">Hapus</button>
                </div>
            </article>
        </template>
    </div>

    {{-- =====================================================================
         6. MODALS: FORM CRUD, DETAIL + LIGHTBOX, WIZARD IMPOR DOKUMEN, HAPUS
         ===================================================================== --}}
    @include('super-admin.knowledge.partials.modals')
</div>
@endsection

@push('scripts')
<script>
    let _kbPdfJsPromise = null;
    function loadPdfJsForKnowledge() {
        if (window.pdfjsLib) return Promise.resolve(window.pdfjsLib);
        if (_kbPdfJsPromise) return _kbPdfJsPromise;

        _kbPdfJsPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
            script.onload = () => {
                if (window.pdfjsLib) {
                    window.pdfjsLib.GlobalWorkerOptions.workerSrc =
                        'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
                    resolve(window.pdfjsLib);
                } else {
                    _kbPdfJsPromise = null;
                    reject(new Error('PDF.js gagal dimuat.'));
                }
            };
            script.onerror = () => {
                _kbPdfJsPromise = null;
                reject(new Error('Gagal memuat PDF.js dari CDN.'));
            };
            document.head.appendChild(script);
        });

        return _kbPdfJsPromise;
    }

    function superAdminKnowledgeModule(initialPayload, baseUrl, importExtractUrl, importCommitUrl) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token());

        return {
            data: initialPayload,
            searchQuery: '',
            scopeFilter: '',
            statusFilter: '',
            sourceFilter: '',
            feedbackMessage: '',
            feedbackType: 'success',
            busyId: null,

            detailModal: null,
            sourceLightbox: null,

            formModalOpen: false,
            formMode: 'create',
            editingId: null,
            form: {
                kode_butir: '',
                id_kategori: '',
                judul: '',
                konten: '',
                sumber_pedoman: '',
                is_active: true,
                is_locked: true,
                remove_source: false,
            },
            existingSourceName: '',
            formFile: null,
            formError: '',
            formSubmitting: false,

            deleteTarget: null,
            deleteError: '',
            deleting: false,

            importOpen: false,
            importStep: 1,
            importDragging: false,
            importFile: null,
            importDefaultCatId: '',
            importAttachSource: true,
            importExtracting: false,
            importCommitting: false,
            importProgressStep: 0,
            importProgressLabel: 'Mendeteksi jenis dokumen...',
            importBadge: 'Analisis Otomatis',
            importElapsed: 0,
            importTimer: null,
            importError: '',
            importMode: '',
            importNote: '',
            importDuration: 0,
            importItems: [],

            syncBodyLock() {
                const locked = Boolean(this.detailModal || this.sourceLightbox || this.formModalOpen || this.deleteTarget || this.importOpen);
                document.body.classList.toggle('overflow-hidden', locked);
            },

            showFeedback(msg, type = 'success') {
                this.feedbackMessage = msg;
                this.feedbackType = type;
            },

            hasActiveFilters() {
                return this.searchQuery.trim() !== '' || this.scopeFilter !== '' || this.statusFilter !== '' || this.sourceFilter !== '';
            },

            resetFilters() {
                this.searchQuery = '';
                this.scopeFilter = '';
                this.statusFilter = '';
                this.sourceFilter = '';
            },

            displayedRows() {
                let rows = [...(this.data?.rows || [])];

                if (this.scopeFilter === 'global') {
                    rows = rows.filter((r) => r.is_global);
                } else if (this.scopeFilter !== '') {
                    rows = rows.filter((r) => !r.is_global && String(r.id_kategori) === this.scopeFilter);
                }

                if (this.statusFilter === 'active') rows = rows.filter((r) => r.is_active);
                else if (this.statusFilter === 'inactive') rows = rows.filter((r) => !r.is_active);
                else if (this.statusFilter === 'locked') rows = rows.filter((r) => r.is_locked);
                else if (this.statusFilter === 'unlocked') rows = rows.filter((r) => !r.is_locked);

                if (this.sourceFilter === 'with') rows = rows.filter((r) => r.has_source);
                else if (this.sourceFilter === 'without') rows = rows.filter((r) => !r.has_source);

                const q = this.searchQuery.trim().toLowerCase();
                if (!q) return rows;

                return rows.filter((r) =>
                    (r.kode_butir || '').toLowerCase().includes(q)
                    || (r.judul || '').toLowerCase().includes(q)
                    || (r.konten || '').toLowerCase().includes(q)
                    || (r.sumber_pedoman || '').toLowerCase().includes(q)
                    || (r.scope_label || '').toLowerCase().includes(q)
                    || (r.created_by_label || '').toLowerCase().includes(q)
                );
            },

            // =================================================================
            // DETAIL & LIGHTBOX DOKUMEN SUMBER
            // =================================================================
            openDetailModal(row) {
                this.detailModal = row;
                this.syncBodyLock();
            },

            closeDetailModal() {
                this.detailModal = null;
                this.sourceLightbox = null;
                this.syncBodyLock();
            },

            openSourceLightbox(row) {
                if (!row || !row.source_exists || !row.source_preview_url) return;
                this.sourceLightbox = {
                    name: row.source_name || 'Dokumen Sumber Pedoman',
                    meta: [row.source_ext, row.source_size_label].filter(Boolean).join(' · '),
                    isPdf: Boolean(row.source_is_pdf),
                    isImage: Boolean(row.source_is_image),
                    previewUrl: row.source_preview_url,
                    downloadUrl: row.source_download_url,
                };
                this.syncBodyLock();
            },

            closeSourceLightbox() {
                this.sourceLightbox = null;
                this.syncBodyLock();
            },

            // =================================================================
            // FORM TAMBAH / EDIT PEDOMAN
            // =================================================================
            openCreateModal() {
                this.formMode = 'create';
                this.editingId = null;
                this.form = {
                    kode_butir: '',
                    id_kategori: '',
                    judul: '',
                    konten: '',
                    sumber_pedoman: '',
                    is_active: true,
                    is_locked: true,
                    remove_source: false,
                };
                this.existingSourceName = '';
                this.formFile = null;
                this.formError = '';
                if (this.$refs.formFileInput) this.$refs.formFileInput.value = '';
                this.formModalOpen = true;
                this.syncBodyLock();
            },

            openEditModal(row) {
                this.formMode = 'edit';
                this.editingId = row.id;
                this.form = {
                    kode_butir: row.kode_butir || '',
                    id_kategori: row.is_global ? '' : String(row.id_kategori),
                    judul: row.judul || '',
                    konten: row.konten || '',
                    sumber_pedoman: row.sumber_pedoman || '',
                    is_active: Boolean(row.is_active),
                    is_locked: Boolean(row.is_locked),
                    remove_source: false,
                };
                this.existingSourceName = row.has_source ? (row.source_name || 'Dokumen terlampir') : '';
                this.formFile = null;
                this.formError = '';
                if (this.$refs.formFileInput) this.$refs.formFileInput.value = '';
                this.formModalOpen = true;
                this.syncBodyLock();
            },

            closeFormModal() {
                if (this.formSubmitting) return;
                this.formModalOpen = false;
                this.formError = '';
                this.syncBodyLock();
            },

            handleFormFile(e) {
                const file = e.target.files?.[0] || null;
                this.formFile = file;
                if (file) this.form.remove_source = false;
            },

            async submitForm() {
                if (this.formSubmitting) return;
                this.formSubmitting = true;
                this.formError = '';

                try {
                    const isEdit = this.formMode === 'edit' && this.editingId;
                    const fd = new FormData();
                    if (isEdit) fd.append('_method', 'PUT');

                    fd.append('kode_butir', this.form.kode_butir || '');
                    if (this.form.id_kategori !== '') {
                        fd.append('id_kategori', this.form.id_kategori);
                    }
                    fd.append('judul', this.form.judul || '');
                    fd.append('konten', this.form.konten || '');
                    fd.append('sumber_pedoman', this.form.sumber_pedoman || '');
                    fd.append('is_active', this.form.is_active ? '1' : '0');
                    fd.append('is_locked', this.form.is_locked ? '1' : '0');
                    if (this.form.remove_source) fd.append('remove_source', '1');
                    if (this.formFile) fd.append('source_file', this.formFile);

                    const res = await fetch(isEdit ? (baseUrl + '/' + this.editingId) : baseUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: fd,
                    });

                    const json = await res.json();
                    if (!res.ok) {
                        const firstErr = json?.errors ? Object.values(json.errors).flat()[0] : null;
                        this.formError = firstErr || json?.message || 'Gagal menyimpan pedoman AI.';
                        return;
                    }

                    if (json.payload) this.data = json.payload;
                    this.formModalOpen = false;
                    this.syncBodyLock();
                    this.showFeedback(json.message || 'Pedoman AI berhasil disimpan.');
                } catch (e) {
                    this.formError = 'Koneksi terputus saat menyimpan pedoman.';
                } finally {
                    this.formSubmitting = false;
                }
            },

            // =================================================================
            // TOGGLE AKTIF, KUNCI ATURAN BAKU, & HAPUS
            // =================================================================
            async toggleActive(row) {
                if (this.busyId) return;
                this.busyId = row.id;
                try {
                    const res = await fetch(baseUrl + '/' + row.id + '/toggle', {
                        method: 'PATCH',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    const json = await res.json();
                    if (!res.ok) {
                        this.showFeedback(json?.message || 'Gagal mengubah status.', 'error');
                        return;
                    }
                    if (json.payload) {
                        this.data = json.payload;
                        if (this.detailModal && this.detailModal.id === row.id) {
                            this.detailModal = (this.data.rows || []).find((r) => r.id === row.id) || null;
                        }
                    }
                    this.showFeedback(json.message);
                } finally {
                    this.busyId = null;
                }
            },

            async toggleLock(row) {
                if (this.busyId) return;
                this.busyId = row.id;
                try {
                    const res = await fetch(baseUrl + '/' + row.id + '/toggle-lock', {
                        method: 'PATCH',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    const json = await res.json();
                    if (!res.ok) {
                        this.showFeedback(json?.message || 'Gagal mengubah kunci pedoman.', 'error');
                        return;
                    }
                    if (json.payload) {
                        this.data = json.payload;
                        if (this.detailModal && this.detailModal.id === row.id) {
                            this.detailModal = (this.data.rows || []).find((r) => r.id === row.id) || null;
                        }
                    }
                    this.showFeedback(json.message);
                } finally {
                    this.busyId = null;
                }
            },

            openDeleteModal(row) {
                this.deleteTarget = row;
                this.deleteError = '';
                this.syncBodyLock();
            },

            closeDeleteModal() {
                if (this.deleting) return;
                this.deleteTarget = null;
                this.deleteError = '';
                this.syncBodyLock();
            },

            async confirmDelete() {
                if (!this.deleteTarget || this.deleting) return;
                this.deleting = true;
                this.deleteError = '';
                try {
                    const res = await fetch(baseUrl + '/' + this.deleteTarget.id, {
                        method: 'DELETE',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    const json = await res.json();
                    if (!res.ok) {
                        this.deleteError = json?.message || 'Gagal menghapus pedoman.';
                        return;
                    }
                    if (json.payload) this.data = json.payload;
                    this.deleteTarget = null;
                    this.syncBodyLock();
                    this.showFeedback(json.message);
                } catch (e) {
                    this.deleteError = 'Koneksi terputus.';
                } finally {
                    this.deleting = false;
                }
            },

            // =================================================================
            // WIZARD IMPOR DOKUMEN PEDOMAN (TEROPTIMASI + PRELOAD PDF.JS)
            // =================================================================
            openImportModal() {
                this.stopImportTimer();
                this.importStep = 1;
                this.importDragging = false;
                this.importFile = null;
                this.importDefaultCatId = '';
                this.importAttachSource = true;
                this.importExtracting = false;
                this.importCommitting = false;
                this.importError = '';
                this.importItems = [];
                if (this.$refs.importFileInput) this.$refs.importFileInput.value = '';
                this.importOpen = true;
                this.syncBodyLock();

                // Preload PDF.js di latar belakang agar siap instan saat user klik Ekstrak
                loadPdfJsForKnowledge().catch(() => {});
            },

            closeImportModal() {
                if (this.importExtracting || this.importCommitting) return;
                this.stopImportTimer();
                this.importOpen = false;
                this.syncBodyLock();
            },

            handleImportFileSelect(e) {
                const file = e.target.files?.[0];
                if (file) {
                    this.importFile = file;
                    this.importError = '';
                }
                e.target.value = '';
            },

            handleImportDrop(e) {
                this.importDragging = false;
                const file = e.dataTransfer?.files?.[0];
                if (file) {
                    this.importFile = file;
                    this.importError = '';
                }
            },

            formatFileSize(bytes) {
                if (!bytes) return '0 B';
                if (bytes >= 1048576) return (bytes / 1048576).toFixed(2).replace('.', ',') + ' MB';
                return (bytes / 1024).toFixed(1).replace('.', ',') + ' KB';
            },

            startImportTimer() {
                this.stopImportTimer();
                this.importElapsed = 0;
                const t0 = performance.now();
                this.importTimer = setInterval(() => {
                    this.importElapsed = (performance.now() - t0) / 1000;
                }, 100);
            },

            stopImportTimer() {
                if (this.importTimer) {
                    clearInterval(this.importTimer);
                    this.importTimer = null;
                }
            },

            async compressImageClientSide(file) {
                if (!file || file.size <= 260 * 1024 || typeof createImageBitmap !== 'function') {
                    return file;
                }
                try {
                    const bitmap = await createImageBitmap(file);
                    const maxSide = 1024;
                    const scale = Math.min(maxSide / bitmap.width, maxSide / bitmap.height, 1.0);
                    const w = Math.max(1, Math.round(bitmap.width * scale));
                    const h = Math.max(1, Math.round(bitmap.height * scale));
                    const canvas = document.createElement('canvas');
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, w, h);
                    ctx.drawImage(bitmap, 0, 0, w, h);
                    bitmap.close?.();

                    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.70));
                    if (blob && blob.size < file.size) {
                        const baseName = file.name.replace(/\.[^.]+$/, '');
                        return new File([blob], baseName + '.jpg', { type: 'image/jpeg' });
                    }
                } catch (e) {
                    // fallback berkas asli
                }
                return file;
            },

            async startImportExtract() {
                if (!this.importFile || this.importExtracting) return;

                this.importExtracting = true;
                this.importError = '';
                this.importStep = 2;
                this.importProgressStep = 0;
                this.importBadge = 'Deteksi Otomatis';
                this.importProgressLabel = 'Memeriksa format dokumen & lapisan teks...';
                this.startImportTimer();

                try {
                    const fd = new FormData();
                    if (this.importDefaultCatId !== '') {
                        fd.append('default_kategori_id', this.importDefaultCatId);
                    }

                    const ext = (this.importFile.name.split('.').pop() || '').toLowerCase();

                    if (ext === 'pdf') {
                        this.importProgressLabel = 'Membaca lapisan teks PDF secara paralel...';
                        const pdfjs = await loadPdfJsForKnowledge();
                        const buf = await this.importFile.arrayBuffer();
                        const pdfDoc = await pdfjs.getDocument({ data: buf }).promise;
                        const maxPages = Math.min(pdfDoc.numPages, 12);

                        const imgOps = new Set([
                            pdfjs.OPS?.paintImageXObject,
                            pdfjs.OPS?.paintInlineImageXObject,
                            pdfjs.OPS?.paintJpegXObject,
                        ].filter((v) => v !== undefined));

                        const jobs = [];
                        for (let p = 1; p <= maxPages; p++) {
                            jobs.push((async () => {
                                const page = await pdfDoc.getPage(p);
                                const txt = await page.getTextContent();
                                const str = (txt.items || []).map((it) => it.str || '').join(' ').replace(/\s+/g, ' ').trim();
                                const alnum = (str.match(/[a-zA-Z0-9]/g) || []).length;

                                // Periksa operator gambar hanya bila teks halaman sedikit (menghindari OCR palsu di halaman sampul/kosong)
                                let hasImage = false;
                                if (alnum < 60) {
                                    try {
                                        const opList = await page.getOperatorList();
                                        hasImage = (opList?.fnArray || []).some((op) => imgOps.has(op));
                                    } catch (e) {
                                        hasImage = true;
                                    }
                                }

                                return { pageNum: p, page, text: str, alnum, hasImage };
                            })());
                        }

                        const pages = await Promise.all(jobs);
                        const digitalPages = pages.filter((p) => p.alnum >= 60);
                        const totalDigitalChars = digitalPages.reduce((acc, p) => acc + p.alnum, 0);

                        // Jika dokumen jelas PDF teks digital, jangan buang waktu OCR pada halaman sampul/tanda tangan tipis
                        const scanPages = pages.filter((p) => {
                            if (p.alnum >= 60 || !p.hasImage) return false;
                            if (digitalPages.length >= 1 && totalDigitalChars >= 350 && p.alnum >= 18) return false;
                            return true;
                        }).slice(0, 6);

                        this.importProgressStep = 1;

                        const allTextPages = pages.filter((p) => p.alnum >= 15 && !scanPages.includes(p));
                        if (allTextPages.length > 0) {
                            fd.append('pdf_text', allTextPages.map((p) => `--- HALAMAN ${p.pageNum} ---\n${p.text}`).join('\n'));
                        }

                        if (scanPages.length > 0) {
                            this.importBadge = allTextPages.length > 0
                                ? `PDF Hibrida (${allTextPages.length} teks · ${scanPages.length} OCR)`
                                : `PDF Scan · OCR Cepat (${scanPages.length} hal)`;
                            this.importProgressLabel = `Merender ${scanPages.length} halaman scan ringan secara paralel...`;

                            const images = await Promise.all(scanPages.map(async (pInfo) => {
                                const baseVp = pInfo.page.getViewport({ scale: 1.0 });
                                const scale = Math.max(0.95, Math.min(1.25, 1024 / Math.max(baseVp.width, 1)));
                                const vp = pInfo.page.getViewport({ scale });
                                const canvas = document.createElement('canvas');
                                const ctx = canvas.getContext('2d');
                                canvas.width = Math.round(vp.width);
                                canvas.height = Math.round(vp.height);
                                ctx.fillStyle = '#ffffff';
                                ctx.fillRect(0, 0, canvas.width, canvas.height);
                                await pInfo.page.render({ canvasContext: ctx, viewport: vp }).promise;
                                return canvas.toDataURL('image/jpeg', 0.68);
                            }));

                            fd.append('ocr_images_json', JSON.stringify(images));
                            this.importProgressLabel = 'Menyusun butir pedoman AI dari hasil OCR...';
                        } else {
                            this.importBadge = `PDF Digital · Non-OCR (${allTextPages.length} hal)`;
                            this.importProgressLabel = 'Menyusun butir pedoman padat dari teks PDF...';
                        }

                        fd.append('file', new Blob([], { type: 'application/pdf' }), this.importFile.name);
                    } else if (['jpg', 'jpeg', 'png', 'webp'].includes(ext)) {
                        this.importBadge = 'Gambar · OCR Cepat';
                        this.importProgressLabel = 'Mengoptimalkan ukuran gambar untuk OCR cepat...';
                        const optimized = await this.compressImageClientSide(this.importFile);
                        this.importProgressStep = 1;
                        this.importProgressLabel = 'Menyusun butir pedoman dari gambar via OCR...';
                        fd.append('file', optimized, optimized.name);
                    } else {
                        this.importProgressStep = 1;
                        this.importBadge = 'Dokumen · Analisis Cepat';
                        this.importProgressLabel = 'Menganalisis isi dokumen & menyusun butir pedoman...';
                        fd.append('file', this.importFile);
                    }

                    this.importProgressStep = 2;

                    const res = await fetch(importExtractUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: fd,
                    });

                    const json = await res.json();
                    if (!res.ok) {
                        this.importError = json?.message || 'Gagal mengekstrak dokumen pedoman.';
                        this.importStep = 1;
                        return;
                    }

                    this.importMode = json.extraction_mode || 'Ekstraksi Otomatis';
                    this.importNote = json.extraction_note || '';
                    this.importDuration = json.duration_sec || 0;
                    this.importItems = Array.isArray(json.items) ? json.items : [];
                    this.importStep = 3;
                } catch (err) {
                    this.importError = err?.message || 'Terjadi kendala saat menganalisis dokumen.';
                    this.importStep = 1;
                } finally {
                    this.stopImportTimer();
                    this.importExtracting = false;
                }
            },

            selectedImportItems() {
                return this.importItems.filter((it) => it.selected && (it.judul || '').trim().length >= 3 && (it.konten || '').trim().length >= 10);
            },

            removeImportItem(idx) {
                this.importItems.splice(idx, 1);
            },

            async commitImportedKnowledge() {
                const chosen = this.selectedImportItems();
                if (chosen.length === 0 || this.importCommitting) return;

                this.importCommitting = true;
                this.importError = '';

                try {
                    const fd = new FormData();
                    fd.append('items_json', JSON.stringify(chosen));
                    fd.append('attach_source', this.importAttachSource ? '1' : '0');
                    if (this.importAttachSource && this.importFile) {
                        fd.append('source_file', this.importFile);
                    }

                    const res = await fetch(importCommitUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: fd,
                    });

                    const json = await res.json();
                    if (!res.ok) {
                        this.importError = json?.message || 'Gagal menyimpan butir pedoman hasil impor.';
                        return;
                    }

                    if (json.payload) this.data = json.payload;
                    this.importOpen = false;
                    this.syncBodyLock();
                    this.showFeedback(json.message || 'Butir pedoman hasil impor berhasil disimpan.');
                } catch (e) {
                    this.importError = 'Koneksi terputus saat menyimpan butir pedoman.';
                } finally {
                    this.importCommitting = false;
                }
            },
        };
    }
</script>
@endpush