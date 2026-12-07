{{-- =========================================================================
     SLIDE-OVER DRAWER: RINGKASAN EKSEKUTIF AI (REVISI EDITORIAL + ANIMASI HALUS)
     ========================================================================= --}}
<style>
    @keyframes silapmaAiFadeUp {
        0% {
            opacity: 0;
            transform: translateY(14px);
        }
        100% {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes silapmaAiFloat {
        0%, 100% {
            transform: translateY(0);
        }
        50% {
            transform: translateY(-4px);
        }
    }

    @keyframes silapmaAiHalo {
        0% {
            transform: scale(0.92);
            opacity: 0.65;
        }
        70% {
            transform: scale(1.28);
            opacity: 0;
        }
        100% {
            transform: scale(1.28);
            opacity: 0;
        }
    }

    @keyframes silapmaAiShimmer {
        0% {
            transform: translateX(-100%);
        }
        55% {
            transform: translateX(70%);
        }
        100% {
            transform: translateX(260%);
        }
    }

    @keyframes silapmaAiSpin {
        from { transform: rotate(0deg); }
        to { transform: rotate(360deg); }
    }

    .silapma-drawer-backdrop {
        transition: opacity 280ms cubic-bezier(0.16, 1, 0.3, 1) !important;
    }

    .silapma-drawer-panel {
        transition: transform 340ms cubic-bezier(0.16, 1, 0.3, 1), opacity 260ms ease !important;
        will-change: transform;
    }

    .silapma-ai-reveal {
        animation: silapmaAiFadeUp 420ms cubic-bezier(0.16, 1, 0.3, 1) both !important;
    }

    .silapma-ai-delay-1 { animation-delay: 50ms !important; }
    .silapma-ai-delay-2 { animation-delay: 130ms !important; }
    .silapma-ai-delay-3 { animation-delay: 210ms !important; }
    .silapma-ai-delay-4 { animation-delay: 270ms !important; }

    .silapma-ai-spin {
        animation: silapmaAiSpin 0.9s linear infinite !important;
    }

    .silapma-ai-halo {
        animation: silapmaAiHalo 1.9s cubic-bezier(0.16, 1, 0.3, 1) infinite !important;
    }

    .silapma-ai-float {
        animation: silapmaAiFloat 2.8s ease-in-out infinite !important;
    }

    .silapma-ai-shimmer {
        animation: silapmaAiShimmer 1.45s cubic-bezier(0.4, 0, 0.2, 1) infinite !important;
    }

    .silapma-ai-btn-motion {
        transition: transform 180ms cubic-bezier(0.16, 1, 0.3, 1),
                    background-color 180ms ease,
                    border-color 180ms ease,
                    box-shadow 200ms ease !important;
    }

    .silapma-ai-btn-motion:hover:not(:disabled) {
        transform: translateY(-1px);
    }

    .silapma-ai-btn-motion:active:not(:disabled) {
        transform: scale(0.97);
    }
</style>

<template x-teleport="body">
    <div
        x-show="aiDrawerOpen"
        x-cloak
        x-data="{
            genElapsed: 0,
            genTimer: null,
            wasGenerating: false,
            wasOpen: false,
            revealSeq: 0,

            initDrawerFx() {
                this.$watch(() => this.aiDrawerOpen, (open) => {
                    if (open && !this.wasOpen) {
                        this.revealSeq++;
                    }
                    this.wasOpen = open;
                });

                this.$watch(() => Boolean(this.aiLoading[this.activeSummaryType()]), (busy) => {
                    if (busy && !this.wasGenerating) {
                        this.startGenTimer();
                    } else if (!busy && this.wasGenerating) {
                        this.stopGenTimer();
                        this.revealSeq++;
                    }
                    this.wasGenerating = busy;
                });
            },

            startGenTimer() {
                this.stopGenTimer();
                this.genElapsed = 0;
                const started = performance.now();
                this.genTimer = setInterval(() => {
                    this.genElapsed = (performance.now() - started) / 1000;
                }, 100);
            },

            stopGenTimer() {
                if (this.genTimer) {
                    clearInterval(this.genTimer);
                    this.genTimer = null;
                }
            },

            genStepIndex() {
                if (this.genElapsed < 1.5) return 0;
                if (this.genElapsed < 3.1) return 1;
                return 2;
            },

            summaryParagraphs() {
                const raw = String(this.activeSummary()?.ringkasan_umum || '').trim();
                if (!raw) return { first: '', second: '' };

                const blocks = raw
                    .split(/\r?\n\s*\r?\n+/)
                    .map((p) => p.trim())
                    .filter(Boolean);

                if (blocks.length >= 2) {
                    return {
                        first: blocks[0],
                        second: blocks.slice(1).join('\n\n'),
                    };
                }

                return {
                    first: blocks[0] || raw,
                    second: '',
                };
            },

            priorityAccentBorder(prioritas) {
                return {
                    Tinggi: 'border-l-rose-500',
                    Sedang: 'border-l-amber-500',
                    Normal: 'border-l-[#1a6b3c]',
                }[prioritas] || 'border-l-gray-300';
            }
        }"
        x-init="initDrawerFx()"
        @keydown.escape.window="if (aiDrawerOpen && !savingSummaryEdit) closeAiDrawer()"
        class="fixed inset-0 z-[96] !m-0 flex justify-end"
        role="dialog"
        aria-modal="true"
        aria-label="Ringkasan Eksekutif AI"
    >
        {{-- Backdrop Blur Penuh Satu Layar --}}
        <div
            x-show="aiDrawerOpen"
            x-transition:enter="silapma-drawer-backdrop"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="silapma-drawer-backdrop"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="if (!savingSummaryEdit && !aiLoading[activeSummaryType()]) closeAiDrawer()"
            class="fixed inset-0 bg-[#0d2318]/50 backdrop-blur-[2.5px]"
        ></div>

        {{-- Panel Samping Kanan --}}
        <aside
            x-show="aiDrawerOpen"
            x-transition:enter="silapma-drawer-panel"
            x-transition:enter-start="translate-x-full opacity-80"
            x-transition:enter-end="translate-x-0 opacity-100"
            x-transition:leave="silapma-drawer-panel"
            x-transition:leave-start="translate-x-0 opacity-100"
            x-transition:leave-end="translate-x-full opacity-80"
            class="relative z-10 flex h-[100dvh] w-full max-w-2xl flex-col overflow-hidden bg-white shadow-2xl"
        >
            {{-- Garis Aksen Atas & Indikator Progres Shimmer saat AI Berjalan --}}
            <div class="relative h-1.5 w-full shrink-0 overflow-hidden bg-[#e8f5ee]">
                <div
                    x-show="!aiLoading[activeSummaryType()]"
                    class="h-full w-full bg-gradient-to-r from-[#0d2318] via-[#1a6b3c] to-emerald-500"
                ></div>
                <div
                    x-show="aiLoading[activeSummaryType()]"
                    x-cloak
                    class="silapma-ai-shimmer h-full w-2/5 rounded-full bg-gradient-to-r from-[#1a6b3c] via-emerald-400 to-[#1a6b3c]"
                ></div>
            </div>

            {{-- Sticky Editorial Header --}}
            <div class="shrink-0 border-b border-gray-200/80 bg-white px-5 py-4 sm:px-7 sm:py-5">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full border border-[#c3e6d1] bg-[#e8f5ee] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">
                                <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                                </svg>
                                <span>Memo Eksekutif AI</span>
                            </span>

                            <template x-if="activeSummary()?.is_edited">
                                <span class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[10px] font-bold text-amber-800">
                                    Disunting Petugas
                                </span>
                            </template>
                        </div>

                        <h3
                            class="brand mt-2 text-xl font-bold tracking-tight text-[#0d2318]"
                            x-text="activeSummaryType() === 'ai_consultations' ? 'Ringkasan Konsultasi Chatbot' : 'Ringkasan Pengaduan Bidang'"
                        ></h3>

                        <div class="mt-1.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-gray-500">
                            <span class="font-medium text-gray-700" x-text="meta?.period?.label || 'Semua Periode'"></span>
                            <template x-if="activeSummaryType() === 'complaints' && complaintsStatusFilter">
                                <span class="inline-flex items-center gap-2">
                                    <span class="text-gray-300">&middot;</span>
                                    <span class="capitalize" x-text="'Status: ' + complaintsStatusFilter.replace('_', ' ')"></span>
                                </span>
                            </template>
                            <template x-if="activeSummary()">
                                <span class="inline-flex items-center gap-2">
                                    <span class="text-gray-300">&middot;</span>
                                    <span x-text="(activeSummary()?.sample_count ?? 0) + (activeSummaryType() === 'ai_consultations' ? ' percakapan' : 'pengaduan')"></span>
                                </span>
                            </template>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="closeAiDrawer()"
                        :disabled="savingSummaryEdit"
                        class="rounded-xl border border-transparent p-2 text-gray-400 transition hover:border-gray-200 hover:bg-gray-50 hover:text-gray-700 disabled:opacity-40"
                        aria-label="Tutup panel ringkasan AI"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Action Toolbar (Mode Baca) --}}
                <div
                    x-show="activeSummary() && editingSummaryType !== activeSummaryType()"
                    class="mt-4 flex flex-wrap items-center justify-between gap-2.5 rounded-xl border border-[#e3ede7] bg-[#f8fbf9] px-3.5 py-2.5"
                >
                    <div class="flex items-center gap-2 text-[11px] text-gray-500">
                        <span class="h-2 w-2 shrink-0 rounded-full bg-[#1a6b3c]"></span>
                        <span>
                            Disusun <strong class="font-semibold text-gray-700" x-text="activeSummary()?.generated_at_label || '–'"></strong>
                        </span>
                    </div>

                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="startEditSummary(activeSummaryType())"
                            :disabled="aiLoading[activeSummaryType()]"
                            class="silapma-ai-btn-motion inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 hover:border-[#1a6b3c]/45 hover:text-[#1a6b3c] disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
                            </svg>
                            <span>Sunting Redaksi</span>
                        </button>

                        <button
                            type="button"
                            @click="generateAiSummary(activeSummaryType(), true)"
                            :disabled="aiLoading[activeSummaryType()] || !aiConfigured || activeSummaryDataCount() === 0"
                            class="silapma-ai-btn-motion inline-flex items-center gap-1.5 rounded-lg bg-[#1a6b3c] px-3.5 py-1.5 text-xs font-semibold text-white shadow-2xs hover:bg-[#145530] disabled:cursor-not-allowed disabled:opacity-55"
                        >
                            <svg
                                :class="aiLoading[activeSummaryType()] ? 'silapma-ai-spin' : ''"
                                class="h-3.5 w-3.5 shrink-0"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="2.1"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                            </svg>
                            <span x-text="aiLoading[activeSummaryType()] ? 'Memperbarui...' : 'Perbarui AI'"></span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Error Banner AI --}}
            <div
                x-show="aiError[activeSummaryType()] !== ''"
                x-transition
                x-cloak
                class="flex shrink-0 items-start gap-2.5 border-b border-rose-200 bg-rose-50 px-5 py-3 text-xs font-medium text-rose-800 sm:px-7"
                role="alert"
            >
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
                <span class="min-w-0 flex-1" x-text="aiError[activeSummaryType()]"></span>
            </div>

            {{-- Area Konten Scrollable --}}
            <div class="flex-1 overflow-y-auto bg-[#f5f8f6] px-5 py-6 sm:px-7">

                {{-- =============================================================
                     STATE 1: ANIMASI LOADING BERTAHAP (PERBARUI / BUAT RINGKASAN)
                     ============================================================= --}}
                <div
                    x-show="aiLoading[activeSummaryType()]"
                    x-cloak
                    class="silapma-ai-reveal space-y-5"
                >
                    <div class="overflow-hidden rounded-2xl border border-[#c3e6d1] bg-white p-6 shadow-xs">
                        <div class="flex flex-col items-center text-center sm:flex-row sm:items-center sm:text-left sm:gap-5">
                            {{-- Emblem Animasi Dual Ring + Halo --}}
                            <div class="relative flex h-14 w-14 shrink-0 items-center justify-center">
                                <span class="silapma-ai-halo absolute inset-0 rounded-full bg-[#1a6b3c]/20"></span>
                                <span class="silapma-ai-spin absolute inset-0 rounded-full border-[2.5px] border-[#d7ebe0] border-t-[#1a6b3c]"></span>
                                <span class="flex h-10 w-10 items-center justify-center rounded-full bg-[#e8f5ee] text-[#1a6b3c]">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                                    </svg>
                                </span>
                            </div>

                            <div class="mt-4 min-w-0 flex-1 sm:mt-0">
                                <div class="flex flex-wrap items-center justify-center gap-2 sm:justify-between">
                                    <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#1a6b3c]">
                                        Gemini AI Sedang Menganalisis
                                    </p>
                                    <span class="rounded-full bg-[#f4faf6] px-2.5 py-0.5 font-mono text-[11px] font-bold tabular-nums text-[#1a6b3c] ring-1 ring-[#d7ebe0]"
                                          x-text="genElapsed.toFixed(1).replace('.', ',') + ' dtk'"></span>
                                </div>
                                <h4 class="brand mt-1 text-base font-bold text-[#0d2318]">
                                    Menyusun Ringkasan &amp; Kesimpulan Detail
                                </h4>
                                <p class="mt-0.5 text-xs text-gray-500">
                                    Seluruh data diproses secara anonim tanpa identitas mahasiswa.
                                </p>
                            </div>
                        </div>

                        {{-- 3 Tahap Proses Progresif --}}
                        <div class="mt-5 space-y-2.5 border-t border-gray-100 pt-4 text-xs">
                            <div class="flex items-center gap-3">
                                <span
                                    :class="genStepIndex() > 0
                                        ? 'bg-[#1a6b3c] text-white'
                                        : 'border-2 border-[#1a6b3c] bg-[#e8f5ee] text-[#1a6b3c]'"
                                    class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-bold transition-all duration-300"
                                >
                                    <span x-show="genStepIndex() > 0">&#10003;</span>
                                    <span x-show="genStepIndex() === 0">1</span>
                                </span>
                                <span
                                    :class="genStepIndex() >= 0 ? 'font-semibold text-gray-800' : 'text-gray-400'"
                                    x-text="activeSummaryType() === 'ai_consultations'
                                        ? 'Membaca log konsultasi tersensor & rujukan pedoman...'
                                        : 'Membaca pengaduan pengaduan anonim, status, & performa SLA...'"
                                ></span>
                            </div>

                            <div class="flex items-center gap-3">
                                <span
                                    :class="genStepIndex() > 1
                                        ? 'bg-[#1a6b3c] text-white'
                                        : (genStepIndex() === 1 ? 'border-2 border-[#1a6b3c] bg-[#e8f5ee] text-[#1a6b3c]' : 'bg-gray-100 text-gray-400')"
                                    class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-bold transition-all duration-300"
                                >
                                    <span x-show="genStepIndex() > 1">&#10003;</span>
                                    <span x-show="genStepIndex() <= 1">2</span>
                                </span>
                                <span :class="genStepIndex() >= 1 ? 'font-semibold text-gray-800' : 'text-gray-400'">
                                    Memetakan pola dominan &amp; merumuskan kesimpulan detail...
                                </span>
                            </div>

                            <div class="flex items-center gap-3">
                                <span
                                    :class="genStepIndex() === 2
                                        ? 'border-2 border-[#1a6b3c] bg-[#e8f5ee] text-[#1a6b3c]'
                                        : 'bg-gray-100 text-gray-400'"
                                    class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-bold transition-all duration-300"
                                >3</span>
                                <span :class="genStepIndex() >= 2 ? 'font-semibold text-gray-800' : 'text-gray-400'">
                                    Menyusun rekomendasi solusi operasional untuk petugas...
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Editorial Skeleton Preview --}}
                    <div class="animate-pulse space-y-4">
                        <div class="rounded-2xl border border-gray-200/80 bg-white p-5">
                            <div class="h-3 w-36 rounded bg-gray-200"></div>
                            <div class="mt-3.5 space-y-2">
                                <div class="h-3 w-full rounded bg-gray-200/80"></div>
                                <div class="h-3 w-11/12 rounded bg-gray-200/70"></div>
                                <div class="h-3 w-4/5 rounded bg-gray-200/60"></div>
                            </div>
                            <div class="mt-4 rounded-xl bg-[#f4faf6] p-4 space-y-2">
                                <div class="h-2.5 w-28 rounded bg-[#c3e6d1]"></div>
                                <div class="h-3 w-full rounded bg-[#d7ebe0]"></div>
                                <div class="h-3 w-5/6 rounded bg-[#d7ebe0]"></div>
                            </div>
                        </div>

                        <div class="grid gap-3 sm:grid-cols-2">
                            <div class="h-24 rounded-2xl border border-gray-200/70 bg-white p-4">
                                <div class="h-3 w-24 rounded bg-gray-200"></div>
                                <div class="mt-3 h-3 w-full rounded bg-gray-100"></div>
                                <div class="mt-2 h-3 w-3/4 rounded bg-gray-100"></div>
                            </div>
                            <div class="h-24 rounded-2xl border border-gray-200/70 bg-white p-4">
                                <div class="h-3 w-28 rounded bg-gray-200"></div>
                                <div class="mt-3 h-3 w-full rounded bg-gray-100"></div>
                                <div class="mt-2 h-3 w-2/3 rounded bg-gray-100"></div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- =============================================================
                     STATE 2: BELUM ADA RINGKASAN (EMPTY STATE TERSTRUKTUR)
                     ============================================================= --}}
                <div
                    x-show="!aiLoading[activeSummaryType()] && !activeSummary()"
                    x-cloak
                    class="silapma-ai-reveal flex min-h-[70%] flex-col items-center justify-center py-6"
                >
                    <div class="w-full max-w-lg rounded-2xl border border-[#dce8e0] bg-white p-6 text-center shadow-xs sm:p-8">
                        <div class="silapma-ai-float mx-auto flex h-14 w-14 items-center justify-center rounded-2xl border border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c] shadow-xs">
                            <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z" />
                            </svg>
                        </div>

                        <h4 class="brand mt-5 text-lg font-bold text-[#0d2318]">
                            Ringkasan AI Belum Dibuat
                        </h4>
                        <p class="mt-2 text-xs leading-relaxed text-gray-500 sm:text-[13px]">
                            Susun memo eksekutif secara instan hanya saat dibutuhkan. Hasilnya tersimpan otomatis selama 12 jam, dapat disunting redaksinya, dan langsung ikut tercetak ke PDF, Excel, serta Word.
                        </p>

                        {{-- Pratinjau 3 Struktur Memo --}}
                        <div class="mt-5 grid grid-cols-1 gap-2 rounded-xl border border-gray-100 bg-[#f8fbf9] p-3.5 text-left text-xs sm:grid-cols-3">
                            <div class="rounded-lg bg-white p-2.5 ring-1 ring-gray-100">
                                <p class="font-mono text-[10px] font-bold text-[#1a6b3c]">01</p>
                                <p class="mt-0.5 font-semibold text-gray-800">Ringkasan &amp; Kesimpulan</p>
                                <p class="mt-0.5 text-[11px] text-gray-400">2 paragraf padat &amp; detail</p>
                            </div>
                            <div class="rounded-lg bg-white p-2.5 ring-1 ring-gray-100">
                                <p class="font-mono text-[10px] font-bold text-[#1a6b3c]">02</p>
                                <p class="mt-0.5 font-semibold text-gray-800">Pola Dominan</p>
                                <p class="mt-0.5 text-[11px] text-gray-400">Isu &amp; topik terbanyak</p>
                            </div>
                            <div class="rounded-lg bg-white p-2.5 ring-1 ring-gray-100">
                                <p class="font-mono text-[10px] font-bold text-[#1a6b3c]">03</p>
                                <p class="mt-0.5 font-semibold text-gray-800">Solusi Petugas</p>
                                <p class="mt-0.5 text-[11px] text-gray-400">Aksi prioritas konkret</p>
                            </div>
                        </div>

                        <button
                            type="button"
                            @click="generateAiSummary(activeSummaryType(), false)"
                            :disabled="!aiConfigured || activeSummaryDataCount() === 0"
                            class="silapma-ai-btn-motion officer-submit-btn mt-6 inline-flex w-full items-center justify-center gap-2 rounded-xl px-5 py-3 text-sm font-semibold shadow-sm disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                            </svg>
                            <span>Buat Ringkasan AI Sekarang</span>
                        </button>

                        <p x-show="activeSummaryDataCount() === 0" class="mt-3 text-xs font-medium text-amber-700">
                            Belum ada data pada periode terpilih untuk diringkas.
                        </p>
                    </div>
                </div>

                {{-- =============================================================
                     STATE 3: MODE BACA EDITORIAL (MUDAH DIPINDAI & 2 PARAGRAF)
                     ============================================================= --}}
                <template x-if="!aiLoading[activeSummaryType()] && activeSummary() && editingSummaryType !== activeSummaryType()">
                    <div :key="revealSeq + '-' + activeSummaryType() + '-' + (activeSummary()?.generated_at || '')" class="space-y-6">

                        {{-- BAGIAN I: RINGKASAN UMUM (PARAGRAF 1 + KESIMPULAN DETAIL PARAGRAF 2) --}}
                        <article class="silapma-ai-reveal silapma-ai-delay-1 overflow-hidden rounded-2xl border border-[#dce8e0] bg-white shadow-[0_1px_2px_rgba(13,35,24,0.04)]">
                            <div class="flex items-center justify-between gap-2 border-b border-[#edf3ef] bg-[#f8fbf9] px-5 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-5 w-5 items-center justify-center rounded-md bg-[#0d2318] font-mono text-[10px] font-bold text-white">01</span>
                                    <h4 class="text-[11px] font-bold uppercase tracking-[0.15em] text-[#0d2318]">
                                        Ringkasan Umum
                                    </h4>
                                </div>
                                <span class="text-[10px] font-semibold text-[#1a6b3c]">Gambaran &amp; Kesimpulan</span>
                            </div>

                            <div class="space-y-4 p-5">
                                {{-- Paragraf 1: Gambaran Umum --}}
                                <div>
                                    <p class="mb-1.5 text-[10px] font-bold uppercase tracking-[0.14em] text-gray-400">
                                        Gambaran Umum Periode
                                    </p>
                                    <p
                                        class="whitespace-pre-line text-[14px] leading-[1.8] text-gray-800"
                                        x-text="summaryParagraphs().first"
                                    ></p>
                                </div>

                                {{-- Paragraf 2: Kesimpulan Detail --}}
                                <template x-if="summaryParagraphs().second !== ''">
                                    <div class="rounded-xl border border-[#cce5d6] border-l-4 border-l-[#1a6b3c] bg-[#f4faf6] p-4">
                                        <div class="mb-1.5 flex items-center gap-1.5">
                                            <svg class="h-3.5 w-3.5 shrink-0 text-[#1a6b3c]" fill="none" stroke="currentColor" stroke-width="2.1" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                            </svg>
                                            <p
                                                class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#145931]"
                                                x-text="activeSummaryType() === 'ai_consultations' ? 'Kesimpulan Detail Konsultasi AI' : 'Kesimpulan Detail Pengaduan'"
                                            ></p>
                                        </div>
                                        <p
                                            class="whitespace-pre-line text-[13.5px] leading-[1.8] text-[#173022]"
                                            x-text="summaryParagraphs().second"
                                        ></p>
                                    </div>
                                </template>

                                {{-- Petunjuk ringan jika masih memakai cache lama 1 paragraf --}}
                                <template x-if="summaryParagraphs().second === ''">
                                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-dashed border-[#c3e6d1] bg-[#f9fcfa] px-3.5 py-2.5 text-[11px] text-gray-500">
                                        <span>Ringkasan ini masih menggunakan format lama 1 paragraf.</span>
                                        <button
                                            type="button"
                                            @click="generateAiSummary(activeSummaryType(), true)"
                                            class="font-semibold text-[#1a6b3c] hover:underline"
                                        >
                                            Perbarui ke format 2 paragraf &rarr;
                                        </button>
                                    </div>
                                </template>
                            </div>
                        </article>

                        {{-- BAGIAN II: POLA DOMINAN --}}
                        <article class="silapma-ai-reveal silapma-ai-delay-2 overflow-hidden rounded-2xl border border-[#dce8e0] bg-white shadow-[0_1px_2px_rgba(13,35,24,0.04)]">
                            <div class="flex items-center justify-between gap-2 border-b border-[#edf3ef] bg-[#f8fbf9] px-5 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-5 w-5 items-center justify-center rounded-md bg-[#0d2318] font-mono text-[10px] font-bold text-white">02</span>
                                    <h4
                                        class="text-[11px] font-bold uppercase tracking-[0.15em] text-[#0d2318]"
                                        x-text="activeSummaryType() === 'ai_consultations' ? 'Pola Pertanyaan & Kebutuhan Dominan' : 'Pola Masalah Dominan'"
                                    ></h4>
                                </div>
                                <span
                                    class="rounded-full bg-[#e8f5ee] px-2 py-0.5 font-mono text-[10px] font-bold text-[#1a6b3c]"
                                    x-text="(activeSummary()?.pola_dominan?.length || 0) + ' temuan'"
                                ></span>
                            </div>

                            <ol class="divide-y divide-[#eef3f0]">
                                <template x-for="(pola, idx) in (activeSummary()?.pola_dominan || [])" :key="idx">
                                    <li class="flex items-start gap-3.5 px-5 py-4 transition hover:bg-[#fafcfa]">
                                        <span
                                            class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-lg border border-[#c3e6d1] bg-[#e8f5ee] font-mono text-[11px] font-bold text-[#1a6b3c]"
                                            x-text="'0' + (idx + 1)"
                                        ></span>
                                        <div class="min-w-0 flex-1">
                                            <p class="text-[13.5px] font-bold leading-snug text-[#0d2318]" x-text="pola.judul"></p>
                                            <p class="mt-1 text-[13px] leading-relaxed text-gray-600" x-text="pola.uraian"></p>
                                        </div>
                                    </li>
                                </template>
                            </ol>
                        </article>

                        {{-- BAGIAN III: REKOMENDASI TINDAK LANJUT & SOLUSI PETUGAS --}}
                        <article class="silapma-ai-reveal silapma-ai-delay-3 overflow-hidden rounded-2xl border border-[#dce8e0] bg-white shadow-[0_1px_2px_rgba(13,35,24,0.04)]">
                            <div class="flex items-center justify-between gap-2 border-b border-[#edf3ef] bg-[#f8fbf9] px-5 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-5 w-5 items-center justify-center rounded-md bg-[#1a6b3c] font-mono text-[10px] font-bold text-white">03</span>
                                    <h4 class="text-[11px] font-bold uppercase tracking-[0.15em] text-[#0d2318]">
                                        Rekomendasi &amp; Solusi Petugas
                                    </h4>
                                </div>
                                <span
                                    class="rounded-full bg-[#e8f5ee] px-2 py-0.5 font-mono text-[10px] font-bold text-[#1a6b3c]"
                                    x-text="(activeSummary()?.rekomendasi_tindak_lanjut?.length || 0) + ' aksi'"
                                ></span>
                            </div>

                            <div class="space-y-3 p-4 sm:p-5">
                                <template x-for="(rec, idx) in (activeSummary()?.rekomendasi_tindak_lanjut || [])" :key="idx">
                                    <div
                                        :class="priorityAccentBorder(rec.prioritas)"
                                        class="rounded-xl border border-[#e3ede7] border-l-[3.5px] bg-[#fbfdfb] p-4 transition hover:bg-white hover:shadow-2xs"
                                    >
                                        <div class="flex items-start justify-between gap-3">
                                            <p class="text-[13.5px] font-bold leading-snug text-[#0d2318]" x-text="rec.aksi"></p>
                                            <span
                                                :class="priorityBadgeClass(rec.prioritas)"
                                                class="shrink-0 rounded-full border px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wide"
                                                x-text="rec.prioritas"
                                            ></span>
                                        </div>
                                        <p class="mt-1.5 text-[13px] leading-relaxed text-gray-600" x-text="rec.solusi"></p>
                                    </div>
                                </template>
                            </div>
                        </article>

                        {{-- Metadata Ringkas Model & Jejak Suntingan --}}
                        <div class="silapma-ai-reveal silapma-ai-delay-4 flex flex-wrap items-center justify-between gap-2 px-1 text-[11px] text-gray-400">
                            <span>
                                Mesin AI: <strong class="font-medium text-gray-600" x-text="activeSummary()?.model_used || 'Gemini'"></strong>
                                <template x-if="activeSummary()?.duration_sec">
                                    <span x-text="' · ' + activeSummary().duration_sec + ' dtk'"></span>
                                </template>
                            </span>
                            <template x-if="activeSummary()?.is_edited">
                                <span x-text="'Disunting oleh ' + (activeSummary()?.edited_by || 'Petugas') + ' (' + (activeSummary()?.edited_at_label || '') + ')'"></span>
                            </template>
                        </div>
                    </div>
                </template>

                {{-- =============================================================
                     STATE 4: MODE SUNTING REDAKSI (HUMAN-IN-THE-LOOP)
                     ============================================================= --}}
                <div
                    x-show="!aiLoading[activeSummaryType()] && editingSummaryType === activeSummaryType()"
                    x-cloak
                    class="silapma-ai-reveal space-y-5"
                >
                    <div class="rounded-xl border border-amber-200 bg-amber-50/90 px-4 py-3 text-xs leading-relaxed text-amber-900">
                        Mode <strong>Sunting Redaksi</strong> aktif. Pisahkan <strong>Paragraf 1 (Gambaran Umum)</strong> dan <strong>Paragraf 2 (Kesimpulan Detail)</strong> dengan satu baris kosong (tekan Enter 2 kali). Perubahan otomatis tercetak ke PDF, Excel, dan Word.
                    </div>

                    <div class="rounded-2xl border border-[#dce8e0] bg-white p-5">
                        <label class="mb-2 block text-[11px] font-bold uppercase tracking-wider text-[#0d2318]">
                            01. Ringkasan Umum (Paragraf 1 &amp; Paragraf 2 Kesimpulan Detail)
                        </label>
                        <textarea
                            x-model="summaryDraft.ringkasan_umum"
                            rows="8"
                            placeholder="Paragraf 1: Gambaran umum performa & metrik...&#10;&#10;Paragraf 2: Kesimpulan detail pengaduan / konsultasi AI..."
                            class="officer-field w-full rounded-xl bg-white px-3.5 py-2.5 text-sm leading-relaxed"
                        ></textarea>
                    </div>

                    <div class="space-y-3 rounded-2xl border border-[#dce8e0] bg-white p-5">
                        <div class="flex items-center justify-between">
                            <label class="text-[11px] font-bold uppercase tracking-wider text-[#0d2318]">02. Pola Dominan</label>
                            <button
                                type="button"
                                @click="addDraftPattern()"
                                class="text-xs font-semibold text-[#1a6b3c] hover:underline"
                            >
                                + Tambah Pola
                            </button>
                        </div>

                        <template x-for="(pola, idx) in summaryDraft.pola_dominan" :key="idx">
                            <div class="space-y-2 rounded-xl border border-gray-200 bg-[#fbfdfc] p-4">
                                <div class="flex items-center justify-between">
                                    <span class="font-mono text-[11px] font-bold text-[#1a6b3c]" x-text="'POLA 0' + (idx + 1)"></span>
                                    <button
                                        type="button"
                                        x-show="summaryDraft.pola_dominan.length > 1"
                                        @click="removeDraftPattern(idx)"
                                        class="text-[11px] font-semibold text-rose-600 hover:underline"
                                    >
                                        Hapus
                                    </button>
                                </div>
                                <input
                                    type="text"
                                    x-model="pola.judul"
                                    placeholder="Judul pola temuan"
                                    class="officer-field w-full rounded-lg bg-white px-3 py-2 text-xs font-semibold"
                                >
                                <textarea
                                    x-model="pola.uraian"
                                    rows="2"
                                    placeholder="Penjelasan singkat berbasis data"
                                    class="officer-field w-full rounded-lg bg-white px-3 py-2 text-xs"
                                ></textarea>
                            </div>
                        </template>
                    </div>

                    <div class="space-y-3 rounded-2xl border border-[#dce8e0] bg-white p-5">
                        <div class="flex items-center justify-between">
                            <label class="text-[11px] font-bold uppercase tracking-wider text-[#0d2318]">03. Rekomendasi &amp; Solusi Petugas</label>
                            <button
                                type="button"
                                @click="addDraftRecommendation()"
                                class="text-xs font-semibold text-[#1a6b3c] hover:underline"
                            >
                                + Tambah Solusi
                            </button>
                        </div>

                        <template x-for="(rec, idx) in summaryDraft.rekomendasi_tindak_lanjut" :key="idx">
                            <div class="space-y-2 rounded-xl border border-[#d4e7dc] bg-[#f8fbf9] p-4">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono text-[11px] font-bold text-[#1a6b3c]" x-text="'SOLUSI 0' + (idx + 1)"></span>
                                    <div class="flex items-center gap-2">
                                        <select
                                            x-model="rec.prioritas"
                                            class="officer-field rounded-lg bg-white px-2 py-1 text-[11px] font-semibold"
                                        >
                                            <option value="Tinggi">Tinggi</option>
                                            <option value="Sedang">Sedang</option>
                                            <option value="Normal">Normal</option>
                                        </select>
                                        <button
                                            type="button"
                                            x-show="summaryDraft.rekomendasi_tindak_lanjut.length > 1"
                                            @click="removeDraftRecommendation(idx)"
                                            class="text-[11px] font-semibold text-rose-600 hover:underline"
                                        >
                                            Hapus
                                        </button>
                                    </div>
                                </div>
                                <input
                                    type="text"
                                    x-model="rec.aksi"
                                    placeholder="Langkah tindak lanjut"
                                    class="officer-field w-full rounded-lg bg-white px-3 py-2 text-xs font-semibold"
                                >
                                <textarea
                                    x-model="rec.solusi"
                                    rows="2"
                                    placeholder="Solusi konkret bagi petugas bidang"
                                    class="officer-field w-full rounded-lg bg-white px-3 py-2 text-xs"
                                ></textarea>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            {{-- Sticky Footer Drawer --}}
            <div class="shrink-0 border-t border-gray-200/80 bg-white px-5 py-3.5 sm:px-7">
                {{-- Footer Mode Edit --}}
                <div
                    x-show="editingSummaryType === activeSummaryType()"
                    class="flex items-center justify-end gap-2.5"
                >
                    <button
                        type="button"
                        @click="cancelEditSummary()"
                        class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="saveEditedSummary(activeSummaryType())"
                        :disabled="savingSummaryEdit"
                        class="silapma-ai-btn-motion officer-submit-btn rounded-xl px-5 py-2 text-xs font-semibold disabled:opacity-60"
                        x-text="savingSummaryEdit ? 'Menyimpan...' : 'Simpan Redaksi'"
                    ></button>
                </div>

                {{-- Footer Mode Baca / Kosong --}}
                <div
                    x-show="editingSummaryType !== activeSummaryType()"
                    class="flex flex-wrap items-center justify-between gap-3"
                >
                    <p class="text-[11px] text-gray-400">
                        Otomatis ikut tercetak pada ekspor PDF, Excel, &amp; Word.
                    </p>
                    <button
                        type="button"
                        @click="closeAiDrawer()"
                        :disabled="aiLoading[activeSummaryType()]"
                        class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-700 transition hover:bg-gray-50 disabled:opacity-50"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </aside>
    </div>
</template>