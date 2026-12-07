@extends('layouts.super-admin', [
    'title' => 'Konsultasi AI & Audit',
    'activeMenu' => 'laporan-ai',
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
    x-data="superAdminReportAi(
        @js($initialPayload),
        @js(route('super_admin.reports.ai.data')),
        @js(route('super_admin.reports.summary', ['type' => 'ai']))
    )"
    class="min-w-0 space-y-6"
>
    {{-- =====================================================================
         1. HEADER + TOMBOL RINGKASAN AI (MODAL SPLIT LAYOUT KANAN)
         ===================================================================== --}}
    <div class="sa-enter flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                    Pusat Laporan Konsolidasi &middot; SILAPMA
                </p>
                <span class="rounded-full border border-[#c3e6d1] bg-[#f4faf6] px-2.5 py-0.5 text-[10px] font-semibold text-[#1a6b3c]">
                    100% Anonim
                </span>
            </div>
            <h1 class="brand mt-1 text-2xl font-bold tracking-tight text-gray-900 sm:text-[28px]">
                Laporan Konsultasi AI &amp; Audit Sistem
            </h1>
            <p class="mt-1 max-w-2xl text-sm text-gray-500">
                Pantau efektivitas Asisten AI, kesiapan rujukan pedoman &amp; FAQ per bidang, riwayat konsultasi chatbot, serta rekap aktivitas audit sistem.
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2.5">
            <span x-show="loading" x-cloak class="inline-flex items-center gap-1.5 rounded-xl bg-[#e8f5ee] px-3 py-2 text-xs font-semibold text-[#1a6b3c]">
                <svg class="sa-spin h-3.5 w-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path></svg>
                <span>Memuat...</span>
            </span>

            @include('super-admin.reports.partials.export-menu', ['reportType' => 'ai'])

            <button
                type="button"
                @click="openAiDrawer()"
                class="officer-submit-btn inline-flex items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold text-white shadow-sm"
            >
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                </svg>
                <span>Ringkasan AI</span>
            </button>
        </div>
    </div>

    {{-- =====================================================================
         2. 4 KARTU STATISTIK UTAMA (DI ATAS FILTER)
         ===================================================================== --}}
    <div class="sa-enter sa-delay-1 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="officer-surface sa-card-hover relative overflow-hidden p-5">
            <span class="absolute inset-y-0 left-0 w-1 bg-[#2563eb]"></span>
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-gray-400">Interaksi Chatbot AI</p>
            <p class="brand mt-1.5 text-[28px] font-bold leading-none tabular-nums text-gray-900" x-text="data.kpis.ai_total_turns"></p>
            <p class="mt-2 text-xs text-gray-500">
                <strong class="text-[#1a6b3c]" x-text="data.kpis.ai_tuntas_count"></strong> tuntas &middot;
                <span x-text="data.kpis.ai_escalated_count + ' eskalasi'"></span>
            </p>
        </div>

        <div class="officer-surface sa-card-hover relative overflow-hidden p-5">
            <span class="absolute inset-y-0 left-0 w-1 bg-[#1a6b3c]"></span>
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-gray-400">Tuntas di Chatbot</p>
            <p class="brand mt-1.5 text-[28px] font-bold leading-none tabular-nums text-[#1a6b3c]" x-text="data.kpis.ai_tuntas_rate + '%'"></p>
            <p class="mt-2 text-xs text-gray-500">Pertanyaan selesai tanpa melapor</p>
        </div>

        <div class="officer-surface sa-card-hover relative overflow-hidden p-5">
            <span class="absolute inset-y-0 left-0 w-1 bg-[#c89b3c]"></span>
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-gray-400">Rujukan AI &amp; FAQ Aktif</p>
            <p class="brand mt-1.5 text-[28px] font-bold leading-none tabular-nums text-[#8a651a]" x-text="data.kpis.kb_aktif + data.kpis.faq_aktif"></p>
            <p class="mt-2 text-xs text-gray-500">
                <strong class="text-gray-700" x-text="data.kpis.kb_aktif"></strong> KB (<span x-text="data.kpis.kb_terkunci + ' kunci'"></span>) &middot;
                <strong class="text-gray-700" x-text="data.kpis.faq_aktif"></strong> FAQ
            </p>
        </div>

        <div class="officer-surface sa-card-hover relative overflow-hidden p-5">
            <span class="absolute inset-y-0 left-0 w-1 bg-sky-600"></span>
            <p class="text-[11px] font-bold uppercase tracking-[0.12em] text-gray-400">Aktivitas Audit Sistem</p>
            <p class="brand mt-1.5 text-[28px] font-bold leading-none tabular-nums text-sky-700" x-text="data.kpis.audit_total"></p>
            <p class="mt-2 text-xs text-gray-500" x-text="'Terekam (' + data.period.label + ')'"></p>
        </div>
    </div>

    {{-- =====================================================================
         3. KARTU FILTER GABUNGAN (PERIODE & TANGGAL KUSTOM)
         ===================================================================== --}}
    <div class="sa-enter sa-delay-2 officer-surface p-4 sm:p-5">
        <div class="grid gap-3.5 sm:grid-cols-3">
            <div>
                <label for="rp_ai_preset" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">Periode</label>
                <select id="rp_ai_preset" x-model="preset" @change="onPresetChange()" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                    <option value="all">Semua Periode</option>
                    <option value="30d">30 Hari Terakhir</option>
                    <option value="this_month">Bulan Ini</option>
                    <option value="6m">6 Bulan Terakhir</option>
                    <option value="this_year">Tahun Ini</option>
                    <option value="custom">Rentang Kustom</option>
                </select>
            </div>
            <div>
                <label for="rp_ai_start" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">Dari Tanggal</label>
                <input id="rp_ai_start" type="date" x-model="startDate" @change="onDateChange()" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
            </div>
            <div>
                <label for="rp_ai_end" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">Sampai Tanggal</label>
                <input id="rp_ai_end" type="date" x-model="endDate" @change="onDateChange()" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-3 text-xs">
            <p class="text-gray-500">
                Cakupan aktif: <strong class="text-gray-800" x-text="data.period.label"></strong>
                &middot; Pembaruan <span class="sa-mono text-gray-500" x-text="data.generated_at_label"></span>
            </p>
            <button
                type="button"
                x-show="hasActiveFilters()"
                @click="resetFilters()"
                class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 font-semibold text-gray-600 transition hover:bg-gray-50 hover:text-gray-900"
            >
                Reset Filter
            </button>
        </div>
    </div>

    {{-- =====================================================================
         4. KIRI: EFEKTIVITAS CHATBOT AI | KANAN: GRAFIK KESIAPAN KB & FAQ PER CAKUPAN
         ===================================================================== --}}
    <div class="sa-enter sa-delay-3 grid gap-6 lg:grid-cols-12">
        {{-- Kiri (5 Kolom): Efektivitas Penyelesaian di Chatbot AI --}}
        <section class="officer-surface flex flex-col justify-between p-5 sm:p-6 lg:col-span-5">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#1a6b3c]">Kinerja Layanan Mandiri</p>
                <h2 class="brand mt-1 text-base font-bold text-gray-900">Efektivitas Penyelesaian di Chatbot AI</h2>
                <p class="mt-0.5 text-xs text-gray-500">
                    Perbandingan pertanyaan mahasiswa yang langsung tuntas dijawab AI terhadap interaksi yang diarahkan menjadi pengaduan resmi.
                </p>

                <div class="mt-5 rounded-2xl border border-[#dceae1] bg-[#f8fbf9] p-4">
                    <div class="flex items-baseline justify-between gap-2 text-xs">
                        <span class="font-bold text-[#1a6b3c]">Tuntas Mandiri di Chatbot</span>
                        <span class="sa-mono text-base font-extrabold text-[#1a6b3c]" x-text="data.kpis.ai_tuntas_rate + '%'"></span>
                    </div>

                    <div class="mt-2.5 flex h-3 w-full overflow-hidden rounded-full bg-[#e3ede7]">
                        <div
                            class="h-full bg-[#1a6b3c] transition-all duration-500"
                            :style="'width:' + Math.min(100, Math.max(0, data.kpis.ai_tuntas_rate)) + '%'"
                        ></div>
                        <div
                            class="h-full bg-amber-500 transition-all duration-500"
                            :style="'width:' + Math.min(100, Math.max(0, data.kpis.ai_escalated_rate)) + '%'"
                        ></div>
                    </div>

                    <div class="mt-3.5 grid grid-cols-3 gap-2 text-center text-xs">
                        <div class="rounded-xl border border-[#d6e8dd] bg-white px-2 py-2.5">
                            <p class="text-[10px] font-bold uppercase text-gray-400">Tuntas AI</p>
                            <p class="sa-mono mt-0.5 text-base font-extrabold text-[#1a6b3c]" x-text="data.kpis.ai_tuntas_count"></p>
                        </div>
                        <div class="rounded-xl border border-amber-200/80 bg-white px-2 py-2.5">
                            <p class="text-[10px] font-bold uppercase text-gray-400">Eskalasi</p>
                            <p class="sa-mono mt-0.5 text-base font-extrabold text-amber-700" x-text="data.kpis.ai_escalated_count"></p>
                        </div>
                        <div class="rounded-xl border border-blue-200/70 bg-white px-2 py-2.5">
                            <p class="text-[10px] font-bold uppercase text-gray-400">Aduan Masuk</p>
                            <p class="sa-mono mt-0.5 text-base font-extrabold text-[#2563eb]" x-text="data.kpis.complaints_in_period"></p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-gray-100 bg-[#fafcfa] px-4 py-3 text-xs">
                <span class="text-gray-600">
                    Kesiapan cakupan:
                    <strong class="text-[#1a6b3c]" x-text="data.kpis.optimal_scopes + ' optimal'"></strong> &middot;
                    <strong :class="data.kpis.needs_work_scopes > 0 ? 'text-amber-700' : 'text-gray-500'" x-text="data.kpis.needs_work_scopes + ' perlu pengayaan'"></strong>
                </span>
                <a href="{{ route('super_admin.knowledge.index') }}" class="font-semibold text-[#1a6b3c] hover:underline">Kelola Pedoman &rarr;</a>
            </div>
        </section>

        {{-- Kanan (7 Kolom): Grafik Kesiapan Basis Pengetahuan AI & FAQ per Cakupan --}}
        <section class="officer-surface flex flex-col justify-between overflow-hidden p-5 sm:p-6 lg:col-span-7">
            <div>
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 pb-3.5">
                    <div class="min-w-0">
                        <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#1a6b3c]">Kelengkapan Rujukan AI</p>
                        <h2 class="brand mt-1 text-base font-bold text-gray-900">Kesiapan Basis Pengetahuan AI &amp; FAQ per Cakupan</h2>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-[11px] font-semibold">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-[#c3e6d1] bg-[#e8f5ee] px-2.5 py-0.5 text-[#145931]">
                            <span class="h-2 w-2 rounded-full bg-[#1a6b3c]"></span> Pedoman AI
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-sky-700">
                            <span class="h-2 w-2 rounded-full bg-[#0284c7]"></span> FAQ Aktif
                        </span>
                    </div>
                </div>

                <div class="mt-3 w-full" x-ref="readinessChartEl"></div>
            </div>

            <div class="mt-2 flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 pt-3 text-[11px] text-gray-500">
                <span>Garis putus-putus emas menandai batas minimal <strong class="text-[#8a651a]">4 rujukan aktif</strong> (status Siap Optimal).</span>
                <a href="{{ route('super_admin.faq.index') }}" class="font-semibold text-[#1a6b3c] hover:underline">Kelola FAQ &rarr;</a>
            </div>
        </section>
    </div>

    {{-- =====================================================================
         5. TABEL BARU: RIWAYAT CHAT KONSULTASI AI (LINTAS BIDANG & ANONIM)
         ===================================================================== --}}
    <section class="sa-enter sa-delay-4 officer-surface overflow-hidden">
        <div class="border-b border-gray-100 px-5 py-4">
            <div class="flex flex-col justify-between gap-3 lg:flex-row lg:items-center">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="brand text-base font-bold text-gray-900">Riwayat Chat Konsultasi AI</h2>
                        <span class="rounded-full border border-[#c3e6d1] bg-[#f4faf6] px-2.5 py-0.5 text-[11px] font-semibold text-[#1a6b3c]" x-text="filteredChatHistory().length + ' interaksi'"></span>
                    </div>
                    <p class="mt-0.5 text-xs text-gray-400">
                        Rekaman pertanyaan mahasiswa dengan Asisten AI dari seluruh bidang layanan (identitas pelapor disensor otomatis).
                    </p>
                </div>

                {{-- Filter Cepat Khusus Tabel Riwayat Chat --}}
                <div class="flex flex-wrap items-center gap-2">
                    <div class="relative w-full sm:w-56">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex w-9 items-center justify-center text-gray-400">
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" /></svg>
                        </span>
                        <input
                            type="text"
                            x-model="chatSearch"
                            @input="chatPage = 1"
                            placeholder="Cari pertanyaan / jawaban..."
                            class="officer-field w-full rounded-xl py-1.5 pl-8 pr-3 text-xs placeholder:text-gray-400"
                        >
                    </div>

                    <select x-model="chatBidangFilter" @change="chatPage = 1" class="officer-field rounded-xl px-3 py-1.5 text-xs">
                        <option value="">Semua Bidang</option>
                        <template x-for="b in (data.chat_bidang_options || [])" :key="b">
                            <option :value="b" x-text="b"></option>
                        </template>
                    </select>

                    <select x-model="chatStatusFilter" @change="chatPage = 1" class="officer-field rounded-xl px-3 py-1.5 text-xs">
                        <option value="">Semua Status</option>
                        <option value="tuntas">Tuntas di Chatbot</option>
                        <option value="escalated">Eskalasi Aduan</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px] border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-gray-100 bg-[#f8faf9] text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                        <th class="w-36 px-5 py-3">Waktu &amp; Sesi</th>
                        <th class="px-4 py-3">Pertanyaan Mahasiswa &amp; Ringkasan Balasan AI</th>
                        <th class="w-40 px-4 py-3 text-center">Bidang / Topik</th>
                        <th class="w-36 px-4 py-3 text-center">Status</th>
                        <th class="w-28 px-5 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="row in paginatedChatHistory()" :key="row.id">
                        <tr class="transition hover:bg-[#fafcfb]">
                            <td class="px-5 py-3.5 align-top">
                                <p class="font-semibold text-gray-800" x-text="row.tanggal_label"></p>
                                <p class="sa-mono mt-0.5 text-[11px] text-gray-500" x-text="row.waktu_label"></p>
                                <span class="sa-mono mt-1 inline-block rounded bg-gray-100 px-1.5 py-0.5 text-[10px] font-semibold text-gray-500" x-text="'Sesi ' + row.session_code"></span>
                            </td>

                            <td class="px-4 py-3.5 align-top">
                                <button
                                    type="button"
                                    @click="openChatModal(row)"
                                    class="block text-left text-sm font-bold leading-snug text-gray-900 transition hover:text-[#1a6b3c]"
                                    x-text="row.pertanyaan_ringkas"
                                ></button>
                                <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-gray-500" x-text="row.jawaban_ringkas"></p>
                                <div x-show="(row.citations || []).length > 0" class="mt-1.5 flex flex-wrap items-center gap-1">
                                    <span class="text-[10px] font-semibold text-gray-400">Rujukan:</span>
                                    <template x-for="(cit, cIdx) in (row.citations || []).slice(0, 3)" :key="cIdx">
                                        <span class="sa-mono rounded border border-[#c3e6d1] bg-[#f4faf6] px-1.5 py-0.5 text-[10px] font-semibold text-[#1a6b3c]" x-text="cit"></span>
                                    </template>
                                </div>
                            </td>

                            <td class="px-4 py-3.5 text-center align-middle">
                                <span
                                    :class="row.bidang === 'Umum / Global'
                                        ? 'border-[#e6d7b1] bg-[#fcf8ee] text-[#8a651a]'
                                        : 'border-gray-200 bg-gray-100/90 text-gray-700'"
                                    class="inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                    x-text="row.bidang"
                                ></span>
                            </td>

                            <td class="px-4 py-3.5 text-center align-middle">
                                <span
                                    :class="row.is_escalated
                                        ? 'border-amber-200 bg-amber-50 text-amber-800'
                                        : 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]'"
                                    class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-[11px] font-semibold"
                                >
                                    <span :class="row.is_escalated ? 'bg-amber-500' : 'bg-[#1a6b3c]'" class="h-1.5 w-1.5 rounded-full"></span>
                                    <span x-text="row.status_label"></span>
                                </span>
                            </td>

                            <td class="px-5 py-3.5 text-center align-middle">
                                <button
                                    type="button"
                                    @click="openChatModal(row)"
                                    class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                                >
                                    Lihat Chat
                                </button>
                            </td>
                        </tr>
                    </template>

                    <template x-if="filteredChatHistory().length === 0">
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-gray-400">
                                Belum ada riwayat percakapan konsultasi AI yang cocok dengan filter ini.
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- Paginasi Ringkas Riwayat Chat --}}
        <div
            x-show="chatTotalPages() > 1"
            x-cloak
            class="flex items-center justify-between border-t border-gray-100 bg-[#f8faf9] px-5 py-3 text-xs text-gray-500"
        >
            <span>
                Halaman <strong class="sa-mono text-gray-900" x-text="chatPage"></strong> dari
                <strong class="sa-mono text-gray-900" x-text="chatTotalPages()"></strong>
            </span>
            <div class="flex items-center gap-1.5">
                <button
                    type="button"
                    @click="if (chatPage > 1) chatPage--"
                    :disabled="chatPage <= 1"
                    class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 font-semibold text-gray-700 hover:bg-gray-50 disabled:opacity-40"
                >&larr; Sebelumnya</button>
                <button
                    type="button"
                    @click="if (chatPage < chatTotalPages()) chatPage++"
                    :disabled="chatPage >= chatTotalPages()"
                    class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 font-semibold text-gray-700 hover:bg-gray-50 disabled:opacity-40"
                >Berikutnya &rarr;</button>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         6. TABEL JENIS AKTIVITAS AUDIT TERBANYAK
         ===================================================================== --}}
    <section class="sa-enter sa-delay-4 officer-surface overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 px-5 py-4">
            <div>
                <h2 class="brand text-base font-bold text-gray-900">Jenis Aktivitas Audit Terbanyak</h2>
                <p class="mt-0.5 text-xs text-gray-400">Daftar aksi sistem yang paling sering terekam pada periode terpilih.</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-bold text-gray-600" x-text="data.top_audit_actions.length + ' jenis aksi'"></span>
                <a href="{{ route('super_admin.audit.index') }}" class="text-xs font-semibold text-[#1a6b3c] hover:underline">Log Lengkap &rarr;</a>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] border-collapse text-left text-xs">
                <thead>
                    <tr class="border-b border-gray-100 bg-[#f8faf9] text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                        <th class="px-5 py-3">Jenis Aktivitas</th>
                        <th class="w-44 px-4 py-3 text-center">Modul</th>
                        <th class="w-28 px-4 py-3 text-center">Frekuensi</th>
                        <th class="w-44 px-5 py-3 text-center">Proporsi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="(act, idx) in data.top_audit_actions" :key="idx">
                        <tr class="hover:bg-[#fafcfb]">
                            <td class="px-5 py-3 align-middle">
                                <p class="text-sm font-bold text-gray-900" x-text="act.label"></p>
                                <p class="sa-mono text-[10px] text-gray-400" x-text="act.action"></p>
                            </td>
                            <td class="px-4 py-3 text-center align-middle">
                                <span class="inline-flex rounded-full border border-gray-200 bg-gray-100 px-2.5 py-0.5 text-[11px] font-semibold text-gray-700" x-text="act.module"></span>
                            </td>
                            <td class="sa-mono px-4 py-3 text-center align-middle text-sm font-bold text-[#1a6b3c]" x-text="act.count + 'x'"></td>
                            <td class="px-5 py-3 text-center align-middle">
                                <div class="flex items-center justify-center gap-2">
                                    <div class="h-1.5 w-20 overflow-hidden rounded-full bg-[#e8f2ec]">
                                        <div class="h-full rounded-full bg-[#1a6b3c]" :style="'width:' + Math.min(100, Math.max(4, act.share_pct)) + '%'"></div>
                                    </div>
                                    <span class="sa-mono w-10 text-right text-xs font-semibold text-gray-600" x-text="act.share_pct + '%'"></span>
                                </div>
                            </td>
                        </tr>
                    </template>

                    <template x-if="data.top_audit_actions.length === 0">
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-gray-400">Belum ada catatan audit pada periode ini.</td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </section>

    {{-- =====================================================================
         7. MODAL DETAIL PERCAKAPAN CHATBOT (ANONIM)
         ===================================================================== --}}
    <template x-teleport="body">
        <div
            x-show="chatModal"
            x-transition.opacity
            x-cloak
            @keydown.escape.window="if (chatModal) closeChatModal()"
            class="fixed inset-0 z-[95] !m-0 flex items-center justify-center bg-[#0d2318]/55 p-3 backdrop-blur-[2px] sm:p-5"
            role="dialog"
            aria-modal="true"
            aria-label="Detail Riwayat Chat Konsultasi AI"
        >
            <div @click.outside="closeChatModal()" class="sa-modal-panel flex max-h-[90dvh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
                <div class="flex shrink-0 items-start justify-between gap-4 border-b border-gray-100 bg-[#f8fbf9] px-5 py-4 sm:px-6">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="sa-mono rounded-md bg-gray-100 px-2 py-0.5 text-[11px] font-bold text-gray-600" x-text="'Sesi ' + (chatModal?.session_code || '')"></span>
                            <span class="rounded-full border border-gray-200 bg-white px-2.5 py-0.5 text-[11px] font-semibold text-gray-700" x-text="chatModal?.bidang"></span>
                            <span
                                :class="chatModal?.is_escalated ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]'"
                                class="rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                x-text="chatModal?.status_label"
                            ></span>
                        </div>
                        <h3 class="brand mt-1.5 text-base font-bold text-gray-900">Detail Interaksi Konsultasi AI (Anonim)</h3>
                        <p class="mt-0.5 text-xs text-gray-500">
                            <span x-text="chatModal?.tanggal_label"></span> &middot;
                            <span class="sa-mono" x-text="chatModal?.waktu_label"></span> &middot;
                            Model: <strong class="text-gray-700" x-text="chatModal?.model_used"></strong>
                        </p>
                    </div>
                    <button type="button" @click="closeChatModal()" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700">&times;</button>
                </div>

                <div class="flex-1 space-y-4 overflow-y-auto bg-[#f4f7f5] p-5 sm:p-6">
                    {{-- Gelembung Pertanyaan Mahasiswa (Anonim) --}}
                    <div class="flex justify-end">
                        <div class="max-w-[88%] rounded-2xl rounded-tr-sm bg-[#1a6b3c] px-4 py-3 text-white shadow-2xs">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-100/90">Mahasiswa (Anonim)</p>
                            <p class="mt-1 whitespace-pre-line text-sm leading-relaxed" x-text="chatModal?.pertanyaan"></p>
                        </div>
                    </div>

                    {{-- Gelembung Balasan Asisten AI --}}
                    <div class="flex justify-start">
                        <div class="max-w-[92%] rounded-2xl rounded-tl-sm border border-[#d6e7dd] bg-white px-4 py-3.5 shadow-2xs">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-[#1a6b3c]">Balasan Asisten AI SILAPMA</p>
                            <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-gray-800" x-text="chatModal?.jawaban"></p>

                            <template x-if="(chatModal?.citations || []).length > 0">
                                <div class="mt-3 flex flex-wrap items-center gap-1.5 border-t border-gray-100 pt-2.5">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400">Sitasi Pedoman:</span>
                                    <template x-for="(cit, idx) in (chatModal?.citations || [])" :key="idx">
                                        <span class="sa-mono rounded-md border border-[#c3e6d1] bg-[#f4faf6] px-2 py-0.5 text-[10px] font-bold text-[#1a6b3c]" x-text="cit"></span>
                                    </template>
                                </div>
                            </template>

                            <template x-if="chatModal?.suggested_title">
                                <div class="mt-3 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                                    <strong>Saran Eskalasi Pengaduan:</strong> <span x-text="chatModal.suggested_title"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                <div class="flex shrink-0 items-center justify-end border-t border-gray-100 bg-white px-5 py-3.5 sm:px-6">
                    <button type="button" @click="closeChatModal()" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50">Tutup</button>
                </div>
            </div>
        </div>
    </template>

    {{-- MODAL SPLIT LAYOUT KANAN: RINGKASAN EKSEKUTIF AI --}}
    @include('super-admin.reports.partials.ai-summary-drawer', ['reportTitle' => 'Konsultasi AI & Audit Sistem'])
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/apexcharts@3.49.2/dist/apexcharts.min.js"></script>
<script>
    function superAdminReportAi(initialPayload, dataUrl, summaryUrl) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token());

        return {
            data: initialPayload,
            loading: false,
            chartReady: false,
            readinessChart: null,

            preset: initialPayload?.period?.preset || 'all',
            startDate: initialPayload?.period?.start_date || '',
            endDate: initialPayload?.period?.end_date || '',

            // Filter & Paginasi Tabel Riwayat Chat
            chatSearch: '',
            chatBidangFilter: '',
            chatStatusFilter: '',
            chatPage: 1,
            chatPerPage: 10,
            chatModal: null,

            // Modal Split Layout Ringkasan AI
            aiDrawerOpen: false,
            aiLoading: false,
            aiError: '',
            aiCopied: false,
            aiSummary: { paragraphs: [], report_highlights: [], recommendations: [], source: '', generated_at_label: '', stale: false },

            init() {
                if (this.chartReady) return;
                this.chartReady = true;
                this.$nextTick(() => this.renderReadinessChart());
            },

            syncBodyLock() {
                const locked = Boolean(this.aiDrawerOpen || this.chatModal);
                document.body.classList.toggle('overflow-hidden', locked);
            },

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
                this.preset = (this.startDate || this.endDate) ? 'custom' : 'all';
                this.fetchData();
            },

            hasActiveFilters() {
                return this.preset !== 'all' || this.startDate !== '' || this.endDate !== '';
            },

            resetFilters() {
                this.preset = 'all';
                this.startDate = '';
                this.endDate = '';
                this.fetchData();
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

                    const res = await fetch(dataUrl + '?' + params.toString(), {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    if (res.ok) {
                        this.data = await res.json();
                        this.chatPage = 1;
                        if (this.aiSummary.paragraphs.length > 0) this.aiSummary.stale = true;
                        this.updateReadinessChart();
                    }
                } finally {
                    this.loading = false;
                }
            },

            // =================================================================
            // GRAFIK KESIAPAN BASIS PENGETAHUAN AI & FAQ PER CAKUPAN
            // =================================================================
            renderReadinessChart() {
                if (typeof ApexCharts === 'undefined' || !this.$refs.readinessChartEl) return;
                if (this.readinessChart) {
                    this.readinessChart.destroy();
                    this.readinessChart = null;
                }
                this.$refs.readinessChartEl.innerHTML = '';

                const rd = this.data?.charts?.readiness || { labels: [], kb_aktif: [], faq_aktif: [], kb_terkunci: [], totals: [], statuses: [] };
                const labels = rd.labels.length ? rd.labels : ['Belum ada cakupan'];
                const chartHeight = Math.max(230, labels.length * 46);
                const maxVal = Math.max(5, ...((rd.totals || [0]).map((n) => Number(n) + 1)));

                const self = this;

                this.readinessChart = new ApexCharts(this.$refs.readinessChartEl, {
                    chart: {
                        type: 'bar',
                        stacked: true,
                        height: chartHeight,
                        fontFamily: 'Plus Jakarta Sans, system-ui, sans-serif',
                        toolbar: { show: false },
                    },
                    series: [
                        { name: 'Pedoman AI Aktif', data: rd.kb_aktif.length ? rd.kb_aktif : [0] },
                        { name: 'FAQ Aktif', data: rd.faq_aktif.length ? rd.faq_aktif : [0] },
                    ],
                    colors: ['#1a6b3c', '#0284c7'],
                    plotOptions: {
                        bar: {
                            horizontal: true,
                            barHeight: '56%',
                            borderRadius: 5,
                            borderRadiusApplication: 'end',
                        },
                    },
                    dataLabels: {
                        enabled: true,
                        style: { fontSize: '11px', fontWeight: 700, colors: ['#ffffff'] },
                        formatter: (val) => (val > 0 ? val : ''),
                    },
                    legend: { show: false },
                    grid: {
                        borderColor: '#edf3ef',
                        strokeDashArray: 4,
                        xaxis: { lines: { show: true } },
                        yaxis: { lines: { show: false } },
                    },
                    annotations: {
                        xaxis: [
                            {
                                x: 4,
                                borderColor: '#c89b3c',
                                strokeDashArray: 4,
                                borderWidth: 1.5,
                                label: {
                                    borderColor: '#e6d7b1',
                                    style: {
                                        color: '#8a651a',
                                        background: '#fcf8ee',
                                        fontSize: '10px',
                                        fontWeight: 700,
                                        padding: { left: 6, right: 6, top: 2, bottom: 2 },
                                    },
                                    text: 'Target Optimal (4)',
                                    orientation: 'horizontal',
                                },
                            },
                        ],
                    },
                    xaxis: {
                        categories: labels,
                        min: 0,
                        max: maxVal,
                        tickAmount: Math.min(maxVal, 6),
                        labels: {
                            style: { colors: '#64748b', fontSize: '11px', fontWeight: 600 },
                            formatter: (v) => Math.round(v),
                        },
                    },
                    yaxis: {
                        labels: {
                            style: { colors: '#1e293b', fontSize: '12px', fontWeight: 600 },
                            maxWidth: 165,
                        },
                    },
                    tooltip: {
                        shared: true,
                        intersect: false,
                        custom({ dataPointIndex }) {
                            const cur = self.data?.charts?.readiness;
                            if (!cur || !cur.labels[dataPointIndex]) return '';
                            const name = cur.labels[dataPointIndex];
                            const kb = cur.kb_aktif[dataPointIndex] ?? 0;
                            const locked = cur.kb_terkunci[dataPointIndex] ?? 0;
                            const faq = cur.faq_aktif[dataPointIndex] ?? 0;
                            const total = cur.totals[dataPointIndex] ?? (kb + faq);
                            const status = cur.statuses[dataPointIndex] ?? '';
                            const badgeColor = total >= 4 ? '#1a6b3c' : (total >= 1 ? '#b45309' : '#be123c');

                            return `
                                <div style="padding:10px 12px;font-family:'Plus Jakarta Sans',sans-serif;font-size:12px;min-width:205px;">
                                    <div style="font-weight:700;color:#0f172a;margin-bottom:6px;">${name}</div>
                                    <div style="display:flex;justify-content:space-between;gap:12px;margin-bottom:3px;color:#334155;">
                                        <span>Pedoman AI Aktif</span><strong>${kb} (${locked} terkunci)</strong>
                                    </div>
                                    <div style="display:flex;justify-content:space-between;gap:12px;margin-bottom:6px;color:#334155;">
                                        <span>FAQ Aktif</span><strong>${faq}</strong>
                                    </div>
                                    <div style="display:flex;justify-content:space-between;gap:12px;padding-top:6px;border-top:1px solid #e2e8f0;">
                                        <span style="font-weight:700;">Total: ${total}</span>
                                        <span style="font-weight:700;color:${badgeColor};">${status}</span>
                                    </div>
                                </div>
                            `;
                        },
                    },
                });

                this.readinessChart.render();
            },

            updateReadinessChart() {
                if (!this.readinessChart) {
                    this.renderReadinessChart();
                    return;
                }
                const rd = this.data?.charts?.readiness || { labels: [], kb_aktif: [], faq_aktif: [], totals: [] };
                const maxVal = Math.max(5, ...((rd.totals || [0]).map((n) => Number(n) + 1)));
                this.readinessChart.updateOptions({
                    xaxis: {
                        categories: rd.labels.length ? rd.labels : ['Belum ada cakupan'],
                        max: maxVal,
                    },
                });
                this.readinessChart.updateSeries([
                    { name: 'Pedoman AI Aktif', data: rd.kb_aktif.length ? rd.kb_aktif : [0] },
                    { name: 'FAQ Aktif', data: rd.faq_aktif.length ? rd.faq_aktif : [0] },
                ]);
            },

            // =================================================================
            // FILTER, PAGINASI, & MODAL DETAIL RIWAYAT CHAT
            // =================================================================
            filteredChatHistory() {
                let rows = [...(this.data?.chat_history || [])];

                if (this.chatBidangFilter !== '') {
                    rows = rows.filter((r) => r.bidang === this.chatBidangFilter);
                }
                if (this.chatStatusFilter === 'tuntas') {
                    rows = rows.filter((r) => !r.is_escalated);
                } else if (this.chatStatusFilter === 'escalated') {
                    rows = rows.filter((r) => r.is_escalated);
                }

                const q = this.chatSearch.trim().toLowerCase();
                if (!q) return rows;

                return rows.filter((r) =>
                    (r.pertanyaan || '').toLowerCase().includes(q)
                    || (r.jawaban || '').toLowerCase().includes(q)
                    || (r.bidang || '').toLowerCase().includes(q)
                    || (r.session_code || '').toLowerCase().includes(q)
                );
            },

            chatTotalPages() {
                return Math.max(1, Math.ceil(this.filteredChatHistory().length / this.chatPerPage));
            },

            paginatedChatHistory() {
                const start = (this.chatPage - 1) * this.chatPerPage;
                return this.filteredChatHistory().slice(start, start + this.chatPerPage);
            },

            openChatModal(row) {
                this.chatModal = row;
                this.syncBodyLock();
            },

            closeChatModal() {
                this.chatModal = null;
                this.syncBodyLock();
            },

            // =================================================================
            // MODAL SPLIT LAYOUT KANAN RINGKASAN AI
            // =================================================================
            openAiDrawer() {
                this.aiDrawerOpen = true;
                this.syncBodyLock();
                if (this.aiSummary.paragraphs.length === 0 || this.aiSummary.stale) {
                    this.generateAiSummary(this.aiSummary.stale);
                }
            },

            closeAiDrawer() {
                this.aiDrawerOpen = false;
                this.syncBodyLock();
            },

            async generateAiSummary(forceRefresh = false) {
                if (this.aiLoading) return;
                this.aiLoading = true;
                this.aiError = '';
                try {
                    const res = await fetch(summaryUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            preset: this.preset,
                            start_date: this.preset === 'custom' ? this.startDate : null,
                            end_date: this.preset === 'custom' ? this.endDate : null,
                            force_refresh: forceRefresh,
                        }),
                    });
                    const json = await res.json();
                    if (!res.ok) {
                        this.aiError = json?.message || 'Gagal menyusun Ringkasan Eksekutif AI.';
                        return;
                    }
                    this.aiSummary = {
                        paragraphs: json.paragraphs || [],
                        report_highlights: json.report_highlights || [],
                        recommendations: json.recommendations || [],
                        source: json.source || 'gemini',
                        generated_at_label: json.generated_at_label || '',
                        stale: false,
                    };
                } catch (e) {
                    this.aiError = 'Koneksi terputus saat menyusun ringkasan AI.';
                } finally {
                    this.aiLoading = false;
                }
            },

            async copyAiSummary() {
                if (!this.aiSummary.paragraphs.length) return;
                const lines = [
                    'RINGKASAN EKSEKUTIF — KONSULTASI AI & AUDIT SISTEM (' + this.data.period.label + ')',
                    '',
                    ...this.aiSummary.paragraphs,
                    '',
                    'RANGKUMAN ISI LAPORAN:',
                    ...this.aiSummary.report_highlights.map((h) => '- ' + h),
                    '',
                    'SOLUSI & SARAN UNTUK PIHAK PRODI:',
                    ...this.aiSummary.recommendations.map((r, i) => (i + 1) + '. ' + r),
                ];
                await navigator.clipboard.writeText(lines.join('\n'));
                this.aiCopied = true;
                setTimeout(() => { this.aiCopied = false; }, 2200);
            },
        };
    }
</script>
@endpush