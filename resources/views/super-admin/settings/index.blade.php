@extends('layouts.super-admin', [
    'title' => 'Pengaturan Sistem',
    'activeMenu' => 'pengaturan',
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
    .sa-doc-serif {
        font-family: 'Times New Roman', Georgia, serif;
    }
</style>

<div
    x-data="superAdminSettingsModule(
        @js($initialPayload),
        @js(route('super_admin.settings.update')),
        @js(route('super_admin.settings.reset'))
    )"
    class="min-w-0 space-y-6"
>
    {{-- =====================================================================
         1. HEADER SEKSI + AKSI SIMPAN & RESET
         ===================================================================== --}}
    <div class="sa-enter flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                    Konfigurasi Institusi &middot; SILAPMA
                </p>
                <span
                    x-show="isDirty()"
                    x-cloak
                    class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[10px] font-bold text-amber-800"
                >
                    Ada perubahan belum disimpan
                </span>
            </div>

            <h1 class="brand mt-1 text-2xl font-bold tracking-tight text-gray-900 sm:text-[28px]">
                Pengaturan Sistem
            </h1>
            <p class="mt-1 max-w-2xl text-sm text-gray-500">
                Atur identitas kop dokumen resmi, pejabat penandatangan laporan cetak (PDF/Word/Excel), serta status operasional Asisten AI Mahasiswa.
            </p>
        </div>

        <div class="flex shrink-0 flex-wrap items-center gap-2.5">
            <button
                type="button"
                @click="resetModalOpen = true"
                :disabled="saving || resetting"
                class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-600 transition hover:border-gray-300 hover:bg-gray-50 hover:text-gray-900 disabled:opacity-50"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                </svg>
                <span>Reset Bawaan</span>
            </button>

            <button
                type="button"
                @click="saveSettings()"
                :disabled="saving || resetting"
                class="officer-submit-btn inline-flex items-center justify-center gap-2 rounded-xl px-5 py-2.5 text-sm font-semibold text-white shadow-sm disabled:opacity-60"
            >
                <svg x-show="saving" x-cloak class="sa-spin h-4 w-4 text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                </svg>
                <span x-text="saving ? 'Menyimpan...' : 'Simpan Pengaturan'"></span>
            </button>
        </div>
    </div>

    {{-- Feedback Inline --}}
    <div
        x-show="feedbackMessage !== ''"
        x-transition
        x-cloak
        :class="feedbackType === 'error'
            ? 'border-rose-200 bg-rose-50 text-rose-800'
            : 'border-[#c3e6d1] bg-[#e8f5ee] text-[#0f3d23]'"
        class="flex items-center gap-3 rounded-xl border px-4 py-3 text-sm font-medium"
        role="status"
    >
        <svg x-show="feedbackType !== 'error'" class="h-5 w-5 shrink-0 text-[#1a6b3c]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
        </svg>
        <svg x-show="feedbackType === 'error'" x-cloak class="h-5 w-5 shrink-0 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
        </svg>
        <span class="min-w-0 flex-1 break-words" x-text="feedbackMessage"></span>
        <button type="button" @click="feedbackMessage = ''" class="rounded-lg p-1 opacity-70 hover:opacity-100" aria-label="Tutup">&times;</button>
    </div>

    {{-- =====================================================================
         2. KOMPOSISI 2 KOLOM: FORM PENGATURAN (7) + PRATINJAU KOP LANGSUNG (5)
         ===================================================================== --}}
    <div class="grid gap-6 lg:grid-cols-12 lg:items-start">

        {{-- KOLOM KIRI: 3 KARTU FORM PENGATURAN --}}
        <form @submit.prevent="saveSettings()" class="space-y-6 lg:col-span-7">

            {{-- Kartu 1: Identitas Kop Laporan Cetak --}}
            <section class="sa-enter sa-delay-1 officer-surface overflow-hidden">
                <div class="border-b border-gray-100 bg-[#f8faf9] px-5 py-4 sm:px-6">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#e8f5ee] text-[#1a6b3c]">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0 0 12 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18" />
                            </svg>
                        </span>
                        <div>
                            <h2 class="brand text-base font-bold text-gray-900">Identitas Kop Laporan Resmi</h2>
                            <p class="text-xs text-gray-500">Digunakan pada bagian kepala seluruh ekspor laporan konsolidasi PDF, Word, dan Excel.</p>
                        </div>
                    </div>
                </div>

                <div class="space-y-4 p-5 sm:p-6">
                    <div>
                        <label for="st_univ" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">
                            Nama Universitas <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="st_univ"
                            type="text"
                            x-model="form.institution_university"
                            required
                            maxlength="180"
                            placeholder="Universitas Islam Negeri Sumatera Utara Medan"
                            class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                        >
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="st_fak" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">
                                Nama Fakultas <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="st_fak"
                                type="text"
                                x-model="form.institution_faculty"
                                required
                                maxlength="180"
                                placeholder="Fakultas Sains dan Teknologi"
                                class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                            >
                        </div>

                        <div>
                            <label for="st_prodi" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">
                                Nama Program Studi / Unit <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="st_prodi"
                                type="text"
                                x-model="form.institution_department"
                                required
                                maxlength="180"
                                placeholder="Program Studi Sistem Informasi"
                                class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="st_addr" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">
                            Alamat Lengkap Kop Surat <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            id="st_addr"
                            x-model="form.institution_address"
                            rows="2"
                            required
                            maxlength="350"
                            placeholder="Jl. Lapangan Golf, Kp. Tengah, Kec. Pancur Batu, Kab. Deli Serdang..."
                            class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm leading-relaxed"
                        ></textarea>

                        <div class="grid gap-4 sm:grid-cols-2">
                     <div>
                         <label for="st_contact" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">
                             Telepon &amp; Fax
                         </label>
                         <input
                             id="st_contact"
                             type="text"
                             x-model="form.institution_contact"
                             maxlength="180"
                             placeholder="Telp. (061) 6615683 - 6622925, Fax. (061) 6615683"
                             class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                         >
                     </div>

                     <div>
                         <label for="st_web_email" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">
                             Website &amp; Email
                         </label>
                         <input
                             id="st_web_email"
                             type="text"
                             x-model="form.institution_web_email"
                             maxlength="180"
                             placeholder="URL: www.saintek.uinsu.ac.id, email: saintek@uinsu.ac.id"
                             class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                         >
                     </div>
                 </div>
                    </div>
                </div>
            </section>

            {{-- Kartu 2: Pejabat Penandatangan Laporan --}}
            <section class="sa-enter sa-delay-2 officer-surface overflow-hidden">
                <div class="border-b border-gray-100 bg-[#f8faf9] px-5 py-4 sm:px-6">
                    <div class="flex items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#fcf6e8] text-[#b38322]">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                            </svg>
                        </span>
                        <div>
                            <h2 class="brand text-base font-bold text-gray-900">Pejabat Penandatangan Laporan</h2>
                            <p class="text-xs text-gray-500">Tercetak otomatis pada blok pengesahan di bagian bawah dokumen laporan.</p>
                        </div>
                    </div>
                </div>

                <div class="space-y-4 p-5 sm:p-6">
                    <div>
                        <label for="st_sig_title" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">
                            Jabatan Penandatangan <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="st_sig_title"
                            type="text"
                            x-model="form.report_signer_title"
                            required
                            maxlength="160"
                            placeholder="Ketua Program Studi Sistem Informasi"
                            class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                        >
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="st_sig_name" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">
                                Nama Lengkap &amp; Gelar <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="st_sig_name"
                                type="text"
                                x-model="form.report_signer_name"
                                required
                                maxlength="160"
                                placeholder="Dr. Ahmad Fauzi, M.Kom."
                                class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                            >
                        </div>

                        <div>
                            <label for="st_sig_nip" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-gray-600">
                                NIP Pejabat <span class="text-rose-500">*</span>
                            </label>
                            <input
                                id="st_sig_nip"
                                type="text"
                                x-model="form.report_signer_nip"
                                required
                                maxlength="40"
                                placeholder="197805142005011002"
                                class="officer-field sa-mono w-full rounded-xl px-3.5 py-2.5 text-sm"
                            >
                        </div>
                    </div>
                </div>
            </section>

            {{-- Kartu 3: Saklar Layanan Asisten AI Mahasiswa --}}
            <section class="sa-enter sa-delay-3 officer-surface overflow-hidden">
                <div class="border-b border-gray-100 bg-[#f8faf9] px-5 py-4 sm:px-6">
                    <div class="flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-sky-600">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                                </svg>
                            </span>
                            <div>
                                <h2 class="brand text-base font-bold text-gray-900">Kendali Layanan Asisten AI</h2>
                                <p class="text-xs text-gray-500">Saklar darurat untuk mengaktifkan atau menjeda sementara chatbot AI mahasiswa.</p>
                            </div>
                        </div>

                        <span
                            :class="meta.ai_env_configured ? 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]' : 'border-amber-200 bg-amber-50 text-amber-800'"
                            class="hidden shrink-0 rounded-full border px-2.5 py-0.5 text-[10px] font-bold sm:inline-flex"
                            x-text="meta.ai_env_configured ? 'API Gemini Terhubung' : 'API Belum Dikonfigurasi'"
                        ></span>
                    </div>
                </div>

                <div class="p-5 sm:p-6">
                    <div
                        :class="form.ai_assistant_enabled
                            ? 'border-[#c3e6d1] bg-[#f4faf6]'
                            : 'border-amber-200 bg-amber-50/70'"
                        class="flex items-center justify-between gap-4 rounded-2xl border p-4 transition-colors duration-200"
                    >
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-gray-900" x-text="form.ai_assistant_enabled ? 'Asisten AI Mahasiswa Aktif' : 'Asisten AI Mahasiswa Dijeda Sementara'"></p>
                            <p class="mt-1 text-xs leading-relaxed text-gray-600" x-text="form.ai_assistant_enabled
                                ? 'Mahasiswa dapat berkonsultasi dengan Asisten AI berbasis Basis Pengetahuan & FAQ sebelum membuat pengaduan.'
                                : 'Layanan chat AI dinonaktifkan sementara (misalnya saat pemeliharaan pedoman). Formulir pengaduan langsung tetap beroperasi normal.'"></p>
                        </div>

                        <button
                            type="button"
                            role="switch"
                            :aria-checked="form.ai_assistant_enabled"
                            @click="form.ai_assistant_enabled = !form.ai_assistant_enabled"
                            :class="form.ai_assistant_enabled ? 'bg-[#1a6b3c]' : 'bg-gray-300'"
                            class="relative inline-flex h-7 w-13 shrink-0 cursor-pointer items-center rounded-full transition-colors duration-200 focus:outline-none focus:ring-2 focus:ring-[#1a6b3c]/40"
                        >
                            <span
                                :class="form.ai_assistant_enabled ? 'translate-x-7' : 'translate-x-1'"
                                class="inline-block h-5 w-5 transform rounded-full bg-white shadow-sm transition-transform duration-200"
                            ></span>
                        </button>
                    </div>
                </div>
            </section>
        </form>

        {{-- KOLOM KANAN: PRATINJAU REAL-TIME SKALA A4 PRESISI --}}
        <aside class="sa-enter sa-delay-2 space-y-4 lg:sticky lg:top-6 lg:col-span-5">
            <div class="officer-surface overflow-hidden">
                <div class="flex items-center justify-between gap-2 border-b border-gray-100 bg-[#f8faf9] px-5 py-3.5">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">Pratinjau Langsung</p>
                        <h3 class="brand text-sm font-bold text-gray-900">Simulasi Kop &amp; Tanda Tangan Laporan</h3>
                    </div>
                    <span class="sa-mono rounded-md bg-gray-100 px-2 py-0.5 text-[10px] font-bold text-gray-500">
                        A4 &middot; <span x-text="Math.round(a4Scale * 100) + '%'"></span>
                    </span>
                </div>

                {{-- Wadah Kertas A4 Terskala Otomatis --}}
                <div class="bg-[#edf2ef] p-4">
                    <div
                        x-ref="a4Viewport"
                        class="relative w-full overflow-hidden rounded-lg border border-gray-200/90 bg-white shadow-md"
                        :style="'height:' + Math.round(a4Height * a4Scale) + 'px'"
                    >
                        {{-- Lembar Kertas Ukuran A4 Asli (794px = 210mm @ 96dpi) --}}
                        <div
                            x-ref="a4Sheet"
                            class="origin-top-left bg-white px-11 py-9 text-black"
                            style="width: 794px;"
                            :style="'width: 794px; transform: scale(' + a4Scale + ');'"
                        >
                            {{-- Kop Surat Resmi FST UINSU (Logo Kiri + Teks Kanan + Garis Hitam Tebal) --}}
                            <div class="border-b-[5px] border-black pb-3">
                                <div class="flex items-center gap-4">
                                    {{-- Kiri: Logo UINSU --}}
                                    <div class="flex w-[124px] shrink-0 items-center justify-center">
                                        <template x-if="meta.logo_url">
                                            <img
                                                :src="meta.logo_url"
                                                alt="Logo UINSU"
                                                class="h-auto max-h-[118px] w-full object-contain"
                                            >
                                        </template>
                                        <template x-if="!meta.logo_url">
                                            <div class="flex h-[106px] w-[106px] flex-col items-center justify-center rounded-xl border-2 border-dashed border-gray-300 bg-gray-50 text-center text-xs font-bold leading-tight text-gray-400">
                                                <span>LOGO</span>
                                                <span>UINSU</span>
                                            </div>
                                        </template>
                                    </div>

                                    {{-- Kanan: Keterangan Resmi Institusi --}}
                                    <div class="min-w-0 flex-1 text-center font-sans leading-tight text-black">
                                        <p class="text-[16.5px] font-semibold uppercase tracking-[0.01em]">
                                            KEMENTERIAN AGAMA REPUBLIK INDONESIA
                                        </p>
                                        <p
                                            class="mt-0.5 text-[17px] font-semibold uppercase tracking-[0.01em]"
                                            x-text="(form.institution_university || 'UNIVERSITAS ISLAM NEGERI SUMATERA UTARA MEDAN').toUpperCase()"
                                        ></p>
                                        <p
                                            class="mt-0.5 text-[24px] font-extrabold uppercase tracking-[0.02em]"
                                            x-text="(form.institution_faculty || 'FAKULTAS SAINS DAN TEKNOLOGI').toUpperCase()"
                                        ></p>
                                        <p
                                            class="mt-1.5 whitespace-pre-line text-[11.5px] font-bold leading-[1.4]"
                                            x-text="form.institution_address"
                                        ></p>
                                        <p
                                            x-show="form.institution_contact"
                                            class="text-[11.5px] font-bold leading-[1.4]"
                                            x-text="form.institution_contact"
                                        ></p>
                                        <p
                                            x-show="form.institution_web_email"
                                            class="text-[11.5px] font-bold leading-[1.4]"
                                            x-text="form.institution_web_email"
                                        ></p>
                                    </div>
                                </div>
                            </div>

                            {{-- Contoh Isi Laporan Ringkas --}}
                            <div class="py-9 text-center">
                                <p class="sa-doc-serif text-[15px] font-bold uppercase tracking-wide text-gray-900">
                                    Laporan Rekapitulasi Pengaduan Mahasiswa
                                </p>
                                <p class="mt-1 text-[12px] text-gray-500" x-text="form.institution_department || 'Program Studi Sistem Informasi'"></p>

                                <div class="mt-7 space-y-3">
                                    <div class="h-3.5 w-full rounded bg-gray-100"></div>
                                    <div class="grid grid-cols-4 gap-3">
                                        <div class="h-12 rounded-lg border border-gray-200/80 bg-[#f8faf9]"></div>
                                        <div class="h-12 rounded-lg border border-gray-200/80 bg-[#f8faf9]"></div>
                                        <div class="h-12 rounded-lg border border-gray-200/80 bg-[#f8faf9]"></div>
                                        <div class="h-12 rounded-lg border border-gray-200/80 bg-[#f8faf9]"></div>
                                    </div>
                                    <div class="h-3 w-full rounded bg-gray-100"></div>
                                    <div class="h-3 w-11/12 rounded bg-gray-100"></div>
                                    <div class="h-3 w-4/5 rounded bg-gray-100"></div>
                                </div>
                            </div>

                            {{-- Blok Tanda Tangan Pengesahan --}}
                            <div class="sa-doc-serif mt-6 flex justify-end border-t border-dashed border-gray-200 pt-7">
                                <div class="w-[270px] text-left text-[13.5px] leading-snug text-gray-900">
                                    <p x-text="'Medan, ' + meta.today_indo_label"></p>
                                    <p class="mt-1 font-semibold" x-text="form.report_signer_title || 'Jabatan Penandatangan'"></p>
                                    <div class="my-10 flex items-center text-[11px] italic text-gray-300">
                                        (Ruang Tanda Tangan &amp; Stempel)
                                    </div>
                                    <p class="font-bold underline decoration-gray-500 underline-offset-2" x-text="form.report_signer_name || 'Nama Penandatangan'"></p>
                                    <p class="mt-0.5 text-[13px] text-gray-700" x-text="'NIP. ' + (form.report_signer_nip || '-')"></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Footer Meta Pembaruan --}}
                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-gray-100 bg-white px-5 py-3 text-[11px] text-gray-500">
                    <span>Diperbarui: <strong class="text-gray-700" x-text="meta.last_updated_label"></strong></span>
                    <span x-show="meta.last_editor" x-text="'oleh ' + meta.last_editor"></span>
                </div>
            </div>
        </aside>
    </div>

    {{-- =====================================================================
         3. MODAL KONFIRMASI RESET BAWAAN
         ===================================================================== --}}
    <template x-teleport="body">
        <div
            x-show="resetModalOpen"
            x-transition.opacity
            x-cloak
            @keydown.escape.window="if (resetModalOpen && !resetting) resetModalOpen = false"
            class="fixed inset-0 z-[96] !m-0 flex items-center justify-center bg-[#0d2318]/55 p-4 backdrop-blur-[2px]"
            role="dialog"
            aria-modal="true"
            aria-label="Konfirmasi Reset Pengaturan"
        >
            <div @click.outside="if (!resetting) resetModalOpen = false" class="sa-modal-panel w-full max-w-md overflow-hidden rounded-2xl border border-gray-200 bg-white p-6 shadow-2xl">
                <h3 class="brand text-lg font-bold text-gray-900">Reset ke Pengaturan Bawaan?</h3>
                <p class="mt-2 text-xs leading-relaxed text-gray-600">
                    Seluruh identitas kop laporan, data penandatangan, dan saklar Asisten AI akan dikembalikan ke konfigurasi standar bawaan SILAPMA UINSU.
                </p>
                <div class="mt-5 flex items-center justify-end gap-2.5">
                    <button type="button" @click="resetModalOpen = false" :disabled="resetting" class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600">Batal</button>
                    <button type="button" @click="confirmReset()" :disabled="resetting" class="rounded-xl bg-amber-600 px-4 py-2 text-xs font-semibold text-white hover:bg-amber-700 disabled:opacity-60" x-text="resetting ? 'Mereset...' : 'Ya, Kembalikan Bawaan'"></button>
                </div>
            </div>
        </div>
    </template>
