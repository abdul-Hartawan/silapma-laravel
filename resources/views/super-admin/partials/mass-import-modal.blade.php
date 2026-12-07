@php
    $importTarget = $target ?? 'petugas';
    $importLabel = $importTarget === 'petugas' ? 'Akun Petugas' : 'Akun Mahasiswa';
    $importIdLabel = $importTarget === 'petugas' ? 'NIP' : 'NIM';
    $fileInputId = 'sa_mass_import_file_' . $importTarget;
    $extractUrl = route('super_admin.import.extract', ['target' => $importTarget]);
    $commitUrl = route('super_admin.import.commit', ['target' => $importTarget]);
    $templateUrl = route('super_admin.import.template', ['target' => $importTarget]);
@endphp

<style>
    @keyframes saImportSlide {
        0% { transform: translateX(-100%); }
        55% { transform: translateX(70%); }
        100% { transform: translateX(260%); }
    }

    @keyframes saImportStepIn {
        0% {
            opacity: 0;
            transform: translateY(10px);
        }
        100% {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @keyframes saImportHalo {
        0% {
            transform: scale(0.9);
            opacity: 0.65;
        }
        75% {
            transform: scale(1.34);
            opacity: 0;
        }
        100% {
            transform: scale(1.34);
            opacity: 0;
        }
    }

    @keyframes saImportScanBeam {
        0%, 100% {
            top: 10%;
            opacity: 0.9;
        }
        50% {
            top: 84%;
            opacity: 1;
        }
    }

    @keyframes saImportSkeleton {
        0% { background-position: 200% 0; }
        100% { background-position: -200% 0; }
    }

    .sa-import-shimmer {
        animation: saImportSlide 1.35s cubic-bezier(0.4, 0, 0.2, 1) infinite !important;
    }

    .sa-import-step-in {
        animation: saImportStepIn 340ms cubic-bezier(0.16, 1, 0.3, 1) both !important;
    }

    .sa-import-halo {
        animation: saImportHalo 1.9s cubic-bezier(0.16, 1, 0.3, 1) infinite !important;
    }

    .sa-import-scan-beam {
        animation: saImportScanBeam 1.65s ease-in-out infinite !important;
    }

    .sa-import-skel {
        background: linear-gradient(90deg, #edf3ef 25%, #dfece4 50%, #edf3ef 75%);
        background-size: 200% 100%;
        animation: saImportSkeleton 1.4s ease-in-out infinite !important;
    }
</style>

<template x-teleport="body">
    <div
        x-data="superAdminMassImportModal(
            @js($importTarget),
            @js($extractUrl),
            @js($commitUrl)
        )"
        @silapma:open-mass-import.window="if ($event.detail?.target === target) openModal($event.detail?.categories || [])"
        @keydown.escape.window="if (open && !extracting && !committing) closeModal()"
        x-show="open"
        x-transition.opacity
        x-cloak
        class="fixed inset-0 z-[98] !m-0 flex items-center justify-center bg-[#0d2318]/60 p-3 backdrop-blur-[2.5px] sm:p-5"
        role="dialog"
        aria-modal="true"
        aria-label="Impor Massal {{ $importLabel }}"
    >
        <div
            @click.outside="if (!extracting && !committing) closeModal()"
            :class="step === 3 ? 'max-w-6xl' : 'max-w-2xl'"
            class="sa-modal-panel flex max-h-[92dvh] w-full flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl transition-all duration-300"
        >
            {{-- Bilah Progres Atas --}}
            <div class="h-1.5 w-full shrink-0 overflow-hidden bg-[#e8f5ee]">
                <div
                    x-show="extracting || committing"
                    x-cloak
                    class="sa-import-shimmer h-full w-2/5 rounded-full bg-gradient-to-r from-[#1a6b3c] via-emerald-400 to-[#1a6b3c]"
                ></div>
                <div
                    x-show="!extracting && !committing"
                    class="h-full bg-[#1a6b3c] transition-all duration-500"
                    :style="'width:' + (step === 1 ? '33%' : (step === 2 ? '66%' : '100%'))"
                ></div>
            </div>

            {{-- Header Wizard --}}
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-[#c3e6d1] bg-[#e8f5ee] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">
                            Deteksi Otomatis &middot; Teks &amp; OCR
                        </span>
                        <span class="sa-mono text-[11px] font-semibold text-gray-400" x-text="'Langkah ' + step + ' dari 3'"></span>
                    </div>
                    <h3 class="brand mt-1.5 text-lg font-bold text-gray-900">
                        Impor Massal {{ $importLabel }}
                    </h3>
                </div>

                <button
                    type="button"
                    @click="closeModal()"
                    :disabled="extracting || committing"
                    class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 disabled:opacity-40"
                    aria-label="Tutup jendela impor"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Stepper Indikator 3 Langkah --}}
            <div class="shrink-0 border-b border-gray-100 bg-[#f8fbf9] px-5 py-3 sm:px-6">
                <div class="grid grid-cols-3 gap-2 text-xs">
                    <div class="flex items-center gap-2">
                        <span
                            :class="step > 1 ? 'bg-[#1a6b3c] text-white' : (step === 1 ? 'bg-[#1a6b3c] text-white ring-4 ring-[#1a6b3c]/15' : 'bg-gray-200 text-gray-500')"
                            class="sa-mono flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold transition-all duration-300"
                        >
                            <span x-show="step > 1">&#10003;</span>
                            <span x-show="step <= 1">1</span>
                        </span>
                        <span :class="step === 1 ? 'font-bold text-gray-900' : 'text-gray-500'" class="truncate">Unggah Berkas</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span
                            :class="step > 2 ? 'bg-[#1a6b3c] text-white' : (step === 2 ? 'bg-[#1a6b3c] text-white ring-4 ring-[#1a6b3c]/15' : 'bg-gray-200 text-gray-500')"
                            class="sa-mono flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold transition-all duration-300"
                        >
                            <span x-show="step > 2">&#10003;</span>
                            <span x-show="step <= 2">2</span>
                        </span>
                        <span :class="step === 2 ? 'font-bold text-gray-900' : 'text-gray-500'" class="truncate">Ekstraksi Otomatis</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span
                            :class="step === 3 ? 'bg-[#1a6b3c] text-white ring-4 ring-[#1a6b3c]/15' : 'bg-gray-200 text-gray-500'"
                            class="sa-mono flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold transition-all duration-300"
                        >3</span>
                        <span :class="step === 3 ? 'font-bold text-gray-900' : 'text-gray-500'" class="truncate">Pratinjau &amp; Sunting</span>
                    </div>
                </div>
            </div>

            {{-- Error Banner --}}
            <div
                x-show="errorMessage !== ''"
                x-cloak
                role="alert"
                class="flex shrink-0 items-start gap-2.5 border-b border-rose-200 bg-rose-50 px-5 py-3 text-xs font-medium text-rose-800 sm:px-6"
            >
                <svg class="mt-0.5 h-4 w-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
                <span class="min-w-0 flex-1" x-text="errorMessage"></span>
            </div>

            {{-- =============================================================
                 BODY SCROLLABLE
                 ============================================================= --}}
            <div class="flex-1 overflow-y-auto px-5 py-5 sm:px-6">

                {{-- =========================================================
                     LANGKAH 1: UNGGAH BERKAS (SELURUH AREA KLIK + DRAG & DROP)
                     ========================================================= --}}
                <div x-show="step === 1" class="sa-import-step-in space-y-5">
                    <label
                        for="{{ $fileInputId }}"
                        @dragover.prevent="dragging = true"
                        @dragleave.prevent="dragging = false"
                        @drop.prevent="handleDrop($event)"
                        :class="dragging
                            ? 'border-[#1a6b3c] bg-[#e8f5ee]/75 scale-[1.005]'
                            : (selectedFile ? 'border-[#1a6b3c]/65 bg-[#f4faf6]' : 'border-gray-300 bg-[#fafcfa] hover:border-[#1a6b3c]/60 hover:bg-[#f5faf7]')"
                        class="group relative block cursor-pointer rounded-2xl border-2 border-dashed p-6 text-center transition-all duration-200 sm:p-8"
                    >
                        <input
                            id="{{ $fileInputId }}"
                            type="file"
                            x-ref="fileInput"
                            @change="handleFileSelect($event)"
                            accept=".xlsx,.xls,.csv,.docx,.pdf,.jpg,.jpeg,.png,.webp"
                            class="sr-only"
                        >

                        <div class="mx-auto flex h-13 w-13 items-center justify-center rounded-2xl border border-[#c3e6d1] bg-white text-[#1a6b3c] shadow-2xs transition-transform duration-200 group-hover:-translate-y-0.5">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                            </svg>
                        </div>

                        <template x-if="!selectedFile">
                            <div class="mt-3.5">
                                <p class="brand text-base font-bold text-gray-900">
                                    Klik di sini atau tarik &amp; lepas berkas
                                </p>
                                <p class="mt-1 text-xs text-gray-500">
                                    Sistem otomatis mengenali file teks biasa maupun hasil scan/gambar (OCR).
                                </p>
                            </div>
                        </template>

                        <template x-if="selectedFile">
                            <div class="mt-3.5">
                                <p class="brand break-all text-sm font-bold text-[#0f3d23]" x-text="selectedFile.name"></p>
                                <div class="mt-1.5 flex flex-wrap items-center justify-center gap-2 text-xs text-gray-500">
                                    <span class="sa-mono font-semibold text-gray-700" x-text="formatFileSize(selectedFile.size)"></span>
                                    <span>&middot;</span>
                                    <span class="font-semibold text-[#1a6b3c] group-hover:underline">Klik untuk ganti berkas</span>
                                    <span>&middot;</span>
                                    <button
                                        type="button"
                                        @click.prevent.stop="clearSelectedFile()"
                                        class="font-semibold text-rose-600 hover:underline"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </template>

                        {{-- Format Badges --}}
                        <div class="mt-5 flex flex-wrap items-center justify-center gap-1.5 text-[10px] font-bold">
                            <span class="rounded-md border border-emerald-200 bg-emerald-50 px-2 py-0.5 text-emerald-700">EXCEL (.xlsx / .xls / .csv)</span>
                            <span class="rounded-md border border-sky-200 bg-sky-50 px-2 py-0.5 text-sky-700">WORD (.docx)</span>
                            <span class="rounded-md border border-rose-200 bg-rose-50 px-2 py-0.5 text-rose-700">PDF (Teks &amp; Scan)</span>
                            <span class="rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 text-amber-800">GAMBAR (JPG / PNG)</span>
                        </div>
                    </label>

                    {{-- Info Template Excel Resmi --}}
                    <div class="flex flex-col justify-between gap-3.5 rounded-xl border border-[#d4e7dc] bg-[#f4faf6] p-4 text-xs sm:flex-row sm:items-center">
                        <div class="min-w-0">
                            <p class="font-bold text-[#0f3d23]">Ingin Impor Ratusan Akun dalam &lt; 1 Detik?</p>
                            <p class="mt-0.5 leading-relaxed text-gray-600">
                                Gunakan template Excel resmi SILAPMA, atau unggah langsung file Word, PDF, maupun foto tabel yang sudah Anda miliki.
                            </p>
                        </div>
                        <a
                            href="{{ $templateUrl }}"
                            class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl border border-[#c3e6d1] bg-white px-3.5 py-2 font-semibold text-[#1a6b3c] shadow-2xs transition hover:border-[#1a6b3c] hover:bg-[#e8f5ee]"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                            </svg>
                            <span>Unduh Template Excel</span>
                        </a>
                    </div>
                </div>

                {{-- =========================================================
                     LANGKAH 2: ANIMASI LOADING & PROGRES EKSTRAKSI CERDAS
                     ========================================================= --}}
                <div x-show="step === 2" x-cloak class="sa-import-step-in space-y-5 py-2">
                    <div class="overflow-hidden rounded-2xl border border-[#cce5d6] bg-gradient-to-b from-[#f8fbf9] to-white p-6">
                        <div class="flex flex-col items-center gap-5 sm:flex-row sm:items-center">
                            {{-- Animasi Document Scanner + Dual Orbital Ring --}}
                            <div class="relative flex h-20 w-20 shrink-0 items-center justify-center">
                                <span class="sa-import-halo absolute inset-0 rounded-full bg-[#1a6b3c]/20"></span>
                                <span class="sa-spin absolute inset-0 rounded-full border-[2.5px] border-[#d7ebe0] border-t-[#1a6b3c]"></span>

                                <div class="relative flex h-12 w-10 flex-col justify-center gap-1 overflow-hidden rounded-lg border border-[#b7dcc6] bg-white px-2 shadow-2xs">
                                    <span class="h-1 w-full rounded bg-[#d5e8dc]"></span>
                                    <span class="h-1 w-4/5 rounded bg-[#d5e8dc]"></span>
                                    <span class="h-1 w-full rounded bg-[#d5e8dc]"></span>
                                    <span class="h-1 w-2/3 rounded bg-[#d5e8dc]"></span>
                                    <span class="sa-import-scan-beam absolute inset-x-0 h-[2px] bg-[#1a6b3c] shadow-[0_0_8px_#1a6b3c]"></span>
                                </div>
                            </div>

                            <div class="min-w-0 flex-1 text-center sm:text-left">
                                <div class="flex flex-wrap items-center justify-center gap-2 sm:justify-between">
                                    <span
                                        class="inline-flex items-center gap-1.5 rounded-full border border-[#c3e6d1] bg-[#e8f5ee] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#1a6b3c]"
                                        x-text="detectedClientBadge || 'Mendeteksi Format'"
                                    ></span>
                                    <span
                                        class="sa-mono rounded-full border border-[#d7ebe0] bg-white px-2.5 py-0.5 text-xs font-bold tabular-nums text-[#1a6b3c]"
                                        x-text="elapsedSec.toFixed(1).replace('.', ',') + ' detik'"
                                    ></span>
                                </div>

                                <h4 class="brand mt-2 text-base font-bold text-[#0d2318]" x-text="progressLabel"></h4>
                                <p class="mt-1 truncate text-xs text-gray-500" x-text="selectedFile ? selectedFile.name : ''"></p>
                            </div>
                        </div>

                        {{-- 3 Tahap Progres Langsung --}}
                        <div class="mt-5 grid gap-2.5 border-t border-[#e6f0ea] pt-4 text-xs sm:grid-cols-3">
                            <div class="flex items-center gap-2.5 rounded-xl border border-[#e3ede7] bg-white px-3 py-2.5">
                                <span
                                    :class="progressStep > 0 ? 'bg-[#1a6b3c] text-white' : 'border-2 border-[#1a6b3c] bg-[#e8f5ee] text-[#1a6b3c]'"
                                    class="sa-mono flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-bold transition-all"
                                >
                                    <span x-show="progressStep > 0">&#10003;</span>
                                    <span x-show="progressStep === 0">1</span>
                                </span>
                                <span :class="progressStep >= 0 ? 'font-semibold text-gray-800' : 'text-gray-400'" class="truncate">Deteksi Teks / OCR</span>
                            </div>

                            <div class="flex items-center gap-2.5 rounded-xl border border-[#e3ede7] bg-white px-3 py-2.5">
                                <span
                                    :class="progressStep > 1 ? 'bg-[#1a6b3c] text-white' : (progressStep === 1 ? 'border-2 border-[#1a6b3c] bg-[#e8f5ee] text-[#1a6b3c]' : 'bg-gray-100 text-gray-400')"
                                    class="sa-mono flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-bold transition-all"
                                >
                                    <span x-show="progressStep > 1">&#10003;</span>
                                    <span x-show="progressStep <= 1">2</span>
                                </span>
                                <span :class="progressStep >= 1 ? 'font-semibold text-gray-800' : 'text-gray-400'" class="truncate">Ekstraksi Kolom Akun</span>
                            </div>

                            <div class="flex items-center gap-2.5 rounded-xl border border-[#e3ede7] bg-white px-3 py-2.5">
                                <span
                                    :class="progressStep >= 2 ? 'border-2 border-[#1a6b3c] bg-[#e8f5ee] text-[#1a6b3c]' : 'bg-gray-100 text-gray-400'"
                                    class="sa-mono flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-bold transition-all"
                                >3</span>
                                <span :class="progressStep >= 2 ? 'font-semibold text-gray-800' : 'text-gray-400'" class="truncate">Cek Duplikat {{ $importIdLabel }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Skeleton Pratinjau Tabel --}}
                    <div class="overflow-hidden rounded-xl border border-gray-200/80 bg-white">
                        <div class="grid grid-cols-12 gap-3 border-b border-gray-100 bg-[#f8faf9] px-4 py-2.5">
                            <div class="sa-import-skel col-span-2 h-3 rounded"></div>
                            <div class="sa-import-skel col-span-4 h-3 rounded"></div>
                            <div class="sa-import-skel col-span-4 h-3 rounded"></div>
                            <div class="sa-import-skel col-span-2 h-3 rounded"></div>
                        </div>
                        <div class="divide-y divide-gray-100">
                            <template x-for="n in 4" :key="n">
                                <div class="grid grid-cols-12 gap-3 px-4 py-3">
                                    <div class="sa-import-skel col-span-2 h-3.5 rounded"></div>
                                    <div class="sa-import-skel col-span-4 h-3.5 rounded"></div>
                                    <div class="sa-import-skel col-span-4 h-3.5 rounded"></div>
                                    <div class="sa-import-skel col-span-2 h-3.5 rounded"></div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- =========================================================
                     LANGKAH 3: PREVIEW & EDIT INTERAKTIF
                     ========================================================= --}}
                <div x-show="step === 3" x-cloak class="sa-import-step-in space-y-4">
                    {{-- Strip Info Metode Ekstraksi + Ringkasan Status --}}
                    <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#d4e7dc] bg-[#f4faf6] px-4 py-3 text-xs">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-md bg-[#1a6b3c] px-2 py-0.5 text-[10px] font-bold text-white" x-text="extractionMode"></span>
                                <span class="truncate font-bold text-gray-900" x-text="extractedFileName"></span>
                                <span class="sa-mono text-[11px] text-gray-500" x-text="'(' + extractionDuration + ' dtk)'"></span>
                            </div>
                            <p class="mt-1 text-[11px] text-gray-600" x-text="extractionNote"></p>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 font-semibold">
                            <span class="rounded-full border border-[#c3e6d1] bg-white px-2.5 py-1 text-[11px] text-[#1a6b3c]">
                                Siap: <strong class="sa-mono" x-text="liveStats().valid"></strong>
                            </span>
                            <span x-show="liveStats().duplicate > 0" class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] text-amber-800">
                                Duplikat: <strong class="sa-mono" x-text="liveStats().duplicate"></strong>
                            </span>
                            <span x-show="liveStats().invalid > 0" class="rounded-full border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] text-rose-700">
                                Perlu Cek: <strong class="sa-mono" x-text="liveStats().invalid"></strong>
                            </span>
                        </div>
                    </div>

                    {{-- Toolbar Bantu Sunting Massal & Kata Sandi Awal --}}
                    <div class="grid gap-3 rounded-xl border border-gray-200 bg-[#f8faf9] p-3.5 text-xs lg:grid-cols-12">
                        <div class="flex flex-wrap items-center gap-2.5 lg:col-span-6">
                            <span class="font-bold uppercase tracking-wider text-gray-500">Sandi Awal:</span>
                            <label class="inline-flex cursor-pointer items-center gap-1.5 font-semibold text-gray-700">
                                <input type="radio" value="identifier" x-model="passwordMode" class="text-[#1a6b3c] focus:ring-[#1a6b3c]">
                                <span>Sesuai {{ $importIdLabel }}</span>
                            </label>
                            <label class="inline-flex cursor-pointer items-center gap-1.5 font-semibold text-gray-700">
                                <input type="radio" value="custom" x-model="passwordMode" class="text-[#1a6b3c] focus:ring-[#1a6b3c]">
                                <span>Sandi Seragam</span>
                            </label>
                            <input
                                x-show="passwordMode === 'custom'"
                                x-cloak
                                type="text"
                                x-model="customPassword"
                                placeholder="Min. 6 karakter"
                                class="officer-field sa-mono w-40 rounded-lg bg-white px-2.5 py-1 text-xs"
                            >
                        </div>

                        <div class="flex flex-wrap items-center justify-start gap-2 lg:col-span-6 lg:justify-end">
                            <template x-if="target === 'petugas'">
                                <div class="flex items-center gap-1.5">
                                    <select x-model="bulkCategoryId" class="officer-field rounded-lg bg-white px-2.5 py-1.5 text-xs">
                                        <option value="">Terapkan bidang kosong...</option>
                                        <template x-for="cat in categories" :key="cat.id">
                                            <option :value="String(cat.id)" x-text="cat.nama"></option>
                                        </template>
                                    </select>
                                    <button
                                        type="button"
                                        @click="applyBulkCategory()"
                                        :disabled="!bulkCategoryId"
                                        class="rounded-lg border border-[#c3e6d1] bg-white px-2.5 py-1.5 font-semibold text-[#1a6b3c] hover:bg-[#e8f5ee] disabled:opacity-40"
                                    >Terapkan</button>
                                </div>
                            </template>

                            <template x-if="target === 'mahasiswa'">
                                <div class="flex items-center gap-1.5">
                                    <input
                                        type="text"
                                        x-model="bulkEmailDomain"
                                        placeholder="Buat email kosong (@uinsu.ac.id)"
                                        class="officer-field w-48 rounded-lg bg-white px-2.5 py-1.5 text-xs"
                                    >
                                    <button
                                        type="button"
                                        @click="fillMissingEmails()"
                                        class="rounded-lg border border-[#c3e6d1] bg-white px-2.5 py-1.5 font-semibold text-[#1a6b3c] hover:bg-[#e8f5ee]"
                                    >Isi Email</button>
                                </div>
                            </template>

                            <button
                                type="button"
                                @click="addBlankRow()"
                                class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 font-semibold text-gray-700 hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                            >+ Baris</button>
                        </div>
                    </div>

                    {{-- TABEL PREVIEW & EDIT LANGSUNG --}}
                    <div class="overflow-x-auto rounded-xl border border-gray-200">
                        {{-- TABEL PETUGAS --}}
                        <template x-if="target === 'petugas'">
                            <table class="w-full min-w-[920px] border-collapse text-left text-xs">
                                <thead>
                                    <tr class="border-b border-gray-200 bg-[#f8faf9] text-[10px] font-bold uppercase tracking-wider text-gray-500">
                                        <th class="w-10 px-3 py-2.5 text-center">
                                            <input type="checkbox" @change="toggleAllValid($event.target.checked)" :checked="allValidSelected()" class="h-4 w-4 rounded border-gray-300 text-[#1a6b3c]">
                                        </th>
                                        <th class="w-36 px-2.5 py-2.5">NIP *</th>
                                        <th class="w-44 px-2.5 py-2.5">Nama Petugas *</th>
                                        <th class="w-36 px-2.5 py-2.5">Jabatan</th>
                                        <th class="w-40 px-2.5 py-2.5">Bidang *</th>
                                        <th class="w-44 px-2.5 py-2.5">Email *</th>
                                        <th class="w-32 px-2.5 py-2.5">No HP</th>
                                        <th class="w-36 px-2.5 py-2.5 text-center">Status</th>
                                        <th class="w-10 px-2 py-2.5 text-center"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <template x-for="(row, idx) in previewRows" :key="row._uid">
                                        <tr :class="row.status === 'duplicate' ? 'bg-amber-50/40' : (row.status === 'invalid' ? 'bg-rose-50/40' : 'bg-white')">
                                            <td class="px-3 py-2 text-center align-middle">
                                                <input type="checkbox" x-model="row.selected" :disabled="row.status !== 'valid'" class="h-4 w-4 rounded border-gray-300 text-[#1a6b3c] disabled:opacity-40">
                                            </td>
                                            <td class="px-2 py-2"><input type="text" x-model="row.nip" @input="revalidateAll()" class="sa-mono w-full rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-xs"></td>
                                            <td class="px-2 py-2"><input type="text" x-model="row.nama_petugas" @input="revalidateAll()" class="w-full rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-xs"></td>
                                            <td class="px-2 py-2"><input type="text" x-model="row.jabatan" @input="revalidateAll()" class="w-full rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-xs"></td>
                                            <td class="px-2 py-2">
                                                <select x-model="row.id_kategori" @change="revalidateAll()" class="w-full rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-xs">
                                                    <option value="">-- Pilih --</option>
                                                    <template x-for="cat in categories" :key="cat.id">
                                                        <option :value="String(cat.id)" x-text="cat.nama"></option>
                                                    </template>
                                                </select>
                                            </td>
                                            <td class="px-2 py-2"><input type="email" x-model="row.email" @input="revalidateAll()" class="w-full rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-xs"></td>
                                            <td class="px-2 py-2"><input type="text" x-model="row.no_hp" class="w-full rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-xs"></td>
                                            <td class="px-2.5 py-2 text-center align-middle">
                                                <span
                                                    :title="(row.errors || []).join(' | ')"
                                                    :class="row.status === 'valid'
                                                        ? 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]'
                                                        : (row.status === 'duplicate' ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-rose-200 bg-rose-50 text-rose-700')"
                                                    class="inline-block rounded-full border px-2 py-0.5 text-[10px] font-bold"
                                                    x-text="row.status === 'valid' ? 'Siap Impor' : (row.status === 'duplicate' ? 'Duplikat' : 'Perlu Cek')"
                                                ></span>
                                                <p x-show="(row.errors || []).length > 0" class="mt-0.5 line-clamp-1 text-[10px] text-rose-600" :title="(row.errors || []).join('; ')" x-text="(row.errors || [])[0]"></p>
                                            </td>
                                            <td class="px-2 py-2 text-center align-middle">
                                                <button type="button" @click="removeRow(idx)" class="text-gray-400 hover:text-rose-600" title="Hapus baris">&times;</button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </template>

                        {{-- TABEL MAHASISWA --}}
                        <template x-if="target === 'mahasiswa'">
                            <table class="w-full min-w-[1060px] border-collapse text-left text-xs">
                                <thead>
                                    <tr class="border-b border-gray-200 bg-[#f8faf9] text-[10px] font-bold uppercase tracking-wider text-gray-500">
                                        <th class="w-10 px-3 py-2.5 text-center">
                                            <input type="checkbox" @change="toggleAllValid($event.target.checked)" :checked="allValidSelected()" class="h-4 w-4 rounded border-gray-300 text-[#1a6b3c]">
                                        </th>
                                        <th class="w-32 px-2 py-2.5">NIM *</th>
                                        <th class="w-44 px-2 py-2.5">Nama Mahasiswa *</th>
                                        <th class="w-16 px-2 py-2.5 text-center">JK</th>
                                        <th class="w-20 px-2 py-2.5">Angkatan</th>
                                        <th class="w-16 px-2 py-2.5">Smt</th>
                                        <th class="w-20 px-2 py-2.5">Kelas</th>
                                        <th class="w-44 px-2 py-2.5">Email *</th>
                                        <th class="w-28 px-2 py-2.5">No HP</th>
                                        <th class="w-24 px-2 py-2.5">Status</th>
                                        <th class="w-32 px-2 py-2.5 text-center">Validasi</th>
                                        <th class="w-8 px-1.5 py-2.5"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    <template x-for="(row, idx) in previewRows" :key="row._uid">
                                        <tr :class="row.status === 'duplicate' ? 'bg-amber-50/40' : (row.status === 'invalid' ? 'bg-rose-50/40' : 'bg-white')">
                                            <td class="px-3 py-2 text-center align-middle">
                                                <input type="checkbox" x-model="row.selected" :disabled="row.status !== 'valid'" class="h-4 w-4 rounded border-gray-300 text-[#1a6b3c] disabled:opacity-40">
                                            </td>
                                            <td class="px-1.5 py-2"><input type="text" x-model="row.nim" @input="revalidateAll()" class="sa-mono w-full rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-xs"></td>
                                            <td class="px-1.5 py-2"><input type="text" x-model="row.nama_mhs" @input="revalidateAll()" class="w-full rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-xs"></td>
                                            <td class="px-1.5 py-2">
                                                <select x-model="row.jenis_kelamin" class="w-full rounded-lg border border-gray-200 bg-white px-1.5 py-1.5 text-xs">
                                                    <option value="L">L</option>
                                                    <option value="P">P</option>
                                                </select>
                                            </td>
                                            <td class="px-1.5 py-2"><input type="text" x-model="row.angkatan" maxlength="4" class="sa-mono w-full rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-xs"></td>
                                            <td class="px-1.5 py-2"><input type="number" min="1" max="14" x-model="row.semester" class="sa-mono w-full rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-xs"></td>
                                            <td class="px-1.5 py-2"><input type="text" x-model="row.kelas" class="w-full rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-xs"></td>
                                            <td class="px-1.5 py-2"><input type="email" x-model="row.email" @input="revalidateAll()" class="w-full rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-xs"></td>
                                            <td class="px-1.5 py-2"><input type="text" x-model="row.no_hp" class="w-full rounded-lg border border-gray-200 bg-white px-2 py-1.5 text-xs"></td>
                                            <td class="px-1.5 py-2">
                                                <select x-model="row.status_mhs" class="w-full rounded-lg border border-gray-200 bg-white px-1.5 py-1.5 text-xs">
                                                    <option value="aktif">Aktif</option>
                                                    <option value="cuti">Cuti</option>
                                                    <option value="lulus">Lulus</option>
                                                    <option value="do">DO</option>
                                                </select>
                                            </td>
                                            <td class="px-2 py-2 text-center align-middle">
                                                <span
                                                    :title="(row.errors || []).join(' | ')"
                                                    :class="row.status === 'valid'
                                                        ? 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]'
                                                        : (row.status === 'duplicate' ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-rose-200 bg-rose-50 text-rose-700')"
                                                    class="inline-block rounded-full border px-2 py-0.5 text-[10px] font-bold"
                                                    x-text="row.status === 'valid' ? 'Siap Impor' : (row.status === 'duplicate' ? 'Duplikat' : 'Perlu Cek')"
                                                ></span>
                                                <p x-show="(row.errors || []).length > 0" class="mt-0.5 line-clamp-1 text-[10px] text-rose-600" :title="(row.errors || []).join('; ')" x-text="(row.errors || [])[0]"></p>
                                            </td>
                                            <td class="px-1.5 py-2 text-center align-middle">
                                                <button type="button" @click="removeRow(idx)" class="text-gray-400 hover:text-rose-600" title="Hapus baris">&times;</button>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                        </template>
                    </div>
                </div>
            </div>

            {{-- =============================================================
                 FOOTER WIZARD
                 ============================================================= --}}
            <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-gray-100 bg-white px-5 py-3.5 sm:px-6">
                <div class="text-xs text-gray-500">
                    <template x-if="step === 1">
                        <span>Maksimal 15 MB &middot; Hingga 300 akun per sesi impor.</span>
                    </template>
                    <template x-if="step === 2">
                        <span>Mohon tunggu, sistem sedang membaca berkas secara otomatis.</span>
                    </template>
                    <template x-if="step === 3">
                        <span>
                            Terpilih untuk disimpan:
                            <strong class="sa-mono text-[#1a6b3c]" x-text="selectedValidRows().length"></strong> akun valid
                        </span>
                    </template>
                </div>

                <div class="flex items-center gap-2">
                    <template x-if="step === 1">
                        <div class="flex items-center gap-2">
                            <button type="button" @click="closeModal()" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50">Batal</button>
                            <button
                                type="button"
                                @click="startExtract()"
                                :disabled="!selectedFile"
                                class="officer-submit-btn inline-flex items-center gap-2 rounded-xl px-5 py-2 text-xs font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <span>Ekstrak &amp; Pratinjau</span>
                                <span aria-hidden="true">&rarr;</span>
                            </button>
                        </div>
                    </template>

                    <template x-if="step === 3">
                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="backToUpload()"
                                :disabled="committing"
                                class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50 disabled:opacity-50"
                            >
                                &larr; Unggah Ulang
                            </button>
                            <button
                                type="button"
                                @click="commitSelected()"
                                :disabled="committing || selectedValidRows().length === 0"
                                class="officer-submit-btn inline-flex items-center gap-2 rounded-xl px-5 py-2 text-xs font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <svg x-show="committing" x-cloak class="sa-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path></svg>
                                <span x-text="committing ? 'Menyimpan Massal...' : ('Simpan ' + selectedValidRows().length + ' Akun Terpilih')"></span>
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>

@once
<script>
    function loadPdfJsForImport() {
        if (window.pdfjsLib) return Promise.resolve(window.pdfjsLib);

        return new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
            script.onload = () => {
                if (window.pdfjsLib) {
                    window.pdfjsLib.GlobalWorkerOptions.workerSrc =
                        'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
                    resolve(window.pdfjsLib);
                } else {
                    reject(new Error('PDF.js gagal dimuat.'));
                }
            };
            script.onerror = () => reject(new Error('Gagal mengunduh pustaka PDF.js dari CDN.'));
            document.head.appendChild(script);
        });
    }

    function superAdminMassImportModal(target, extractUrl, commitUrl) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token());

        return {
            target,
            open: false,
            step: 1,
            dragging: false,
            selectedFile: null,

            extracting: false,
            committing: false,
            progressStep: 0,
            progressLabel: 'Mendeteksi tipe berkas...',
            detectedClientBadge: '',
            elapsedSec: 0,
            timer: null,
            errorMessage: '',

            categories: [],
            extractionMode: '',
            extractionNote: '',
            extractedFileName: '',
            extractionDuration: 0,
            previewRows: [],
            dbDuplicateIds: new Set(),
            dbDuplicateEmails: new Set(),

            passwordMode: 'identifier',
            customPassword: '',
            bulkCategoryId: '',
            bulkEmailDomain: '@uinsu.ac.id',

            openModal(cats = []) {
                this.categories = Array.isArray(cats) ? cats : [];
                this.resetState();
                this.open = true;
                document.body.classList.add('overflow-hidden');
            },

            closeModal() {
                this.stopTimer();
                this.open = false;
                document.body.classList.remove('overflow-hidden');
            },

            resetState() {
                this.stopTimer();
                this.step = 1;
                this.dragging = false;
                this.selectedFile = null;
                this.extracting = false;
                this.committing = false;
                this.progressStep = 0;
                this.progressLabel = 'Mendeteksi tipe berkas...';
                this.detectedClientBadge = '';
                this.errorMessage = '';
                this.previewRows = [];
                this.passwordMode = 'identifier';
                this.customPassword = '';
                this.bulkCategoryId = '';
                if (this.$refs.fileInput) this.$refs.fileInput.value = '';
            },

            clearSelectedFile() {
                this.selectedFile = null;
                this.errorMessage = '';
                if (this.$refs.fileInput) this.$refs.fileInput.value = '';
            },

            backToUpload() {
                this.step = 1;
                this.errorMessage = '';
            },

            handleFileSelect(e) {
                const file = e.target.files?.[0];
                if (file) {
                    this.selectedFile = file;
                    this.errorMessage = '';
                }
                e.target.value = '';
            },

            handleDrop(e) {
                this.dragging = false;
                const file = e.dataTransfer?.files?.[0];
                if (file) {
                    this.selectedFile = file;
                    this.errorMessage = '';
                }
            },

            formatFileSize(bytes) {
                if (!bytes) return '0 B';
                if (bytes >= 1048576) return (bytes / 1048576).toFixed(2).replace('.', ',') + ' MB';
                return (bytes / 1024).toFixed(1).replace('.', ',') + ' KB';
            },

            startTimer() {
                this.stopTimer();
                this.elapsedSec = 0;
                const t0 = performance.now();
                this.timer = setInterval(() => {
                    this.elapsedSec = (performance.now() - t0) / 1000;
                }, 100);
            },

            stopTimer() {
                if (this.timer) {
                    clearInterval(this.timer);
                    this.timer = null;
                }
            },

            /**
             * Merekonstruksi baris tabel PDF berdasarkan koordinat Y/X agar baris tidak tercampur.
             */
            reconstructPdfLines(items) {
                const lines = [];
                const yTolerance = 4.5;

                for (const item of items) {
                    const str = String(item.str || '').trim();
                    if (!str) continue;

                    const x = item.transform ? Number(item.transform[4]) : 0;
                    const y = item.transform ? Number(item.transform[5]) : 0;

                    let targetLine = lines.find((l) => Math.abs(l.y - y) <= yTolerance);
                    if (!targetLine) {
                        targetLine = { y, cells: [] };
                        lines.push(targetLine);
                    }
                    targetLine.cells.push({ x, str, width: Number(item.width || 0) });
                }

                lines.sort((a, b) => b.y - a.y);

                return lines.map((line) => {
                    line.cells.sort((a, b) => a.x - b.x);
                    let out = '';
                    let prevEnd = null;
                    for (const c of line.cells) {
                        if (prevEnd !== null) {
                            const gap = c.x - prevEnd;
                            out += gap > 14 ? ' | ' : ' ';
                        }
                        out += c.str;
                        prevEnd = c.x + (c.width > 0 ? c.width : c.str.length * 4.5);
                    }
                    return out.trim();
                }).filter(Boolean).join('\n');
            },

            /**
             * Kompresi gambar > 350 KB langsung di browser sebelum unggah OCR agar proses jauh lebih cepat.
             */
            async compressImageClientSide(file) {
                if (!file || file.size <= 350 * 1024 || typeof createImageBitmap !== 'function') {
                    return file;
                }
                try {
                    const bitmap = await createImageBitmap(file);
                    const maxSide = 1280;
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

                    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.76));
                    if (blob && blob.size < file.size) {
                        const baseName = file.name.replace(/\.[^.]+$/, '');
                        return new File([blob], baseName + '.jpg', { type: 'image/jpeg' });
                    }
                } catch (e) {
                    // fallback ke berkas asli
                }
                return file;
            },

            async startExtract() {
                if (!this.selectedFile || this.extracting) return;

                this.extracting = true;
                this.errorMessage = '';
                this.step = 2;
                this.progressStep = 0;
                this.progressLabel = 'Mendeteksi tipe berkas & lapisan teks...';
                this.detectedClientBadge = 'Analisis Otomatis';
                this.startTimer();

                try {
                    const formData = new FormData();
                    const ext = (this.selectedFile.name.split('.').pop() || '').toLowerCase();

                    if (ext === 'pdf') {
                        this.progressLabel = 'Memeriksa halaman PDF (teks digital vs scan)...';
                        const pdfjs = await loadPdfJsForImport();
                        const arrayBuf = await this.selectedFile.arrayBuffer();
                        const pdfDoc = await pdfjs.getDocument({ data: arrayBuf }).promise;
                        const maxPages = Math.min(pdfDoc.numPages, 8);

                        // Ekstrak seluruh halaman secara paralel
                        const pageJobs = [];
                        for (let p = 1; p <= maxPages; p++) {
                            pageJobs.push((async () => {
                                const page = await pdfDoc.getPage(p);
                                const txt = await page.getTextContent();
                                const reconstructed = this.reconstructPdfLines(txt.items || []);
                                const alnumCount = (reconstructed.match(/[a-zA-Z0-9]/g) || []).length;
                                return { pageNum: p, page, text: reconstructed, isScan: alnumCount < 45 };
                            })());
                        }

                        const pagesInfo = await Promise.all(pageJobs);
                        const scanPages = pagesInfo.filter((p) => p.isScan);
                        const digitalPages = pagesInfo.filter((p) => !p.isScan);

                        this.progressStep = 1;

                        if (digitalPages.length > 0) {
                            const combinedText = digitalPages
                                .map((p) => `--- HALAMAN ${p.pageNum} ---\n${p.text}`)
                                .join('\n');
                            formData.append('pdf_text', combinedText);
                        }

                        if (scanPages.length > 0) {
                            this.detectedClientBadge = digitalPages.length > 0
                                ? `PDF Hibrida (${digitalPages.length} teks · ${scanPages.length} OCR)`
                                : `PDF Scan · OCR Otomatis (${scanPages.length} hal)`;
                            this.progressLabel = `Merender ${scanPages.length} halaman scan secara paralel...`;

                            const renderedImages = await Promise.all(scanPages.map(async (pInfo) => {
                                const baseVp = pInfo.page.getViewport({ scale: 1.0 });
                                const scale = Math.max(1.0, Math.min(1.4, 1280 / Math.max(baseVp.width, 1)));
                                const viewport = pInfo.page.getViewport({ scale });
                                const canvas = document.createElement('canvas');
                                const ctx = canvas.getContext('2d');
                                canvas.width = Math.round(viewport.width);
                                canvas.height = Math.round(viewport.height);
                                ctx.fillStyle = '#ffffff';
                                ctx.fillRect(0, 0, canvas.width, canvas.height);
                                await pInfo.page.render({ canvasContext: ctx, viewport }).promise;
                                return canvas.toDataURL('image/jpeg', 0.74);
                            }));

                            formData.append('ocr_images_json', JSON.stringify(renderedImages));
                            this.progressLabel = 'Menjalankan OCR cerdas & menyusun kolom akun...';
                        } else {
                            this.detectedClientBadge = `PDF Digital · Non-OCR (${digitalPages.length} hal)`;
                            this.progressLabel = 'Memetakan teks PDF ke tabel akun...';
                        }

                        formData.append('file', new Blob([], { type: 'application/pdf' }), this.selectedFile.name);
                    } else if (['jpg', 'jpeg', 'png', 'webp'].includes(ext)) {
                        this.detectedClientBadge = 'Gambar · OCR Otomatis';
                        this.progressLabel = 'Mengoptimalkan ukuran gambar untuk OCR cepat...';
                        const optimizedImg = await this.compressImageClientSide(this.selectedFile);
                        this.progressStep = 1;
                        this.progressLabel = 'Membaca tabel gambar dengan Gemini Vision OCR...';
                        formData.append('file', optimizedImg, optimizedImg.name);
                    } else if (ext === 'docx') {
                        this.detectedClientBadge = 'Word · Deteksi Otomatis';
                        this.progressStep = 1;
                        this.progressLabel = 'Membaca tabel teks / gambar scan dokumen Word...';
                        formData.append('file', this.selectedFile);
                    } else {
                        this.detectedClientBadge = 'Spreadsheet · Non-OCR Cepat';
                        this.progressStep = 1;
                        this.progressLabel = 'Membaca kolom spreadsheet secara instan...';
                        formData.append('file', this.selectedFile);
                    }

                    this.progressStep = 2;

                    const res = await fetch(extractUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: formData,
                    });

                    const json = await res.json();
                    if (!res.ok) {
                        this.errorMessage = json?.message || 'Gagal mengekstrak data dari berkas.';
                        this.step = 1;
                        return;
                    }

                    if (Array.isArray(json.categories) && json.categories.length) {
                        this.categories = json.categories;
                    }

                    this.extractionMode = json.extraction_mode || 'Ekstraksi Otomatis';
                    this.extractionNote = json.extraction_note || '';
                    this.extractedFileName = json.file_name || this.selectedFile.name;
                    this.extractionDuration = json.duration_sec || 0;
                    this.previewRows = Array.isArray(json.rows) ? json.rows : [];

                    this.dbDuplicateIds = new Set();
                    this.dbDuplicateEmails = new Set();
                    const idKey = this.target === 'petugas' ? 'nip' : 'nim';
                    for (const r of this.previewRows) {
                        for (const err of (r.errors || [])) {
                            if (err.includes('sudah terdaftar di sistem')) {
                                if (err.toLowerCase().includes('email') && r.email) {
                                    this.dbDuplicateEmails.add(r.email.toLowerCase().trim());
                                } else if (r[idKey]) {
                                    this.dbDuplicateIds.add(String(r[idKey]).trim());
                                }
                            }
                        }
                    }

                    this.step = 3;
                } catch (err) {
                    this.errorMessage = err?.message || 'Terjadi kendala saat memproses berkas.';
                    this.step = 1;
                } finally {
                    this.stopTimer();
                    this.extracting = false;
                }
            },

            revalidateAll() {
                const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                const seenIds = new Set();
                const seenEmails = new Set();

                for (const row of this.previewRows) {
                    const errs = [];
                    let isDup = false;
                    const email = String(row.email || '').trim().toLowerCase();

                    if (this.target === 'petugas') {
                        const nip = String(row.nip || '').replace(/\s+/g, '');
                        const nama = String(row.nama_petugas || '').trim();
                        if (nip.length < 5) errs.push('NIP min. 5 karakter');
                        if (nama.length < 3) errs.push('Nama wajib diisi');
                        if (!emailRegex.test(email)) errs.push('Email tidak valid');
                        if (!row.id_kategori) errs.push('Pilih bidang');

                        if (nip && this.dbDuplicateIds.has(nip)) {
                            isDup = true; errs.push('NIP sudah terdaftar di sistem');
                        } else if (nip && seenIds.has(nip)) {
                            isDup = true; errs.push('NIP ganda dalam berkas');
                        }

                        if (email && this.dbDuplicateEmails.has(email)) {
                            isDup = true; errs.push('Email sudah terdaftar di sistem');
                        } else if (email && seenEmails.has(email)) {
                            isDup = true; errs.push('Email ganda dalam berkas');
                        }

                        if (nip) seenIds.add(nip);
                    } else {
                        const nim = String(row.nim || '').replace(/\s+/g, '');
                        const nama = String(row.nama_mhs || '').trim();
                        if (nim.length < 5) errs.push('NIM min. 5 karakter');
                        if (nama.length < 3) errs.push('Nama wajib diisi');
                        if (!emailRegex.test(email)) errs.push('Email tidak valid');

                        if (nim && this.dbDuplicateIds.has(nim)) {
                            isDup = true; errs.push('NIM sudah terdaftar di sistem');
                        } else if (nim && seenIds.has(nim)) {
                            isDup = true; errs.push('NIM ganda dalam berkas');
                        }

                        if (email && this.dbDuplicateEmails.has(email)) {
                            isDup = true; errs.push('Email sudah terdaftar di sistem');
                        } else if (email && seenEmails.has(email)) {
                            isDup = true; errs.push('Email ganda dalam berkas');
                        }

                        if (nim) seenIds.add(nim);
                    }

                    if (email) seenEmails.add(email);

                    const prevStatus = row.status;
                    row.errors = errs;
                    row.status = isDup ? 'duplicate' : (errs.length > 0 ? 'invalid' : 'valid');

                    if (row.status !== 'valid') {
                        row.selected = false;
                    } else if (prevStatus !== 'valid') {
                        row.selected = true;
                    }
                }
            },

            liveStats() {
                let valid = 0, duplicate = 0, invalid = 0;
                for (const r of this.previewRows) {
                    if (r.status === 'valid') valid++;
                    else if (r.status === 'duplicate') duplicate++;
                    else invalid++;
                }
                return { valid, duplicate, invalid };
            },

            selectedValidRows() {
                return this.previewRows.filter((r) => r.selected && r.status === 'valid');
            },

            allValidSelected() {
                const valids = this.previewRows.filter((r) => r.status === 'valid');
                return valids.length > 0 && valids.every((r) => r.selected);
            },

            toggleAllValid(checked) {
                for (const r of this.previewRows) {
                    if (r.status === 'valid') r.selected = checked;
                }
            },

            applyBulkCategory() {
                if (!this.bulkCategoryId) return;
                for (const r of this.previewRows) {
                    if (!r.id_kategori) r.id_kategori = this.bulkCategoryId;
                }
                this.revalidateAll();
            },

            fillMissingEmails() {
                let domain = String(this.bulkEmailDomain || '@uinsu.ac.id').trim();
                if (!domain.startsWith('@')) domain = '@' + domain;
                for (const r of this.previewRows) {
                    if (!String(r.email || '').trim() && String(r.nim || '').trim().length >= 5) {
                        r.email = String(r.nim).replace(/\s+/g, '') + domain;
                    }
                }
                this.revalidateAll();
            },

            addBlankRow() {
                const uid = 'manual-' + Date.now() + '-' + Math.random().toString(36).slice(2, 6);
                if (this.target === 'petugas') {
                    this.previewRows.push({
                        _uid: uid, selected: false, status: 'invalid', errors: ['Lengkapi data'],
                        nip: '', nama_petugas: '', jabatan: 'Staf Bidang', id_kategori: '', email: '', no_hp: '',
                    });
                } else {
                    this.previewRows.push({
                        _uid: uid, selected: false, status: 'invalid', errors: ['Lengkapi data'],
                        nim: '', nama_mhs: '', jenis_kelamin: 'L', angkatan: String(new Date().getFullYear()),
                        semester: '1', kelas: '-', email: '', no_hp: '', alamat: '-', status_mhs: 'aktif',
                    });
                }
                this.revalidateAll();
            },

            removeRow(index) {
                this.previewRows.splice(index, 1);
                this.revalidateAll();
            },

            async commitSelected() {
                const chosen = this.selectedValidRows();
                if (chosen.length === 0 || this.committing) return;

                if (this.passwordMode === 'custom' && this.customPassword.trim().length < 6) {
                    this.errorMessage = 'Kata sandi seragam minimal 6 karakter.';
                    return;
                }

                this.committing = true;
                this.errorMessage = '';

                try {
                    const res = await fetch(commitUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify({
                            rows: chosen,
                            password_mode: this.passwordMode,
                            custom_password: this.passwordMode === 'custom' ? this.customPassword.trim() : null,
                        }),
                    });

                    const json = await res.json();
                    if (!res.ok) {
                        this.errorMessage = json?.message || 'Gagal menyimpan data impor massal.';
                        return;
                    }

                    this.closeModal();
                    window.dispatchEvent(new CustomEvent('silapma:mass-import-completed', {
                        detail: {
                            target: this.target,
                            message: json?.message || 'Impor massal berhasil.',
                            summary: json?.summary || null,
                        },
                    }));
                } catch (e) {
                    this.errorMessage = 'Koneksi terputus saat menyimpan akun massal.';
                } finally {
                    this.committing = false;
                }
            },
        };
    }
</script>
@endonce