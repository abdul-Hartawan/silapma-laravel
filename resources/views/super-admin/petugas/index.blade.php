@extends('layouts.super-admin', [
    'title' => 'Akun Petugas',
    'activeMenu' => 'petugas',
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
    x-data="superAdminPetugasModule(
        @js($initialPayload),
        @js(route('super_admin.petugas.data')),
        @js(url('/super-admin/petugas'))
    )"
    @silapma:mass-import-completed.window="if ($event.detail?.target === 'petugas') { fetchScope('active_all'); showFeedback($event.detail.message); }"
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
                Kelola Akun Petugas
            </h1>
            <p class="mt-1 max-w-2xl text-sm text-gray-500">
                Kelola akun petugas tiap bidang layanan, mutasi penugasan bidang, status akses portal, dan pengaturan ulang kata sandi.
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2.5">
          <button
             type="button"
             @click="$dispatch('silapma:open-mass-import', { target: 'petugas', categories: data.categories })"
             class="inline-flex items-center justify-center gap-2 rounded-xl border border-[#1a6b3c]/35 bg-[#f4faf6] px-4 py-2.5 text-sm font-semibold text-[#1a6b3c] transition hover:border-[#1a6b3c] hover:bg-[#e8f5ee]"
         >
             <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                 <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
             </svg>
             <span>Impor Massal</span>
         </button>

            <button
                type="button"
                @click="openCreateModal()"
                class="officer-submit-btn inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm"
            >
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Tambah Petugas</span>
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
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Total Petugas</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-gray-900" x-text="data.kpis.total"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="data.kpis.aktif"></span> aktif &middot;
                    <span x-text="data.kpis.nonaktif + ' nonaktif'"></span>
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#e8f5ee] text-[#1a6b3c]">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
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
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Petugas Aktif</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-[#1a6b3c]" x-text="data.kpis.aktif"></p>
                <p class="mt-0.5 text-[11px] text-gray-400" x-text="data.kpis.aktif_pct + '% siap bertugas'"></p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </span>
        </button>

        <div class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Bidang Terisi</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-sky-700">
                    <span x-text="data.kpis.bidang_terisi"></span><span class="text-base font-semibold text-gray-400" x-text="'/' + data.kpis.total_bidang_aktif"></span>
                </p>
                <p class="mt-0.5 text-[11px] text-gray-400">Bidang aktif memiliki petugas</p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.429 9.75 2.25 12l4.179 2.25m0-4.5 5.571 3 5.571-3m-11.142 0L2.25 7.5 12 2.25l9.75 5.25-4.179 2.25m0 0L21.75 12l-4.179 2.25m0 0 4.179 2.25L12 21.75 2.25 16.5l4.179-2.25m11.142 0-5.571 3-5.571-3" />
                </svg>
            </span>
        </div>

        <div class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Total Tanggapan</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-[#8a651a]" x-text="data.kpis.total_tanggapan"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">Tanggapan resmi tercatat</p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#fcf6e8] text-[#b38322]">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                </svg>
            </span>
        </div>
    </div>

    {{-- =====================================================================
         3. KARTU FILTER TERPISAH (GRID 12-KOLOM)
         ===================================================================== --}}
    <div class="sa-enter sa-delay-2 officer-surface p-4 sm:p-5">
        <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-12">
            <div class="sm:col-span-2 lg:col-span-5">
                <label for="sa_ptg_search" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Kata Kunci
                </label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-gray-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </span>
                    <input
                        id="sa_ptg_search"
                        type="text"
                        x-model="searchQuery"
                        placeholder="Cari nama petugas, NIP, jabatan, email, atau nomor HP..."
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
                <label for="sa_ptg_cat" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Bidang Layanan
                </label>
                <select
                    id="sa_ptg_cat"
                    x-model="kategoriFilter"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                >
                    <option value="">Semua Bidang</option>
                    <template x-for="cat in data.categories" :key="cat.id">
                        <option :value="String(cat.id)" x-text="cat.nama + (cat.is_active ? '' : ' (Nonaktif)')"></option>
                    </template>
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="sa_ptg_status" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Status Akun
                </label>
                <select
                    id="sa_ptg_status"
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
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-3.5 text-xs">
            <p class="text-gray-500">
                Menampilkan <strong class="font-semibold tabular-nums text-gray-900" x-text="displayedRows().length"></strong>
                dari <strong class="font-semibold tabular-nums text-gray-900" x-text="data.rows.length"></strong> petugas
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
                    <th class="px-5 py-3.5">Petugas &amp; Kontak</th>
                    <th class="w-44 px-4 py-3.5 text-center">Bidang Tugas</th>
                    <th class="w-28 px-4 py-3.5 text-center">Tanggapan</th>
                    <th class="w-32 px-4 py-3.5 text-center">Status</th>
                    <th class="w-56 px-5 py-3.5 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <template x-for="row in displayedRows()" :key="row.id_petugas">
                    <tr class="transition hover:bg-[#fafcfb]">
                        <td class="px-5 py-4 align-top">
                            <div class="flex items-start gap-3">
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-[#c3e6d1] bg-[#e8f5ee] text-xs font-bold text-[#1a6b3c]"
                                    x-text="row.initials"
                                ></span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="brand text-[15px] font-bold text-gray-900" x-text="row.nama_petugas"></p>
                                        <span class="sa-mono rounded-md bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-600" x-text="row.nip"></span>
                                    </div>
                                    <p class="mt-0.5 text-xs font-medium text-gray-600" x-text="row.jabatan"></p>
                                    <div class="mt-1.5 flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[11px] text-gray-400">
                                        <span x-text="row.email"></span>
                                        <template x-if="row.no_hp">
                                            <span>&middot; <span x-text="row.no_hp"></span></span>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </td>

                        <td class="px-4 py-4 text-center align-middle">
                            <span class="inline-flex rounded-full border border-gray-200 bg-gray-100/90 px-3 py-1 text-xs font-semibold text-gray-700" x-text="row.bidang_nama"></span>
                        </td>

                        <td class="px-4 py-4 text-center align-middle">
                            <span class="sa-mono text-sm font-bold text-gray-900" x-text="row.tanggapan_count"></span>
                        </td>

                        <td class="px-4 py-4 text-center align-middle">
                            <span
                                :class="row.is_deleted
                                    ? 'border-rose-200 bg-rose-50 text-rose-700'
                                    : (row.is_active ? 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]' : 'border-gray-200 bg-gray-100 text-gray-600')"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold"
                            >
                                <span :class="row.is_deleted ? 'bg-rose-500' : (row.is_active ? 'bg-[#1a6b3c]' : 'bg-gray-400')" class="h-1.5 w-1.5 rounded-full"></span>
                                <span x-text="row.is_deleted ? 'Terhapus' : (row.is_active ? 'Aktif' : 'Nonaktif')"></span>
                            </span>
                        </td>

                        <td class="px-5 py-4 text-center align-middle">
                            <template x-if="!row.is_deleted">
                                <div class="inline-flex items-center justify-center gap-1.5">
                                    <button
                                        type="button"
                                        @click="openEditModal(row)"
                                        title="Edit profil & mutasi bidang"
                                        class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                                    >
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        @click="openResetModal(row)"
                                        title="Reset kata sandi petugas"
                                        class="rounded-lg border border-[#e6d7b1] bg-[#fcf8ee] px-2.5 py-1.5 text-xs font-semibold text-[#8a651a] transition hover:bg-[#f7edd2]"
                                    >
                                        Sandi
                                    </button>
                                    <button
                                        type="button"
                                        @click="toggleStatus(row)"
                                        :disabled="busyId === row.id_petugas"
                                        :title="row.is_active ? 'Nonaktifkan akun' : 'Aktifkan akun'"
                                        :class="row.is_active
                                            ? 'border-amber-200 bg-amber-50/70 text-amber-800 hover:bg-amber-100'
                                            : 'border-[#c3e6d1] bg-[#f4faf6] text-[#1a6b3c] hover:bg-[#e8f5ee]'"
                                        class="rounded-lg border px-2 py-1.5 text-xs font-semibold transition disabled:opacity-50"
                                        x-text="row.is_active ? 'Off' : 'On'"
                                    ></button>
                                    <button
                                        type="button"
                                        @click="openDeleteModal(row)"
                                        title="Arsipkan (Soft Delete)"
                                        class="rounded-lg border border-rose-200 bg-white p-1.5 text-rose-600 transition hover:bg-rose-50"
                                        aria-label="Hapus petugas"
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
                                    :disabled="busyId === row.id_petugas"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-[#c3e6d1] bg-[#e8f5ee] px-3 py-1.5 text-xs font-semibold text-[#1a6b3c] transition hover:bg-[#d7eee0] disabled:opacity-50"
                                >
                                    Pulihkan Akun
                                </button>
                            </template>
                        </td>
                    </tr>
                </template>

                <template x-if="displayedRows().length === 0">
                    <tr>
                        <td colspan="5" class="px-6 py-14 text-center">
                            <p class="brand text-base font-bold text-gray-700">Tidak ada akun petugas ditemukan</p>
                            <p class="mt-1 text-xs text-gray-400">Coba ubah filter di atas atau klik "Tambah Petugas" untuk mendaftarkan petugas baru.</p>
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
        <template x-for="row in displayedRows()" :key="'mp-' + row.id_petugas">
            <article class="officer-surface p-4 sm:p-5">
                <div class="flex items-start justify-between gap-2.5">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-[#c3e6d1] bg-[#e8f5ee] text-xs font-bold text-[#1a6b3c]" x-text="row.initials"></span>
                        <div class="min-w-0">
                            <p class="brand truncate text-base font-bold text-gray-900" x-text="row.nama_petugas"></p>
                            <p class="sa-mono text-[11px] text-gray-500" x-text="row.nip"></p>
                        </div>
                    </div>
                    <span
                        :class="row.is_deleted
                            ? 'border-rose-200 bg-rose-50 text-rose-700'
                            : (row.is_active ? 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]' : 'border-gray-200 bg-gray-100 text-gray-600')"
                        class="shrink-0 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                        x-text="row.is_deleted ? 'Terhapus' : (row.is_active ? 'Aktif' : 'Nonaktif')"
                    ></span>
                </div>

                <div class="mt-3 space-y-1 text-xs text-gray-600">
                    <p><strong class="text-gray-800" x-text="row.bidang_nama"></strong> &middot; <span x-text="row.jabatan"></span></p>
                    <p class="text-gray-400"><span x-text="row.email"></span> <span x-show="row.no_hp" x-text="'· ' + row.no_hp"></span></p>
                </div>

                <div class="mt-3.5 border-t border-gray-100 pt-3">
                    <template x-if="!row.is_deleted">
                        <div class="grid grid-cols-4 gap-2">
                            <button type="button" @click="openEditModal(row)" class="rounded-xl border border-gray-200 bg-white py-2 text-xs font-semibold text-gray-700">Edit</button>
                            <button type="button" @click="openResetModal(row)" class="rounded-xl border border-[#e6d7b1] bg-[#fcf8ee] py-2 text-xs font-semibold text-[#8a651a]">Sandi</button>
                            <button type="button" @click="toggleStatus(row)" class="rounded-xl border border-amber-200 bg-amber-50/70 py-2 text-xs font-semibold text-amber-800" x-text="row.is_active ? 'Nonaktif' : 'Aktif'"></button>
                            <button type="button" @click="openDeleteModal(row)" class="rounded-xl border border-rose-200 bg-white py-2 text-xs font-semibold text-rose-600">Hapus</button>
                        </div>
                    </template>
                    <template x-if="row.is_deleted">
                        <button type="button" @click="restoreRow(row)" class="w-full rounded-xl border border-[#c3e6d1] bg-[#e8f5ee] py-2 text-xs font-semibold text-[#1a6b3c]">Pulihkan Akun</button>
                    </template>
                </div>
            </article>
        </template>
    </div>

    {{-- =====================================================================
         6. MODAL TAMBAH / EDIT & MUTASI BIDANG PETUGAS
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
            aria-label="Form Akun Petugas"
        >
            <div @click.outside="if (!submitting) closeFormModal()" class="sa-modal-panel flex max-h-[90dvh] w-full max-w-xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
                <div class="flex shrink-0 items-start justify-between gap-4 border-b border-gray-100 px-6 py-4">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]" x-text="formMode === 'edit' ? 'Edit & Mutasi Bidang' : 'Akun Baru'"></p>
                        <h3 class="brand mt-1 text-lg font-bold text-gray-900" x-text="formMode === 'edit' ? 'Edit Akun Petugas' : 'Tambah Akun Petugas'"></h3>
                    </div>
                    <button type="button" @click="closeFormModal()" :disabled="submitting" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700">&times;</button>
                </div>

                <form @submit.prevent="submitForm()" class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                    <div x-show="formError !== ''" x-cloak role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800" x-text="formError"></div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="f_ptg_nip" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">NIP <span class="text-rose-500">*</span></label>
                            <input id="f_ptg_nip" type="text" x-model="form.nip" required maxlength="30" placeholder="198501012010011001" class="officer-field sa-mono w-full rounded-xl px-3.5 py-2.5 text-sm">
                        </div>

                        <div>
                            <label for="f_ptg_cat" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Bidang Penugasan <span class="text-rose-500">*</span></label>
                            <select id="f_ptg_cat" x-model="form.id_kategori" required class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                                <option value="">-- Pilih Bidang --</option>
                                <template x-for="cat in data.categories" :key="cat.id">
                                    <option :value="String(cat.id)" x-text="cat.nama + (cat.is_active ? '' : ' (Nonaktif)')"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="f_ptg_nama" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Nama Lengkap <span class="text-rose-500">*</span></label>
                            <input id="f_ptg_nama" type="text" x-model="form.nama_petugas" required maxlength="120" placeholder="Nama lengkap & gelar" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                        </div>

                        <div>
                            <label for="f_ptg_jabatan" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Jabatan <span class="text-rose-500">*</span></label>
                            <input id="f_ptg_jabatan" type="text" x-model="form.jabatan" required maxlength="100" placeholder="Contoh: Staf Akademik Prodi" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="f_ptg_email" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Email Institusi <span class="text-rose-500">*</span></label>
                            <input id="f_ptg_email" type="email" x-model="form.email" required maxlength="150" placeholder="nama@uinsu.ac.id" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                        </div>

                        <div>
                            <label for="f_ptg_hp" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Nomor HP / WA</label>
                            <input id="f_ptg_hp" type="text" x-model="form.no_hp" maxlength="25" placeholder="0812xxxxxxxx" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                        </div>
                    </div>

                    {{-- Kata Sandi Awal (Hanya Saat Tambah Petugas Baru) --}}
                    <template x-if="formMode === 'create'">
                        <div class="rounded-xl border border-[#d4e7dc] bg-[#f4faf6] p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label for="f_ptg_pw" class="text-xs font-bold uppercase tracking-wider text-[#0f3d23]">
                                    Kata Sandi Awal <span class="text-rose-500">*</span>
                                </label>
                                <button
                                    type="button"
                                    @click="if (form.nip.trim().length >= 6) { form.password = form.nip.trim(); }"
                                    class="text-[11px] font-semibold text-[#1a6b3c] hover:underline"
                                >
                                    Samakan dengan NIP
                                </button>
                            </div>
                            <input
                                id="f_ptg_pw"
                                type="text"
                                x-model="form.password"
                                required
                                minlength="6"
                                placeholder="Minimal 6 karakter"
                                class="officer-field sa-mono mt-2 w-full rounded-xl bg-white px-3.5 py-2.5 text-sm"
                            >
                        </div>
                    </template>

                    <label class="flex cursor-pointer items-center gap-2.5 rounded-xl border border-gray-200 bg-[#f8faf9] px-3.5 py-3 text-xs font-medium text-gray-700">
                        <input type="checkbox" x-model="form.is_active" class="h-4 w-4 rounded border-gray-300 text-[#1a6b3c] focus:ring-[#1a6b3c]">
                        <span>Akun aktif (dapat masuk ke Portal Petugas dan menanggapi pengaduan)</span>
                    </label>

                    <div class="flex items-center justify-end gap-2.5 border-t border-gray-100 pt-4">
                        <button type="button" @click="closeFormModal()" :disabled="submitting" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50">Batal</button>
                        <button type="submit" :disabled="submitting" class="officer-submit-btn inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold text-white disabled:opacity-60">
                            <svg x-show="submitting" x-cloak class="sa-spin h-3.5 w-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path></svg>
                            <span x-text="submitting ? 'Menyimpan...' : (formMode === 'edit' ? 'Simpan Perubahan' : 'Buat Akun Petugas')"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- =====================================================================
         7. MODAL RESET KATA SANDI PETUGAS
         ===================================================================== --}}
    <template x-teleport="body">
        <div
            x-show="resetTarget"
            x-transition.opacity
            x-cloak
            @keydown.escape.window="if (resetTarget && !resetSubmitting) resetTarget = null"
            class="fixed inset-0 z-[96] !m-0 flex items-center justify-center bg-[#0d2318]/55 p-4 backdrop-blur-[2px]"
            role="dialog"
            aria-modal="true"
            aria-label="Reset Kata Sandi Petugas"
        >
            <div @click.outside="if (!resetSubmitting) resetTarget = null" class="sa-modal-panel w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-6 py-4">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#8a651a]">Keamanan Akun</p>
                        <h3 class="brand mt-1 text-lg font-bold text-gray-900">Reset Kata Sandi Petugas</h3>
                    </div>
                    <button type="button" @click="resetTarget = null" :disabled="resetSubmitting" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100">&times;</button>
                </div>

                <form @submit.prevent="submitResetPassword()" class="space-y-4 px-6 py-5">
                    <div class="rounded-xl border border-gray-200/80 bg-[#f8faf9] p-3.5 text-xs">
                        <p class="font-bold text-gray-900" x-text="resetTarget?.nama_petugas"></p>
                        <p class="sa-mono mt-0.5 text-gray-500" x-text="'NIP: ' + (resetTarget?.nip || '')"></p>
                    </div>

                    <div x-show="resetError !== ''" x-cloak class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800" x-text="resetError"></div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <label for="f_rst_pw" class="text-xs font-bold uppercase tracking-wider text-gray-600">Kata Sandi Baru</label>
                            <button
                                type="button"
                                @click="if ((resetTarget?.nip || '').length >= 6) { resetForm.password = resetTarget.nip; resetForm.password_confirmation = resetTarget.nip; }"
                                class="text-[11px] font-semibold text-[#1a6b3c] hover:underline"
                            >
                                Gunakan NIP
                            </button>
                        </div>
                        <input id="f_rst_pw" type="text" x-model="resetForm.password" required minlength="6" placeholder="Minimal 6 karakter" class="officer-field sa-mono w-full rounded-xl px-3.5 py-2.5 text-sm">
                    </div>

                    <div>
                        <label for="f_rst_pwc" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Ulangi Kata Sandi Baru</label>
                        <input id="f_rst_pwc" type="text" x-model="resetForm.password_confirmation" required minlength="6" placeholder="Ketik ulang kata sandi baru" class="officer-field sa-mono w-full rounded-xl px-3.5 py-2.5 text-sm">
                    </div>

                    <div class="flex items-center justify-end gap-2.5 border-t border-gray-100 pt-4">
                        <button type="button" @click="resetTarget = null" :disabled="resetSubmitting" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600">Batal</button>
                        <button type="submit" :disabled="resetSubmitting" class="officer-submit-btn rounded-xl px-4 py-2 text-xs font-semibold text-white disabled:opacity-60" x-text="resetSubmitting ? 'Menyimpan...' : 'Simpan Sandi Baru'"></button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- =====================================================================
         8. MODAL KONFIRMASI ARSIP (SOFT DELETE)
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
            aria-label="Konfirmasi Hapus Petugas"
        >
            <div @click.outside="if (!deleting) deleteTarget = null" class="sa-modal-panel w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl">
                <h3 class="brand text-lg font-bold text-gray-900">Arsipkan Akun Petugas?</h3>
                <p class="mt-2 text-xs leading-relaxed text-gray-600">
                    Akun <strong class="text-gray-900" x-text="deleteTarget?.nama_petugas"></strong> akan dipindahkan ke <strong>Arsip Terhapus</strong> (*soft delete*) sehingga tidak dapat login lagi, namun seluruh histori tanggapan resminya tetap utuh dan akun masih dapat dipulihkan.
                </p>

                <div x-show="deleteError !== ''" x-cloak class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800" x-text="deleteError"></div>

                <div class="mt-5 flex items-center justify-end gap-2.5">
                    <button type="button" @click="deleteTarget = null; deleteError = ''" :disabled="deleting" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600">Batal</button>
                    <button type="button" @click="confirmDelete()" :disabled="deleting" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-60" x-text="deleting ? 'Mengarsipkan...' : 'Ya, Arsipkan'"></button>
                </div>
            </div>
        </div>
    </template>
    @include('super-admin.partials.mass-import-modal', ['target' => 'petugas'])
</div>
@endsection

@push('scripts')
<script>
    function superAdminPetugasModule(initialPayload, dataUrl, baseUrl) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token());

        return {
            data: initialPayload,
            scope: initialPayload?.scope || 'active_all',
            searchQuery: '',
            kategoriFilter: '',
            statusFilter: initialPayload?.scope === 'trashed' ? 'trashed' : '',
            feedbackMessage: '',
            feedbackType: 'success',
            busyId: null,

            formModalOpen: false,
            formMode: 'create',
            editingId: null,
            form: { nip: '', nama_petugas: '', jabatan: '', id_kategori: '', email: '', no_hp: '', password: '', is_active: true },
            formError: '',
            submitting: false,

            resetTarget: null,
            resetForm: { password: '', password_confirmation: '' },
            resetError: '',
            resetSubmitting: false,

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
                    await this.fetchScope('trashed');
                } else if (this.scope === 'trashed') {
                    await this.fetchScope('active_all');
                }
            },

            async filterByStatus(val) {
                this.statusFilter = val;
                if (this.scope === 'trashed') await this.fetchScope('active_all');
            },

            hasActiveFilters() {
                return this.searchQuery.trim() !== '' || this.kategoriFilter !== '' || this.statusFilter !== '';
            },

            async resetFilters() {
                this.searchQuery = '';
                this.kategoriFilter = '';
                this.statusFilter = '';
                if (this.scope === 'trashed') await this.fetchScope('active_all');
            },

            displayedRows() {
                let rows = [...(this.data?.rows || [])];

                if (this.kategoriFilter !== '') {
                    rows = rows.filter((r) => String(r.id_kategori) === this.kategoriFilter);
                }

                if (this.scope !== 'trashed') {
                    if (this.statusFilter === 'active') rows = rows.filter((r) => r.is_active);
                    if (this.statusFilter === 'inactive') rows = rows.filter((r) => !r.is_active);
                }

                const q = this.searchQuery.trim().toLowerCase();
                if (!q) return rows;

                return rows.filter((r) =>
                    (r.nama_petugas || '').toLowerCase().includes(q)
                    || (r.nip || '').toLowerCase().includes(q)
                    || (r.jabatan || '').toLowerCase().includes(q)
                    || (r.email || '').toLowerCase().includes(q)
                    || (r.no_hp || '').toLowerCase().includes(q)
                    || (r.bidang_nama || '').toLowerCase().includes(q)
                );
            },

            openCreateModal() {
                this.formMode = 'create';
                this.editingId = null;
                this.form = { nip: '', nama_petugas: '', jabatan: '', id_kategori: '', email: '', no_hp: '', password: '', is_active: true };
                this.formError = '';
                this.formModalOpen = true;
            },

            openEditModal(row) {
                this.formMode = 'edit';
                this.editingId = row.id_petugas;
                this.form = {
                    nip: row.nip || '',
                    nama_petugas: row.nama_petugas || '',
                    jabatan: row.jabatan || '',
                    id_kategori: row.id_kategori ? String(row.id_kategori) : '',
                    email: row.email || '',
                    no_hp: row.no_hp || '',
                    password: '',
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
                    const body = {
                        nip: this.form.nip,
                        nama_petugas: this.form.nama_petugas,
                        jabatan: this.form.jabatan,
                        id_kategori: Number(this.form.id_kategori),
                        email: this.form.email,
                        no_hp: this.form.no_hp,
                        is_active: Boolean(this.form.is_active),
                    };
                    if (!isEdit) body.password = this.form.password;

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
                        this.formError = firstErr || json?.message || 'Gagal menyimpan data petugas.';
                        return;
                    }

                    if (json.payload) {
                        this.data = json.payload;
                        this.scope = 'active_all';
                        if (this.statusFilter === 'trashed') this.statusFilter = '';
                    }
                    this.closeFormModal();
                    this.showFeedback(json.message || 'Data petugas berhasil disimpan.');
                } catch (e) {
                    this.formError = 'Koneksi terputus saat menyimpan data.';
                } finally {
                    this.submitting = false;
                }
            },

            openResetModal(row) {
                this.resetTarget = row;
                this.resetForm = { password: '', password_confirmation: '' };
                this.resetError = '';
            },

            async submitResetPassword() {
                if (!this.resetTarget || this.resetSubmitting) return;
                if (this.resetForm.password !== this.resetForm.password_confirmation) {
                    this.resetError = 'Konfirmasi kata sandi tidak cocok.';
                    return;
                }

                this.resetSubmitting = true;
                this.resetError = '';

                try {
                    const res = await fetch(baseUrl + '/' + this.resetTarget.id_petugas + '/reset-password', {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify(this.resetForm),
                    });

                    const json = await res.json();
                    if (!res.ok) {
                        const firstErr = json?.errors ? Object.values(json.errors).flat()[0] : null;
                        this.resetError = firstErr || json?.message || 'Gagal mereset kata sandi.';
                        return;
                    }

                    this.resetTarget = null;
                    this.showFeedback(json.message || 'Kata sandi petugas berhasil direset.');
                } catch (e) {
                    this.resetError = 'Koneksi terputus.';
                } finally {
                    this.resetSubmitting = false;
                }
            },

            async toggleStatus(row) {
                if (this.busyId) return;
                this.busyId = row.id_petugas;
                try {
                    const res = await fetch(baseUrl + '/' + row.id_petugas + '/toggle', {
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
                        this.showFeedback(json?.message || 'Gagal mengubah status akun.', 'error');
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
                    const res = await fetch(baseUrl + '/' + this.deleteTarget.id_petugas, {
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
                        this.deleteError = json?.message || 'Akun petugas gagal diarsipkan.';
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
                this.busyId = row.id_petugas;
                try {
                    const res = await fetch(baseUrl + '/' + row.id_petugas + '/restore', {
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
                        this.showFeedback(json?.message || 'Gagal memulihkan akun petugas.', 'error');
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