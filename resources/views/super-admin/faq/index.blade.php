@extends('layouts.super-admin', [
    'title' => 'Manajemen FAQ',
    'activeMenu' => 'faq',
])

@section('content')
<style>
    @keyframes saModalPop {
        0% { opacity: 0; transform: translateY(10px) scale(0.985); }
        100% { opacity: 1; transform: translateY(0) scale(1); }
    }
    .sa-modal-panel {
        animation: saModalPop 260ms cubic-bezier(0.16, 1, 0.3, 1) both !important;
    }
</style>

<div
    x-data="superAdminFaqModule(
        @js($initialPayload),
        @js(url('/super-admin/faq'))
    )"
    class="min-w-0 space-y-6"
>
    {{-- =====================================================================
         1. HEADER SEKSI + PRATINJAU MAHASISWA & TAMBAH FAQ
         ===================================================================== --}}
    <div class="sa-enter flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                    Pengetahuan &amp; Layanan &middot; SILAPMA
                </p>
                <span class="inline-flex items-center gap-1 rounded-full border border-[#c3e6d1] bg-[#f4faf6] px-2.5 py-0.5 text-[10px] font-semibold text-[#1a6b3c]">
                    Tersinkronisasi Mahasiswa &amp; AI
                </span>
            </div>

            <h1 class="brand mt-1 text-2xl font-bold tracking-tight text-gray-900 sm:text-[28px]">
                Manajemen FAQ Umum
            </h1>
            <p class="mt-1 max-w-2xl text-sm text-gray-500">
                Susun jawaban cepat untuk pertanyaan yang paling sering diajukan mahasiswa, atur urutan tampilnya, dan jadikan rujukan langsung bagi Asisten AI.
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2.5">
            <button
                type="button"
                @click="openPreviewModal()"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-[#1a6b3c]/35 bg-[#f4faf6] px-4 py-2.5 text-sm font-semibold text-[#1a6b3c] transition hover:border-[#1a6b3c] hover:bg-[#e8f5ee]"
            >
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                </svg>
                <span>Pratinjau Mahasiswa</span>
            </button>

            <button
                type="button"
                @click="openCreateModal()"
                class="officer-submit-btn inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm"
            >
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Tambah FAQ</span>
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
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Total FAQ</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-gray-900" x-text="data.kpis.total"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="data.kpis.aktif"></span> aktif &middot;
                    <span x-text="data.kpis.nonaktif + ' nonaktif'"></span>
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#e8f5ee] text-[#1a6b3c]">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                </svg>
            </span>
        </button>

        <button
            type="button"
            @click="statusFilter = 'active'; scopeFilter = ''"
            :class="statusFilter === 'active' ? 'border-[#1a6b3c]/45 ring-1 ring-[#1a6b3c]/15' : 'hover:border-[#1a6b3c]/35'"
            class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">FAQ Aktif</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-[#1a6b3c]" x-text="data.kpis.aktif"></p>
                <p class="mt-0.5 text-[11px] text-gray-400" x-text="data.kpis.aktif_pct + '% tampil di mahasiswa'"></p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </span>
        </button>

        <button
            type="button"
            @click="scopeFilter = 'global'; statusFilter = ''"
            :class="scopeFilter === 'global' ? 'border-[#c89b3c] ring-1 ring-[#e6d7b1]' : 'hover:border-[#c89b3c]/60'"
            class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">FAQ Global</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-[#8a651a]" x-text="data.kpis.global"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    Umum &middot; <span x-text="data.kpis.bidang + ' khusus bidang'"></span>
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#fcf6e8] text-[#b38322]">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 0 0 8.716-6.747M12 21a9.004 9.004 0 0 1-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 0 1 7.843 4.582M12 3a8.997 8.997 0 0 0-7.843 4.582" />
                </svg>
            </span>
        </button>

        <div class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Cakupan Bidang</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-sky-700">
                    <span x-text="data.kpis.bidang_tercakup"></span><span class="text-base font-semibold text-gray-400" x-text="'/' + data.kpis.total_bidang_aktif"></span>
                </p>
                <p class="mt-0.5 text-[11px] text-gray-400">Bidang aktif memiliki FAQ</p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.429 9.75 2.25 12l4.179 2.25m0-4.5 5.571 3 5.571-3m-11.142 0L2.25 7.5 12 2.25l9.75 5.25-4.179 2.25m0 0L21.75 12l-4.179 2.25m0 0 4.179 2.25L12 21.75 2.25 16.5l4.179-2.25m11.142 0-5.571 3-5.571-3" />
                </svg>
            </span>
        </div>
    </div>

    {{-- =====================================================================
         3. KARTU FILTER TERPISAH (12-KOLOM)
         ===================================================================== --}}
    <div class="sa-enter sa-delay-2 officer-surface p-4 sm:p-5">
        <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-12">
            <div class="sm:col-span-2 lg:col-span-5">
                <label for="sa_faq_search" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Kata Kunci
                </label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-gray-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </span>
                    <input
                        id="sa_faq_search"
                        type="text"
                        x-model="searchQuery"
                        placeholder="Cari pertanyaan, jawaban, atau nama bidang..."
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

            <div class="lg:col-span-4">
                <label for="sa_faq_scope" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Cakupan Bidang
                </label>
                <select id="sa_faq_scope" x-model="scopeFilter" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                    <option value="">Semua Cakupan</option>
                    <option value="global">Global (Umum / Semua Bidang)</option>
                    <template x-for="cat in data.categories" :key="cat.id">
                        <option :value="String(cat.id)" x-text="cat.nama"></option>
                    </template>
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="sa_faq_status" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Status Tampil
                </label>
                <select id="sa_faq_status" x-model="statusFilter" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                    <option value="">Semua Status</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                </select>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-3.5 text-xs">
            <p class="text-gray-500">
                Menampilkan <strong class="font-semibold tabular-nums text-gray-900" x-text="displayedRows().length"></strong>
                dari <strong class="font-semibold tabular-nums text-gray-900" x-text="data.rows.length"></strong> FAQ
                <span x-show="!hasActiveFilters()" class="text-gray-400">&middot; Gunakan panah &uarr;/&darr; untuk mengatur urutan tampil</span>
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
                    <th class="w-28 px-4 py-3.5 text-center">Urutan</th>
                    <th class="px-5 py-3.5">Pertanyaan &amp; Jawaban</th>
                    <th class="w-32 px-4 py-3.5 text-center">Status</th>
                    <th class="w-48 px-5 py-3.5 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <template x-for="(row, idx) in displayedRows()" :key="row.id_faq">
                    <tr class="transition hover:bg-[#fafcfb]">
                        {{-- Kolom 1: Nomor Urut & Kontrol Geser 1-Klik --}}
                        <td class="px-4 py-4 text-center align-middle">
                            <div class="inline-flex items-center justify-center gap-1.5">
                                <span class="sa-mono inline-flex h-7 min-w-[2.1rem] items-center justify-center rounded-lg border border-gray-200 bg-[#f8faf9] px-1.5 text-xs font-bold text-gray-700" x-text="'#' + row.urutan"></span>
                                <div x-show="!hasActiveFilters()" class="flex flex-col gap-0.5">
                                    <button
                                        type="button"
                                        @click="moveOrder(row, 'up')"
                                        :disabled="idx === 0 || busyId === row.id_faq"
                                        title="Geser ke atas"
                                        aria-label="Geser ke atas"
                                        class="flex h-5 w-5 items-center justify-center rounded border border-gray-200 bg-white text-gray-500 transition hover:border-[#1a6b3c] hover:text-[#1a6b3c] disabled:cursor-not-allowed disabled:opacity-30"
                                    >
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 15.75 7.5-7.5 7.5 7.5" /></svg>
                                    </button>
                                    <button
                                        type="button"
                                        @click="moveOrder(row, 'down')"
                                        :disabled="idx === displayedRows().length - 1 || busyId === row.id_faq"
                                        title="Geser ke bawah"
                                        aria-label="Geser ke bawah"
                                        class="flex h-5 w-5 items-center justify-center rounded border border-gray-200 bg-white text-gray-500 transition hover:border-[#1a6b3c] hover:text-[#1a6b3c] disabled:cursor-not-allowed disabled:opacity-30"
                                    >
                                        <svg class="h-3 w-3" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" /></svg>
                                    </button>
                                </div>
                            </div>
                        </td>

                        {{-- Kolom 2: Pertanyaan & Jawaban --}}
                        <td class="px-5 py-4 align-top">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    :class="row.is_global
                                        ? 'border-[#e6d7b1] bg-[#fcf8ee] text-[#8a651a]'
                                        : 'border-gray-200 bg-gray-100/90 text-gray-700'"
                                    class="inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                    x-text="row.scope_label"
                                ></span>
                            </div>

                            <button
                                type="button"
                                @click="openEditModal(row)"
                                class="brand mt-2 block text-left text-[15px] font-bold leading-snug text-gray-900 transition hover:text-[#1a6b3c]"
                                x-text="row.pertanyaan"
                            ></button>

                            <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-gray-500" x-text="row.jawaban_ringkas"></p>

                            <div class="mt-2.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-gray-400">
                                <span x-text="row.author_label"></span>
                                <template x-if="row.updated_at_label !== '–'">
                                    <span>&middot; <span x-text="row.updated_at_label"></span></span>
                                </template>
                            </div>
                        </td>

                        {{-- Kolom 3: Status --}}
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

                        {{-- Kolom 4: Aksi --}}
                        <td class="px-5 py-4 text-center align-middle">
                            <div class="inline-flex items-center justify-center gap-1.5">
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
                                    :disabled="busyId === row.id_faq"
                                    :class="row.is_active
                                        ? 'border-amber-200 bg-amber-50/70 text-amber-800 hover:bg-amber-100'
                                        : 'border-[#c3e6d1] bg-[#f4faf6] text-[#1a6b3c] hover:bg-[#e8f5ee]'"
                                    class="rounded-lg border px-2.5 py-1.5 text-xs font-semibold transition disabled:opacity-50"
                                    x-text="row.is_active ? 'Nonaktifkan' : 'Aktifkan'"
                                ></button>
                                <button
                                    type="button"
                                    @click="openDeleteModal(row)"
                                    title="Hapus FAQ"
                                    aria-label="Hapus FAQ"
                                    class="rounded-lg border border-rose-200 bg-white p-1.5 text-rose-600 transition hover:bg-rose-50"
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
                            <p class="brand text-base font-bold text-gray-700">Belum ada data FAQ yang cocok</p>
                            <p class="mt-1 text-xs text-gray-400">Klik "Tambah FAQ" di kanan atas untuk membuat panduan pertanyaan cepat mahasiswa.</p>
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
        <template x-for="(row, idx) in displayedRows()" :key="'mfaq-' + row.id_faq">
            <article class="officer-surface p-4 sm:p-5">
                <div class="flex items-start justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="sa-mono rounded-md border border-gray-200 bg-[#f8faf9] px-2 py-0.5 text-[11px] font-bold text-gray-700" x-text="'#' + row.urutan"></span>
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

                <h3 @click="openEditModal(row)" class="brand mt-2.5 cursor-pointer text-base font-bold text-gray-900" x-text="row.pertanyaan"></h3>
                <p class="mt-1 line-clamp-3 text-xs leading-relaxed text-gray-600" x-text="row.jawaban_ringkas"></p>

                <div class="mt-3.5 flex flex-wrap items-center gap-2 border-t border-gray-100 pt-3">
                    <button type="button" @click="openEditModal(row)" class="flex-1 rounded-xl border border-gray-200 bg-white py-2 text-xs font-semibold text-gray-700">Edit</button>
                    <button type="button" @click="toggleActive(row)" class="flex-1 rounded-xl border border-amber-200 bg-amber-50/70 py-2 text-xs font-semibold text-amber-800" x-text="row.is_active ? 'Nonaktifkan' : 'Aktifkan'"></button>
                    <button type="button" @click="openDeleteModal(row)" class="rounded-xl border border-rose-200 bg-white px-3 py-2 text-xs font-semibold text-rose-600">Hapus</button>
                </div>
            </article>
        </template>
    </div>

    {{-- =====================================================================
         6. MODALS: TAMBAH/EDIT FAQ, PRATINJAU ACCORDION MAHASISWA, & HAPUS
         ===================================================================== --}}
    @include('super-admin.faq.partials.modals')
</div>
@endsection

@push('scripts')
<script>
    function superAdminFaqModule(initialPayload, baseUrl) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token());

        return {
            data: initialPayload,
            searchQuery: '',
            scopeFilter: '',
            statusFilter: '',
            feedbackMessage: '',
            feedbackType: 'success',
            busyId: null,

            // Modal Tambah / Edit
            formModalOpen: false,
            formMode: 'create',
            editingId: null,
            form: {
                id_kategori: '',
                pertanyaan: '',
                jawaban: '',
                urutan: '',
                is_active: true,
            },
            formError: '',
            submitting: false,

            // Modal Pratinjau Accordion Mahasiswa
            previewOpen: false,
            previewScope: 'all',
            previewExpandedId: null,

            // Modal Hapus
            deleteTarget: null,
            deleteError: '',
            deleting: false,

            syncBodyLock() {
                const locked = Boolean(this.formModalOpen || this.previewOpen || this.deleteTarget);
                document.body.classList.toggle('overflow-hidden', locked);
            },

            showFeedback(msg, type = 'success') {
                this.feedbackMessage = msg;
                this.feedbackType = type;
            },

            hasActiveFilters() {
                return this.searchQuery.trim() !== '' || this.scopeFilter !== '' || this.statusFilter !== '';
            },

            resetFilters() {
                this.searchQuery = '';
                this.scopeFilter = '';
                this.statusFilter = '';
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

                const q = this.searchQuery.trim().toLowerCase();
                if (!q) return rows;

                return rows.filter((r) =>
                    (r.pertanyaan || '').toLowerCase().includes(q)
                    || (r.jawaban || '').toLowerCase().includes(q)
                    || (r.scope_label || '').toLowerCase().includes(q)
                );
            },

            previewRows() {
                const activeRows = (this.data?.rows || []).filter((r) => r.is_active);
                if (this.previewScope === 'all') return activeRows;
                if (this.previewScope === 'global') return activeRows.filter((r) => r.is_global);
                return activeRows.filter((r) => !r.is_global && String(r.id_kategori) === this.previewScope);
            },

            // =================================================================
            // MODAL FORM TAMBAH / EDIT
            // =================================================================
            openCreateModal() {
                this.formMode = 'create';
                this.editingId = null;
                this.form = {
                    id_kategori: '',
                    pertanyaan: '',
                    jawaban: '',
                    urutan: '',
                    is_active: true,
                };
                this.formError = '';
                this.formModalOpen = true;
                this.syncBodyLock();
            },

            openEditModal(row) {
                this.formMode = 'edit';
                this.editingId = row.id_faq;
                this.form = {
                    id_kategori: row.is_global ? '' : String(row.id_kategori),
                    pertanyaan: row.pertanyaan || '',
                    jawaban: row.jawaban || '',
                    urutan: row.urutan ? String(row.urutan) : '',
                    is_active: Boolean(row.is_active),
                };
                this.formError = '';
                this.formModalOpen = true;
                this.syncBodyLock();
            },

            closeFormModal() {
                if (this.submitting) return;
                this.formModalOpen = false;
                this.formError = '';
                this.syncBodyLock();
            },

            async submitForm() {
                if (this.submitting) return;
                this.submitting = true;
                this.formError = '';

                try {
                    const isEdit = this.formMode === 'edit' && this.editingId;
                    const body = {
                        id_kategori: this.form.id_kategori !== '' ? Number(this.form.id_kategori) : null,
                        pertanyaan: this.form.pertanyaan,
                        jawaban: this.form.jawaban,
                        urutan: this.form.urutan !== '' ? Number(this.form.urutan) : null,
                        is_active: Boolean(this.form.is_active),
                    };

                    const res = await fetch(isEdit ? (baseUrl + '/' + this.editingId) : baseUrl, {
                        method: isEdit ? 'PUT' : 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify(body),
                    });

                    const json = await res.json();
                    if (!res.ok) {
                        const firstErr = json?.errors ? Object.values(json.errors).flat()[0] : null;
                        this.formError = firstErr || json?.message || 'Gagal menyimpan data FAQ.';
                        return;
                    }

                    if (json.payload) this.data = json.payload;
                    this.formModalOpen = false;
                    this.syncBodyLock();
                    this.showFeedback(json.message || 'Data FAQ berhasil disimpan.');
                } catch (e) {
                    this.formError = 'Koneksi terputus saat menyimpan FAQ.';
                } finally {
                    this.submitting = false;
                }
            },

            // =================================================================
            // TOGGLE AKTIF, REORDER, & HAPUS
            // =================================================================
            async toggleActive(row) {
                if (this.busyId) return;
                this.busyId = row.id_faq;
                try {
                    const res = await fetch(baseUrl + '/' + row.id_faq + '/toggle', {
                        method: 'PATCH',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    const json = await res.json();
                    if (!res.ok) {
                        this.showFeedback(json?.message || 'Gagal mengubah status FAQ.', 'error');
                        return;
                    }
                    if (json.payload) this.data = json.payload;
                    this.showFeedback(json.message);
                } finally {
                    this.busyId = null;
                }
            },

            async moveOrder(row, direction) {
                if (this.busyId) return;
                this.busyId = row.id_faq;
                try {
                    const res = await fetch(baseUrl + '/' + row.id_faq + '/reorder', {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({ direction }),
                    });
                    const json = await res.json();
                    if (!res.ok) {
                        this.showFeedback(json?.message || 'Gagal memindahkan urutan FAQ.', 'error');
                        return;
                    }
                    if (json.payload) this.data = json.payload;
                } finally {
                    this.busyId = null;
                }
            },

            openPreviewModal() {
                this.previewScope = 'all';
                const firstActive = (this.data?.rows || []).find((r) => r.is_active);
                this.previewExpandedId = firstActive ? firstActive.id_faq : null;
                this.previewOpen = true;
                this.syncBodyLock();
            },

            closePreviewModal() {
                this.previewOpen = false;
                this.syncBodyLock();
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
                    const res = await fetch(baseUrl + '/' + this.deleteTarget.id_faq, {
                        method: 'DELETE',
                        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken, 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    const json = await res.json();
                    if (!res.ok) {
                        this.deleteError = json?.message || 'Gagal menghapus FAQ.';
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
        };
    }
</script>
@endpush