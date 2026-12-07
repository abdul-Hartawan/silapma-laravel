{{-- =========================================================================
     1. MODAL TAMBAH / EDIT FAQ
     ========================================================================= --}}
<template x-teleport="body">
    <div
        x-show="formModalOpen"
        x-transition.opacity
        x-cloak
        @keydown.escape.window="if (formModalOpen && !submitting) closeFormModal()"
        class="fixed inset-0 z-[95] !m-0 flex items-center justify-center bg-[#0d2318]/55 p-3 backdrop-blur-[2px] sm:p-5"
        role="dialog"
        aria-modal="true"
        aria-label="Form Manajemen FAQ"
    >
        <div @click.outside="closeFormModal()" class="sa-modal-panel flex max-h-[90dvh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-gray-100 px-6 py-4">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]" x-text="formMode === 'edit' ? 'Perbarui FAQ' : 'FAQ Baru'"></p>
                    <h3 class="brand mt-1 text-lg font-bold text-gray-900" x-text="formMode === 'edit' ? 'Edit Pertanyaan FAQ' : 'Tambah Pertanyaan FAQ'"></h3>
                </div>
                <button type="button" @click="closeFormModal()" :disabled="submitting" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100">&times;</button>
            </div>

            <form @submit.prevent="submitForm()" class="flex-1 space-y-4 overflow-y-auto px-6 py-5">
                <div x-show="formError !== ''" x-cloak role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800" x-text="formError"></div>

                <div class="grid gap-4 sm:grid-cols-12">
                    <div class="sm:col-span-8">
                        <label for="f_faq_cat" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Cakupan Bidang</label>
                        <select id="f_faq_cat" x-model="form.id_kategori" class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm">
                            <option value="">Global — Umum (Semua Bidang)</option>
                            <template x-for="cat in data.categories" :key="cat.id">
                                <option :value="String(cat.id)" x-text="'Bidang ' + cat.nama"></option>
                            </template>
                        </select>
                    </div>

                    <div class="sm:col-span-4">
                        <label for="f_faq_urutan" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Urutan Tampil</label>
                        <input
                            id="f_faq_urutan"
                            type="number"
                            min="1"
                            max="9999"
                            x-model="form.urutan"
                            placeholder="Otomatis di akhir"
                            class="officer-field sa-mono w-full rounded-xl px-3.5 py-2.5 text-sm"
                        >
                    </div>
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between">
                        <label for="f_faq_q" class="text-xs font-bold uppercase tracking-wider text-gray-600">Pertanyaan <span class="text-rose-500">*</span></label>
                        <span class="sa-mono text-[10px] text-gray-400" x-text="(form.pertanyaan || '').length + '/255'"></span>
                    </div>
                    <input
                        id="f_faq_q"
                        type="text"
                        x-model="form.pertanyaan"
                        required
                        maxlength="255"
                        placeholder="Contoh: Bagaimana prosedur mengurus pengaduan nilai mata kuliah yang belum muncul di portal?"
                        class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                    >
                </div>

                <div>
                    <label for="f_faq_a" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">Jawaban Lengkap <span class="text-rose-500">*</span></label>
                    <textarea
                        id="f_faq_a"
                        x-model="form.jawaban"
                        rows="6"
                        required
                        placeholder="Tuliskan jawaban yang jelas, langkah demi langkah, dan mudah dipahami mahasiswa..."
                        class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm leading-relaxed"
                    ></textarea>
                </div>

                <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-gray-200 bg-[#f8faf9] p-3.5 text-xs">
                    <input type="checkbox" x-model="form.is_active" class="mt-0.5 h-4 w-4 rounded border-gray-300 text-[#1a6b3c] focus:ring-[#1a6b3c]">
                    <div>
                        <p class="font-bold text-gray-800">Tampilkan di Halaman Mahasiswa &amp; Rujukan Asisten AI</p>
                        <p class="mt-0.5 text-[11px] text-gray-500">Jika dimatikan, FAQ tetap tersimpan sebagai draf namun disembunyikan dari mahasiswa.</p>
                    </div>
                </label>

                <div class="flex items-center justify-end gap-2.5 border-t border-gray-100 pt-4">
                    <button type="button" @click="closeFormModal()" :disabled="submitting" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600">Batal</button>
                    <button type="submit" :disabled="submitting" class="officer-submit-btn inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-semibold text-white disabled:opacity-60">
                        <svg x-show="submitting" x-cloak class="sa-spin h-3.5 w-3.5" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path></svg>
                        <span x-text="submitting ? 'Menyimpan...' : (formMode === 'edit' ? 'Simpan Perubahan' : 'Simpan FAQ')"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</template>

{{-- =========================================================================
     2. MODAL PRATINJAU ACCORDION MAHASISWA
     ========================================================================= --}}
<template x-teleport="body">
    <div
        x-show="previewOpen"
        x-transition.opacity
        x-cloak
        @keydown.escape.window="if (previewOpen) closePreviewModal()"
        class="fixed inset-0 z-[95] !m-0 flex items-center justify-center bg-[#0d2318]/55 p-3 backdrop-blur-[2px] sm:p-5"
        role="dialog"
        aria-modal="true"
        aria-label="Pratinjau FAQ Tampilan Mahasiswa"
    >
        <div @click.outside="closePreviewModal()" class="sa-modal-panel flex max-h-[90dvh] w-full max-w-3xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl">
            <div class="flex shrink-0 items-start justify-between gap-4 border-b border-gray-100 px-6 py-4">
                <div>
                    <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">Simulasi Portal Mahasiswa</p>
                    <h3 class="brand mt-1 text-lg font-bold text-gray-900">Pratinjau Tampilan FAQ Aktif</h3>
                </div>
                <button type="button" @click="closePreviewModal()" class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100">&times;</button>
            </div>

            {{-- Filter Pill Bidang --}}
            <div class="flex shrink-0 flex-wrap items-center gap-1.5 border-b border-gray-100 bg-[#f8fbf9] px-6 py-3 text-xs">
                <button
                    type="button"
                    @click="previewScope = 'all'"
                    :class="previewScope === 'all' ? 'bg-[#1a6b3c] text-white' : 'border border-gray-200 bg-white text-gray-600 hover:text-[#1a6b3c]'"
                    class="rounded-full px-3 py-1 font-semibold transition"
                >Semua</button>
                <button
                    type="button"
                    @click="previewScope = 'global'"
                    :class="previewScope === 'global' ? 'bg-[#1a6b3c] text-white' : 'border border-gray-200 bg-white text-gray-600 hover:text-[#1a6b3c]'"
                    class="rounded-full px-3 py-1 font-semibold transition"
                >Umum (Global)</button>
                <template x-for="cat in data.categories" :key="'pv-' + cat.id">
                    <button
                        type="button"
                        @click="previewScope = String(cat.id)"
                        :class="previewScope === String(cat.id) ? 'bg-[#1a6b3c] text-white' : 'border border-gray-200 bg-white text-gray-600 hover:text-[#1a6b3c]'"
                        class="rounded-full px-3 py-1 font-semibold transition"
                        x-text="cat.nama"
                    ></button>
                </template>
            </div>

            {{-- Accordion List --}}
            <div class="flex-1 space-y-2.5 overflow-y-auto bg-[#f4f7f5] p-5 sm:p-6">
                <template x-if="previewRows().length === 0">
                    <div class="rounded-2xl border border-dashed border-gray-300 bg-white px-6 py-12 text-center text-xs text-gray-500">
                        Belum ada FAQ berstatus <strong>Aktif</strong> untuk cakupan ini.
                    </div>
                </template>

                <template x-for="item in previewRows()" :key="'acc-' + item.id_faq">
                    <div class="overflow-hidden rounded-2xl border border-[#dce7e0] bg-white shadow-2xs">
                        <button
                            type="button"
                            @click="previewExpandedId = (previewExpandedId === item.id_faq ? null : item.id_faq)"
                            class="flex w-full items-center justify-between gap-3 px-5 py-4 text-left transition hover:bg-[#fafcfb]"
                        >
                            <div class="min-w-0">
                                <span
                                    :class="item.is_global ? 'bg-[#fcf8ee] text-[#8a651a]' : 'bg-[#e8f5ee] text-[#1a6b3c]'"
                                    class="inline-block rounded-md px-2 py-0.5 text-[10px] font-bold"
                                    x-text="item.scope_label"
                                ></span>
                                <p class="brand mt-1 text-sm font-bold text-gray-900" x-text="item.pertanyaan"></p>
                            </div>
                            <svg
                                :class="previewExpandedId === item.id_faq ? 'rotate-180 text-[#1a6b3c]' : 'text-gray-400'"
                                class="h-4 w-4 shrink-0 transition-transform duration-200"
                                fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"
                            >
                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                            </svg>
                        </button>

                        <div
                            x-show="previewExpandedId === item.id_faq"
                            x-transition
                            class="border-t border-gray-100 bg-[#fafcfa] px-5 py-4"
                        >
                            <p class="whitespace-pre-line text-sm leading-relaxed text-gray-700" x-text="item.jawaban"></p>
                        </div>
                    </div>
                </template>
            </div>

            <div class="flex shrink-0 items-center justify-between border-t border-gray-100 bg-white px-6 py-3.5 text-xs text-gray-500">
                <span>Hanya FAQ berstatus <strong class="text-[#1a6b3c]">Aktif</strong> yang ditampilkan sesuai urutan tampil.</span>
                <button type="button" @click="closePreviewModal()" class="rounded-xl border border-gray-200 bg-white px-4 py-2 font-semibold text-gray-700 hover:bg-gray-50">Tutup</button>
            </div>
        </div>
    </div>
</template>

{{-- =========================================================================
     3. MODAL KONFIRMASI HAPUS FAQ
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
        aria-label="Konfirmasi Hapus FAQ"
    >
        <div @click.outside="closeDeleteModal()" class="sa-modal-panel w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl">
            <h3 class="brand text-lg font-bold text-gray-900">Hapus Pertanyaan FAQ?</h3>
            <p class="mt-2 text-xs leading-relaxed text-gray-600">
                FAQ <strong class="text-gray-900" x-text="deleteTarget?.pertanyaan"></strong> akan dihapus permanen dari daftar pertanyaan cepat mahasiswa.
            </p>
            <div x-show="deleteError !== ''" x-cloak class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800" x-text="deleteError"></div>
            <div class="mt-5 flex items-center justify-end gap-2.5">
                <button type="button" @click="closeDeleteModal()" :disabled="deleting" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600">Batal</button>
                <button type="button" @click="confirmDelete()" :disabled="deleting" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700 disabled:opacity-60" x-text="deleting ? 'Menghapus...' : 'Ya, Hapus'"></button>
            </div>
        </div>
    </div>
</template>