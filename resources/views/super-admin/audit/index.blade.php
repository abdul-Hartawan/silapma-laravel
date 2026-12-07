@extends('layouts.super-admin', [
    'title' => 'Log Aktivitas',
    'activeMenu' => 'log-aktivitas',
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
    x-data="superAdminAuditModule(
        @js($initialPayload),
        @js(route('super_admin.audit.data'))
    )"
    class="min-w-0 space-y-6"
>
    {{-- =====================================================================
         1. HEADER SEKSI + TOMBOL MUAT ULANG
         ===================================================================== --}}
    <div class="sa-enter flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                    Jejak Audit Sistem &middot; SILAPMA
                </p>
                <span class="inline-flex items-center gap-1 rounded-full border border-[#c3e6d1] bg-[#f4faf6] px-2.5 py-0.5 text-[10px] font-semibold text-[#1a6b3c]">
                    Terekam Otomatis &middot; Read-Only
                </span>
            </div>

            <h1 class="brand mt-1 text-2xl font-bold tracking-tight text-gray-900 sm:text-[28px]">
                Log Aktivitas Sistem
            </h1>
            <p class="mt-1 max-w-2xl text-sm text-gray-500">
                Pantau riwayat perubahan data master, alih bidang pengaduan, kunci pedoman AI, pengaturan sistem, serta aktivitas masuk pimpinan.
            </p>
        </div>

        <button
            type="button"
            @click="fetchData()"
            :disabled="loading"
            class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl border border-[#dce7e0] bg-white px-4 py-2.5 text-sm font-semibold text-gray-700 shadow-2xs transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c] disabled:opacity-60"
        >
            <svg :class="loading ? 'sa-spin text-[#1a6b3c]' : ''" class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
            </svg>
            <span x-text="loading ? 'Memperbarui...' : 'Muat Ulang'"></span>
        </button>
    </div>

    {{-- =====================================================================
         2. 4 KARTU STATISTIK INTERAKTIF
         ===================================================================== --}}
    <div class="sa-enter sa-delay-1 grid gap-3.5 sm:grid-cols-2 xl:grid-cols-4">
        <button
            type="button"
            @click="resetAllFilters()"
            :class="!hasActiveFilters() ? 'border-[#1a6b3c]/45 ring-1 ring-[#1a6b3c]/15' : 'hover:border-gray-300'"
            class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Total Aktivitas</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-gray-900" x-text="data.kpis.total"></p>
                <p class="mt-0.5 text-[11px] text-gray-400" x-text="data.period.label"></p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#e8f5ee] text-[#1a6b3c]">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
            </span>
        </button>

        <button
            type="button"
            @click="jumpToToday()"
            :class="preset === 'today' ? 'border-sky-400 ring-1 ring-sky-200' : 'hover:border-sky-300'"
            class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Aktivitas Hari Ini</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-sky-700" x-text="data.kpis.today"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">Terekam sejak pukul 00:00</p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                </svg>
            </span>
        </button>

        <button
            type="button"
            @click="jumpToActor('super_admin')"
            :class="actorFilter === 'super_admin' ? 'border-[#c89b3c] ring-1 ring-[#e6d7b1]' : 'hover:border-[#c89b3c]/60'"
            class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left"
        >
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Aksi Pimpinan</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-[#8a651a]" x-text="data.kpis.super_admin"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">Aktivitas Prodi &amp; Rektorat</p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#fcf6e8] text-[#b38322]">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                </svg>
            </span>
        </button>

        <div class="officer-surface sa-card-hover flex items-center justify-between gap-3 p-4 text-left">
            <div class="min-w-0">
                <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Perubahan Data</p>
                <p class="brand mt-1 text-2xl font-bold tabular-nums text-[#1a6b3c]" x-text="data.kpis.data_changes"></p>
                <p class="mt-0.5 text-[11px] text-gray-400">Di luar aktivitas login/logout</p>
            </div>
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
            </span>
        </div>
    </div>

    {{-- =====================================================================
         3. KARTU FILTER TERPISAH (12-KOLOM)
         ===================================================================== --}}
    <div class="sa-enter sa-delay-2 officer-surface p-4 sm:p-5">
        <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-12">
            {{-- Baris 1: Kata Kunci, Modul, Peran Aktor --}}
            <div class="sm:col-span-2 lg:col-span-5">
                <label for="sa_aud_search" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Kata Kunci
                </label>
                <div class="relative">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-gray-400">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                        </svg>
                    </span>
                    <input
                        id="sa_aud_search"
                        type="text"
                        x-model="searchQuery"
                        @input="page = 1"
                        placeholder="Cari jenis aksi, nama aktor, catatan aktivitas, atau IP..."
                        class="officer-field w-full rounded-xl py-2.5 pl-10 pr-9 text-sm placeholder:text-gray-400"
                    >
                    <button
                        type="button"
                        x-show="searchQuery.length > 0"
                        @click="searchQuery = ''; page = 1"
                        class="absolute inset-y-0 right-0 flex w-9 items-center justify-center text-gray-400 hover:text-gray-700"
                        aria-label="Hapus kata kunci"
                    >&times;</button>
                </div>
            </div>

            <div class="lg:col-span-4">
                <label for="sa_aud_mod" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Kategori Modul
                </label>
                <select id="sa_aud_mod" x-model="moduleFilter" @change="fetchData()" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                    <option value="">Semua Modul</option>
                    <option value="auth">Akses &amp; Keamanan</option>
                    <option value="pengaduan">Pengaduan &amp; Alih Bidang</option>
                    <option value="master_data">Master Data (Bidang, Petugas, Mahasiswa)</option>
                    <option value="knowledge_faq">Basis Pengetahuan AI &amp; FAQ</option>
                    <option value="system">Pengaturan &amp; Sistem</option>
                </select>
            </div>

            <div class="lg:col-span-3">
                <label for="sa_aud_actor" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Peran Aktor
                </label>
                <select id="sa_aud_actor" x-model="actorFilter" @change="fetchData()" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                    <option value="">Semua Peran</option>
                    <option value="super_admin">Super Admin (Prodi/Rektorat)</option>
                    <option value="petugas">Petugas Bidang</option>
                    <option value="mahasiswa">Mahasiswa (Anonim)</option>
                    <option value="system">Sistem</option>
                </select>
            </div>

            {{-- Baris 2: Periode, Dari Tanggal, Sampai Tanggal --}}
            <div class="lg:col-span-4">
                <label for="sa_aud_preset" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Periode
                </label>
                <select id="sa_aud_preset" x-model="preset" @change="onPresetChange()" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                    <option value="all">Semua Periode</option>
                    <option value="today">Hari Ini</option>
                    <option value="7d">7 Hari Terakhir</option>
                    <option value="30d">30 Hari Terakhir</option>
                    <option value="this_month">Bulan Ini</option>
                    <option value="custom">Rentang Kustom</option>
                </select>
            </div>

            <div class="lg:col-span-4">
                <label for="sa_aud_start" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Dari Tanggal
                </label>
                <input id="sa_aud_start" type="date" x-model="startDate" @change="onDateChange()" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
            </div>

            <div class="lg:col-span-4">
                <label for="sa_aud_end" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                    Sampai Tanggal
                </label>
                <input id="sa_aud_end" type="date" x-model="endDate" @change="onDateChange()" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-3.5 text-xs">
            <p class="text-gray-500">
                Menampilkan <strong class="font-semibold tabular-nums text-gray-900" x-text="paginatedRows().length"></strong>
                dari <strong class="font-semibold tabular-nums text-gray-900" x-text="filteredRows().length"></strong> catatan
                <span x-show="data.truncated" class="text-amber-700">&middot; Dibatasi 400 catatan terbaru per pencarian</span>
            </p>

            <button
                type="button"
                x-show="hasActiveFilters()"
                @click="resetAllFilters()"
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
                    <th class="px-5 py-3.5">Aktivitas &amp; Keterangan</th>
                    <th class="w-52 px-4 py-3.5 text-center">Aktor &amp; Peran</th>
                    <th class="w-44 px-4 py-3.5 text-center">Waktu</th>
                    <th class="w-28 px-5 py-3.5 text-center">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <template x-for="row in paginatedRows()" :key="row.id">
                    <tr class="transition hover:bg-[#fafcfb]">
                        <td class="px-5 py-4 align-top">
                            <div class="flex flex-wrap items-center gap-2">
                                <span
                                    :class="actionBadgeClass(row.action_tone)"
                                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                >
                                    <span :class="actionDotClass(row.action_tone)" class="h-1.5 w-1.5 rounded-full"></span>
                                    <span x-text="row.action_label"></span>
                                </span>

                                <span class="rounded-full border border-gray-200 bg-gray-100/90 px-2.5 py-0.5 text-[10px] font-semibold text-gray-600" x-text="row.module_label"></span>
                            </div>

                            <p class="mt-2 text-sm font-medium leading-snug text-gray-800" x-text="row.note"></p>

                            <div class="mt-2 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-gray-400">
                                <span x-show="row.auditable_label !== '–'" x-text="row.auditable_label"></span>
                                <span x-show="row.auditable_label !== '–' && row.ip !== '–'">&middot;</span>
                                <span x-show="row.ip !== '–'" class="sa-mono" x-text="'IP ' + row.ip"></span>
                            </div>
                        </td>

                        <td class="px-4 py-4 text-center align-middle">
                            <p class="text-xs font-bold text-gray-900" x-text="row.actor_name"></p>
                            <span
                                :class="actorBadgeClass(row.actor_badge)"
                                class="mt-1 inline-flex rounded-full border px-2.5 py-0.5 text-[10px] font-semibold"
                                x-text="row.actor_role_label"
                            ></span>
                        </td>

                        <td class="px-4 py-4 text-center align-middle">
                            <p class="text-xs font-semibold text-gray-800" x-text="row.date_label"></p>
                            <p class="sa-mono mt-0.5 text-[11px] text-gray-500" x-text="row.time_label"></p>
                            <p class="mt-0.5 text-[10px] text-gray-400" x-text="row.relative_label"></p>
                        </td>

                        <td class="px-5 py-4 text-center align-middle">
                            <button
                                type="button"
                                @click="openDetailModal(row)"
                                class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                            >
                                Detail
                            </button>
                        </td>
                    </tr>
                </template>

                <template x-if="filteredRows().length === 0">
                    <tr>
                        <td colspan="4" class="px-6 py-14 text-center">
                            <p class="brand text-base font-bold text-gray-700">Belum ada catatan aktivitas yang cocok</p>
                            <p class="mt-1 text-xs text-gray-400">Coba ubah periode, kategori modul, atau klik "Reset Filter".</p>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>

        {{-- Paginasi Ringkas --}}
        <div
            x-show="totalPages() > 1"
            x-cloak
            class="flex items-center justify-between border-t border-gray-100 bg-[#f8faf9] px-5 py-3 text-xs text-gray-500"
        >
            <span>Halaman <strong class="sa-mono text-gray-900" x-text="page"></strong> dari <strong class="sa-mono text-gray-900" x-text="totalPages()"></strong></span>
            <div class="flex items-center gap-1.5">
                <button type="button" @click="if (page > 1) page--" :disabled="page <= 1" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 font-semibold text-gray-700 hover:bg-gray-50 disabled:opacity-40">&larr; Sebelumnya</button>
                <button type="button" @click="if (page < totalPages()) page++" :disabled="page >= totalPages()" class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 font-semibold text-gray-700 hover:bg-gray-50 disabled:opacity-40">Berikutnya &rarr;</button>
            </div>
        </div>
    </div>

    {{-- =====================================================================
         5. KARTU MOBILE (< lg)
         ===================================================================== --}}
    <div class="space-y-3 lg:hidden">
        <template x-for="row in paginatedRows()" :key="'maud-' + row.id">
            <article @click="openDetailModal(row)" class="officer-surface cursor-pointer p-4">
                <div class="flex items-start justify-between gap-2">
                    <span
                        :class="actionBadgeClass(row.action_tone)"
                        class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[10px] font-semibold"
                        x-text="row.action_label"
                    ></span>
                    <span class="text-[11px] text-gray-400" x-text="row.relative_label"></span>
                </div>

                <p class="mt-2 text-xs font-medium leading-relaxed text-gray-800" x-text="row.note"></p>

                <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-2.5 text-[11px]">
                    <span class="font-semibold text-gray-700" x-text="row.actor_name + ' · ' + row.actor_role_label"></span>
                    <span class="sa-mono text-gray-400" x-text="row.date_label + ' ' + row.time_label"></span>
                </div>
            </article>
        </template>

        <div x-show="totalPages() > 1" x-cloak class="flex items-center justify-between pt-1 text-xs">
            <button type="button" @click="if (page > 1) page--" :disabled="page <= 1" class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 font-semibold text-gray-700 disabled:opacity-40">&larr; Sebelumnya</button>
            <span class="sa-mono text-gray-500" x-text="page + ' / ' + totalPages()"></span>
            <button type="button" @click="if (page < totalPages()) page++" :disabled="page >= totalPages()" class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 font-semibold text-gray-700 disabled:opacity-40">Berikutnya &rarr;</button>
        </div>
    </div>

    {{-- =====================================================================
         6. MODAL DETAIL JEJAK AUDIT
         ===================================================================== --}}
    <template x-teleport="body">
        <div
            x-show="detailModal"
            x-transition.opacity
            x-cloak
            @keydown.escape.window="if (detailModal) closeDetailModal()"
            class="fixed inset-0 z-[95] !m-0 flex items-center justify-center bg-[#0d2318]/55 p-4 backdrop-blur-[2px]"
            role="dialog"
            aria-modal="true"
            aria-label="Detail Log Aktivitas"
        >
            <div @click.outside="closeDetailModal()" class="sa-modal-panel flex max-h-[88dvh] w-full max-w-xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
                <div class="flex shrink-0 items-start justify-between gap-4 border-b border-gray-100 px-6 py-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                :class="actionBadgeClass(detailModal?.action_tone)"
                                class="rounded-full border px-2.5 py-0.5 text-[10px] font-bold"
                                x-text="detailModal?.action_label"
                            ></span>
                            <span class="sa-mono text-[11px] text-gray-400" x-text="detailModal?.action"></span>
                        </div>
                        <h3 class="brand mt-1.5 text-lg font-bold text-gray-900">Rincian Jejak Audit</h3>
                    </div>
                    <button type="button" @click="closeDetailModal()" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100">&times;</button>
                </div>

                <div class="flex-1 space-y-4 overflow-y-auto px-6 py-5 text-xs">
                    <div class="grid grid-cols-2 gap-3 rounded-xl border border-gray-200/80 bg-[#f8faf9] p-4">
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Aktor</p>
                            <p class="mt-1 font-bold text-gray-900" x-text="detailModal?.actor_name"></p>
                            <p class="text-[11px] text-gray-500" x-text="detailModal?.actor_role_label"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Waktu Tercatat</p>
                            <p class="mt-1 font-bold text-gray-900" x-text="detailModal?.date_label"></p>
                            <p class="sa-mono text-[11px] text-gray-500" x-text="detailModal?.time_label"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Objek Terkait</p>
                            <p class="mt-1 font-semibold text-gray-800" x-text="detailModal?.auditable_label"></p>
                        </div>
                        <div>
                            <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Alamat IP</p>
                            <p class="sa-mono mt-1 font-semibold text-gray-800" x-text="detailModal?.ip"></p>
                        </div>
                    </div>

                    <template x-if="(detailModal?.detail_pairs || []).length > 0">
                        <div class="overflow-hidden rounded-xl border border-gray-200">
                            <div class="border-b border-gray-100 bg-[#f8faf9] px-4 py-2.5 text-[10px] font-bold uppercase tracking-wider text-gray-500">
                                Metadata Perubahan
                            </div>
                            <dl class="divide-y divide-gray-100">
                                <template x-for="(pair, idx) in (detailModal?.detail_pairs || [])" :key="idx">
                                    <div class="grid grid-cols-3 gap-3 px-4 py-2.5">
                                        <dt class="font-semibold text-gray-500" x-text="pair.label"></dt>
                                        <dd class="col-span-2 break-words font-medium text-gray-900" x-text="pair.value"></dd>
                                    </div>
                                </template>
                            </dl>
                        </div>
                    </template>
                </div>

                <div class="flex shrink-0 items-center justify-end border-t border-gray-100 px-6 py-3.5">
                    <button type="button" @click="closeDetailModal()" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">Tutup</button>
                </div>
            </div>
        </div>
    </template>
</div>
@endsection

@push('scripts')
<script>
    function superAdminAuditModule(initialPayload, dataUrl) {
        return {
            data: initialPayload,
            loading: false,
            preset: initialPayload?.period?.preset || 'all',
            startDate: initialPayload?.period?.start_date || '',
            endDate: initialPayload?.period?.end_date || '',
            actorFilter: initialPayload?.filters?.actor_type || '',
            moduleFilter: initialPayload?.filters?.module || '',
            searchQuery: '',
            page: 1,
            perPage: 25,
            detailModal: null,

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

            jumpToToday() {
                this.preset = 'today';
                this.startDate = '';
                this.endDate = '';
                this.fetchData();
            },

            jumpToActor(role) {
                this.actorFilter = role;
                this.fetchData();
            },

            hasActiveFilters() {
                return this.preset !== 'all'
                    || this.startDate !== ''
                    || this.endDate !== ''
                    || this.actorFilter !== ''
                    || this.moduleFilter !== ''
                    || this.searchQuery.trim() !== '';
            },

            resetAllFilters() {
                const needRefetch = this.preset !== 'all'
                    || this.startDate !== ''
                    || this.endDate !== ''
                    || this.actorFilter !== ''
                    || this.moduleFilter !== '';

                this.preset = 'all';
                this.startDate = '';
                this.endDate = '';
                this.actorFilter = '';
                this.moduleFilter = '';
                this.searchQuery = '';
                this.page = 1;

                if (needRefetch) this.fetchData();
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
                    if (this.actorFilter) params.set('actor_type', this.actorFilter);
                    if (this.moduleFilter) params.set('module', this.moduleFilter);

                    const res = await fetch(dataUrl + '?' + params.toString(), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });

                    if (res.ok) {
                        this.data = await res.json();
                        this.page = 1;
                    }
                } finally {
                    this.loading = false;
                }
            },

            filteredRows() {
                const rows = this.data?.rows || [];
                const q = this.searchQuery.trim().toLowerCase();
                if (!q) return rows;

                return rows.filter((r) =>
                    (r.action_label || '').toLowerCase().includes(q)
                    || (r.action || '').toLowerCase().includes(q)
                    || (r.note || '').toLowerCase().includes(q)
                    || (r.actor_name || '').toLowerCase().includes(q)
                    || (r.actor_role_label || '').toLowerCase().includes(q)
                    || (r.module_label || '').toLowerCase().includes(q)
                    || (r.ip || '').toLowerCase().includes(q)
                );
            },

            totalPages() {
                return Math.max(1, Math.ceil(this.filteredRows().length / this.perPage));
            },

            paginatedRows() {
                const start = (this.page - 1) * this.perPage;
                return this.filteredRows().slice(start, start + this.perPage);
            },

            openDetailModal(row) {
                this.detailModal = row;
                document.body.classList.add('overflow-hidden');
            },

            closeDetailModal() {
                this.detailModal = null;
                document.body.classList.remove('overflow-hidden');
            },

            actionBadgeClass(tone) {
                return {
                    success: 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]',
                    info: 'border-sky-200 bg-sky-50 text-sky-700',
                    gold: 'border-[#e6d7b1] bg-[#fcf8ee] text-[#8a651a]',
                    warning: 'border-amber-200 bg-amber-50 text-amber-800',
                    danger: 'border-rose-200 bg-rose-50 text-rose-700',
                    neutral: 'border-gray-200 bg-gray-100 text-gray-600',
                }[tone] || 'border-gray-200 bg-gray-100 text-gray-600';
            },

            actionDotClass(tone) {
                return {
                    success: 'bg-[#1a6b3c]',
                    info: 'bg-sky-500',
                    gold: 'bg-[#c89b3c]',
                    warning: 'bg-amber-500',
                    danger: 'bg-rose-500',
                    neutral: 'bg-gray-400',
                }[tone] || 'bg-gray-400';
            },

            actorBadgeClass(badge) {
                return {
                    super_admin: 'border-[#e6d7b1] bg-[#fcf8ee] text-[#8a651a]',
                    petugas: 'border-[#c3e6d1] bg-[#f4faf6] text-[#1a6b3c]',
                    mahasiswa: 'border-sky-200 bg-sky-50 text-sky-700',
                    system: 'border-gray-200 bg-gray-100 text-gray-600',
                }[badge] || 'border-gray-200 bg-gray-100 text-gray-600';
            },
        };
    }
</script>
@endpush