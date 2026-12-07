@extends('layouts.super-admin', [
    'title' => 'Bidang Pengaduan',
    'activeMenu' => 'bidang',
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
    x-data="superAdminCategoriesModule(
        @js($initialPayload),
        @js(route('super_admin.categories.data')),
        @js(url('/super-admin/bidang'))
    )"
    class="min-w-0 space-y-6"
>
    {{-- =====================================================================
         1. HEADER SEKSI
         ===================================================================== --}}
    <div class="sa-enter flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                Master Data &middot; SILAPMA
            </p>
            <h1 class="brand mt-1 text-2xl font-bold tracking-tight text-gray-900 sm:text-[28px]">
                Kelola Bidang Pengaduan
            </h1>
            <p class="mt-1 max-w-2xl text-sm text-gray-500">
                Atur daftar bidang layanan prodi beserta deskripsi cakupan masalah untuk membantu ketepatan pengelompokan oleh mahasiswa dan Asisten AI.
            </p>
        </div>

        <button
            type="button"
            @click="openCreateModal()"
            class="officer-submit-btn inline-flex shrink-0 items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm"
        >
            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Tambah Bidang</span>
        </button>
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
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Total Bidang</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-gray-900" x-text="data.kpis.total"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="data.kpis.aktif"></span> aktif &middot;
                    <span x-text="data.kpis.nonaktif + ' nonaktif'"></span>
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#e8f5ee] text-[#1a6b3c]">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.429 9.75 2.25 12l4.179 2.25m0-4.5 5.571 3 5.571-3m-11.142 0L2.25 7.5 12 2.25l9.75 5.25-4.179 2.25m0 0L21.75 12l-4.179 2.25m0 0 4.179 2.25L12 21.75 2.25 16.5l4.179-2.25m11.142 0-5.571 3-5.571-3" />
                </svg>
            </span>
        </button>

        <button
            type="button"
            @click="filterByStatus('active')"
            :class="statusFilter === 'active' && scope === 'active_all' ? 'border-[#1a6b3c]/45 ring-1 ring-[#1a6b3c]/15' : 'hover:border-[#1a6b3c]/35'"
            class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Bidang Aktif</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-[#1a6b3c]" x-text="data.kpis.aktif"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">Tampil di formulir mahasiswa</p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </span>
        </button>

        <button
            type="button"
            @click="filterUnmanned()"
            :class="officerFilter === 'unmanned' ? 'border-amber-400 ring-1 ring-amber-200' : 'hover:border-amber-300'"
            class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Tanpa Petugas Aktif</p>
                <p
                    class="brand mt-1 text-2xl font-bold tabular-nums"
                    :class="data.kpis.tanpa_petugas > 0 ? 'text-amber-700' : 'text-[#1a6b3c]'"
                    x-text="data.kpis.tanpa_petugas"
                ></p>
                <p class="mt-0.5 text-[11px] text-gray-400" x-text="data.kpis.tanpa_petugas > 0 ? 'Perlu penugasan petugas' : 'Semua bidang aktif terisi'"></p>
            </div>
            <span
                :class="data.kpis.tanpa_petugas > 0 ? 'bg-amber-50 text-amber-600' : 'bg-[#e8f5ee] text-[#1a6b3c]'"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                </svg>
            </span>
        </button>

        <div class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Cakupan Layanan</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-sky-700" x-text="data.kpis.total_pengaduan"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    pengaduan &middot; <span x-text="data.kpis.total_kb + ' pedoman AI'"></span>
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 0 0 6 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0 1 18 16.5h-2.25m-7.5 0h7.5m-7.5 0-1 3m8.5-3 1 3m0 0 .5 1.5m-.5-1.5h-9.5m0 0-.5 1.5" />
                </svg>
            </span>
        </div>
    </div>

    {{-- =====================================================================
         3. KARTU FILTER TERPISAH (GRID 12-KOLOM)
         ===================================================================== --}}
    <div class="sa-enter sa-delay-2 officer-surface p-4 sm:p-5">
        <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-12">
            <div class="sm:col-span-2 lg:col-span-6">
                <label for="sa_cat_search" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Kata Kunci
                </label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-gray-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </span>
                    <input
                        id="sa_cat_search"
                        type="text"
                        x-model="searchQuery"
                        placeholder="Cari nama bidang, deskripsi cakupan, atau nama petugas..."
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
                <label for="sa_cat_status" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Status Bidang
                </label>
                <select
                    id="sa_cat_status"
                    x-model="statusFilter"
                    @change="onStatusChange()"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                >
                    <option value="">Semua Aktif &amp; Nonaktif</option>
                    <option value="active">Aktif</option>
                    <option value="inactive">Nonaktif</option>
                    <option value="trashed" x-text="'Arsip Terhapus (' + data.kpis.trashed + ')'"></option>
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="sa_cat_officer" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Kelengkapan Petugas
                </label>
                <select
                    id="sa_cat_officer"
                    x-model="officerFilter"
                    :disabled="scope === 'trashed'"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-400"
                >
                    <option value="">Semua Bidang</option>
                    <option value="manned">Sudah Ada Petugas</option>
                    <option value="unmanned">Belum Ada Petugas</option>
                </select>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-3.5 text-xs">
            <p class="text-gray-500">
                Menampilkan <strong class="font-semibold tabular-nums text-gray-900" x-text="displayedRows().length"></strong>
                dari <strong class="font-semibold tabular-nums text-gray-900" x-text="data.rows.length"></strong> bidang
                <span x-show="scope === 'trashed'" class="font-semibold text-amber-700">&middot; Mode Arsip Terhapus</span>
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
                    <th class="px-5 py-3.5">Bidang &amp; Deskripsi Panduan AI</th>
                    <th class="w-48 px-4 py-3.5 text-center">Petugas Aktif</th>
                    <th class="w-32 px-4 py-3.5 text-center">Status</th>
                    <th class="w-48 px-5 py-3.5 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <template x-for="row in displayedRows()" :key="row.id_kategori">
                    <tr class="transition hover:bg-[#fafcfb]">
                        <td class="px-5 py-4 align-top">
                            <h3 class="brand text-[15px] font-bold text-gray-900" x-text="row.nama_kategori"></h3>
                            <p
                                class="mt-1 line-clamp-2 text-xs leading-relaxed"
                                :class="row.deskripsi_kategori ? 'text-gray-600' : 'italic text-gray-400'"
                                x-text="row.deskripsi_kategori || 'Belum ada deskripsi cakupan. Tambahkan deskripsi agar Asisten AI makin tepat mengelompokkan aduan.'"
                            ></p>

                            <div class="mt-2.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-gray-400">
                                <span><strong class="font-semibold text-gray-600" x-text="row.pengaduan_total"></strong> pengaduan</span>
                                <span x-show="row.pengaduan_open > 0" class="font-semibold text-amber-700" x-text="'(' + row.pengaduan_open + ' belum selesai)'"></span>
                                <span>&middot;</span>
                                <span><strong class="font-semibold text-gray-600" x-text="row.kb_count"></strong> pedoman AI</span>
                            </div>
                        </td>

                        <td class="px-4 py-4 text-center align-middle">
                            <template x-if="row.petugas_count > 0">
                                <div class="inline-flex flex-col items-center">
                                    <span class="sa-mono text-sm font-bold text-gray-900" x-text="row.petugas_count + ' petugas'"></span>
                                    <span
                                        class="mt-0.5 max-w-[170px] truncate text-[11px] text-gray-400"
                                        x-text="row.petugas_preview.map((p) => p.nama).join(', ')"
                                    ></span>
                                </div>
                            </template>
                            <template x-if="row.petugas_count === 0">
                                <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">
                                    Belum ada petugas
                                </span>
                            </template>
                        </td>

                        <td class="px-4 py-4 text-center align-middle">
                            <span
                                :class="row.is_deleted
                                    ? 'border-rose-200 bg-rose-50 text-rose-700'
                                    : (row.is_active ? 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]' : 'border-gray-200 bg-gray-100 text-gray-600')"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold"
                            >
                                <span
                                    :class="row.is_deleted ? 'bg-rose-500' : (row.is_active ? 'bg-[#1a6b3c]' : 'bg-gray-400')"
                                    class="h-1.5 w-1.5 rounded-full"
                                ></span>
                                <span x-text="row.is_deleted ? 'Terhapus' : (row.is_active ? 'Aktif' : 'Nonaktif')"></span>
                            </span>
                        </td>

                        <td class="px-5 py-4 text-center align-middle">
                            <template x-if="!row.is_deleted">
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
                                        @click="toggleStatus(row)"
                                        :disabled="busyId === row.id_kategori"
                                        :class="row.is_active
                                            ? 'border-amber-200 bg-amber-50/70 text-amber-800 hover:bg-amber-100'
                                            : 'border-[#c3e6d1] bg-[#f4faf6] text-[#1a6b3c] hover:bg-[#e8f5ee]'"
                                        class="rounded-lg border px-2.5 py-1.5 text-xs font-semibold transition disabled:opacity-50"
                                        x-text="row.is_active ? 'Nonaktifkan' : 'Aktifkan'"
                                    ></button>
                                    <button
                                        type="button"
                                        @click="openDeleteModal(row)"
                                        title="Arsipkan (Soft Delete)"
                                        class="rounded-lg border border-rose-200 bg-white p-1.5 text-rose-600 transition hover:bg-rose-50"
                                        aria-label="Hapus bidang"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                        </svg>
                                    </button>
                                </div>
                            </template>

                            <template x-if="row.is_deleted">
                                <button
                                    type="button"
                                    @click="restoreRow(row)"
                                    :disabled="busyId === row.id_kategori"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-[#c3e6d1] bg-[#e8f5ee] px-3 py-1.5 text-xs font-semibold text-[#1a6b3c] transition hover:bg-[#d7eee0] disabled:opacity-50"
                                >
                                    Pulihkan Bidang
                                </button>
                            </template>
                        </td>
                    </tr>
                </template>

                <template x-if="displayedRows().length === 0">
                    <tr>
                        <td colspan="4" class="px-6 py-14 text-center">
                            <p class="brand text-base font-bold text-gray-700">Tidak ada bidang pengaduan ditemukan</p>
                            <p class="mt-1 text-xs text-gray-400">Ubah filter di atas atau klik "Tambah Bidang" untuk membuat bidang baru.</p>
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
        <template x-for="row in displayedRows()" :key="'mc-' + row.id_kategori">
            <article class="officer-surface p-4 sm:p-5">
                <div class="flex items-start justify-between gap-2.5">
                    <h3 class="brand text-base font-bold text-gray-900" x-text="row.nama_kategori"></h3>
                    <span
                        :class="row.is_deleted
                            ? 'border-rose-200 bg-rose-50 text-rose-700'
                            : (row.is_active ? 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]' : 'border-gray-200 bg-gray-100 text-gray-600')"
                        class="shrink-0 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                        x-text="row.is_deleted ? 'Terhapus' : (row.is_active ? 'Aktif' : 'Nonaktif')"
                    ></span>
                </div>

                <p class="mt-1.5 text-xs leading-relaxed text-gray-600" x-text="row.deskripsi_kategori || 'Belum ada deskripsi cakupan.'"></p>

                <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-gray-500">
                    <span><strong class="text-gray-800" x-text="row.petugas_count"></strong> petugas aktif</span>
                    <span>&middot;</span>
                    <span><strong class="text-gray-800" x-text="row.pengaduan_total"></strong> pengaduan</span>
                    <span>&middot;</span>
                    <span><strong class="text-gray-800" x-text="row.kb_count"></strong> pedoman</span>
                </div>

                <div class="mt-3.5 flex flex-wrap items-center gap-2 border-t border-gray-100 pt-3">
                    <template x-if="!row.is_deleted">
                        <div class="flex w-full items-center gap-2">
                            <button type="button" @click="openEditModal(row)" class="flex-1 rounded-xl border border-gray-200 bg-white py-2 text-xs font-semibold text-gray-700">Edit</button>
                            <button type="button" @click="toggleStatus(row)" class="flex-1 rounded-xl border border-amber-200 bg-amber-50/70 py-2 text-xs font-semibold text-amber-800" x-text="row.is_active ? 'Nonaktifkan' : 'Aktifkan'"></button>
                            <button type="button" @click="openDeleteModal(row)" class="rounded-xl border border-rose-200 bg-white px-3 py-2 text-xs font-semibold text-rose-600">Hapus</button>
                        </div>
                    </template>
                    <template x-if="row.is_deleted">
                        <button type="button" @click="restoreRow(row)" class="w-full rounded-xl border border-[#c3e6d1] bg-[#e8f5ee] py-2 text-xs font-semibold text-[#1a6b3c]">Pulihkan Bidang</button>
                    </template>
                </div>
            </article>
        </template>
    </div>

    {{-- =====================================================================
         6. MODAL TAMBAH / EDIT BIDANG
         ===================================================================== --}}
    <template x-teleport="body">
        <div
            x-show="formModalOpen"
            x-transition.opacity
            x-cloak
            @keydown.escape.window="if (formModalOpen && !submitting) closeFormModal()"
            class="fixed inset-0 z-[95] !m-0 flex items-center justify-center bg-[#0d2318]/55 p-4 backdrop-blur-[2px]"
            role="dialog"
            aria-modal="true"
            aria-label="Form Bidang Pengaduan"
        >
            <div @click.outside="if (!submitting) closeFormModal()" class="sa-modal-panel w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-6 py-4">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]" x-text="formMode === 'edit' ? 'Perbarui Bidang' : 'Bidang Baru'"></p>
                        <h3 class="brand mt-1 text-lg font-bold text-gray-900" x-text="formMode === 'edit' ? 'Edit Bidang Pengaduan' : 'Tambah Bidang Pengaduan'"></h3>
                    </div>
                    <button type="button" @click="closeFormModal()" :disabled="submitting" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700">&times;</button>
                </div>

                <form @submit.prevent="submitForm()" class="space-y-4 px-6 py-5">
                    <div x-show="formError !== ''" x-cloak role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800" x-text="formError"></div>

                    <div>
                        <label for="f_cat_nama" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">
                            Nama Bidang <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="f_cat_nama"
                            type="text"
                            x-model="form.nama_kategori"
                            required
                            maxlength="100"
                            placeholder="Contoh: Akademik, Kemahasiswaan, Sarana & Prasarana"
                            class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                        >
                    </div>

                    <div>
                        <label for="f_cat_desc" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">
                            Deskripsi Cakupan Bidang (Panduan AI &amp; Mahasiswa)
                        </label>
                        <textarea
                            id="f_cat_desc"
                            x-model="form.deskripsi_kategori"
                            rows="4"
                            maxlength="500"
                            placeholder="Jelaskan jenis masalah yang ditangani bidang ini (misal: KRS, nilai, jadwal kuliah, transkrip, tugas akhir/skripsi)..."
                            class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm leading-relaxed"
                        ></textarea>
                    </div>

                    <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-gray-200 bg-[#f8faf9] px-3.5 py-3 text-xs font-medium text-gray-700">
                        <input type="checkbox" x-model="form.is_active" class="h-4 w-4 rounded border-gray-300 text-[#1a6b3c] focus:ring-[#1a6b3c]">
                        <span>Aktifkan bidang ini agar tampil pada pilihan pengaduan mahasiswa</span>
                    </label>

                    <div class="flex items-center justify-end gap-2.5 border-t border-gray-100 pt-4">
                        <button type="button" @click="closeFormModal()" :disabled="submitting" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50">Batal</button>
                        <button type="submit" :disabled="submitting" class="officer-submit-btn inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold text-white disabled:opacity-60">
                            <svg x-show="submitting" x-cloak class="sa-spin h-3.5 w-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path></svg>
                            <span x-text="submitting ? 'Menyimpan...' : (formMode === 'edit' ? 'Simpan Perubahan' : 'Simpan Bidang')"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- =====================================================================
         7. MODAL KONFIRMASI ARSIP (SOFT DELETE)
         ===================================================================== --}}
    <template x-teleport="body">
        <div
            x-show="deleteTarget"
            x-transition.opacity
            x-cloak
            @keydown.escape.window="if (deleteTarget && !deleting) deleteTarget = null"
            class="fixed inset-0 z-[96] !m-0 flex items-center justify-center bg-[#0d2318]/55 p-4 backdrop-blur-[2px]"
            role="dialog"
            aria-modal="true"
            aria-label="Konfirmasi Hapus Bidang"
        >
            <div @click.outside="if (!deleting) deleteTarget = null" class="sa-modal-panel w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl">
                <h3 class="brand text-lg font-bold text-gray-900">Arsipkan Bidang Pengaduan?</h3>
                <p class="mt-2 text-xs leading-relaxed text-gray-600">
                    Bidang <strong class="text-gray-900" x-text="deleteTarget?.nama_kategori"></strong> akan dipindahkan ke <strong>Arsip Terhapus</strong> (*soft delete*). Histori pengaduan lama tetap aman dan bidang ini masih dapat dipulihkan kapan saja.
                </p>

                <div x-show="deleteError !== ''" x-cloak class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800" x-text="deleteError"></div>

                <div class="mt-5 flex items-center justify-end gap-2.5">
                    <button type="button" @click="deleteTarget = null; deleteError = ''" :disabled="deleting" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50">Batal</button>
                    <button type="button" @click="confirmDelete()" :disabled="deleting" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white transition hover:bg-rose-700 disabled:opacity-60" x-text="deleting ? 'Mengarsipkan...' : 'Ya, Arsipkan'"></button>
                </div>
            </div>
        </div>
    </template>
</div>
@endsection

@push('scripts')
<script>
    function superAdminCategoriesModule(initialPayload, dataUrl, baseUrl) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token());

        return {
            data: initialPayload,
            scope: initialPayload?.scope || 'active_all',
            searchQuery: '',
            statusFilter: initialPayload?.scope === 'trashed' ? 'trashed' : '',
            officerFilter: '',
            feedbackMessage: '',
            feedbackType: 'success',
            busyId: null,

            formModalOpen: false,
            formMode: 'create',
            editingId: null,
            form: { nama_kategori: '', deskripsi_kategori: '', is_active: true },
            formError: '',
            submitting: false,

            deleteTarget: null,
            deleteError: '',
            deleting: false,

            showFeedback(msg, type = 'success') {
                this.feedbackMessage = msg;
                this.feedbackType = type;
            },

            async fetchScope(nextScope) {
                const res = await fetch(dataUrl + '?scope=' + encodeURIComponent(nextScope), {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin',
                });
                if (res.ok) {
                    this.data = await res.json();
                    this.scope = nextScope;
                }
            },

            async onStatusChange() {
                if (this.statusFilter === 'trashed') {
                    this.officerFilter = '';
                    await this.fetchScope('trashed');
                } else if (this.scope === 'trashed') {
                    await this.fetchScope('active_all');
                }
            },

            async filterByStatus(val) {
                this.statusFilter = val;
                this.officerFilter = '';
                if (this.scope === 'trashed') await this.fetchScope('active_all');
            },

            async filterUnmanned() {
                this.statusFilter = 'active';
                this.officerFilter = 'unmanned';
                if (this.scope === 'trashed') await this.fetchScope('active_all');
            },

            hasActiveFilters() {
                return this.searchQuery.trim() !== '' || this.statusFilter !== '' || this.officerFilter !== '';
            },

            async resetFilters() {
                this.searchQuery = '';
                this.statusFilter = '';
                this.officerFilter = '';
                if (this.scope === 'trashed') await this.fetchScope('active_all');
            },

            displayedRows() {
                let rows = [...(this.data?.rows || [])];

                if (this.scope !== 'trashed') {
                    if (this.statusFilter === 'active') rows = rows.filter((r) => r.is_active);
                    if (this.statusFilter === 'inactive') rows = rows.filter((r) => !r.is_active);
                    if (this.officerFilter === 'manned') rows = rows.filter((r) => r.petugas_count > 0);
                    if (this.officerFilter === 'unmanned') rows = rows.filter((r) => r.petugas_count === 0);
                }

                const q = this.searchQuery.trim().toLowerCase();
                if (!q) return rows;

                return rows.filter((r) =>
                    (r.nama_kategori || '').toLowerCase().includes(q)
                    || (r.deskripsi_kategori || '').toLowerCase().includes(q)
                    || (r.petugas_preview || []).some((p) => (p.nama || '').toLowerCase().includes(q))
                );
            },

            openCreateModal() {
                this.formMode = 'create';
                this.editingId = null;
                this.form = { nama_kategori: '', deskripsi_kategori: '', is_active: true };
                this.formError = '';
                this.formModalOpen = true;
            },

            openEditModal(row) {
                this.formMode = 'edit';
                this.editingId = row.id_kategori;
                this.form = {
                    nama_kategori: row.nama_kategori || '',
                    deskripsi_kategori: row.deskripsi_kategori || '',
                    is_active: Boolean(row.is_active),
                };
                this.formError = '';
                this.formModalOpen = true;
            },

            closeFormModal() {
                this.formModalOpen = false;
                this.formError = '';
            },

            async submitForm() {
                if (this.submitting) return;
                this.submitting = true;
                this.formError = '';

                try {
                    const isEdit = this.formMode === 'edit' && this.editingId;
                    const res = await fetch(isEdit ? (baseUrl + '/' + this.editingId) : baseUrl, {
                        method: isEdit ? 'PUT' : 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify(this.form),
                    });

                    const json = await res.json();
                    if (!res.ok) {
                        const firstErr = json?.errors ? Object.values(json.errors).flat()[0] : null;
                        this.formError = firstErr || json?.message || 'Gagal menyimpan data bidang.';
                        return;
                    }

                    if (json.payload) {
                        this.data = json.payload;
                        this.scope = 'active_all';
                        if (this.statusFilter === 'trashed') this.statusFilter = '';
                    }
                    this.closeFormModal();
                    this.showFeedback(json.message || 'Data bidang berhasil disimpan.');
                } catch (e) {
                    this.formError = 'Koneksi terputus saat menyimpan data.';
                } finally {
                    this.submitting = false;
                }
            },

            async toggleStatus(row) {
                if (this.busyId) return;
                this.busyId = row.id_kategori;

                try {
                    const res = await fetch(baseUrl + '/' + row.id_kategori + '/toggle', {
                        method: 'PATCH',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });
                    const json = await res.json();
                    if (!res.ok) {
                        this.showFeedback(json?.message || 'Gagal mengubah status bidang.', 'error');
                        return;
                    }
                    if (json.payload) this.data = json.payload;
                    this.showFeedback(json.message);
                } finally {
                    this.busyId = null;
                }
            },

            openDeleteModal(row) {
                this.deleteTarget = row;
                this.deleteError = '';
            },

            async confirmDelete() {
                if (!this.deleteTarget || this.deleting) return;
                this.deleting = true;
                this.deleteError = '';

                try {
                    const res = await fetch(baseUrl + '/' + this.deleteTarget.id_kategori, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });
                    const json = await res.json();
                    if (!res.ok) {
                        this.deleteError = json?.message || 'Bidang tidak dapat diarsipkan.';
                        return;
                    }
                    if (json.payload) this.data = json.payload;
                    this.deleteTarget = null;
                    this.showFeedback(json.message);
                } catch (e) {
                    this.deleteError = 'Koneksi terputus.';
                } finally {
                    this.deleting = false;
                }
            },

            async restoreRow(row) {
                if (this.busyId) return;
                this.busyId = row.id_kategori;
                try {
                    const res = await fetch(baseUrl + '/' + row.id_kategori + '/restore', {
                        method: 'PATCH',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });
                    const json = await res.json();
                    if (!res.ok) {
                        this.showFeedback(json?.message || 'Gagal memulihkan bidang.', 'error');
                        return;
                    }
                    if (json.payload) this.data = json.payload;
                    this.showFeedback(json.message);
                } finally {
                    this.busyId = null;
                }
            },
        };
    }
</script>
@endpush