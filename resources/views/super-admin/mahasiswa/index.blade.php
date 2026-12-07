@extends('layouts.super-admin', [
    'title' => 'Akun Mahasiswa',
    'activeMenu' => 'mahasiswa',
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
    x-data="superAdminMahasiswaModule(
        @js($initialPayload),
        @js(route('super_admin.mahasiswa.data')),
        @js(url('/super-admin/mahasiswa'))
    )"
    @silapma:mass-import-completed.window="if ($event.detail?.target === 'mahasiswa') { fetchScope('active_all'); showFeedback($event.detail.message); }"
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
                Kelola Akun Mahasiswa
            </h1>
            <p class="mt-1 max-w-2xl text-sm text-gray-500">
                Kelola akun mahasiswa terdaftar, status akademik, pembekuan akun spam, dan pengaturan ulang kata sandi tanpa menautkan histori pengaduan.
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2.5">
          <button
             type="button"
             @click="$dispatch('silapma:open-mass-import', { target: 'mahasiswa' })"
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
                <span>Tambah Mahasiswa</span>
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
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Total Mahasiswa</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-gray-900" x-text="data.kpis.total"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="data.kpis.access_active"></span> akses aktif &middot;
                    <span x-text="data.kpis.access_blocked + ' dibekukan'"></span>
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#e8f5ee] text-[#1a6b3c]">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                </svg>
            </span>
        </button>

        <button
            type="button"
            @click="filterByAccess('active')"
            :class="accessFilter === 'active' && scope === 'active_all' ? 'border-[#1a6b3c]/45 ring-1 ring-[#1a6b3c]/15' : 'hover:border-[#1a6b3c]/35'"
            class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Akses Portal Aktif</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-[#1a6b3c]" x-text="data.kpis.access_active"></p>
                <p class="mt-0.5 text-[11px] text-gray-400" x-text="data.kpis.access_active_pct + '% dapat masuk portal'"></p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </span>
        </button>

        <button
            type="button"
            @click="filterByAcademic('aktif')"
            :class="academicFilter === 'aktif' && scope === 'active_all' ? 'border-sky-400 ring-1 ring-sky-200' : 'hover:border-sky-300'"
            class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Mahasiswa Aktif Kuliah</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-sky-700" x-text="data.kpis.aktif_kuliah"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">
                    <span x-text="data.kpis.cuti"></span> cuti &middot;
                    <span x-text="data.kpis.lulus + ' lulus'"></span>
                </p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.26 10.147a60.438 60.438 0 0 0-.491 6.347A48.62 48.62 0 0 1 12 20.904a48.62 48.62 0 0 1 8.232-4.41 60.46 60.46 0 0 0-.491-6.347m-15.482 0a50.636 50.636 0 0 0-2.658-.813A59.906 59.906 0 0 1 12 3.493a59.903 59.903 0 0 1 10.399 5.84c-.896.248-1.783.52-2.658.814m-15.482 0A50.717 50.717 0 0 1 12 13.489a50.702 50.702 0 0 1 7.74-3.342M6.75 15a.75.75 0 1 0 0-1.5.75.75 0 0 0 0 1.5Zm0 0v-3.675A55.378 55.378 0 0 1 12 8.443m-7.007 11.55A5.981 5.981 0 0 0 6.75 15.75v-1.5" />
                </svg>
            </span>
        </button>

        <button
            type="button"
            @click="filterByAccess('blocked')"
            :class="accessFilter === 'blocked' && scope === 'active_all' ? 'border-amber-400 ring-1 ring-amber-200' : 'hover:border-amber-300'"
            class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Akses Dibekukan</p>
                <p
                    class="brand mt-1 text-2xl font-bold tabular-nums"
                    :class="data.kpis.access_blocked > 0 ? 'text-amber-700' : 'text-[#1a6b3c]'"
                    x-text="data.kpis.access_blocked"
                ></p>
                <p class="mt-0.5 text-[11px] text-gray-400">Nonaktif / pencegahan spam</p>
            </div>
            <span
                :class="data.kpis.access_blocked > 0 ? 'bg-amber-50 text-amber-600' : 'bg-[#e8f5ee] text-[#1a6b3c]'"
                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" />
                </svg>
            </span>
        </button>
    </div>

    {{-- =====================================================================
         3. KARTU FILTER TERPISAH (GRID 12-KOLOM)
         ===================================================================== --}}
    <div class="sa-enter sa-delay-2 officer-surface p-4 sm:p-5">
        <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-12">
            <div class="sm:col-span-2 lg:col-span-5">
                <label for="sa_mhs_search" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Kata Kunci
                </label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-gray-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </span>
                    <input
                        id="sa_mhs_search"
                        type="text"
                        x-model="searchQuery"
                        @input="currentPage = 1"
                        placeholder="Cari NIM, nama mahasiswa, kelas, email, atau nomor HP..."
                        class="officer-field w-full rounded-xl py-2.5 pl-10 pr-9 text-sm placeholder:text-gray-400"
                    >
                    <button
                        type="button"
                        x-show="searchQuery.length > 0"
                        @click="searchQuery = ''; currentPage = 1"
                        class="absolute inset-y-0 right-0 flex w-9 items-center justify-center text-gray-400 hover:text-gray-700"
                        aria-label="Hapus kata kunci"
                    >&times;</button>
                </div>
            </div>

            <div class="lg:col-span-2">
                <label for="sa_mhs_angkatan" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Angkatan
                </label>
                <select
                    id="sa_mhs_angkatan"
                    x-model="angkatanFilter"
                    @change="currentPage = 1"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                >
                    <option value="">Semua</option>
                    <template x-for="yr in data.angkatan_options" :key="yr">
                        <option :value="String(yr)" x-text="yr"></option>
                    </template>
                </select>
            </div>

            <div class="lg:col-span-2">
                <label for="sa_mhs_academic" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Status Kuliah
                </label>
                <select
                    id="sa_mhs_academic"
                    x-model="academicFilter"
                    @change="currentPage = 1"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                >
                    <option value="">Semua</option>
                    <option value="aktif">Aktif Kuliah</option>
                    <option value="cuti">Cuti</option>
                    <option value="lulus">Lulus</option>
                    <option value="do">DO</option>
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="sa_mhs_access" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Status Akses Portal
                </label>
                <select
                    id="sa_mhs_access"
                    x-model="accessFilter"
                    @change="onAccessFilterChange()"
                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                >
                    <option value="">Semua Aktif &amp; Dibekukan</option>
                    <option value="active">Akses Aktif</option>
                    <option value="blocked">Dibekukan (Blokir)</option>
                    <option value="trashed" x-text="'Arsip Terhapus (' + data.kpis.trashed + ')'"></option>
                </select>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-3.5 text-xs">
            <p class="text-gray-500">
                Menampilkan <strong class="font-semibold tabular-nums text-gray-900" x-text="filteredRows().length"></strong>
                dari <strong class="font-semibold tabular-nums text-gray-900" x-text="data.rows.length"></strong> mahasiswa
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
                    <th class="px-5 py-3.5">Mahasiswa &amp; Kontak</th>
                    <th class="w-40 px-4 py-3.5 text-center">Akademik</th>
                    <th class="w-32 px-4 py-3.5 text-center">Status Kuliah</th>
                    <th class="w-32 px-4 py-3.5 text-center">Akses Portal</th>
                    <th class="w-56 px-5 py-3.5 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <template x-for="row in paginatedRows()" :key="row.id_mhs">
                    <tr class="transition hover:bg-[#fafcfb]">
                        <td class="px-5 py-4 align-top">
                            <div class="flex items-start gap-3">
                                <span
                                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-[#c3e6d1] bg-[#e8f5ee] text-xs font-bold text-[#1a6b3c]"
                                    x-text="row.initials"
                                ></span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <p class="brand text-[15px] font-bold text-gray-900" x-text="row.nama_mhs"></p>
                                        <span class="sa-mono rounded-md bg-gray-100 px-2 py-0.5 text-[11px] font-semibold text-gray-700" x-text="row.nim"></span>
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-xs text-gray-500">
                                        <span x-text="row.email"></span>
                                        <template x-if="row.no_hp">
                                            <span>&middot; <span x-text="row.no_hp"></span></span>
                                        </template>
                                    </div>
                                    <p x-show="row.alamat" class="mt-1 line-clamp-1 text-[11px] text-gray-400" x-text="row.alamat"></p>
                                </div>
                            </div>
                        </td>

                        <td class="px-4 py-4 text-center align-middle">
                            <p class="sa-mono text-sm font-bold text-gray-900" x-text="row.angkatan ? ('Angk. ' + row.angkatan) : '–'"></p>
                            <p class="mt-0.5 text-xs text-gray-500">
                                <span x-text="row.semester ? ('Sem. ' + row.semester) : '–'"></span>
                                <span x-show="row.kelas" x-text="' · ' + row.kelas"></span>
                            </p>
                        </td>

                        <td class="px-4 py-4 text-center align-middle">
                            <span
                                :class="academicBadgeClass(row.status_mhs)"
                                class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold"
                                x-text="row.status_mhs_label"
                            ></span>
                        </td>

                        <td class="px-4 py-4 text-center align-middle">
                            <span
                                :class="row.is_deleted
                                    ? 'border-rose-200 bg-rose-50 text-rose-700'
                                    : (row.is_active ? 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]' : 'border-amber-200 bg-amber-50 text-amber-800')"
                                class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold"
                            >
                                <span :class="row.is_deleted ? 'bg-rose-500' : (row.is_active ? 'bg-[#1a6b3c]' : 'bg-amber-500')" class="h-1.5 w-1.5 rounded-full"></span>
                                <span x-text="row.is_deleted ? 'Terhapus' : (row.is_active ? 'Aktif' : 'Dibekukan')"></span>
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
                                        @click="openResetModal(row)"
                                        class="rounded-lg border border-[#e6d7b1] bg-[#fcf8ee] px-2.5 py-1.5 text-xs font-semibold text-[#8a651a] transition hover:bg-[#f7edd2]"
                                    >
                                        Sandi
                                    </button>
                                    <button
                                        type="button"
                                        @click="toggleAccess(row)"
                                        :disabled="busyId === row.id_mhs"
                                        :title="row.is_active ? 'Bekukan akses (blokir spam)' : 'Aktifkan kembali akses portal'"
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
                                        aria-label="Arsipkan akun mahasiswa"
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
                                    :disabled="busyId === row.id_mhs"
                                    class="inline-flex items-center gap-1.5 rounded-lg border border-[#c3e6d1] bg-[#e8f5ee] px-3 py-1.5 text-xs font-semibold text-[#1a6b3c] transition hover:bg-[#d7eee0] disabled:opacity-50"
                                >
                                    Pulihkan Akun
                                </button>
                            </template>
                        </td>
                    </tr>
                </template>

                <template x-if="filteredRows().length === 0">
                    <tr>
                        <td colspan="5" class="px-6 py-14 text-center">
                            <p class="brand text-base font-bold text-gray-700">Tidak ada akun mahasiswa ditemukan</p>
                            <p class="mt-1 text-xs text-gray-400">Ubah filter pencarian di atas atau klik "Tambah Mahasiswa" untuk menambahkan akun baru.</p>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>

        {{-- Paginasi Desktop --}}
        <div
            x-show="totalPages() > 1"
            x-cloak
            class="flex items-center justify-between border-t border-gray-100 bg-[#f8faf9] px-5 py-3 text-xs text-gray-500"
        >
            <span>
                Halaman <strong class="font-bold text-gray-800" x-text="currentPage"></strong> dari
                <strong class="font-bold text-gray-800" x-text="totalPages()"></strong>
            </span>
            <div class="flex items-center gap-1.5">
                <button
                    type="button"
                    @click="if (currentPage > 1) currentPage--"
                    :disabled="currentPage <= 1"
                    class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 font-semibold text-gray-700 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-45"
                >
                    &larr; Sebelumnya
                </button>
                <button
                    type="button"
                    @click="if (currentPage < totalPages()) currentPage++"
                    :disabled="currentPage >= totalPages()"
                    class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 font-semibold text-gray-700 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-45"
                >
                    Berikutnya &rarr;
                </button>
            </div>
        </div>
    </div>

    {{-- =====================================================================
         5. KARTU MOBILE (< lg)
         ===================================================================== --}}
    <div class="space-y-3.5 lg:hidden">
        <template x-for="row in paginatedRows()" :key="'mm-' + row.id_mhs">
            <article class="officer-surface p-4 sm:p-5">
                <div class="flex items-start justify-between gap-2.5">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-[#c3e6d1] bg-[#e8f5ee] text-xs font-bold text-[#1a6b3c]" x-text="row.initials"></span>
                        <div class="min-w-0">
                            <p class="brand truncate text-base font-bold text-gray-900" x-text="row.nama_mhs"></p>
                            <p class="sa-mono text-[11px] text-gray-500" x-text="row.nim"></p>
                        </div>
                    </div>
                    <span
                        :class="row.is_deleted
                            ? 'border-rose-200 bg-rose-50 text-rose-700'
                            : (row.is_active ? 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]' : 'border-amber-200 bg-amber-50 text-amber-800')"
                        class="shrink-0 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                        x-text="row.is_deleted ? 'Terhapus' : (row.is_active ? 'Aktif' : 'Dibekukan')"
                    ></span>
                </div>

                <div class="mt-3 flex flex-wrap items-center gap-2 text-xs text-gray-600">
                    <span :class="academicBadgeClass(row.status_mhs)" class="rounded-full border px-2 py-0.5 text-[11px] font-semibold" x-text="row.status_mhs_label"></span>
                    <span x-text="row.angkatan ? ('Angk. ' + row.angkatan) : '–'"></span>
                    <span x-show="row.semester" x-text="'· Sem. ' + row.semester"></span>
                    <span x-show="row.kelas" x-text="'· ' + row.kelas"></span>
                </div>
                <p class="mt-1.5 truncate text-xs text-gray-400" x-text="row.email"></p>

                <div class="mt-3.5 border-t border-gray-100 pt-3">
                    <template x-if="!row.is_deleted">
                        <div class="grid grid-cols-4 gap-2">
                            <button type="button" @click="openEditModal(row)" class="rounded-xl border border-gray-200 bg-white py-2 text-xs font-semibold text-gray-700">Edit</button>
                            <button type="button" @click="openResetModal(row)" class="rounded-xl border border-[#e6d7b1] bg-[#fcf8ee] py-2 text-xs font-semibold text-[#8a651a]">Sandi</button>
                            <button type="button" @click="toggleAccess(row)" class="rounded-xl border border-amber-200 bg-amber-50/70 py-2 text-xs font-semibold text-amber-800" x-text="row.is_active ? 'Bekukan' : 'Aktifkan'"></button>
                            <button type="button" @click="openDeleteModal(row)" class="rounded-xl border border-rose-200 bg-white py-2 text-xs font-semibold text-rose-600">Hapus</button>
                        </div>
                    </template>
                    <template x-if="row.is_deleted">
                        <button type="button" @click="restoreRow(row)" class="w-full rounded-xl border border-[#c3e6d1] bg-[#e8f5ee] py-2 text-xs font-semibold text-[#1a6b3c]">Pulihkan Akun</button>
                    </template>
                </div>
            </article>
        </template>

        <div x-show="totalPages() > 1" x-cloak class="flex items-center justify-between pt-2 text-xs">
            <button type="button" @click="if (currentPage > 1) currentPage--" :disabled="currentPage <= 1" class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 font-semibold text-gray-700 disabled:opacity-40">&larr; Prev</button>
            <span class="text-gray-500" x-text="currentPage + ' / ' + totalPages()"></span>
            <button type="button" @click="if (currentPage < totalPages()) currentPage++" :disabled="currentPage >= totalPages()" class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 font-semibold text-gray-700 disabled:opacity-40">Next &rarr;</button>
        </div>
    </div>

    {{-- =====================================================================
         6. MODAL TAMBAH / EDIT AKUN MAHASISWA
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
            aria-label="Form Akun Mahasiswa"
        >
            <div @click.outside="if (!submitting) closeFormModal()" class="sa-modal-panel flex max-h-[92dvh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
                <div class="flex shrink-0 items-start justify-between gap-4 border-b border-gray-100 px-6 py-4">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]" x-text="formMode === 'edit' ? 'Perbarui Data Mahasiswa' : 'Mahasiswa Baru'"></p>
                        <h3 class="brand mt-1 text-lg font-bold text-gray-900" x-text="formMode === 'edit' ? 'Edit Akun Mahasiswa' : 'Tambah Akun Mahasiswa'"></h3>
                    </div>
                    <button type="button" @click="closeFormModal()" :disabled="submitting" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100">&times;</button>
                </div>

                <form @submit.prevent="submitForm()" class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                    <div x-show="formError !== ''" x-cloak role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800" x-text="formError"></div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="f_mhs_nim" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">NIM <span class="text-rose-500">*</span></label>
                            <input id="f_mhs_nim" type="text" x-model="form.nim" required maxlength="25" placeholder="070224xxxx" class="officer-field sa-mono w-full rounded-xl px-3.5 py-2.5 text-sm">
                        </div>

                        <div>
                            <label for="f_mhs_nama" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Nama Lengkap <span class="text-rose-500">*</span></label>
                            <input id="f_mhs_nama" type="text" x-model="form.nama_mhs" required maxlength="120" placeholder="Nama lengkap mahasiswa" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-4">
                        <div>
                            <label for="f_mhs_jk" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Gender <span class="text-rose-500">*</span></label>
                            <select id="f_mhs_jk" x-model="form.jenis_kelamin" required class="officer-field w-full rounded-xl px-3 py-2.5 text-sm">
                                <template x-for="opt in data.gender_options" :key="opt.value">
                                    <option :value="opt.value" x-text="opt.label"></option>
                                </template>
                            </select>
                        </div>

                        <div>
                            <label for="f_mhs_angk" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Angkatan <span class="text-rose-500">*</span></label>
                            <input id="f_mhs_angk" type="text" inputmode="numeric" x-model="form.angkatan" required maxlength="4" placeholder="2024" class="officer-field sa-mono w-full rounded-xl px-3 py-2.5 text-sm">
                        </div>

                        <div>
                            <label for="f_mhs_sem" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Semester <span class="text-rose-500">*</span></label>
                            <input id="f_mhs_sem" type="number" min="1" max="14" x-model="form.semester" required class="officer-field sa-mono w-full rounded-xl px-3 py-2.5 text-sm">
                        </div>

                        <div>
                            <label for="f_mhs_kls" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Kelas</label>
                            <input id="f_mhs_kls" type="text" x-model="form.kelas" maxlength="30" placeholder="SI-6" class="officer-field w-full rounded-xl px-3 py-2.5 text-sm">
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-3">
                        <div>
                            <label for="f_mhs_st" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Status Kuliah <span class="text-rose-500">*</span></label>
                            <select id="f_mhs_st" x-model="form.status_mhs" required class="officer-field w-full rounded-xl px-3 py-2.5 text-sm">
                                <option value="aktif">Aktif Kuliah</option>
                                <option value="cuti">Cuti</option>
                                <option value="lulus">Lulus</option>
                                <option value="do">DO</option>
                            </select>
                        </div>

                        <div>
                            <label for="f_mhs_email" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Email <span class="text-rose-500">*</span></label>
                            <input id="f_mhs_email" type="email" x-model="form.email" required maxlength="150" placeholder="nim@uinsu.ac.id" class="officer-field w-full rounded-xl px-3 py-2.5 text-sm">
                        </div>

                        <div>
                            <label for="f_mhs_hp" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Nomor HP / WA</label>
                            <input id="f_mhs_hp" type="text" x-model="form.no_hp" maxlength="25" placeholder="0812xxxxxxxx" class="officer-field w-full rounded-xl px-3 py-2.5 text-sm">
                        </div>
                    </div>

                    <div>
                        <label for="f_mhs_alamat" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Alamat Domisili</label>
                        <input id="f_mhs_alamat" type="text" x-model="form.alamat" maxlength="300" placeholder="Alamat singkat mahasiswa (opsional)" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                    </div>

                    <template x-if="formMode === 'create'">
                        <div class="rounded-xl border border-[#d4e7dc] bg-[#f4faf6] p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label for="f_mhs_pw" class="text-xs font-bold uppercase tracking-wider text-[#0f3d23]">
                                    Kata Sandi Awal <span class="text-rose-500">*</span>
                                </label>
                                <button
                                    type="button"
                                    @click="if (form.nim.trim().length >= 6) { form.password = form.nim.trim(); }"
                                    class="text-[11px] font-semibold text-[#1a6b3c] hover:underline"
                                >
                                    Samakan dengan NIM
                                </button>
                            </div>
                            <input
                                id="f_mhs_pw"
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
                        <span>Akses portal aktif (mahasiswa dapat masuk, berkonsultasi AI, dan mengirim pengaduan)</span>
                    </label>

                    <div class="flex items-center justify-end gap-2.5 border-t border-gray-100 pt-4">
                        <button type="button" @click="closeFormModal()" :disabled="submitting" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50">Batal</button>
                        <button type="submit" :disabled="submitting" class="officer-submit-btn inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold text-white disabled:opacity-60">
                            <svg x-show="submitting" x-cloak class="sa-spin h-3.5 w-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path></svg>
                            <span x-text="submitting ? 'Menyimpan...' : (formMode === 'edit' ? 'Simpan Perubahan' : 'Buat Akun Mahasiswa')"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </template>

    {{-- =====================================================================
         7. MODAL RESET KATA SANDI MAHASISWA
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
            aria-label="Reset Kata Sandi Mahasiswa"
        >
            <div @click.outside="if (!resetSubmitting) resetTarget = null" class="sa-modal-panel w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-6 py-4">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#8a651a]">Keamanan Akun</p>
                        <h3 class="brand mt-1 text-lg font-bold text-gray-900">Reset Kata Sandi Mahasiswa</h3>
                    </div>
                    <button type="button" @click="resetTarget = null" :disabled="resetSubmitting" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100">&times;</button>
                </div>

                <form @submit.prevent="submitResetPassword()" class="space-y-4 px-6 py-5">
                    <div class="rounded-xl border border-gray-200/80 bg-[#f8faf9] p-3.5 text-xs">
                        <p class="font-bold text-gray-900" x-text="resetTarget?.nama_mhs"></p>
                        <p class="sa-mono mt-0.5 text-gray-500" x-text="'NIM: ' + (resetTarget?.nim || '')"></p>
                    </div>

                    <div x-show="resetError !== ''" x-cloak class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800" x-text="resetError"></div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between">
                            <label for="f_mhs_rpw" class="text-xs font-bold uppercase tracking-wider text-gray-600">Kata Sandi Baru</label>
                            <button
                                type="button"
                                @click="if ((resetTarget?.nim || '').length >= 6) { resetForm.password = resetTarget.nim; resetForm.password_confirmation = resetTarget.nim; }"
                                class="text-[11px] font-semibold text-[#1a6b3c] hover:underline"
                            >
                                Gunakan NIM
                            </button>
                        </div>
                        <input id="f_mhs_rpw" type="text" x-model="resetForm.password" required minlength="6" placeholder="Minimal 6 karakter" class="officer-field sa-mono w-full rounded-xl px-3.5 py-2.5 text-sm">
                    </div>

                    <div>
                        <label for="f_mhs_rpwc" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Ulangi Kata Sandi Baru</label>
                        <input id="f_mhs_rpwc" type="text" x-model="resetForm.password_confirmation" required minlength="6" placeholder="Ketik ulang kata sandi baru" class="officer-field sa-mono w-full rounded-xl px-3.5 py-2.5 text-sm">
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
            aria-label="Konfirmasi Arsip Mahasiswa"
        >
            <div @click.outside="if (!deleting) deleteTarget = null" class="sa-modal-panel w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl">
                <h3 class="brand text-lg font-bold text-gray-900">Arsipkan Akun Mahasiswa?</h3>
                <p class="mt-2 text-xs leading-relaxed text-gray-600">
                    Akun <strong class="text-gray-900" x-text="deleteTarget?.nama_mhs"></strong> (<span class="sa-mono" x-text="deleteTarget?.nim"></span>) akan dipindahkan ke <strong>Arsip Terhapus</strong> (*soft delete*) sehingga tidak dapat masuk ke portal lagi, sementara keutuhan data historis tetap terjaga dan akun dapat dipulihkan kapan saja.
                </p>

                <div x-show="deleteError !== ''" x-cloak class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800" x-text="deleteError"></div>

                <div class="mt-5 flex items-center justify-end gap-2.5">
                    <button type="button" @click="deleteTarget = null; deleteError = ''" :disabled="deleting" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600">Batal</button>
                    <button type="button" @click="confirmDelete()" :disabled="deleting" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-60" x-text="deleting ? 'Mengarsipkan...' : 'Ya, Arsipkan'"></button>
                </div>
            </div>
        </div>
    </template>
    @include('super-admin.partials.mass-import-modal', ['target' => 'mahasiswa'])
</div>
@endsection

@push('scripts')
<script>
    function superAdminMahasiswaModule(initialPayload, dataUrl, baseUrl) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token());
        const defaultGender = initialPayload?.gender_options?.[0]?.value || 'L';

        return {
            data: initialPayload,
            scope: initialPayload?.scope || 'active_all',
            searchQuery: '',
            angkatanFilter: '',
            academicFilter: '',
            accessFilter: initialPayload?.scope === 'trashed' ? 'trashed' : '',
            currentPage: 1,
            perPage: 15,

            feedbackMessage: '',
            feedbackType: 'success',
            busyId: null,

            formModalOpen: false,
            formMode: 'create',
            editingId: null,
            form: {
                nim: '',
                nama_mhs: '',
                jenis_kelamin: defaultGender,
                angkatan: String(new Date().getFullYear()),
                semester: 1,
                kelas: '',
                status_mhs: 'aktif',
                email: '',
                no_hp: '',
                alamat: '',
                password: '',
                is_active: true,
            },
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
                    this.currentPage = 1;
                }
            },

            async onAccessFilterChange() {
                this.currentPage = 1;
                if (this.accessFilter === 'trashed') {
                    await this.fetchScope('trashed');
                } else if (this.scope === 'trashed') {
                    await this.fetchScope('active_all');
                }
            },

            async filterByAccess(val) {
                this.accessFilter = val;
                this.academicFilter = '';
                this.currentPage = 1;
                if (this.scope === 'trashed') await this.fetchScope('active_all');
            },

            async filterByAcademic(val) {
                this.academicFilter = val;
                this.accessFilter = '';
                this.currentPage = 1;
                if (this.scope === 'trashed') await this.fetchScope('active_all');
            },

            hasActiveFilters() {
                return this.searchQuery.trim() !== ''
                    || this.angkatanFilter !== ''
                    || this.academicFilter !== ''
                    || this.accessFilter !== '';
            },

            async resetFilters() {
                this.searchQuery = '';
                this.angkatanFilter = '';
                this.academicFilter = '';
                this.accessFilter = '';
                this.currentPage = 1;
                if (this.scope === 'trashed') await this.fetchScope('active_all');
            },

            filteredRows() {
                let rows = [...(this.data?.rows || [])];

                if (this.angkatanFilter !== '') {
                    rows = rows.filter((r) => String(r.angkatan) === this.angkatanFilter);
                }

                if (this.academicFilter !== '') {
                    rows = rows.filter((r) => r.status_mhs === this.academicFilter);
                }

                if (this.scope !== 'trashed') {
                    if (this.accessFilter === 'active') rows = rows.filter((r) => r.is_active);
                    if (this.accessFilter === 'blocked') rows = rows.filter((r) => !r.is_active);
                }

                const q = this.searchQuery.trim().toLowerCase();
                if (!q) return rows;

                return rows.filter((r) =>
                    (r.nim || '').toLowerCase().includes(q)
                    || (r.nama_mhs || '').toLowerCase().includes(q)
                    || (r.email || '').toLowerCase().includes(q)
                    || (r.kelas || '').toLowerCase().includes(q)
                    || (r.no_hp || '').toLowerCase().includes(q)
                );
            },

            totalPages() {
                return Math.max(1, Math.ceil(this.filteredRows().length / this.perPage));
            },

            paginatedRows() {
                const all = this.filteredRows();
                const maxPage = Math.max(1, Math.ceil(all.length / this.perPage));
                if (this.currentPage > maxPage) this.currentPage = maxPage;
                const start = (this.currentPage - 1) * this.perPage;
                return all.slice(start, start + this.perPage);
            },

            academicBadgeClass(status) {
                return {
                    aktif: 'border-sky-200 bg-sky-50 text-sky-700',
                    cuti: 'border-amber-200 bg-amber-50 text-amber-800',
                    lulus: 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]',
                    do: 'border-rose-200 bg-rose-50 text-rose-700',
                }[status] || 'border-gray-200 bg-gray-100 text-gray-600';
            },

            openCreateModal() {
                this.formMode = 'create';
                this.editingId = null;
                this.form = {
                    nim: '',
                    nama_mhs: '',
                    jenis_kelamin: this.data?.gender_options?.[0]?.value || defaultGender,
                    angkatan: String(new Date().getFullYear()),
                    semester: 1,
                    kelas: '',
                    status_mhs: 'aktif',
                    email: '',
                    no_hp: '',
                    alamat: '',
                    password: '',
                    is_active: true,
                };
                this.formError = '';
                this.formModalOpen = true;
            },

            openEditModal(row) {
                this.formMode = 'edit';
                this.editingId = row.id_mhs;
                this.form = {
                    nim: row.nim || '',
                    nama_mhs: row.nama_mhs || '',
                    jenis_kelamin: row.jenis_kelamin || defaultGender,
                    angkatan: row.angkatan || String(new Date().getFullYear()),
                    semester: row.semester || 1,
                    kelas: row.kelas || '',
                    status_mhs: row.status_mhs || 'aktif',
                    email: row.email || '',
                    no_hp: row.no_hp || '',
                    alamat: row.alamat || '',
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
                        nim: this.form.nim,
                        nama_mhs: this.form.nama_mhs,
                        jenis_kelamin: this.form.jenis_kelamin,
                        angkatan: String(this.form.angkatan),
                        semester: Number(this.form.semester),
                        kelas: this.form.kelas,
                        status_mhs: this.form.status_mhs,
                        email: this.form.email,
                        no_hp: this.form.no_hp,
                        alamat: this.form.alamat,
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
                        this.formError = firstErr || json?.message || 'Gagal menyimpan data mahasiswa.';
                        return;
                    }

                    if (json.payload) {
                        this.data = json.payload;
                        this.scope = 'active_all';
                        if (this.accessFilter === 'trashed') this.accessFilter = '';
                    }
                    this.closeFormModal();
                    this.showFeedback(json.message || 'Data mahasiswa berhasil disimpan.');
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
                    const res = await fetch(baseUrl + '/' + this.resetTarget.id_mhs + '/reset-password', {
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
                    this.showFeedback(json.message || 'Kata sandi mahasiswa berhasil direset.');
                } catch (e) {
                    this.resetError = 'Koneksi terputus.';
                } finally {
                    this.resetSubmitting = false;
                }
            },

            async toggleAccess(row) {
                if (this.busyId) return;
                this.busyId = row.id_mhs;
                try {
                    const res = await fetch(baseUrl + '/' + row.id_mhs + '/toggle', {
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
                        this.showFeedback(json?.message || 'Gagal mengubah status akses mahasiswa.', 'error');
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
                    const res = await fetch(baseUrl + '/' + this.deleteTarget.id_mhs, {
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
                        this.deleteError = json?.message || 'Akun mahasiswa gagal diarsipkan.';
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
                this.busyId = row.id_mhs;
                try {
                    const res = await fetch(baseUrl + '/' + row.id_mhs + '/restore', {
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
                        this.showFeedback(json?.message || 'Gagal memulihkan akun mahasiswa.', 'error');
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