</div>
@endsection

@push('scripts')
<script>
    function superAdminSettingsModule(initialPayload, updateUrl, resetUrl) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || @js(csrf_token());

        return {
            form: { ...initialPayload.settings },
            savedSnapshot: JSON.stringify(initialPayload.settings),
            meta: { ...initialPayload.meta },
            saving: false,
            resetting: false,
            resetModalOpen: false,
            feedbackMessage: '',
            feedbackType: 'success',
            a4Scale: 0.5,
            a4Height: 620,
            _resizeObserver: null,

            init() {
                this.$nextTick(() => {
                    this.updateA4Scale();
                    if (typeof ResizeObserver !== 'undefined' && this.$refs.a4Viewport) {
                        this._resizeObserver = new ResizeObserver(() => this.updateA4Scale());
                        this._resizeObserver.observe(this.$refs.a4Viewport);
                        if (this.$refs.a4Sheet) {
                            this._resizeObserver.observe(this.$refs.a4Sheet);
                        }
                    }
                    window.addEventListener('resize', () => this.updateA4Scale());
                });
            },

            updateA4Scale() {
                const vp = this.$refs.a4Viewport;
                const sheet = this.$refs.a4Sheet;
                if (!vp) return;
                const w = vp.clientWidth;
                if (w > 0) {
                    this.a4Scale = Math.min(1, w / 794);
                }
                if (sheet && sheet.offsetHeight > 0) {
                    this.a4Height = sheet.offsetHeight;
                }
            },

            isDirty() {
                return JSON.stringify(this.form) !== this.savedSnapshot;
            },

            showFeedback(msg, type = 'success') {
                this.feedbackMessage = msg;
                this.feedbackType = type;
            },

            async saveSettings() {
                if (this.saving) return;
                this.saving = true;
                this.feedbackMessage = '';

                try {
                    const res = await fetch(updateUrl, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                        body: JSON.stringify(this.form),
                    });

                    const json = await res.json();
                    if (!res.ok) {
                        const firstErr = json?.errors ? Object.values(json.errors).flat()[0] : null;
                        this.showFeedback(firstErr || json?.message || 'Gagal menyimpan pengaturan sistem.', 'error');
                        return;
                    }

                    if (json.payload) {
                        this.form = { ...json.payload.settings };
                        this.savedSnapshot = JSON.stringify(json.payload.settings);
                        this.meta = { ...json.payload.meta };
                    }
                    this.showFeedback(json.message || 'Pengaturan sistem berhasil disimpan.');
                } catch (e) {
                    this.showFeedback('Koneksi terputus saat menyimpan pengaturan.', 'error');
                } finally {
                    this.saving = false;
                }
            },

            async confirmReset() {
                if (this.resetting) return;
                this.resetting = true;

                try {
                    const res = await fetch(resetUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    const json = await res.json();
                    if (!res.ok) {
                        this.showFeedback(json?.message || 'Gagal mereset pengaturan.', 'error');
                        return;
                    }

                    if (json.payload) {
                        this.form = { ...json.payload.settings };
                        this.savedSnapshot = JSON.stringify(json.payload.settings);
                        this.meta = { ...json.payload.meta };
                    }
                    this.resetModalOpen = false;
                    this.showFeedback(json.message || 'Pengaturan dikembalikan ke standar bawaan.');
                } catch (e) {
                    this.showFeedback('Koneksi terputus.', 'error');
                } finally {
                    this.resetting = false;
                }
            },
        };
    }
</script>
@endpush