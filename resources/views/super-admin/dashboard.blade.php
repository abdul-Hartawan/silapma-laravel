@extends('layouts.super-admin', [
    'title' => 'Ringkasan Eksekutif',
    'activeMenu' => 'dashboard',
])

@section('content')
<div
    x-data="superAdminOverview(@js($overview), @js(route('super_admin.dashboard.data')))"
    class="space-y-6"
>
    {{-- =====================================================================
         1. HEADER EKSEKUTIF + SEGMENTED PERIOD SWITCHER (1-KLIK)
         ===================================================================== --}}
    <div class="sa-enter flex flex-col justify-between gap-4 xl:flex-row xl:items-end">
        <div class="min-w-0">
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                {{ $superAdmin->unit_name }}
            </p>
            <h1 class="brand mt-1 text-2xl font-bold tracking-tight text-gray-900 sm:text-[28px]">
                Ringkasan Eksekutif
            </h1>
            <p class="mt-1 max-w-2xl text-sm text-gray-500">
                Pantauan kinerja layanan pengaduan lintas bidang, efektivitas Chatbot AI, dan kesehatan tata kelola SILAPMA.
            </p>
        </div>

        {{-- Pemilih Periode 1-Klik (Desktop) + Dropdown (Mobile) --}}
        <div class="flex shrink-0 items-center gap-2.5">
            <span
                x-show="loading"
                x-cloak
                class="inline-flex items-center gap-1.5 rounded-lg bg-[#e8f5ee] px-2.5 py-1.5 text-[11px] font-semibold text-[#1a6b3c]"
            >
                <svg class="sa-spin h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                </svg>
                <span>Memuat...</span>
            </span>

            {{-- Desktop Segmented Pills --}}
            <div class="hidden items-center rounded-xl border border-[#dce7e0] bg-white p-1 shadow-2xs sm:inline-flex">
                <template x-for="opt in periodOptions" :key="opt.key">
                    <button
                        type="button"
                        @click="selectPeriod(opt.key)"
                        :disabled="loading"
                        :class="preset === opt.key
                            ? 'bg-[#1a6b3c] text-white shadow-2xs'
                            : 'text-gray-600 hover:bg-[#f4faf6] hover:text-[#1a6b3c]'"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition disabled:opacity-60"
                        x-text="opt.label"
                    ></button>
                </template>
            </div>

            {{-- Mobile Select --}}
            <div class="w-full sm:hidden">
                <label for="sa_overview_preset_m" class="sr-only">Pilih periode</label>
                <select
                    id="sa_overview_preset_m"
                    x-model="preset"
                    @change="changePeriod()"
                    :disabled="loading"
                    class="officer-field w-full rounded-xl bg-white px-3.5 py-2 text-xs font-semibold text-gray-800"
                >
                    <template x-for="opt in periodOptions" :key="'m-' + opt.key">
                        <option :value="opt.key" x-text="opt.label"></option>
                    </template>
                </select>
            </div>
        </div>
    </div>

    {{-- =====================================================================
         2. 4 KARTU STATISTIK UTAMA (BERKARAKTER + AKSEN KIRI PRESISI)
         ===================================================================== --}}
    <div class="sa-enter sa-delay-1 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        {{-- KPI 1: Total Pengaduan --}}
        <div class="officer-surface sa-card-hover relative overflow-hidden p-5">
            <span class="absolute inset-y-0 left-0 w-1 bg-[#2563eb]"></span>
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-gray-400">Total Pengaduan</p>
                    <p class="brand mt-1.5 text-[28px] font-bold leading-none tabular-nums text-gray-900" x-text="data.kpis.total_pengaduan"></p>
                    <p class="mt-2 text-xs text-gray-500">
                        <strong class="font-semibold text-gray-700" x-text="data.kpis.valid_pengaduan"></strong> valid &middot;
                        <span class="text-rose-600" x-text="data.kpis.tidak_valid + ' tidak valid'"></span>
                    </p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-blue-50 text-[#2563eb]">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                </span>
            </div>
        </div>

        {{-- KPI 2: Persentase Selesai --}}
        <div class="officer-surface sa-card-hover relative overflow-hidden p-5">
            <span class="absolute inset-y-0 left-0 w-1 bg-[#1a6b3c]"></span>
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-gray-400">Persentase Selesai</p>
                    <p class="brand mt-1.5 text-[28px] font-bold leading-none tabular-nums text-[#1a6b3c]" x-text="data.kpis.completion_rate + '%'"></p>
                    <p class="mt-2 text-xs text-gray-500">
                        <strong class="font-semibold text-gray-700" x-text="data.kpis.selesai"></strong> dari <span x-text="data.kpis.valid_pengaduan"></span> pengaduan valid
                    </p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#e8f5ee] text-[#1a6b3c]">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                    </svg>
                </span>
            </div>
        </div>

        {{-- KPI 3: Belum Selesai --}}
        <div class="officer-surface sa-card-hover relative overflow-hidden p-5">
            <span class="absolute inset-y-0 left-0 w-1 bg-amber-500"></span>
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-gray-400">Belum Selesai</p>
                    <p class="brand mt-1.5 text-[28px] font-bold leading-none tabular-nums text-amber-700" x-text="data.kpis.belum_selesai"></p>
                    <p class="mt-2 text-xs text-gray-500">
                        <strong class="font-semibold text-gray-700" x-text="data.kpis.pending"></strong> menunggu &middot;
                        <strong class="font-semibold text-gray-700" x-text="data.kpis.diproses"></strong> diproses
                    </p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                </span>
            </div>
        </div>

        {{-- KPI 4: Tuntas di Chatbot --}}
        <div class="officer-surface sa-card-hover relative overflow-hidden p-5">
            <span class="absolute inset-y-0 left-0 w-1 bg-[#c89b3c]"></span>
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-gray-400">Tuntas di Chatbot</p>
                    <p class="brand mt-1.5 text-[28px] font-bold leading-none tabular-nums text-[#8a651a]" x-text="data.kpis.ai_tuntas_rate + '%'"></p>
                    <p class="mt-2 text-xs text-gray-500">
                        <strong class="font-semibold text-gray-700" x-text="data.kpis.ai_tuntas_count"></strong> dari <span x-text="data.kpis.ai_total_turns"></span> tanya tanpa melapor
                    </p>
                </div>
                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#fcf6e8] text-[#b38322]">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                    </svg>
                </span>
            </div>
        </div>
    </div>

    {{-- =====================================================================
         3. VISUALISASI DATA EKSEKUTIF (2 KARTU = MASING-MASING 1 GRAFIK TUNGGAL)
         ===================================================================== --}}
    <div class="sa-enter sa-delay-2 grid gap-6 lg:grid-cols-12">
        {{-- Grafik 1: Tren Pengaduan Masuk (Biru) vs Selesai (Hijau SILAPMA) --}}
        <section class="officer-surface overflow-hidden p-5 sm:p-6 lg:col-span-7">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 pb-4">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#1a6b3c]">Dinamika 6 Bulan Terakhir</p>
                    <h2 class="brand mt-1 text-base font-bold text-gray-900">Tren Pengaduan Masuk &amp; Selesai</h2>
                </div>
                <div class="flex flex-wrap items-center gap-3.5 text-xs font-semibold">
                    <span class="inline-flex items-center gap-2 rounded-full border border-blue-200/80 bg-blue-50/70 px-2.5 py-1 text-[#1d4ed8]">
                        <span class="h-2.5 w-2.5 rounded-full bg-[#2563eb]"></span>
                        <span>Pengaduan Masuk</span>
                    </span>
                    <span class="inline-flex items-center gap-2 rounded-full border border-[#c3e6d1] bg-[#e8f5ee] px-2.5 py-1 text-[#145931]">
                        <span class="h-2.5 w-2.5 rounded-full bg-[#1a6b3c]"></span>
                        <span>Pengaduan Selesai</span>
                    </span>
                </div>
            </div>

            <div class="mt-4 h-[290px] w-full" x-ref="trendChartEl"></div>
        </section>

        {{-- Grafik 2: Distribusi Lintas Bidang (1 Grafik Stacked Bar Bersih) --}}
        <section class="officer-surface overflow-hidden p-5 sm:p-6 lg:col-span-5">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 pb-4">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#1a6b3c]">Distribusi Lintas Bidang</p>
                    <h2 class="brand mt-1 text-base font-bold text-gray-900">Perbandingan Kinerja Bidang</h2>
                </div>
                <span class="rounded-full border border-[#c3e6d1] bg-[#f4faf6] px-2.5 py-1 text-[11px] font-semibold text-[#1a6b3c]" x-text="data.period.label"></span>
            </div>

            <div class="mt-4 h-[290px] w-full" x-ref="categoryChartEl"></div>
        </section>
    </div>

    {{-- =====================================================================
         4. GRAFIK PAPAN SKOR PENYELESAIAN BIDANG (RADIAL GAUGE CARDS)
         ===================================================================== --}}
    <section class="sa-enter sa-delay-3 officer-surface overflow-hidden p-5 sm:p-6">
        <div class="flex flex-col justify-between gap-3 border-b border-gray-100 pb-4 sm:flex-row sm:items-end">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#1a6b3c]">Evaluasi Mutu Antar Bidang</p>
                <h2 class="brand mt-1 text-base font-bold text-gray-900">Papan Skor Penyelesaian Bidang</h2>
                <p class="mt-0.5 text-xs text-gray-400">
                    Persentase pengaduan selesai dibanding pengaduan valid per bidang, diurutkan dari capaian tertinggi.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-[#e8f5ee] px-2.5 py-1 text-[#145931]">
                    <span class="h-2 w-2 rounded-full bg-[#1a6b3c]"></span> Optimal (&ge;75%)
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-blue-50 px-2.5 py-1 text-blue-700">
                    <span class="h-2 w-2 rounded-full bg-[#2563eb]"></span> Cukup (50–74%)
                </span>
                <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-1 text-amber-800">
                    <span class="h-2 w-2 rounded-full bg-amber-500"></span> Perlu Perhatian (&lt;50%)
                </span>
            </div>
        </div>

        <template x-if="rankedCategories().length === 0">
            <p class="py-10 text-center text-xs text-gray-400">Belum ada bidang pengaduan terdaftar.</p>
        </template>

        <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <template x-for="(cat, idx) in rankedCategories()" :key="cat.id">
                <div class="sa-card-hover group rounded-2xl border border-[#e2ebe5] bg-[#fafcfa] p-4 transition hover:border-[#b7dac5] hover:bg-white">
                    <div class="flex items-center gap-4">
                        {{-- Grafik Cincin Radial SVG (Donut Gauge) --}}
                        <div class="relative flex h-[68px] w-[68px] shrink-0 items-center justify-center">
                            <svg class="h-[68px] w-[68px] -rotate-90" viewBox="0 0 64 64" aria-hidden="true">
                                <circle
                                    cx="32"
                                    cy="32"
                                    r="25"
                                    fill="none"
                                    stroke="#e5efe9"
                                    stroke-width="6"
                                />
                                <circle
                                    cx="32"
                                    cy="32"
                                    r="25"
                                    fill="none"
                                    :stroke="scoreTier(cat).stroke"
                                    stroke-width="6"
                                    stroke-linecap="round"
                                    stroke-dasharray="157.08"
                                    :stroke-dashoffset="157.08 - (157.08 * Math.min(100, Math.max(0, cat.completion_rate)) / 100)"
                                    class="sa-gauge-ring"
                                />
                            </svg>
                            <span
                                class="sa-mono absolute text-xs font-extrabold tabular-nums"
                                :class="scoreTier(cat).textClass"
                                x-text="Math.round(cat.completion_rate) + '%'"
                            ></span>
                        </div>

                        {{-- Informasi Bidang & Status Mutu --}}
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="sa-mono text-[10px] font-bold uppercase tracking-wider text-gray-400" x-text="'#' + (idx + 1)"></span>
                                <span
                                    :class="scoreTier(cat).badgeClass"
                                    class="rounded-full border px-2 py-0.5 text-[10px] font-bold"
                                    x-text="scoreTier(cat).label"
                                ></span>
                            </div>

                            <h3 class="brand mt-1 truncate text-sm font-bold text-gray-900" :title="cat.nama" x-text="cat.nama"></h3>

                            <p class="mt-0.5 text-[11px] text-gray-500">
                                <strong class="font-semibold text-gray-800" x-text="cat.selesai"></strong> selesai dari
                                <strong class="font-semibold text-gray-800" x-text="cat.valid"></strong> pengaduan valid
                            </p>
                        </div>
                    </div>

                    {{-- Micro Segmented Proportion Bar (Selesai vs Belum vs Tidak Valid) --}}
                    <div class="mt-3.5">
                        <div class="flex h-2 w-full overflow-hidden rounded-full bg-[#e6efe9]">
                            <div
                                class="h-full bg-[#1a6b3c] transition-all duration-500"
                                :style="'width:' + ratioPct(cat.selesai, cat.total) + '%'"
                                :title="'Selesai: ' + cat.selesai"
                            ></div>
                            <div
                                class="h-full bg-amber-500 transition-all duration-500"
                                :style="'width:' + ratioPct(cat.belum_selesai, cat.total) + '%'"
                                :title="'Belum selesai: ' + cat.belum_selesai"
                            ></div>
                            <div
                                class="h-full bg-rose-500 transition-all duration-500"
                                :style="'width:' + ratioPct(cat.tidak_valid, cat.total) + '%'"
                                :title="'Tidak valid: ' + cat.tidak_valid"
                            ></div>
                        </div>

                        <div class="mt-2 flex items-center justify-between text-[11px] text-gray-500">
                            <span>Total: <strong class="sa-mono text-gray-800" x-text="cat.total"></strong></span>
                            <span class="flex items-center gap-2.5">
                                <span :class="cat.belum_selesai > 0 ? 'font-semibold text-amber-700' : 'text-gray-400'" x-text="cat.belum_selesai + ' belum selesai'"></span>
                                <span x-show="cat.tidak_valid > 0" class="text-rose-600" x-text="cat.tidak_valid + ' tdk valid'"></span>
                            </span>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </section>

    {{-- =====================================================================
         5. PENGAWASAN OPERASIONAL SEIMBANG (ANTREAN TERLAMA + EKOSISTEM & LOG)
         ===================================================================== --}}
    <div class="sa-enter sa-delay-4 grid gap-6 lg:grid-cols-12">

        {{-- Kiri (7 Kolom): Antrean Pengaduan Terlama Lintas Bidang (Anonim) --}}
        <section class="officer-surface flex flex-col overflow-hidden lg:col-span-7">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-gray-100 px-5 py-4">
                <div>
                    <h2 class="brand text-base font-bold text-gray-900">Antrean Pengaduan Terlama Lintas Bidang</h2>
                    <p class="mt-0.5 text-xs text-gray-400">
                        Pengaduan aktif yang paling lama menunggu penyelesaian (100% anonim).
                    </p>
                </div>
                <span class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-800" x-text="data.oldest_open.length + ' prioritas'"></span>
            </div>

            <div class="flex-1 divide-y divide-gray-100">
                <template x-if="data.oldest_open.length === 0">
                    <div class="px-6 py-14 text-center">
                        <p class="brand text-sm font-bold text-gray-700">Tidak ada antrean tertahan</p>
                        <p class="mt-1 text-xs text-gray-400">Seluruh pengaduan pada periode ini telah dituntaskan oleh petugas bidang.</p>
                    </div>
                </template>

                <template x-for="item in data.oldest_open" :key="item.id_pengaduan">
                    <div class="flex flex-col justify-between gap-3 px-5 py-4 transition hover:bg-[#fafcfb] sm:flex-row sm:items-center">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                
                                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-semibold text-gray-700" x-text="item.bidang"></span>
                                <span
                                    :class="item.status === 'diproses'
                                        ? 'border-blue-200 bg-blue-50 text-blue-700'
                                        : 'border-amber-200 bg-amber-50 text-amber-800'"
                                    class="rounded-full border px-2 py-0.5 text-[10px] font-semibold"
                                    x-text="item.status_label"
                                ></span>
                            </div>

                            <p class="brand mt-1.5 truncate text-sm font-bold text-gray-900" :title="item.judul" x-text="item.judul"></p>
                            <p class="mt-0.5 text-[11px] text-gray-400">
                                Masuk <span x-text="item.tanggal_label"></span>
                                <span x-show="item.has_evidence"> &middot; Dilengkapi bukti lampiran</span>
                            </p>
                        </div>

                        <div class="flex shrink-0 items-center gap-2 sm:flex-col sm:items-end">
                            <span
                                :class="item.wait_days >= 14
                                    ? 'border-rose-200 bg-rose-50 text-rose-700'
                                    : (item.wait_days >= 7 ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-[#c3e6d1] bg-[#f4faf6] text-[#1a6b3c]')"
                                class="sa-mono rounded-lg border px-2.5 py-1 text-xs font-bold"
                                x-text="item.durasi_label"
                            ></span>
                            <span class="text-[10px] text-gray-400">Usia tunggu</span>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        {{-- Kanan (5 Kolom): Ekosistem Sistem (2x2 Ubin) + Aktivitas Terbaru --}}
        <section class="officer-surface flex flex-col overflow-hidden lg:col-span-5">
            <div class="flex items-center justify-between gap-2 border-b border-gray-100 px-5 py-4">
                <div>
                    <h2 class="brand text-base font-bold text-gray-900">Ekosistem &amp; Aktivitas Terbaru</h2>
                    <p class="mt-0.5 text-xs text-gray-400">Kapasitas sumber daya SILAPMA dan jejak audit terkini.</p>
                </div>
                <span class="sa-mono text-[10px] text-gray-400" x-text="data.refreshed_at_label"></span>
            </div>

            {{-- 4 Ubin Kapasitas Ekosistem --}}
            <div class="grid grid-cols-2 gap-3 border-b border-gray-100 bg-[#f8fbf9] p-4">
                <div class="rounded-xl border border-[#e3ece7] bg-white px-3.5 py-3">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Bidang Aktif</p>
                    <p class="sa-mono mt-1 text-lg font-extrabold text-[#1a6b3c]" x-text="data.capacity.bidang_aktif"></p>
                </div>
                <div class="rounded-xl border border-[#e3ece7] bg-white px-3.5 py-3">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Petugas Aktif</p>
                    <p class="sa-mono mt-1 text-lg font-extrabold text-gray-900" x-text="data.capacity.petugas_aktif"></p>
                </div>
                <div class="rounded-xl border border-[#e3ece7] bg-white px-3.5 py-3">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Mahasiswa</p>
                    <p class="sa-mono mt-1 text-lg font-extrabold text-[#2563eb]" x-text="data.capacity.mahasiswa_aktif"></p>
                </div>
                <div class="rounded-xl border border-[#e3ece7] bg-white px-3.5 py-3">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Pedoman AI</p>
                    <div class="mt-1 flex items-baseline gap-1.5">
                        <p class="sa-mono text-lg font-extrabold text-[#8a651a]" x-text="data.capacity.pedoman_aktif"></p>
                        <span class="text-[10px] text-gray-400" x-text="'(' + data.capacity.pedoman_terkunci + ' kunci)'"></span>
                    </div>
                </div>
            </div>

            {{-- Jejak Audit Terbaru --}}
            <div class="flex-1 divide-y divide-gray-100 px-5 py-1.5">
                <template x-if="data.recent_audits.length === 0">
                    <p class="py-8 text-center text-xs text-gray-400">Belum ada catatan aktivitas terekam.</p>
                </template>

                <template x-for="(log, idx) in data.recent_audits" :key="idx">
                    <div class="flex items-start justify-between gap-3 py-3 text-xs">
                        <div class="flex min-w-0 items-start gap-2.5">
                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-[#1a6b3c]"></span>
                            <div class="min-w-0">
                                <p class="font-semibold text-gray-800" x-text="log.action_label"></p>
                                <p class="mt-0.5 truncate text-[11px] text-gray-400">
                                    <span class="font-medium text-gray-600" x-text="log.actor_name"></span>
                                    &middot;
                                    <span x-text="log.unit_label"></span>
                                </p>
                            </div>
                        </div>
                        <span class="sa-mono shrink-0 text-[10px] text-gray-400" x-text="log.time_label"></span>
                    </div>
                </template>
            </div>
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.49.2/dist/apexcharts.min.js"></script>
<script>
    function superAdminOverview(initialData, dataUrl) {
        return {
            data: initialData,
            preset: initialData?.period?.preset || 'all',
            loading: false,
            chartsReady: false,
            trendChart: null,
            categoryChart: null,

            periodOptions: [
                { key: 'all', label: 'Semua' },
                { key: '30d', label: '30 Hari' },
                { key: 'this_month', label: 'Bulan Ini' },
                { key: '6m', label: '6 Bulan' },
                { key: 'this_year', label: 'Tahun Ini' },
            ],

            init() {
                if (this.chartsReady) return;
                this.chartsReady = true;

                this.$nextTick(() => {
                    this.renderCharts();
                });
            },

            selectPeriod(key) {
                if (this.preset === key || this.loading) return;
                this.preset = key;
                this.changePeriod();
            },

            async changePeriod() {
                if (this.loading) return;
                this.loading = true;

                try {
                    const url = dataUrl + '?preset=' + encodeURIComponent(this.preset);
                    const response = await fetch(url, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (response.ok) {
                        this.data = await response.json();
                        this.updateCharts();
                    }
                } finally {
                    this.loading = false;
                }
            },

            rankedCategories() {
                const list = [...(this.data?.category_leaderboard || [])];
                return list.sort((a, b) => {
                    if (b.completion_rate !== a.completion_rate) {
                        return b.completion_rate - a.completion_rate;
                    }
                    return b.total - a.total;
                });
            },

            ratioPct(part, total) {
                if (!total || total <= 0) return 0;
                return Math.round((part / total) * 100);
            },

            scoreTier(cat) {
                if (!cat || cat.valid === 0) {
                    return {
                        label: 'Belum Ada Data',
                        stroke: '#94a3b8',
                        textClass: 'text-gray-500',
                        badgeClass: 'border-gray-200 bg-gray-100 text-gray-600',
                    };
                }
                const rate = Number(cat.completion_rate || 0);
                if (rate >= 75) {
                    return {
                        label: 'Optimal',
                        stroke: '#1a6b3c',
                        textClass: 'text-[#1a6b3c]',
                        badgeClass: 'border-[#c3e6d1] bg-[#e8f5ee] text-[#145931]',
                    };
                }
                if (rate >= 50) {
                    return {
                        label: 'Cukup Baik',
                        stroke: '#2563eb',
                        textClass: 'text-[#2563eb]',
                        badgeClass: 'border-blue-200 bg-blue-50 text-blue-700',
                    };
                }
                return {
                    label: 'Perlu Perhatian',
                    stroke: '#d97706',
                    textClass: 'text-amber-700',
                    badgeClass: 'border-amber-200 bg-amber-50 text-amber-800',
                };
            },

            destroyCharts() {
                if (this.trendChart) {
                    this.trendChart.destroy();
                    this.trendChart = null;
                }
                if (this.categoryChart) {
                    this.categoryChart.destroy();
                    this.categoryChart = null;
                }
            },

            renderCharts() {
                if (typeof ApexCharts === 'undefined') return;
                if (!this.$refs.trendChartEl || !this.$refs.categoryChartEl) return;

                this.destroyCharts();
                this.$refs.trendChartEl.innerHTML = '';
                this.$refs.categoryChartEl.innerHTML = '';

                const trend = this.data.charts.monthly_trend;
                const cat = this.data.charts.category_comparison;

                // 1. GRAFIK TUNGGAL TREN (BIRU MASUK VS HIJAU SILAPMA SELESAI)
                this.trendChart = new ApexCharts(this.$refs.trendChartEl, {
                    chart: {
                        type: 'area',
                        height: 290,
                        fontFamily: 'Plus Jakarta Sans, system-ui, sans-serif',
                        toolbar: { show: false },
                        zoom: { enabled: false },
                        animations: {
                            enabled: true,
                            easing: 'easeinout',
                            speed: 550,
                        },
                    },
                    series: [
                        { name: 'Pengaduan Masuk', data: trend.masuk },
                        { name: 'Pengaduan Selesai', data: trend.selesai },
                    ],
                    colors: ['#2563eb', '#1a6b3c'],
                    stroke: {
                        curve: 'smooth',
                        width: [3, 3],
                    },
                    fill: {
                        type: 'gradient',
                        gradient: {
                            shadeIntensity: 1,
                            opacityFrom: 0.22,
                            opacityTo: 0.02,
                            stops: [0, 95, 100],
                        },
                    },
                    markers: {
                        size: 5,
                        strokeWidth: 2,
                        strokeColors: '#ffffff',
                        hover: { size: 7 },
                    },
                    dataLabels: { enabled: false },
                    legend: { show: false },
                    grid: {
                        borderColor: '#edf3ef',
                        strokeDashArray: 4,
                    },
                    xaxis: {
                        categories: trend.labels,
                        axisBorder: { show: false },
                        axisTicks: { show: false },
                        labels: { style: { colors: '#64748b', fontSize: '11px', fontWeight: 600 } },
                    },
                    yaxis: {
                        min: 0,
                        forceNiceScale: true,
                        labels: {
                            style: { colors: '#64748b', fontSize: '11px' },
                            formatter: (val) => Math.round(val),
                        },
                    },
                    tooltip: {
                        shared: true,
                        intersect: false,
                        y: {
                            formatter: (val) => val + ' pengaduan',
                        },
                    },
                });
                this.trendChart.render();

                // 2. GRAFIK TUNGGAL DISTRIBUSI LINTAS BIDANG
                this.categoryChart = new ApexCharts(this.$refs.categoryChartEl, {
                    chart: {
                        type: 'bar',
                        height: 290,
                        stacked: true,
                        fontFamily: 'Plus Jakarta Sans, system-ui, sans-serif',
                        toolbar: { show: false },
                        animations: {
                            enabled: true,
                            easing: 'easeinout',
                            speed: 550,
                        },
                    },
                    series: [
                        { name: 'Selesai', data: cat.selesai },
                        { name: 'Belum Selesai', data: cat.belum_selesai },
                        { name: 'Tidak Valid', data: cat.tidak_valid },
                    ],
                    colors: ['#1a6b3c', '#f59e0b', '#e11d48'],
                    plotOptions: {
                        bar: {
                            horizontal: true,
                            barHeight: '50%',
                            borderRadius: 5,
                        },
                    },
                    dataLabels: {
                        enabled: true,
                        style: {
                            fontSize: '10px',
                            fontWeight: 700,
                            colors: ['#ffffff'],
                        },
                        formatter: (val) => (val > 0 ? val : ''),
                    },
                    legend: {
                        position: 'bottom',
                        fontSize: '11px',
                        fontWeight: 600,
                        labels: { colors: '#475569' },
                        markers: { radius: 99 },
                    },
                    grid: {
                        borderColor: '#edf3ef',
                        strokeDashArray: 4,
                    },
                    xaxis: {
                        categories: cat.labels.length ? cat.labels : ['Belum ada bidang'],
                        labels: {
                            style: { colors: '#64748b', fontSize: '11px' },
                            formatter: (val) => Math.round(val),
                        },
                    },
                    yaxis: {
                        labels: {
                            style: { colors: '#0f172a', fontSize: '11px', fontWeight: 600 },
                            maxWidth: 135,
                        },
                    },
                    tooltip: {
                        y: {
                            formatter: (val) => val + ' pengaduan',
                        },
                    },
                });
                this.categoryChart.render();
            },

            updateCharts() {
                if (this.trendChart) {
                    const trend = this.data.charts.monthly_trend;
                    this.trendChart.updateOptions({
                        xaxis: { categories: trend.labels },
                    });
                    this.trendChart.updateSeries([
                        { name: 'Pengaduan Masuk', data: trend.masuk },
                        { name: 'Pengaduan Selesai', data: trend.selesai },
                    ]);
                }

                if (this.categoryChart) {
                    const cat = this.data.charts.category_comparison;
                    this.categoryChart.updateOptions({
                        xaxis: { categories: cat.labels.length ? cat.labels : ['Belum ada bidang'] },
                    });
                    this.categoryChart.updateSeries([
                        { name: 'Selesai', data: cat.selesai },
                        { name: 'Belum Selesai', data: cat.belum_selesai },
                        { name: 'Tidak Valid', data: cat.tidak_valid },
                    ]);
                }
            },
        };
    }
</script>
@endpush