<style>
    @keyframes saAiBlockReveal {
        0% { opacity: 0; transform: translateY(12px); }
        100% { opacity: 1; transform: translateY(0); }
    }
    @keyframes saAiSkelWave {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }
    @keyframes saAiBeam {
        0% { transform: translateX(-100%); }
        60% { transform: translateX(85%); }
        100% { transform: translateX(260%); }
    }

    .sa-backdrop-ease {
        transition-property: opacity !important;
        transition-duration: 280ms !important;
        transition-timing-function: ease !important;
    }
    .sa-drawer-ease {
        transition-property: transform, opacity !important;
        transition-duration: 360ms !important;
        transition-timing-function: cubic-bezier(0.16, 1, 0.3, 1) !important;
    }
    .sa-ai-reveal {
        animation: saAiBlockReveal 420ms cubic-bezier(0.16, 1, 0.3, 1) both !important;
    }
    .sa-ai-reveal-1 { animation-delay: 40ms !important; }
    .sa-ai-reveal-2 { animation-delay: 110ms !important; }
    .sa-ai-reveal-3 { animation-delay: 180ms !important; }
    .sa-ai-reveal-4 { animation-delay: 250ms !important; }

    .sa-ai-skel {
        background: linear-gradient(90deg, #ebf3ee 25%, #d6e9de 50%, #ebf3ee 75%);
        background-size: 200% 100%;
        animation: saAiSkelWave 1.35s ease-in-out infinite !important;
    }
    .sa-ai-beam {
        animation: saAiBeam 1.4s cubic-bezier(0.4, 0, 0.2, 1) infinite !important;
    }
</style>

<template x-teleport="body">
    <div
        x-show="aiDrawerOpen"
        x-cloak
        @keydown.escape.window="if (aiDrawerOpen) closeAiDrawer()"
        class="fixed inset-0 z-[98] !m-0 flex justify-end"
        role="dialog"
        aria-modal="true"
        aria-label="Ringkasan Eksekutif AI"
    >
        {{-- Backdrop Sisi Kiri (Halaman Laporan Tetap Terlihat Samar — Split Layout) --}}
        <div
            x-show="aiDrawerOpen"
            x-transition:enter="sa-backdrop-ease"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="sa-backdrop-ease"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="closeAiDrawer()"
            class="fixed inset-0 bg-[#0d2318]/45 backdrop-blur-[2px]"
        ></div>

        {{-- Panel Split Layout Kanan dengan Animasi Geser Masuk & Keluar --}}
        <aside
            x-show="aiDrawerOpen"
            x-transition:enter="sa-drawer-ease"
            x-transition:enter-start="translate-x-full opacity-80"
            x-transition:enter-end="translate-x-0 opacity-100"
            x-transition:leave="sa-drawer-ease"
            x-transition:leave-start="translate-x-0 opacity-100"
            x-transition:leave-end="translate-x-full opacity-80"
            class="relative z-10 flex h-full w-full max-w-[620px] flex-col border-l border-[#d7e6dd] bg-white shadow-2xl"
        >
            {{-- Bilah Animasi Atas saat Loading --}}
            <div class="h-1.5 w-full shrink-0 overflow-hidden bg-[#e8f5ee]">
                <div x-show="aiLoading" x-cloak class="sa-ai-beam h-full w-2/5 rounded-full bg-gradient-to-r from-[#1a6b3c] via-emerald-400 to-[#1a6b3c]"></div>
                <div x-show="!aiLoading" class="h-full w-full bg-[#1a6b3c]"></div>
            </div>

            {{-- Header Panel --}}
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-gray-100 bg-[#f8fbf9] px-5 py-4 sm:px-6">
                <div class="flex min-w-0 items-start gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#1a6b3c] text-white shadow-2xs">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                        </svg>
                    </span>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#1a6b3c]">Analisis Eksekutif AI</p>
                            <span
                                x-show="aiSummary.paragraphs.length > 0 && !aiLoading"
                                x-cloak
                                :class="aiSummary.source === 'gemini'
                                    ? 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]'
                                    : 'border-[#e6d7b1] bg-[#fcf8ee] text-[#8a651a]'"
                                class="rounded-full border px-2 py-0.5 text-[10px] font-bold"
                                x-text="aiSummary.source === 'gemini' ? 'Gemini AI' : 'Analisis Otomatis'"
                            ></span>
                        </div>
                        <h2 class="brand mt-0.5 text-lg font-bold text-gray-900">{{ $reportTitle ?? 'Ringkasan Laporan' }}</h2>
                        <p class="mt-0.5 text-xs text-gray-500">
                            Periode aktif: <strong class="text-gray-700" x-text="data.period.label"></strong>
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="closeAiDrawer()"
                    class="rounded-xl border border-gray-200 bg-white p-2 text-gray-400 transition hover:border-gray-300 hover:text-gray-700"
                    aria-label="Tutup panel ringkasan AI"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Strip Peringatan Jika Filter Berubah --}}
            <div
                x-show="aiSummary.stale && !aiLoading"
                x-cloak
                class="flex shrink-0 items-center justify-between gap-3 border-b border-amber-200 bg-amber-50 px-5 py-2.5 text-xs text-amber-900 sm:px-6"
            >
                <span>Filter laporan berubah sejak ringkasan terakhir disusun.</span>
                <button
                    type="button"
                    @click="generateAiSummary(true)"
                    class="shrink-0 font-bold text-amber-900 underline hover:opacity-80"
                >
                    Perbarui Sekarang
                </button>
            </div>

            {{-- Body Scrollable --}}
            <div class="flex-1 space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
                {{-- Error --}}
                <div
                    x-show="aiError !== ''"
                    x-cloak
                    role="alert"
                    class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800"
                    x-text="aiError"
                ></div>

                {{-- State Loading (Animasi Shimmer + Status Analisis) --}}
                <div x-show="aiLoading" x-cloak class="space-y-5">
                    <div class="flex items-center gap-3.5 rounded-2xl border border-[#cce5d6] bg-[#f4faf6] p-4">
                        <span class="relative flex h-10 w-10 shrink-0 items-center justify-center">
                            <span class="sa-spin absolute inset-0 rounded-full border-[2.5px] border-[#cde5d7] border-t-[#1a6b3c]"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-[#1a6b3c]"></span>
                        </span>
                        <div class="min-w-0">
                            <p class="brand text-sm font-bold text-[#0f3d23]">Menyusun Ringkasan &amp; Rekomendasi Prodi...</p>
                            <p class="mt-0.5 text-xs text-gray-500">Membaca seluruh angka, detail isi laporan, dan merumuskan tindak lanjut strategis.</p>
                        </div>
                    </div>

                    <div class="space-y-4 rounded-2xl border border-gray-100 bg-white p-4">
                        <div class="sa-ai-skel h-3 w-40 rounded"></div>
                        <div class="space-y-2">
                            <div class="sa-ai-skel h-3.5 w-full rounded"></div>
                            <div class="sa-ai-skel h-3.5 w-11/12 rounded"></div>
                            <div class="sa-ai-skel h-3.5 w-full rounded"></div>
                            <div class="sa-ai-skel h-3.5 w-4/5 rounded"></div>
                        </div>
                        <div class="space-y-2 pt-2">
                            <div class="sa-ai-skel h-3.5 w-full rounded"></div>
                            <div class="sa-ai-skel h-3.5 w-10/12 rounded"></div>
                            <div class="sa-ai-skel h-3.5 w-11/12 rounded"></div>
                            <div class="sa-ai-skel h-3.5 w-3/4 rounded"></div>
                        </div>
                    </div>

                    <div class="space-y-2.5 rounded-2xl border border-gray-100 bg-white p-4">
                        <div class="sa-ai-skel h-3 w-44 rounded"></div>
                        <div class="sa-ai-skel h-3.5 w-full rounded"></div>
                        <div class="sa-ai-skel h-3.5 w-11/12 rounded"></div>
                        <div class="sa-ai-skel h-3.5 w-5/6 rounded"></div>
                    </div>

                    <div class="space-y-2.5 rounded-2xl border border-gray-100 bg-white p-4">
                        <div class="sa-ai-skel h-3 w-48 rounded"></div>
                        <div class="sa-ai-skel h-3.5 w-full rounded"></div>
                        <div class="sa-ai-skel h-3.5 w-10/12 rounded"></div>
                        <div class="sa-ai-skel h-3.5 w-4/5 rounded"></div>
                    </div>
                </div>

                {{-- Hasil Ringkasan AI Lengkap (4 Bagian) --}}
                <div x-show="!aiLoading && aiSummary.paragraphs.length > 0" x-cloak class="space-y-5">

                    {{-- Bagian 1: Ringkasan Umum (Paragraf 1 Panjang) --}}
                    <section class="sa-ai-reveal sa-ai-reveal-1 rounded-2xl border border-[#d6e8dd] bg-[#f8fbf9] p-4 sm:p-5">
                        <div class="mb-2.5 flex items-center gap-2">
                            <span class="sa-mono flex h-5 w-5 items-center justify-center rounded-md bg-[#1a6b3c] text-[10px] font-bold text-white">1</span>
                            <h3 class="text-xs font-bold uppercase tracking-[0.12em] text-[#1a6b3c]">Ringkasan Umum Laporan</h3>
                        </div>
                        <p class="text-justify text-sm leading-relaxed text-gray-800" x-text="aiSummary.paragraphs[0]"></p>
                    </section>

                    {{-- Bagian 2: Penjelasan Detail & Teknis Isi Laporan (Paragraf 2 Panjang) --}}
                    <section class="sa-ai-reveal sa-ai-reveal-2 rounded-2xl border border-gray-200/90 bg-white p-4 shadow-2xs sm:p-5">
                        <div class="mb-2.5 flex items-center gap-2">
                            <span class="sa-mono flex h-5 w-5 items-center justify-center rounded-md bg-[#2563eb] text-[10px] font-bold text-white">2</span>
                            <h3 class="text-xs font-bold uppercase tracking-[0.12em] text-[#1d4ed8]">Analisis Detail &amp; Teknis Isi Laporan</h3>
                        </div>
                        <p class="text-justify text-sm leading-relaxed text-gray-800" x-text="aiSummary.paragraphs[1]"></p>
                    </section>

                    {{-- Bagian 3: Rangkuman Isi Laporan (List) --}}
                    <section class="sa-ai-reveal sa-ai-reveal-3 rounded-2xl border border-gray-200/90 bg-white p-4 shadow-2xs sm:p-5">
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="sa-mono flex h-5 w-5 items-center justify-center rounded-md bg-gray-800 text-[10px] font-bold text-white">3</span>
                                <h3 class="text-xs font-bold uppercase tracking-[0.12em] text-gray-800">Rangkuman Isi Laporan</h3>
                            </div>
                            <span class="sa-mono text-[10px] font-semibold text-gray-400" x-text="aiSummary.report_highlights.length + ' poin'"></span>
                        </div>
                        <ul class="space-y-2.5">
                            <template x-for="(item, idx) in aiSummary.report_highlights" :key="'hl-' + idx">
                                <li class="flex items-start gap-2.5 text-sm leading-relaxed text-gray-700">
                                    <span class="mt-2 h-1.5 w-1.5 shrink-0 rounded-full bg-[#1a6b3c]"></span>
                                    <span x-text="item"></span>
                                </li>
                            </template>
                        </ul>
                    </section>

                    {{-- Bagian 4: Solusi & Saran untuk Pihak Prodi (List) --}}
                    <section class="sa-ai-reveal sa-ai-reveal-4 rounded-2xl border border-[#e6d7b1] bg-[#fdfaf2] p-4 sm:p-5">
                        <div class="mb-3 flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="sa-mono flex h-5 w-5 items-center justify-center rounded-md bg-[#b38322] text-[10px] font-bold text-white">4</span>
                                <h3 class="text-xs font-bold uppercase tracking-[0.12em] text-[#8a651a]">Solusi &amp; Saran untuk Pihak Prodi</h3>
                            </div>
                            <span class="sa-mono text-[10px] font-semibold text-[#8a651a]/75" x-text="aiSummary.recommendations.length + ' tindak lanjut'"></span>
                        </div>
                        <ol class="space-y-2.5">
                            <template x-for="(rec, idx) in aiSummary.recommendations" :key="'rec-' + idx">
                                <li class="flex items-start gap-2.5 text-sm leading-relaxed text-[#4b360c]">
                                    <span class="sa-mono mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border border-[#e2cf9f] bg-white text-[10px] font-bold text-[#8a651a]" x-text="idx + 1"></span>
                                    <span x-text="rec"></span>
                                </li>
                            </template>
                        </ol>
                    </section>

                    <p class="text-right text-[11px] text-gray-400">
                        Disusun pada <strong class="text-gray-600" x-text="aiSummary.generated_at_label"></strong>
                    </p>
                </div>
            </div>

            {{-- Footer Aksi Panel --}}
            <div class="flex shrink-0 flex-wrap items-center justify-between gap-2.5 border-t border-gray-100 bg-white px-5 py-3.5 sm:px-6">
                <button
                    type="button"
                    @click="generateAiSummary(true)"
                    :disabled="aiLoading"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-[#c3e6d1] bg-[#f4faf6] px-3.5 py-2 text-xs font-semibold text-[#1a6b3c] transition hover:bg-[#e8f5ee] disabled:opacity-50"
                >
                    <svg :class="aiLoading ? 'sa-spin' : ''" class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                    <span x-text="aiLoading ? 'Memproses...' : 'Susun Ulang AI'"></span>
                </button>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        x-show="aiSummary.paragraphs.length > 0 && !aiLoading"
                        x-cloak
                        @click="copyAiSummary()"
                        class="inline-flex items-center gap-1.5 rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                    >
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0 0 13.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 0 1-.75.75H9a.75.75 0 0 1-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 0 1-2.25 2.25H6.75A2.25 2.25 0 0 1 4.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 0 1 1.927-.184" />
                        </svg>
                        <span x-text="aiCopied ? 'Tersalin!' : 'Salin Semua'"></span>
                    </button>

                    <button
                        type="button"
                        @click="closeAiDrawer()"
                        class="officer-submit-btn rounded-xl px-4 py-2 text-xs font-semibold text-white"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </aside>
    </div>
</template>