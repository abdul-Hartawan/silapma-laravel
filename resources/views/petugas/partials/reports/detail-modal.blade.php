{{-- =========================================================================
     MODAL DETAIL ANONIM (PENGADUAN + PREVIEW LAMPIRAN, TRANSKRIP AI, & AUDIT KB)
     ========================================================================= --}}
<template x-teleport="body">
    <div
        x-data="{
            evidenceLightbox: null,
            openEvidenceLightbox(item) {
                if (!item || !item.evidence_exists || !item.evidence_preview_url) return;
                this.evidenceLightbox = {
                    name: item.evidence_name || 'Lampiran Pengaduan',
                    meta: [item.evidence_ext, item.evidence_size_label].filter(Boolean).join(' · '),
                    isPdf: Boolean(item.evidence_is_pdf),
                    isImage: Boolean(item.evidence_is_image),
                    previewUrl: item.evidence_preview_url,
                    downloadUrl: item.evidence_download_url,
                };
            },
            closeEvidenceLightbox() {
                this.evidenceLightbox = null;
            }
        }"
        x-effect="if (!detailModal) evidenceLightbox = null"
    >
        {{-- MODAL DETAIL UTAMA --}}
        <div
            x-show="detailModal"
            x-transition.opacity
            x-cloak
            @keydown.escape.window="if (evidenceLightbox) { closeEvidenceLightbox(); } else if (detailModal) { closeDetailModal(); }"
            class="fixed inset-0 z-[97] !m-0 flex items-center justify-center bg-[#0f2419]/55 p-3 backdrop-blur-[2px] sm:p-5"
            role="dialog"
            aria-modal="true"
            aria-label="Rincian Data Laporan Anonim"
        >
            <div
                @click.outside="if (!evidenceLightbox) closeDetailModal()"
                class="flex max-h-[90dvh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl"
            >
                {{-- Sticky Header Modal --}}
                <div class="flex shrink-0 items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                class="rounded-md border border-[#c3e6d1] bg-[#e8f5ee] px-2 py-0.5 font-mono text-xs font-bold text-[#1a6b3c]"
                                x-text="detailModal?.type === 'complaint'
                                    ? (detailModal?.item?.kode_pengaduan || 'PENGADUAN')
                                    : (detailModal?.type === 'ai'
                                        ? (detailModal?.item?.kode_sesi || 'SESI AI')
                                        : (detailModal?.item?.kode_butir || 'PEDOMAN'))"
                            ></span>

                            <span
                                class="text-xs font-medium text-gray-400"
                                x-text="detailModal?.type === 'complaint'
                                    ? 'Rincian Pengaduan Anonim'
                                    : (detailModal?.type === 'ai' ? 'Transkrip Konsultasi Tersensor' : 'Audit Butir Basis Pengetahuan')"
                            ></span>
                        </div>

                        <h3
                            class="brand mt-1.5 break-words text-lg font-bold leading-snug text-gray-900"
                            x-text="detailModal?.type === 'complaint'
                                ? detailModal?.item?.judul
                                : (detailModal?.type === 'ai'
                                    ? 'Percakapan Asisten AI'
                                    : detailModal?.item?.judul)"
                        ></h3>
                    </div>

                    <button
                        type="button"
                        @click="closeDetailModal()"
                        class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                        aria-label="Tutup jendela rincian"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Body Scrollable --}}
                <div class="flex-1 overflow-y-auto px-5 py-5 sm:px-6">

                    {{-- =========================================================
                         TIPE 1: DETAIL PENGADUAN ANONIM + LAMPIRAN BUKTI
                         ========================================================= --}}
                    <template x-if="detailModal?.type === 'complaint'">
                        <div class="space-y-5">
                            {{-- Strip Metadata --}}
                            <div class="grid grid-cols-2 gap-3 rounded-xl border border-gray-200/80 bg-[#f8faf9] p-4 text-xs sm:grid-cols-4">
                                <div>
                                    <p class="text-[11px] text-gray-400">Status</p>
                                    <span
                                        :class="statusBadgeClass(detailModal.item.status)"
                                        class="mt-1 inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                    >
                                        <span :class="statusDotClass(detailModal.item.status)" class="h-1.5 w-1.5 rounded-full"></span>
                                        <span x-text="detailModal.item.status_label"></span>
                                    </span>
                                </div>
                                <div>
                                    <p class="text-[11px] text-gray-400">Tanggal Masuk</p>
                                    <p class="mt-1 font-semibold text-gray-900" x-text="detailModal.item.tanggal_label"></p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-gray-400">Lama Penanganan</p>
                                    <p class="mt-1 font-semibold tabular-nums text-gray-900" x-text="detailModal.item.durasi_label"></p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-gray-400">Bukti Lampiran</p>
                                    <p
                                        class="mt-1 font-semibold"
                                        :class="detailModal.item.has_evidence ? 'text-[#1a6b3c]' : 'text-gray-500'"
                                        x-text="detailModal.item.evidence_label"
                                    ></p>
                                </div>
                            </div>

                            {{-- Isi Pengaduan --}}
                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-gray-400">Uraian Pengaduan (Pelapor Anonim)</p>
                                <div class="mt-2 rounded-xl border border-gray-100 bg-white p-4">
                                    <p class="whitespace-pre-line break-words text-sm leading-relaxed text-gray-700" x-text="detailModal.item.isi_lengkap"></p>
                                </div>
                            </div>

                            {{-- Tanggapan Resmi Petugas --}}
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">Tanggapan Resmi Petugas</p>
                                    <span class="text-[11px] text-gray-400" x-text="detailModal.item.tanggal_tanggapan_label"></span>
                                </div>

                                <template x-if="detailModal.item.tanggapan">
                                    <div class="mt-2 rounded-xl border border-[#c3e6d1] bg-[#f4faf6] p-4">
                                        <p class="text-xs font-bold text-[#0f3d23]" x-text="detailModal.item.petugas_penanggap || 'Petugas Bidang'"></p>
                                        <p class="mt-1.5 whitespace-pre-line break-words text-sm leading-relaxed text-gray-700" x-text="detailModal.item.tanggapan"></p>
                                    </div>
                                </template>

                                <template x-if="!detailModal.item.tanggapan">
                                    <div class="mt-2 rounded-xl border border-dashed border-gray-200 bg-gray-50/70 px-4 py-5 text-center text-xs text-gray-500">
                                        Belum ada tanggapan resmi yang tercatat untuk pengaduan ini.
                                    </div>
                                </template>
                            </div>

                            {{-- Kartu Lampiran Bukti Pengaduan (Jika Ada) --}}
                            <template x-if="detailModal.item.has_evidence">
                                <div class="rounded-xl border border-[#c3e6d1] bg-[#f4faf6] p-4">
                                    <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">
                                        Lampiran Bukti Pengaduan
                                    </p>

                                    <div class="mt-2.5 flex flex-col justify-between gap-3.5 sm:flex-row sm:items-center">
                                        <div class="flex min-w-0 items-center gap-3.5">
                                            {{-- Preview Gambar Kecil --}}
                                            <template x-if="detailModal.item.evidence_is_image && detailModal.item.evidence_exists && detailModal.item.evidence_preview_url">
                                                <button
                                                    type="button"
                                                    @click="openEvidenceLightbox(detailModal.item)"
                                                    title="Klik untuk memperbesar gambar lampiran"
                                                    class="group relative h-16 w-20 shrink-0 overflow-hidden rounded-xl border border-[#c3e6d1] bg-white shadow-2xs"
                                                >
                                                    <img
                                                        :src="detailModal.item.evidence_preview_url"
                                                        :alt="detailModal.item.evidence_name || 'Lampiran Pengaduan'"
                                                        loading="lazy"
                                                        class="h-full w-full object-cover transition duration-200 group-hover:scale-105"
                                                    >
                                                </button>
                                            </template>

                                            {{-- Preview Ikon PDF --}}
                                            <template x-if="detailModal.item.evidence_is_pdf || !detailModal.item.evidence_is_image || !detailModal.item.evidence_exists">
                                                <span
                                                    :class="detailModal.item.evidence_is_pdf
                                                        ? 'border-rose-200 bg-rose-50 text-rose-600'
                                                        : 'border-[#c3e6d1] bg-white text-[#1a6b3c]'"
                                                    class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-xl border shadow-2xs"
                                                >
                                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                                    </svg>
                                                    <span class="mt-0.5 text-[9px] font-bold tracking-wider" x-text="detailModal.item.evidence_ext || 'FILE'"></span>
                                                </span>
                                            </template>

                                            {{-- Nama & Ukuran Berkas --}}
                                            <div class="min-w-0">
                                                <p
                                                    class="truncate text-sm font-semibold text-[#0f291a]"
                                                    :title="detailModal.item.evidence_name"
                                                    x-text="detailModal.item.evidence_name || 'Lampiran Pengaduan'"
                                                ></p>
                                                <p class="mt-0.5 text-xs text-gray-500">
                                                    <span x-text="detailModal.item.evidence_ext || 'FILE'"></span>
                                                    <span x-show="detailModal.item.evidence_size_label"> &middot; <span x-text="detailModal.item.evidence_size_label"></span></span>
                                                    <span x-show="!detailModal.item.evidence_exists" class="text-rose-600"> &middot; Berkas tidak ditemukan di server</span>
                                                </p>
                                            </div>
                                        </div>

                                        {{-- Tombol Lihat & Download --}}
                                        <template x-if="detailModal.item.evidence_exists">
                                            <div class="flex shrink-0 items-center gap-2">
                                                <button
                                                    type="button"
                                                    x-show="detailModal.item.evidence_is_image || detailModal.item.evidence_is_pdf"
                                                    @click="openEvidenceLightbox(detailModal.item)"
                                                    class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-[#c3e6d1] bg-white px-3.5 py-2 text-xs font-semibold text-[#1a6b3c] transition hover:border-[#1a6b3c] hover:bg-[#e8f5ee] sm:flex-none"
                                                >
                                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                                    </svg>
                                                    <span>Lihat</span>
                                                </button>

                                                <a
                                                    :href="detailModal.item.evidence_download_url"
                                                    class="officer-submit-btn inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-semibold sm:flex-none"
                                                >
                                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                                    </svg>
                                                    <span>Download</span>
                                                </a>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            </template>

                            
                        </div>
                    </template>

                    {{-- =========================================================
                         TIPE 2: DETAIL TRANSKRIP KONSULTASI AI (TERSENSOR)
                         ========================================================= --}}
                    <template x-if="detailModal?.type === 'ai'">
                        <div class="space-y-5">
                            <div class="grid grid-cols-2 gap-3 rounded-xl border border-gray-200/80 bg-[#f8faf9] p-4 text-xs sm:grid-cols-4">
                                <div>
                                    <p class="text-[11px] text-gray-400">Resolusi</p>
                                    <span
                                        :class="aiResolutionBadgeClass(detailModal.item.status_resolusi)"
                                        class="mt-1 inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                        x-text="detailModal.item.status_label"
                                    ></span>
                                </div>
                                <div>
                                    <p class="text-[11px] text-gray-400">Waktu</p>
                                    <p class="mt-1 font-semibold text-gray-900" x-text="detailModal.item.waktu_label"></p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-gray-400">Pemetaan Bidang</p>
                                    <p class="mt-1 font-semibold text-gray-900" x-text="detailModal.item.match_source_label"></p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-gray-400">Model AI</p>
                                    <p class="mt-1 truncate font-mono text-[11px] font-semibold text-gray-700" x-text="detailModal.item.model_used"></p>
                                </div>
                            </div>

                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-gray-400">Pertanyaan Mahasiswa (Anonim)</p>
                                <div class="mt-2 rounded-xl border border-gray-100 bg-white p-4">
                                    <p class="whitespace-pre-line break-words text-sm font-medium leading-relaxed text-gray-900" x-text="detailModal.item.pertanyaan"></p>
                                </div>
                            </div>

                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">Jawaban Asisten AI (Tersensor)</p>
                                <div class="mt-2 rounded-xl border border-[#c3e6d1] bg-[#f4faf6] p-4">
                                    <p class="whitespace-pre-line break-words text-sm leading-relaxed text-gray-700" x-text="detailModal.item.jawaban_lengkap"></p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-gray-200/80 bg-[#f8faf9] px-4 py-3 text-xs">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="font-bold text-gray-500">Rujukan:</span>
                                    <template x-if="(detailModal.item.citations || []).length === 0">
                                        <span class="text-gray-400">Tidak ada rujukan pedoman</span>
                                    </template>
                                    <template x-for="code in (detailModal.item.citations || [])" :key="code">
                                        <span class="rounded-md border border-[#c3e6d1] bg-[#e8f5ee] px-2 py-0.5 font-mono text-[10px] font-bold text-[#1a6b3c]" x-text="code"></span>
                                    </template>
                                </div>

                                <template x-if="detailModal.item.suggest_complaint && detailModal.item.suggested_title">
                                    <span class="rounded-lg bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800" x-text="'Saran Pengaduan: ' + detailModal.item.suggested_title"></span>
                                </template>
                            </div>
                        </div>
                    </template>

                    {{-- =========================================================
                         TIPE 3: DETAIL AUDIT BUTIR BASIS PENGETAHUAN
                         ========================================================= --}}
                    <template x-if="detailModal?.type === 'knowledge'">
                        <div class="space-y-5">
                            <div class="grid grid-cols-2 gap-3 rounded-xl border border-gray-200/80 bg-[#f8faf9] p-4 text-xs sm:grid-cols-4">
                                <div>
                                    <p class="text-[11px] text-gray-400">Status Audit</p>
                                    <span
                                        :class="kbHealthBadgeClass(detailModal.item.health_status)"
                                        class="mt-1 inline-flex rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                                        x-text="detailModal.item.health_label"
                                    ></span>
                                </div>
                                <div>
                                    <p class="text-[11px] text-gray-400">Dirujuk AI</p>
                                    <p class="mt-1 font-mono font-bold text-gray-900">
                                        <span x-text="detailModal.item.citation_count_total + 'x'"></span>
                                        <span class="font-sans text-[10px] font-normal text-gray-400" x-text="' (periode ' + detailModal.item.citation_count_period + 'x)'"></span>
                                    </p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-gray-400">Terakhir Dirujuk</p>
                                    <p class="mt-1 font-semibold text-gray-900" x-text="detailModal.item.last_cited_label"></p>
                                </div>
                                <div>
                                    <p class="text-[11px] text-gray-400">Pengelola</p>
                                    <p class="mt-1 font-semibold text-gray-900" x-text="detailModal.item.pengelola_label"></p>
                                </div>
                            </div>

                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-gray-400">Sumber Pedoman</p>
                                <p class="mt-1.5 text-sm font-semibold text-gray-900" x-text="detailModal.item.sumber_pedoman"></p>
                            </div>

                            <div>
                                <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-gray-400">Ringkasan Isi Pedoman</p>
                                <div class="mt-2 rounded-xl border border-gray-100 bg-white p-4">
                                    <p class="whitespace-pre-line break-words text-sm leading-relaxed text-gray-700" x-text="detailModal.item.konten_ringkas"></p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-gray-200/80 bg-[#f8faf9] px-4 py-3 text-xs">
                                <div>
                                    <span class="font-bold text-gray-500">Dokumen Sumber:</span>
                                    <span class="ml-1 font-semibold text-[#1a6b3c]" x-text="detailModal.item.has_document ? detailModal.item.source_file_name : 'Input manual (belum terlampir PDF)'"></span>
                                </div>
                                <span class="font-mono text-[11px] text-gray-400" x-text="detailModal.item.source_file_size_label"></span>
                            </div>
                        </div>
                    </template>
                </div>

                {{-- Footer Modal --}}
                <div class="flex shrink-0 items-center justify-between gap-3 border-t border-gray-100 bg-white px-5 py-3.5 sm:px-6">
                    <span class="text-xs text-gray-400">Identitas mahasiswa terlindungi (Mode Anonim).</span>
                    <button
                        type="button"
                        @click="closeDetailModal()"
                        class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        {{-- =====================================================================
             LIGHTBOX PRATINJAU PENUH LAMPIRAN PENGADUAN (GAMBAR & PDF)
             ===================================================================== --}}
        <div
            x-show="evidenceLightbox"
            x-transition.opacity
            x-cloak
            class="fixed inset-0 z-[105] !m-0 flex items-center justify-center bg-[#0f2419]/75 p-4 backdrop-blur-[2px]"
            role="dialog"
            aria-modal="true"
            aria-label="Pratinjau Lampiran Pengaduan"
        >
            <div
                @click.outside="closeEvidenceLightbox()"
                class="flex max-h-[90dvh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
            >
                <div class="flex items-center justify-between gap-4 border-b border-gray-100 px-5 py-4">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">Pratinjau Lampiran Bukti</p>
                        <h3 class="truncate text-sm font-bold text-gray-900" x-text="evidenceLightbox?.name"></h3>
                    </div>
                    <button
                        type="button"
                        @click="closeEvidenceLightbox()"
                        class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                        aria-label="Tutup pratinjau lampiran"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="flex flex-1 items-center justify-center overflow-auto bg-[#f3f7f4] p-4">
                    <template x-if="evidenceLightbox && evidenceLightbox.isPdf">
                        <iframe :src="evidenceLightbox.previewUrl" class="h-[68vh] w-full rounded-xl border border-gray-200 bg-white"></iframe>
                    </template>
                    <template x-if="evidenceLightbox && evidenceLightbox.isImage">
                        <img
                            :src="evidenceLightbox.previewUrl"
                            :alt="evidenceLightbox.name"
                            class="max-h-[68vh] max-w-full rounded-xl object-contain shadow-md"
                        >
                    </template>
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-gray-100 px-5 py-3.5">
                    <span class="text-xs text-gray-400" x-text="evidenceLightbox?.meta"></span>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="closeEvidenceLightbox()"
                            class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50"
                        >
                            Tutup
                        </button>
                        <a
                            x-show="evidenceLightbox?.downloadUrl"
                            :href="evidenceLightbox?.downloadUrl"
                            class="officer-submit-btn rounded-xl px-4 py-2 text-xs font-semibold"
                        >
                            Download Lampiran
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>