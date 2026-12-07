{{-- =========================================================================
     1. MODAL DETAIL PENGADUAN ANONIM (READ-ONLY + PREVIEW LAMPIRAN)
     ========================================================================= --}}
<template x-teleport="body">
    <div
        x-show="detailModal"
        x-transition.opacity
        x-cloak
        @keydown.escape.window="if (evidenceLightbox) { closeEvidenceLightbox(); } else if (rerouteModal) { closeRerouteModal(); } else if (detailModal) { closeDetailModal(); }"
        class="fixed inset-0 z-[90] !m-0 flex items-center justify-center bg-[#0d2318]/55 p-3 backdrop-blur-[2px] sm:p-5"
        role="dialog"
        aria-modal="true"
        aria-label="Detail Pengaduan Lintas Bidang"
    >
        <div
            @click.outside="if (!evidenceLightbox && !rerouteModal) closeDetailModal()"
            class="sa-modal-panel flex max-h-[90dvh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl"
        >
            {{-- Header Modal --}}
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span
                            class="sa-mono rounded-md border border-[#c3e6d1] bg-[#e8f5ee] px-2 py-0.5 text-xs font-bold text-[#1a6b3c]"
                            x-text="detailModal?.kode_pengaduan || 'PENGADUAN'"
                        ></span>
                        <span
                            class="rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-semibold text-gray-700"
                            x-text="detailModal?.bidang_nama"
                        ></span>
                        <span class="text-[11px] font-medium text-gray-400">Mode Pengawasan Anonim</span>
                    </div>

                    <h3 class="brand mt-2 break-words text-lg font-bold leading-snug text-gray-900" x-text="detailModal?.judul"></h3>
                </div>

                <button
                    type="button"
                    @click="closeDetailModal()"
                    class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                    aria-label="Tutup jendela detail"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Body Scrollable --}}
            <div class="flex-1 space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
                {{-- Strip Metadata --}}
                <div class="grid grid-cols-2 gap-3 rounded-xl border border-gray-200/80 bg-[#f8faf9] p-4 text-xs sm:grid-cols-4">
                    <div>
                        <p class="text-[11px] text-gray-400">Status</p>
                        <span
                            :class="statusBadgeClass(detailModal?.status)"
                            class="mt-1 inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                        >
                            <span :class="statusDotClass(detailModal?.status)" class="h-1.5 w-1.5 rounded-full"></span>
                            <span x-text="detailModal?.status_label"></span>
                        </span>
                    </div>
                    <div>
                        <p class="text-[11px] text-gray-400">Tanggal Masuk</p>
                        <p class="mt-1 font-semibold text-gray-900" x-text="detailModal?.tanggal_label"></p>
                    </div>
                    <div>
                        <p class="text-[11px] text-gray-400">Lama Penanganan</p>
                        <p class="mt-1 font-semibold tabular-nums text-gray-900" x-text="detailModal?.durasi_label"></p>
                    </div>
                    <div>
                        <p class="text-[11px] text-gray-400">Bukti Lampiran</p>
                        <p
                            class="mt-1 font-semibold"
                            :class="detailModal?.has_evidence ? 'text-[#1a6b3c]' : 'text-gray-500'"
                            x-text="detailModal?.evidence_label"
                        ></p>
                    </div>
                </div>

                {{-- Riwayat Alih Bidang (Jika Pernah Dialihkan Super Admin) --}}
                <template x-if="detailModal?.is_rerouted">
                    <div class="rounded-xl border border-[#e6d7b1] bg-[#fcf8ee] p-4 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold uppercase tracking-[0.12em] text-[#8a651a]">Riwayat Alih Bidang</span>
                            <span class="sa-mono text-[11px] text-[#8a651a]/80" x-text="detailModal.rerouted_at_label"></span>
                        </div>
                        <p class="mt-1.5 font-medium text-[#5c420e]">
                            Dialihkan ke <strong x-text="detailModal.bidang_nama"></strong> oleh <span x-text="detailModal.rerouted_by_label"></span>.
                        </p>
                        <p x-show="detailModal.reroute_note" class="mt-1 leading-relaxed text-[#6b5019]">
                            Catatan: <span x-text="detailModal.reroute_note"></span>
                        </p>
                    </div>
                </template>

                {{-- Isi Pengaduan Anonim --}}
                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-gray-400">Uraian Pengaduan (Pelapor Anonim)</p>
                    <div class="mt-2 rounded-xl border border-gray-100 bg-white p-4">
                        <p class="whitespace-pre-line break-words text-sm leading-relaxed text-gray-700" x-text="detailModal?.isi_lengkap"></p>
                    </div>
                </div>

                {{-- Kartu Lampiran Bukti Pengaduan (Gambar Thumbnail / Ikon PDF) --}}
                <template x-if="detailModal?.has_evidence">
                    <div class="rounded-xl border border-[#c3e6d1] bg-[#f4faf6] p-4">
                        <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">
                            Lampiran Bukti Pengaduan
                        </p>

                        <div class="mt-2.5 flex flex-col justify-between gap-3.5 sm:flex-row sm:items-center">
                            <div class="flex min-w-0 items-center gap-3.5">
                                {{-- Preview Gambar Kecil --}}
                                <template x-if="detailModal.evidence_is_image && detailModal.evidence_exists && detailModal.evidence_preview_url">
                                    <button
                                        type="button"
                                        @click="openEvidenceLightbox(detailModal)"
                                        title="Klik untuk memperbesar gambar lampiran"
                                        class="group relative h-16 w-20 shrink-0 overflow-hidden rounded-xl border border-[#c3e6d1] bg-white shadow-2xs"
                                    >
                                        <img
                                            :src="detailModal.evidence_preview_url"
                                            :alt="detailModal.evidence_name || 'Lampiran Pengaduan'"
                                            loading="lazy"
                                            class="h-full w-full object-cover transition duration-200 group-hover:scale-105"
                                        >
                                    </button>
                                </template>

                                {{-- Preview Ikon PDF / File Lain --}}
                                <template x-if="detailModal.evidence_is_pdf || !detailModal.evidence_is_image || !detailModal.evidence_exists">
                                    <span
                                        :class="detailModal.evidence_is_pdf
                                            ? 'border-rose-200 bg-rose-50 text-rose-600'
                                            : 'border-[#c3e6d1] bg-white text-[#1a6b3c]'"
                                        class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-xl border shadow-2xs"
                                    >
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                        </svg>
                                        <span class="mt-0.5 text-[9px] font-bold tracking-wider" x-text="detailModal.evidence_ext || 'FILE'"></span>
                                    </span>
                                </template>

                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-[#0f291a]" :title="detailModal.evidence_name" x-text="detailModal.evidence_name || 'Lampiran Pengaduan'"></p>
                                    <p class="mt-0.5 text-xs text-gray-500">
                                        <span x-text="detailModal.evidence_ext || 'FILE'"></span>
                                        <span x-show="detailModal.evidence_size_label"> &middot; <span x-text="detailModal.evidence_size_label"></span></span>
                                        <span x-show="!detailModal.evidence_exists" class="text-rose-600"> &middot; Berkas tidak ditemukan di server</span>
                                    </p>
                                </div>
                            </div>

                            <template x-if="detailModal.evidence_exists">
                                <div class="flex shrink-0 items-center gap-2">
                                    <button
                                        type="button"
                                        x-show="detailModal.evidence_is_image || detailModal.evidence_is_pdf"
                                        @click="openEvidenceLightbox(detailModal)"
                                        class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-[#c3e6d1] bg-white px-3.5 py-2 text-xs font-semibold text-[#1a6b3c] transition hover:border-[#1a6b3c] hover:bg-[#e8f5ee] sm:flex-none"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                        </svg>
                                        <span>Lihat</span>
                                    </button>

                                    <a
                                        :href="detailModal.evidence_download_url"
                                        class="officer-submit-btn inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-semibold text-white sm:flex-none"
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

                {{-- Tanggapan Resmi Petugas (Read-Only) --}}
                <div>
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">Tanggapan Resmi Petugas</p>
                        <span class="text-[11px] text-gray-400" x-text="detailModal?.tanggal_tanggapan_label"></span>
                    </div>

                    <template x-if="detailModal?.tanggapan">
                        <div class="mt-2 rounded-xl border border-[#c3e6d1] bg-[#f4faf6] p-4">
                            <p class="text-xs font-bold text-[#0f3d23]">
                                <span x-text="detailModal.petugas_penanggap || 'Petugas Bidang'"></span>
                                <span x-show="detailModal.petugas_jabatan" class="font-normal text-gray-500" x-text="' · ' + detailModal.petugas_jabatan"></span>
                            </p>
                            <p class="mt-1.5 whitespace-pre-line break-words text-sm leading-relaxed text-gray-700" x-text="detailModal.tanggapan"></p>
                        </div>
                    </template>

                    <template x-if="!detailModal?.tanggapan">
                        <div class="mt-2 rounded-xl border border-dashed border-gray-200 bg-gray-50/70 px-4 py-5 text-center text-xs text-gray-500">
                            Belum ada tanggapan resmi dari petugas bidang untuk pengaduan ini.
                        </div>
                    </template>
                </div>
            </div>

            {{-- Footer Modal --}}
            <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-gray-100 bg-white px-5 py-3.5 sm:px-6">
                <span class="text-[11px] text-gray-400">Super Admin hanya memantau &amp; tidak membalas pengaduan langsung.</span>

                <div class="flex items-center gap-2">
                    <template x-if="detailModal?.can_reroute">
                        <button
                            type="button"
                            @click="openRerouteModal(detailModal)"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-[#e6d7b1] bg-[#fcf8ee] px-3.5 py-2 text-xs font-semibold text-[#8a651a] transition hover:border-[#c89b3c] hover:bg-[#f7edd2]"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                            </svg>
                            <span>Alih Bidang</span>
                        </button>
                    </template>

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
    </div>
</template>

{{-- =========================================================================
     2. MODAL ALIH BIDANG PENGADUAN (FITUR EKSKLUSIF SUPER ADMIN)
     ========================================================================= --}}
<template x-teleport="body">
    <div
        x-show="rerouteModal"
        x-transition.opacity
        x-cloak
        class="fixed inset-0 z-[95] !m-0 flex items-center justify-center bg-[#0d2318]/60 p-4 backdrop-blur-[2px]"
        role="dialog"
        aria-modal="true"
        aria-label="Alih Bidang Pengaduan"
    >
        <div
            @click.outside="closeRerouteModal()"
            class="sa-modal-panel w-full max-w-lg overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl"
        >
            <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
                <div class="min-w-0">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-[#e6d7b1] bg-[#fcf8ee] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-[0.14em] text-[#8a651a]">
                        Wewenang Super Admin
                    </span>
                    <h3 class="brand mt-1.5 text-lg font-bold text-gray-900">Alih Bidang Pengaduan</h3>
                </div>

                <button
                    type="button"
                    @click="closeRerouteModal()"
                    :disabled="rerouteSubmitting"
                    class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 disabled:opacity-40"
                    aria-label="Tutup modal alih bidang"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form @submit.prevent="submitReroute()" class="space-y-4 px-5 py-5 sm:px-6">
                {{-- Ringkasan Pengaduan yang Dipindahkan --}}
                <div class="rounded-xl border border-gray-200/80 bg-[#f8faf9] p-3.5 text-xs">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="sa-mono rounded bg-[#e8f5ee] px-2 py-0.5 font-bold text-[#1a6b3c]" x-text="rerouteModal?.kode_pengaduan"></span>
                        <span class="text-gray-400">Bidang saat ini:</span>
                        <strong class="text-gray-800" x-text="rerouteModal?.bidang_nama"></strong>
                    </div>
                    <p class="brand mt-1.5 line-clamp-2 text-sm font-bold text-gray-900" x-text="rerouteModal?.judul"></p>
                </div>

                {{-- Error Validasi --}}
                <div
                    x-show="rerouteError !== ''"
                    x-cloak
                    role="alert"
                    class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800"
                    x-text="rerouteError"
                ></div>

                {{-- Pilih Bidang Tujuan --}}
                <div>
                    <label for="sa_reroute_target" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">
                        Bidang Tujuan <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="sa_reroute_target"
                        x-model="rerouteTargetId"
                        required
                        class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                    >
                        <option value="">-- Pilih Bidang Tujuan --</option>
                        <template x-for="cat in availableTargetCategories()" :key="cat.id">
                            <option :value="String(cat.id)" x-text="cat.nama"></option>
                        </template>
                    </select>
                </div>

                {{-- Catatan Alasan Pemindahan --}}
                <div>
                    <label for="sa_reroute_note" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">
                        Alasan Pemindahan Bidang <span class="text-rose-500">*</span>
                    </label>
                    <textarea
                        id="sa_reroute_note"
                        x-model="rerouteNote"
                        rows="3"
                        maxlength="255"
                        required
                        placeholder="Contoh: Isi pengaduan berkaitan dengan kendala KRS dan jadwal kuliah, lebih tepat ditangani Bidang Akademik."
                        class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm leading-relaxed placeholder:text-gray-400"
                    ></textarea>
                    <p class="mt-1 text-[11px] text-gray-400">
                        Tercatat otomatis pada jejak audit sistem dan antrean petugas bidang tujuan.
                    </p>
                </div>

                {{-- Footer Aksi --}}
                <div class="flex items-center justify-end gap-2.5 border-t border-gray-100 pt-4">
                    <button
                        type="button"
                        @click="closeRerouteModal()"
                        :disabled="rerouteSubmitting"
                        class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 disabled:opacity-50"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="rerouteSubmitting"
                        class="officer-submit-btn inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold text-white disabled:opacity-60"
                    >
                        <svg x-show="rerouteSubmitting" x-cloak class="sa-spin h-3.5 w-3.5 text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                        </svg>
                        <span x-text="rerouteSubmitting ? 'Memindahkan...' : 'Konfirmasi Alih Bidang'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

{{-- =========================================================================
     3. LIGHTBOX PRATINJAU PENUH LAMPIRAN (GAMBAR & PDF)
     ========================================================================= --}}
<template x-teleport="body">
    <div
        x-show="evidenceLightbox"
        x-transition.opacity
        x-cloak
        class="fixed inset-0 z-[105] !m-0 flex items-center justify-center bg-[#0d2318]/75 p-4 backdrop-blur-[2px]"
        role="dialog"
        aria-modal="true"
        aria-label="Pratinjau Lampiran Pengaduan"
    >
        <div
            @click.outside="closeEvidenceLightbox()"
            class="sa-modal-panel flex max-h-[90dvh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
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
                        class="officer-submit-btn rounded-xl px-4 py-2 text-xs font-semibold text-white"
                    >
                        Download Lampiran
                    </a>
                </div>
            </div>
        </div>
    </div>
</template>