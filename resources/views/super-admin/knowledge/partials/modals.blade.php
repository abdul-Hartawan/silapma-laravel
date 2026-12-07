{{-- =========================================================================
     1. MODAL DETAIL PEDOMAN AI + DOKUMEN SUMBER
     ========================================================================= --}}
<template x-teleport="body">
    <div
        x-show="detailModal"
        x-transition.opacity
        x-cloak
        @keydown.escape.window="if (sourceLightbox) { closeSourceLightbox(); } else if (detailModal) { closeDetailModal(); }"
        class="fixed inset-0 z-[90] !m-0 flex items-center justify-center bg-[#0d2318]/55 p-3 backdrop-blur-[2px] sm:p-5"
        role="dialog"
        aria-modal="true"
        aria-label="Detail Pedoman AI"
    >
        <div
            @click.outside="if (!sourceLightbox) closeDetailModal()"
            class="sa-modal-panel flex max-h-[90dvh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl"
        >
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="sa-mono rounded-md border border-[#c3e6d1] bg-[#e8f5ee] px-2 py-0.5 text-xs font-bold text-[#1a6b3c]" x-text="detailModal?.kode_butir"></span>
                        <span
                            :class="detailModal?.is_global ? 'border-[#e6d7b1] bg-[#fcf8ee] text-[#8a651a]' : 'border-gray-200 bg-gray-100 text-gray-700'"
                            class="rounded-full border px-2.5 py-0.5 text-[11px] font-semibold"
                            x-text="detailModal?.scope_label"
                        ></span>
                        <span
                            x-show="detailModal?.is_locked"
                            class="rounded-full border border-[#e6d7b1] bg-[#fcf8ee] px-2.5 py-0.5 text-[10px] font-bold text-[#8a651a]"
                        >Aturan Baku Terkunci</span>
                    </div>
                    <h3 class="brand mt-2 break-words text-lg font-bold leading-snug text-gray-900" x-text="detailModal?.judul"></h3>
                </div>

                <button type="button" @click="closeDetailModal()" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700" aria-label="Tutup">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" /></svg>
                </button>
            </div>

            <div class="flex-1 space-y-5 overflow-y-auto px-5 py-5 sm:px-6">
                <div class="grid grid-cols-2 gap-3 rounded-xl border border-gray-200/80 bg-[#f8faf9] p-4 text-xs sm:grid-cols-3">
                    <div>
                        <p class="text-[11px] text-gray-400">Status Rujukan AI</p>
                        <p class="mt-1 font-bold" :class="detailModal?.is_active ? 'text-[#1a6b3c]' : 'text-gray-500'" x-text="detailModal?.is_active ? 'Aktif Digunakan AI' : 'Nonaktif'"></p>
                    </div>
                    <div>
                        <p class="text-[11px] text-gray-400">Penyusun</p>
                        <p class="mt-1 font-semibold text-gray-900" x-text="detailModal?.created_by_label"></p>
                    </div>
                    <div class="col-span-2 sm:col-span-1">
                        <p class="text-[11px] text-gray-400">Terakhir Diperbarui</p>
                        <p class="mt-1 font-semibold text-gray-900" x-text="detailModal?.updated_at_label"></p>
                    </div>
                </div>

                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-gray-400">Isi Aturan / Pedoman Pengetahuan</p>
                    <div class="mt-2 rounded-xl border border-gray-100 bg-white p-4">
                        <p class="whitespace-pre-line break-words text-sm leading-relaxed text-gray-700" x-text="detailModal?.konten"></p>
                    </div>
                </div>

                <template x-if="detailModal?.sumber_pedoman">
                    <div class="rounded-xl border border-gray-200/80 bg-[#f8faf9] px-4 py-3 text-xs">
                        <span class="font-bold uppercase tracking-wider text-gray-400">Sumber Referensi:</span>
                        <span class="ml-1.5 font-semibold text-gray-800" x-text="detailModal.sumber_pedoman"></span>
                    </div>
                </template>

                {{-- Kartu Dokumen Sumber Asli --}}
                <template x-if="detailModal?.has_source">
                    <div class="rounded-xl border border-[#c3e6d1] bg-[#f4faf6] p-4">
                        <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">Dokumen Sumber Terlampir</p>
                        <div class="mt-2.5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                            <div class="flex min-w-0 items-center gap-3">
                                <span
                                    :class="detailModal.source_is_pdf ? 'border-rose-200 bg-rose-50 text-rose-600' : 'border-[#c3e6d1] bg-white text-[#1a6b3c]'"
                                    class="flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-xl border shadow-2xs"
                                >
                                    <span class="sa-mono text-[10px] font-bold" x-text="detailModal.source_ext || 'FILE'"></span>
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-[#0f291a]" x-text="detailModal.source_name"></p>
                                    <p class="text-xs text-gray-500">
                                        <span x-text="detailModal.source_ext"></span>
                                        <span x-show="detailModal.source_size_label" x-text="' · ' + detailModal.source_size_label"></span>
                                        <span x-show="!detailModal.source_exists" class="text-rose-600"> · Berkas tidak ditemukan</span>
                                    </p>
                                </div>
                            </div>

                            <template x-if="detailModal.source_exists">
                                <div class="flex shrink-0 items-center gap-2">
                                    <button
                                        type="button"
                                        x-show="detailModal.source_is_pdf || detailModal.source_is_image"
                                        @click="openSourceLightbox(detailModal)"
                                        class="rounded-xl border border-[#c3e6d1] bg-white px-3.5 py-2 text-xs font-semibold text-[#1a6b3c] transition hover:bg-[#e8f5ee]"
                                    >
                                        Lihat
                                    </button>
                                    <a
                                        :href="detailModal.source_download_url"
                                        class="officer-submit-btn rounded-xl px-3.5 py-2 text-xs font-semibold text-white"
                                    >
                                        Download
                                    </a>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>

            <div class="flex shrink-0 flex-wrap items-center justify-between gap-2 border-t border-gray-100 bg-white px-5 py-3.5 sm:px-6">
                <button
                    type="button"
                    @click="toggleLock(detailModal)"
                    class="rounded-xl border border-[#e6d7b1] bg-[#fcf8ee] px-3.5 py-2 text-xs font-semibold text-[#8a651a] transition hover:bg-[#f6ebd0]"
                    x-text="detailModal?.is_locked ? 'Buka Kunci Pedoman' : 'Kunci Sebagai Aturan Baku'"
                ></button>

                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="const row = detailModal; closeDetailModal(); openEditModal(row)"
                        class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-700 hover:bg-gray-50"
                    >
                        Edit Pedoman
                    </button>
                    <button type="button" @click="closeDetailModal()" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600 hover:bg-gray-50">Tutup</button>
                </div>
            </div>
        </div>
    </div>
</template>

{{-- =========================================================================
     2. LIGHTBOX PRATINJAU DOKUMEN SUMBER (PDF & GAMBAR)
     ========================================================================= --}}
<template x-teleport="body">
    <div
        x-show="sourceLightbox"
        x-transition.opacity
        x-cloak
        class="fixed inset-0 z-[105] !m-0 flex items-center justify-center bg-[#0d2318]/75 p-4 backdrop-blur-[2px]"
        role="dialog"
        aria-modal="true"
        aria-label="Pratinjau Dokumen Sumber"
    >
        <div @click.outside="closeSourceLightbox()" class="sa-modal-panel flex max-h-[90dvh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl">
            <div class="flex items-center justify-between gap-4 border-b border-gray-100 px-5 py-4">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">Pratinjau Dokumen Sumber</p>
                    <h3 class="truncate text-sm font-bold text-gray-900" x-text="sourceLightbox?.name"></h3>
                </div>
                <button type="button" @click="closeSourceLightbox()" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-700">&times;</button>
            </div>

            <div class="flex flex-1 items-center justify-center overflow-auto bg-[#f3f7f4] p-4">
                <template x-if="sourceLightbox && sourceLightbox.isPdf">
                    <iframe :src="sourceLightbox.previewUrl" class="h-[68vh] w-full rounded-xl border border-gray-200 bg-white"></iframe>
                </template>
                <template x-if="sourceLightbox && sourceLightbox.isImage">
                    <img :src="sourceLightbox.previewUrl" :alt="sourceLightbox.name" class="max-h-[68vh] max-w-full rounded-xl object-contain shadow-md">
                </template>
            </div>

            <div class="flex items-center justify-between gap-3 border-t border-gray-100 px-5 py-3.5">
                <span class="text-xs text-gray-400" x-text="sourceLightbox?.meta"></span>
                <div class="flex items-center gap-2">
                    <button type="button" @click="closeSourceLightbox()" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600">Tutup</button>
                    <a x-show="sourceLightbox?.downloadUrl" :href="sourceLightbox?.downloadUrl" class="officer-submit-btn rounded-xl px-4 py-2 text-xs font-semibold text-white">Download</a>
                </div>
            </div>
        </div>
    </div>
</template>

{{-- =========================================================================
     3. MODAL FORM TAMBAH / EDIT PEDOMAN AI
     ========================================================================= --}}
<template x-teleport="body">
    <div
        x-show="formModalOpen"
        x-transition.opacity
        x-cloak
        @keydown.escape.window="if (formModalOpen && !formSubmitting) closeFormModal()"
        class="fixed inset-0 z-[95] !m-0 flex items-center justify-center bg-[#0d2318]/55 p-3 backdrop-blur-[2px] sm:p-5"
        role="dialog"
        aria-modal="true"
        aria-label="Form Basis Pengetahuan AI"
    >
        <div @click.outside="closeFormModal()" class="sa-modal-panel flex max-h-[90dvh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-gray-100 px-6 py-4">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]" x-text="formMode === 'edit' ? 'Perbarui Aturan AI' : 'Pedoman Baru'"></p>
                    <h3 class="brand mt-1 text-lg font-bold text-gray-900" x-text="formMode === 'edit' ? 'Edit Pedoman Pengetahuan AI' : 'Tambah Pedoman Pengetahuan AI'"></h3>
                </div>
                <button type="button" @click="closeFormModal()" :disabled="formSubmitting" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100">&times;</button>
            </div>

            <form @submit.prevent="submitForm()" class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                <div x-show="formError !== ''" x-cloak role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800" x-text="formError"></div>

                <div class="grid gap-4 sm:grid-cols-12">
                    <div class="sm:col-span-4">
                        <label for="f_kb_kode" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Kode Butir</label>
                        <input id="f_kb_kode" type="text" x-model="form.kode_butir" maxlength="40" placeholder="Otomatis (mis. KB-GLB-001)" class="officer-field sa-mono w-full rounded-xl px-3.5 py-2.5 text-sm">
                    </div>

                    <div class="sm:col-span-8">
                        <label for="f_kb_cat" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Cakupan Bidang</label>
                        <select id="f_kb_cat" x-model="form.id_kategori" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                            <option value="">Global — Berlaku untuk Semua Bidang</option>
                            <template x-for="cat in data.categories" :key="cat.id">
                                <option :value="String(cat.id)" x-text="'Khusus Bidang ' + cat.nama"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="f_kb_judul" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Judul Pedoman <span class="text-rose-500">*</span></label>
                    <input id="f_kb_judul" type="text" x-model="form.judul" required maxlength="180" placeholder="Contoh: Prosedur Pengajuan Cuti Akademik Mahasiswa" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                </div>

                <div>
                    <label for="f_kb_konten" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Isi Aturan / Pedoman <span class="text-rose-500">*</span></label>
                    <textarea id="f_kb_konten" x-model="form.konten" rows="6" required placeholder="Tuliskan syarat, prosedur, tenggat waktu, atau kebijakan baku yang akan dijadikan rujukan Asisten AI..." class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm leading-relaxed"></textarea>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="f_kb_sumber" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Sumber Pedoman / Nomor SK</label>
                        <input id="f_kb_sumber" type="text" x-model="form.sumber_pedoman" maxlength="180" placeholder="Contoh: Buku Pedoman Akademik FST 2026" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                    </div>

                    <div>
                        <label for="f_kb_file" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Lampiran Dokumen Asli (Opsional)</label>
                        <input id="f_kb_file" type="file" x-ref="formFileInput" @change="handleFormFile($event)" accept=".pdf,.docx,.jpg,.jpeg,.png,.webp" class="officer-field w-full rounded-xl px-3 py-2 text-xs file:mr-2.5 file:rounded-lg file:border-0 file:bg-[#e8f5ee] file:px-2.5 file:py-1 file:text-xs file:font-semibold file:text-[#1a6b3c]">
                        <template x-if="existingSourceName && !formFile">
                            <div class="mt-1.5 flex items-center justify-between gap-2 text-[11px] text-gray-500">
                                <span class="truncate" x-text="'Saat ini: ' + existingSourceName"></span>
                                <label class="inline-flex shrink-0 cursor-pointer items-center gap-1 text-rose-600">
                                    <input type="checkbox" x-model="form.remove_source" class="h-3.5 w-3.5 rounded border-gray-300 text-rose-600">
                                    <span>Hapus file</span>
                                </label>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-gray-200 bg-[#f8faf9] p-3 text-xs">
                        <input type="checkbox" x-model="form.is_active" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-[#1a6b3c] focus:ring-[#1a6b3c]">
                        <div>
                            <p class="font-bold text-gray-800">Aktifkan untuk Asisten AI</p>
                            <p class="mt-0.5 text-[11px] text-gray-500">Pedoman langsung dipakai menjawab pertanyaan mahasiswa.</p>
                        </div>
                    </label>

                    <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-[#e6d7b1] bg-[#fcf8ee] p-3 text-xs">
                        <input type="checkbox" x-model="form.is_locked" class="mt-0.5 h-4 w-4 rounded border-[#c89b3c] text-[#8a651a] focus:ring-[#c89b3c]">
                        <div>
                            <p class="font-bold text-[#6e4f12]">Kunci Sebagai Aturan Baku</p>
                            <p class="mt-0.5 text-[11px] text-[#8a651a]/80">Mencegah petugas mengubah atau menghapus butir ini.</p>
                        </div>
                    </label>
                </div>

                <div class="flex items-center justify-end gap-2.5 border-t border-gray-100 pt-4">
                    <button type="button" @click="closeFormModal()" :disabled="formSubmitting" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600">Batal</button>
                    <button type="submit" :disabled="formSubmitting" class="officer-submit-btn inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold text-white disabled:opacity-60">
                        <svg x-show="formSubmitting" x-cloak class="sa-spin h-3.5 w-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path></svg>
                        <span x-text="formSubmitting ? 'Menyimpan...' : (formMode === 'edit' ? 'Simpan Perubahan' : 'Simpan Pedoman')"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

{{-- =========================================================================
     4. WIZARD IMPOR DOKUMEN PEDOMAN AI (3 LANGKAH + OCR OTOMATIS)
     ========================================================================= --}}
<template x-teleport="body">
    <div
        x-show="importOpen"
        x-transition.opacity
        x-cloak
        @keydown.escape.window="if (importOpen && !importExtracting && !importCommitting) closeImportModal()"
        class="fixed inset-0 z-[98] !m-0 flex items-center justify-center bg-[#0d2318]/60 p-3 backdrop-blur-[2.5px] sm:p-5"
        role="dialog"
        aria-modal="true"
        aria-label="Impor Dokumen Pedoman AI"
    >
        <div
            @click.outside="closeImportModal()"
            :class="importStep === 3 ? 'max-w-5xl' : 'max-w-2xl'"
            class="sa-modal-panel flex max-h-[92dvh] w-full flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl transition-all duration-300"
        >
            {{-- Progres Bar Atas --}}
            <div class="h-1.5 w-full shrink-0 overflow-hidden bg-[#e8f5ee]">
                <div x-show="importExtracting || importCommitting" x-cloak class="sa-kb-shimmer h-full w-2/5 rounded-full bg-gradient-to-r from-[#1a6b3c] via-emerald-400 to-[#1a6b3c]"></div>
                <div x-show="!importExtracting && !importCommitting" class="h-full bg-[#1a6b3c] transition-all duration-500" :style="'width:' + (importStep === 1 ? '33%' : (importStep === 2 ? '66%' : '100%'))"></div>
            </div>

            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-full border border-[#c3e6d1] bg-[#e8f5ee] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">
                            Ekstraksi Cerdas &middot; Teks &amp; OCR
                        </span>
                        <span class="sa-mono text-[11px] font-semibold text-gray-400" x-text="'Langkah ' + importStep + ' dari 3'"></span>
                    </div>
                    <h3 class="brand mt-1.5 text-lg font-bold text-gray-900">Impor Dokumen Pedoman AI</h3>
                </div>
                <button type="button" @click="closeImportModal()" :disabled="importExtracting || importCommitting" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 disabled:opacity-40">&times;</button>
            </div>

            {{-- Error Banner --}}
            <div x-show="importError !== ''" x-cloak role="alert" class="shrink-0 border-b border-rose-200 bg-rose-50 px-5 py-3 text-xs font-medium text-rose-800 sm:px-6" x-text="importError"></div>

            <div class="flex-1 overflow-y-auto px-5 py-5 sm:px-6">
                {{-- LANGKAH 1: UNGGAH DOKUMEN --}}
                <div x-show="importStep === 1" class="space-y-5">
                    <label
                        for="sa_kb_import_file_input"
                        @dragover.prevent="importDragging = true"
                        @dragleave.prevent="importDragging = false"
                        @drop.prevent="handleImportDrop($event)"
                        :class="importDragging
                            ? 'border-[#1a6b3c] bg-[#e8f5ee]/75'
                            : (importFile ? 'border-[#1a6b3c]/65 bg-[#f4faf6]' : 'border-gray-300 bg-[#fafcfa] hover:border-[#1a6b3c]/60')"
                        class="group block cursor-pointer rounded-2xl border-2 border-dashed p-6 text-center transition sm:p-8"
                    >
                        <input
                            id="sa_kb_import_file_input"
                            type="file"
                            x-ref="importFileInput"
                            @change="handleImportFileSelect($event)"
                            accept=".pdf,.docx,.txt,.jpg,.jpeg,.png,.webp"
                            class="sr-only"
                        >

                        <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl border border-[#c3e6d1] bg-white text-[#1a6b3c] shadow-2xs transition-transform group-hover:-translate-y-0.5">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" /></svg>
                        </div>

                        <template x-if="!importFile">
                            <div class="mt-3.5">
                                <p class="brand text-base font-bold text-gray-900">Klik di sini atau tarik &amp; lepas dokumen pedoman</p>
                                <p class="mt-1 text-xs text-gray-500">Mendukung SK/SOP PDF (digital &amp; scan), Word (.docx), Teks (.txt), dan Foto/Poster (JPG/PNG).</p>
                            </div>
                        </template>

                        <template x-if="importFile">
                            <div class="mt-3.5">
                                <p class="brand break-all text-sm font-bold text-[#0f3d23]" x-text="importFile.name"></p>
                                <p class="mt-1 text-xs text-gray-500">
                                    <span class="sa-mono font-semibold text-gray-700" x-text="formatFileSize(importFile.size)"></span>
                                    &middot; <span class="font-semibold text-[#1a6b3c]">Klik untuk ganti berkas</span>
                                </p>
                            </div>
                        </template>

                        <div class="mt-4 flex flex-wrap items-center justify-center gap-1.5 text-[10px] font-bold">
                            <span class="rounded-md border border-rose-200 bg-rose-50 px-2 py-0.5 text-rose-700">PDF (Teks &amp; Scan)</span>
                            <span class="rounded-md border border-sky-200 bg-sky-50 px-2 py-0.5 text-sky-700">WORD (.docx)</span>
                            <span class="rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 text-amber-800">GAMBAR / POSTER</span>
                            <span class="rounded-md border border-gray-200 bg-gray-100 px-2 py-0.5 text-gray-700">TEKS (.txt)</span>
                        </div>
                    </label>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="sa_kb_imp_cat" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Target Cakupan Bawaan</label>
                            <select id="sa_kb_imp_cat" x-model="importDefaultCatId" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-xs">
                                <option value="">Otomatis (Global / Deteksi AI per Butir)</option>
                                <template x-for="cat in data.categories" :key="cat.id">
                                    <option :value="String(cat.id)" x-text="'Khusus Bidang ' + cat.nama"></option>
                                </template>
                            </select>
                        </div>

                        <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-[#d4e7dc] bg-[#f4faf6] p-3 text-xs">
                            <input type="checkbox" x-model="importAttachSource" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-[#1a6b3c] focus:ring-[#1a6b3c]">
                            <div>
                                <p class="font-bold text-[#0f3d23]">Lampirkan Dokumen Asli</p>
                                <p class="mt-0.5 text-[11px] text-gray-600">Tautkan berkas asli pada setiap butir agar dapat dipratinjau di Lightbox.</p>
                            </div>
                        </label>
                    </div>
                </div>

                {{-- LANGKAH 2: LOADING ANIMASI PEMINDAIAN --}}
                <div x-show="importStep === 2" x-cloak class="space-y-5 py-3">
                    <div class="overflow-hidden rounded-2xl border border-[#cce5d6] bg-gradient-to-b from-[#f8fbf9] to-white p-6">
                        <div class="flex flex-col items-center gap-5 sm:flex-row">
                            <div class="relative flex h-20 w-20 shrink-0 items-center justify-center">
                                <span class="sa-kb-halo absolute inset-0 rounded-full bg-[#1a6b3c]/20"></span>
                                <span class="sa-spin absolute inset-0 rounded-full border-[2.5px] border-[#d7ebe0] border-t-[#1a6b3c]"></span>
                                <div class="relative flex h-12 w-10 flex-col justify-center gap-1 overflow-hidden rounded-lg border border-[#b7dcc6] bg-white px-2">
                                    <span class="h-1 w-full rounded bg-[#d5e8dc]"></span>
                                    <span class="h-1 w-4/5 rounded bg-[#d5e8dc]"></span>
                                    <span class="h-1 w-full rounded bg-[#d5e8dc]"></span>
                                    <span class="sa-kb-scan-beam absolute inset-x-0 h-[2px] bg-[#1a6b3c] shadow-[0_0_8px_#1a6b3c]"></span>
                                </div>
                            </div>

                            <div class="min-w-0 flex-1 text-center sm:text-left">
                                <div class="flex flex-wrap items-center justify-center gap-2 sm:justify-between">
                                    <span class="rounded-full border border-[#c3e6d1] bg-[#e8f5ee] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#1a6b3c]" x-text="importBadge"></span>
                                    <span class="sa-mono rounded-full border border-[#d7ebe0] bg-white px-2.5 py-0.5 text-xs font-bold text-[#1a6b3c]" x-text="importElapsed.toFixed(1).replace('.', ',') + ' detik'"></span>
                                </div>
                                <h4 class="brand mt-2 text-base font-bold text-[#0d2318]" x-text="importProgressLabel"></h4>
                                <p class="mt-1 truncate text-xs text-gray-500" x-text="importFile ? importFile.name : ''"></p>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <template x-for="n in 3" :key="n">
                            <div class="rounded-xl border border-gray-200/80 bg-white p-4">
                                <div class="sa-kb-skel h-4 w-2/5 rounded"></div>
                                <div class="sa-kb-skel mt-2.5 h-3 w-full rounded"></div>
                                <div class="sa-kb-skel mt-1.5 h-3 w-4/5 rounded"></div>
                            </div>
                        </template>
                    </div>
                </div>

                {{-- LANGKAH 3: PRATINJAU & SUNTING BUTIR HASIL EKSTRAKSI --}}
                <div x-show="importStep === 3" x-cloak class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-[#d4e7dc] bg-[#f4faf6] px-4 py-3 text-xs">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="rounded-md bg-[#1a6b3c] px-2 py-0.5 text-[10px] font-bold text-white" x-text="importMode"></span>
                                <span class="font-bold text-gray-900" x-text="importFile ? importFile.name : ''"></span>
                                <span class="sa-mono text-[11px] text-gray-500" x-text="'(' + importDuration + ' dtk)'"></span>
                            </div>
                            <p class="mt-1 text-[11px] text-gray-600" x-text="importNote"></p>
                        </div>
                        <span class="rounded-full border border-[#c3e6d1] bg-white px-3 py-1 text-[11px] font-bold text-[#1a6b3c]">
                            Terpilih: <span class="sa-mono" x-text="selectedImportItems().length"></span> / <span class="sa-mono" x-text="importItems.length"></span> butir
                        </span>
                    </div>

                    <div class="space-y-3">
                        <template x-for="(item, idx) in importItems" :key="item._uid">
                            <div
                                :class="item.selected ? 'border-[#c3e6d1] bg-white' : 'border-gray-200 bg-gray-50/70 opacity-70'"
                                class="rounded-2xl border p-4 transition"
                            >
                                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
                                    <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-bold text-gray-800">
                                        <input type="checkbox" x-model="item.selected" class="h-4 w-4 rounded border-gray-300 text-[#1a6b3c] focus:ring-[#1a6b3c]">
                                        <span x-text="'Butir #' + (idx + 1)"></span>
                                    </label>

                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        <select x-model="item.id_kategori" class="rounded-lg border border-gray-200 bg-[#f8faf9] px-2.5 py-1 text-xs font-medium">
                                            <option value="">Global (Semua Bidang)</option>
                                            <template x-for="cat in data.categories" :key="cat.id">
                                                <option :value="String(cat.id)" x-text="cat.nama"></option>
                                            </template>
                                        </select>

                                        <label class="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-[#e6d7b1] bg-[#fcf8ee] px-2.5 py-1 text-[11px] font-semibold text-[#8a651a]">
                                            <input type="checkbox" x-model="item.is_locked" class="h-3.5 w-3.5 rounded border-[#c89b3c] text-[#8a651a]">
                                            <span>Kunci</span>
                                        </label>

                                        <button type="button" @click="removeImportItem(idx)" class="rounded-lg p-1 text-gray-400 hover:bg-rose-50 hover:text-rose-600" title="Hapus butir">&times;</button>
                                    </div>
                                </div>

                                <div class="mt-3 grid gap-3 sm:grid-cols-12">
                                    <div class="sm:col-span-7">
                                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-gray-400">Judul Butir</label>
                                        <input type="text" x-model="item.judul" class="officer-field w-full rounded-xl px-3 py-2 text-xs font-semibold">
                                    </div>
                                    <div class="sm:col-span-5">
                                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-gray-400">Sumber Pedoman</label>
                                        <input type="text" x-model="item.sumber_pedoman" class="officer-field w-full rounded-xl px-3 py-2 text-xs">
                                    </div>
                                    <div class="sm:col-span-12">
                                        <label class="mb-1 block text-[10px] font-bold uppercase tracking-wider text-gray-400">Isi Aturan / Pedoman</label>
                                        <textarea x-model="item.konten" rows="3" class="officer-field w-full rounded-xl px-3 py-2 text-xs leading-relaxed"></textarea>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>
            </div>

            <div class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-gray-100 bg-white px-5 py-3.5 sm:px-6">
                <span class="text-xs text-gray-500">
                    <span x-show="importStep === 1">Maksimal 15 MB &middot; Hingga 8 halaman PDF/scan per sesi.</span>
                    <span x-show="importStep === 2">Mohon tunggu, sistem sedang menyusun butir pengetahuan...</span>
                    <span x-show="importStep === 3">Anda dapat menyunting judul, cakupan bidang, atau kunci aturan sebelum menyimpan.</span>
                </span>

                <div class="flex items-center gap-2">
                    <template x-if="importStep === 1">
                        <div class="flex items-center gap-2">
                            <button type="button" @click="closeImportModal()" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600">Batal</button>
                            <button type="button" @click="startImportExtract()" :disabled="!importFile" class="officer-submit-btn rounded-xl px-5 py-2 text-xs font-semibold text-white disabled:opacity-50">
                                Ekstrak Dokumen &rarr;
                            </button>
                        </div>
                    </template>

                    <template x-if="importStep === 3">
                        <div class="flex items-center gap-2">
                            <button type="button" @click="importStep = 1; importError = ''" :disabled="importCommitting" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600">&larr; Ganti Berkas</button>
                            <button type="button" @click="commitImportedKnowledge()" :disabled="importCommitting || selectedImportItems().length === 0" class="officer-submit-btn inline-flex items-center gap-2 rounded-xl px-5 py-2 text-xs font-semibold text-white disabled:opacity-50">
                                <svg x-show="importCommitting" x-cloak class="sa-spin h-3.5 w-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path></svg>
                                <span x-text="importCommitting ? 'Menyimpan...' : ('Simpan ' + selectedImportItems().length + ' Butir Pedoman')"></span>
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</template>

{{-- =========================================================================
     5. MODAL KONFIRMASI HAPUS PEDOMAN
     ========================================================================= --}}
<template x-teleport="body">
    <div
        x-show="deleteTarget"
        x-transition.opacity
        x-cloak
        @keydown.escape.window="closeDeleteModal()"
        class="fixed inset-0 z-[96] !m-0 flex items-center justify-center bg-[#0d2318]/55 p-4 backdrop-blur-[2px]"
        role="dialog"
        aria-modal="true"
        aria-label="Konfirmasi Hapus Pedoman AI"
    >
        <div @click.outside="closeDeleteModal()" class="sa-modal-panel w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl">
            <h3 class="brand text-lg font-bold text-gray-900">Hapus Pedoman Pengetahuan AI?</h3>
            <p class="mt-2 text-xs leading-relaxed text-gray-600">
                Pedoman <strong class="text-gray-900" x-text="deleteTarget?.judul"></strong> (<span class="sa-mono" x-text="deleteTarget?.kode_butir"></span>) akan dihapus permanen dari rujukan Asisten AI.
            </p>
            <div x-show="deleteError !== ''" x-cloak class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800" x-text="deleteError"></div>
            <div class="mt-5 flex items-center justify-end gap-2.5">
                <button type="button" @click="closeDeleteModal()" :disabled="deleting" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600">Batal</button>
                <button type="button" @click="confirmDelete()" :disabled="deleting" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-60" x-text="deleting ? 'Menghapus...' : 'Ya, Hapus'"></button>
            </div>
        </div>
    </div>
</template>