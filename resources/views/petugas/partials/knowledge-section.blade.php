@php
    $knowledgeCollection = $knowledgeBases ?? collect();
    $knowledgeItemsAlpine = $knowledgeCollection->map(function ($item) use ($user): array {
        $canManage = $item->canBeManagedByPetugas($user);
        $isSuperAdminLocked = (bool) $item->is_locked;
        if ($item->created_by_type === 'super_admin') {
            $isSuperAdminLocked = true;
        }

        $hasDocument = $item->hasSourceDocument();
        $docName = '';
        if ($hasDocument) {
            $docName = filled($item->source_file_name)
                ? (string) $item->source_file_name
                : basename((string) $item->source_file_path);
        }

        return [
            'id' => (int) $item->id,
            'kode_butir' => (string) ($item->kode_butir ?? ''),
            'judul' => (string) $item->judul,
            'konten' => (string) $item->konten,
            'sumber_pedoman' => (string) ($item->sumber_pedoman ?? ''),
            'kategori' => $item->kategori?->nama_kategori ?? 'Global (Semua Bidang)',
            'is_global' => $item->id_kategori === null,
            'is_active' => (bool) $item->is_active,
            'is_locked' => $isSuperAdminLocked,
            'can_manage' => $canManage,
            'creator' => $item->creatorLabel(),
            'has_document' => $hasDocument,
            'doc_name' => $docName,
            'doc_ext' => $hasDocument ? $item->sourceFileExtension() : '',
            'doc_size' => $hasDocument ? (string) ($item->formattedSourceFileSize() ?? '') : '',
            'doc_is_pdf' => $hasDocument && $item->isSourcePdf(),
            'doc_is_image' => $hasDocument && $item->isSourceImage(),
            'doc_preview_url' => $hasDocument ? route('petugas.knowledge.document.preview', $item) : null,
            'doc_download_url' => $hasDocument ? route('petugas.knowledge.document.download', $item) : null,
            'updated_ts' => $item->updated_at ? $item->updated_at->getTimestamp() : 0,
            'updated_at' => $item->updated_at
                ? $item->updated_at->copy()->timezone('Asia/Jakarta')->format('d M Y, H:i') . ' WIB'
                : '-',
        ];
    })->values();

    $totalKnowledgeCount = $knowledgeCollection->count();
    $activeKnowledgeCount = $knowledgeCollection->where('is_active', true)->count();
    $lockedKnowledgeCount = $knowledgeCollection->filter(function ($item): bool {
        if ($item->is_locked) {
            return true;
        }

        return $item->created_by_type === 'super_admin';
    })->count();

    $hasKnowledgeErrors = $errors->hasAny(['kode_butir', 'judul', 'konten', 'sumber_pedoman', 'is_active']);
    $oldKnowledgeEditId = $hasKnowledgeErrors && filled(old('editing_knowledge_id'))
        ? (int) old('editing_knowledge_id')
        : null;

    $initialKnowledgeForm = $hasKnowledgeErrors
        ? [
            'kode_butir' => (string) old('kode_butir', ''),
            'judul' => (string) old('judul', ''),
            'konten' => (string) old('konten', ''),
            'sumber_pedoman' => (string) old('sumber_pedoman', ''),
            'is_active' => filter_var(old('is_active', true), FILTER_VALIDATE_BOOLEAN),
        ]
        : [
            'kode_butir' => '',
            'judul' => '',
            'konten' => '',
            'sumber_pedoman' => '',
            'is_active' => true,
        ];

    $knowledgeStoreUrl = route('petugas.knowledge.store');
    $knowledgeExtractUrl = route('petugas.knowledge.extract');
    $knowledgeBulkStoreUrl = route('petugas.knowledge.bulk.store');
    $knowledgeBaseUrl = url('/petugas/knowledge');
@endphp

<section x-show="page === 'pengetahuan'" class="fade-in min-w-0">
    <div x-data="petugasKnowledgeManager()" class="space-y-6">

        {{-- Header Seksi --}}
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                    Kecerdasan Layanan &middot; Bidang {{ $category?->nama_kategori ?? 'Umum' }}
                </p>
                <h2 class="brand mt-1 text-2xl font-bold text-gray-900">Basis Pengetahuan AI</h2>
                <p class="mt-1 max-w-2xl text-sm text-gray-500">
                    Kelola pedoman, aturan, dan SOP bidang Anda sebagai rujukan resmi <strong class="font-semibold text-gray-700">Asisten AI Mahasiswa</strong>. Perubahan langsung tersinkronisasi otomatis.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button
                    type="button"
                    @click="openImportModal()"
                    class="inline-flex items-center gap-2 rounded-xl border border-[#1a6b3c]/35 bg-[#f4faf6] px-4 py-2.5 text-sm font-semibold text-[#1a6b3c] transition hover:border-[#1a6b3c] hover:bg-[#e8f5ee]"
                >
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                    </svg>
                    <span>Import PDF / Gambar</span>
                </button>

                <button
                    type="button"
                    @click="openCreate()"
                    class="officer-submit-btn inline-flex items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold"
                >
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Tambah Manual</span>
                </button>
            </div>
        </div>

        {{-- Alert Sukses Inline --}}
        @if (session('knowledge_success'))
            <div
                x-show="successVisible"
                x-transition
                role="status"
                class="flex items-center gap-3 rounded-xl border border-[#c3e6d1] bg-[#e8f5ee] px-4 py-3 text-sm font-medium text-[#0f3d23]"
            >
                <svg class="h-5 w-5 shrink-0 text-[#1a6b3c]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <span class="min-w-0 flex-1 break-words">{{ session('knowledge_success') }}</span>
                <button
                    type="button"
                    @click="successVisible = false"
                    class="rounded-lg p-1 text-[#1a6b3c]/70 transition hover:bg-[#c3e6d1]/60 hover:text-[#0f3d23]"
                    aria-label="Tutup pesan sukses"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        @endif

        {{-- Strip Ringkasan KPI (Interaktif sebagai Pintasan Filter) --}}
        <div class="grid gap-3.5 sm:grid-cols-3">
            <button
                type="button"
                @click="resetFilters()"
                :class="!hasActiveFilters ? 'border-[#1a6b3c]/45 ring-1 ring-[#1a6b3c]/15' : 'hover:border-gray-300'"
                class="officer-surface flex items-center justify-between gap-3 p-4 text-left transition hover:shadow-md"
            >
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Total Pedoman</p>
                    <p class="brand mt-1 text-2xl font-bold tabular-nums text-gray-900">{{ $totalKnowledgeCount }}</p>
                    <p class="mt-0.5 text-[11px] text-gray-400">Tampilkan semua data</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#e8f5ee] text-[#1a6b3c]">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                    </svg>
                </span>
            </button>

            <button
                type="button"
                @click="filterAccess = 'semua'; filterStatus = 'aktif'"
                :class="filterStatus === 'aktif' && filterAccess === 'semua' ? 'border-[#1a6b3c]/45 ring-1 ring-[#1a6b3c]/15' : 'hover:border-[#1a6b3c]/35'"
                class="officer-surface flex items-center justify-between gap-3 p-4 text-left transition hover:shadow-md"
            >
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Aktif di Asisten AI</p>
                    <p class="brand mt-1 text-2xl font-bold tabular-nums text-[#1a6b3c]">{{ $activeKnowledgeCount }}</p>
                    <p class="mt-0.5 text-[11px] text-gray-400">Dibaca langsung oleh AI</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                    </svg>
                </span>
            </button>

            <button
                type="button"
                @click="filterAccess = 'terkunci'; filterStatus = 'semua'"
                :class="filterAccess === 'terkunci' ? 'border-amber-400 ring-1 ring-amber-200' : 'hover:border-amber-300'"
                class="officer-surface flex items-center justify-between gap-3 p-4 text-left transition hover:shadow-md"
            >
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">Terkunci Super Admin</p>
                    <p class="brand mt-1 text-2xl font-bold tabular-nums text-amber-700">{{ $lockedKnowledgeCount }}</p>
                    <p class="mt-0.5 text-[11px] text-gray-400">Aturan baku (hanya baca)</p>
                </div>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-50 text-amber-600">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                </span>
            </button>
        </div>

        {{-- =====================================================================
             TOOLBAR FILTER TERSTRUKTUR (GRID 12-KOLOM SELARAS DASHBOARD PETUGAS)
             ===================================================================== --}}
        <div class="officer-surface p-4 sm:p-5">
            <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-12">
                <div class="sm:col-span-2 lg:col-span-5">
                    <label for="kb_filter_search" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                        Kata Kunci
                    </label>
                    <div class="relative">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-gray-400">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                            </svg>
                        </span>
                        <input
                            id="kb_filter_search"
                            type="text"
                            x-model="search"
                            placeholder="Cari kode butir, judul, isi, atau sumber..."
                            class="officer-field w-full rounded-xl py-2.5 pl-10 pr-9 text-sm placeholder:text-gray-400"
                        >
                        <button
                            type="button"
                            x-show="search.length > 0"
                            @click="search = ''"
                            class="absolute inset-y-0 right-0 flex w-9 items-center justify-center text-gray-400 transition hover:text-gray-700"
                            aria-label="Hapus kata kunci"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="lg:col-span-3">
                    <label for="kb_filter_access" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                        Hak Akses
                    </label>
                    <select
                        id="kb_filter_access"
                        x-model="filterAccess"
                        class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                    >
                        <option value="semua">Semua Akses</option>
                        <option value="bidang">Dikelola Bidang Ini</option>
                        <option value="terkunci">Terkunci Super Admin</option>
                    </select>
                </div>

                <div class="lg:col-span-2">
                    <label for="kb_filter_status" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                        Status AI
                    </label>
                    <select
                        id="kb_filter_status"
                        x-model="filterStatus"
                        class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                    >
                        <option value="semua">Semua</option>
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>

                <div class="sm:col-span-2 lg:col-span-2">
                    <label for="kb_filter_sort" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                        Urutkan
                    </label>
                    <select
                        id="kb_filter_sort"
                        x-model="sortBy"
                        class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                    >
                        <option value="kode">Kode Butir</option>
                        <option value="terbaru">Terbaru</option>
                        <option value="judul">Judul A–Z</option>
                    </select>
                </div>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-2.5 border-t border-gray-100 pt-3.5 text-xs">
                <p class="text-gray-500">
                    Menampilkan
                    <strong class="font-semibold tabular-nums text-gray-900" x-text="filteredItems.length"></strong>
                    dari
                    <strong class="font-semibold tabular-nums text-gray-900" x-text="items.length"></strong>
                    pedoman
                    <span x-show="activeFilterSummary" class="text-gray-400">
                        &middot; <span x-text="activeFilterSummary"></span>
                    </span>
                </p>

                <button
                    type="button"
                    x-show="hasActiveFilters"
                    @click="resetFilters()"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-600 transition hover:border-gray-300 hover:bg-gray-50 hover:text-gray-900"
                >
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                    <span>Reset Filter</span>
                </button>
            </div>
        </div>

        {{-- =====================================================================
             TABEL DESKTOP 3-KOLOM YANG LEGA (lg ke atas)
             ===================================================================== --}}
        <div class="officer-surface hidden overflow-hidden lg:block">
            <table class="w-full border-collapse text-left">
                <thead>
                    <tr class="border-b border-gray-100 bg-[#f8faf9] text-[11px] font-bold uppercase tracking-[0.1em] text-gray-500">
                        <th class="px-5 py-3.5">Pedoman &amp; Informasi</th>
                        <th class="w-40 px-4 py-3.5 text-center">Status AI</th>
                        <th class="w-40 px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <template x-for="item in filteredItems" :key="item.id">
                        <tr class="align-top transition hover:bg-[#fafcfb]">
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        :class="item.is_locked
                                            ? 'border-amber-200 bg-amber-50 text-amber-800'
                                            : 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]'"
                                        class="inline-flex items-center rounded-md border px-2 py-0.5 font-mono text-[11px] font-bold"
                                        x-text="item.kode_butir || 'UMUM'"
                                    ></span>

                                    <template x-if="item.is_locked">
                                        <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">
                                            <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                            </svg>
                                            <span>Terkunci &middot; Super Admin</span>
                                        </span>
                                    </template>

                                    <template x-if="!item.is_locked">
                                        <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-[11px] font-medium text-gray-600" x-text="item.kategori"></span>
                                    </template>

                                    <template x-if="item.has_document">
                                        <button
                                            type="button"
                                            @click="openDocPreview(item)"
                                            :title="'Pratinjau dokumen: ' + item.doc_name"
                                            class="inline-flex items-center gap-1 rounded-full border border-[#c3e6d1] bg-[#f4faf6] px-2.5 py-0.5 text-[11px] font-semibold text-[#1a6b3c] transition hover:bg-[#e8f5ee]"
                                        >
                                            <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                            </svg>
                                            <span x-text="item.doc_ext"></span>
                                        </button>
                                    </template>
                                </div>

                                <button
                                    type="button"
                                    @click="openDetail(item)"
                                    class="brand mt-2 block text-left text-[15px] font-bold leading-snug text-gray-900 transition hover:text-[#1a6b3c]"
                                    x-text="item.judul"
                                ></button>

                                <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-gray-500" x-text="item.konten"></p>

                                <div class="mt-2.5 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-gray-400">
                                    <span class="font-medium text-gray-500" x-text="item.sumber_pedoman || 'Pedoman Internal Bidang'"></span>
                                    <span>&middot;</span>
                                    <span x-text="'Oleh ' + item.creator"></span>
                                    <span>&middot;</span>
                                    <span x-text="item.updated_at"></span>
                                </div>
                            </td>

                            <td class="px-4 py-4 text-center">
                                <template x-if="item.can_manage">
                                    <form method="POST" :action="toggleUrl(item.id)" class="inline-flex flex-col items-center gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <button
                                            type="submit"
                                            :title="item.is_active ? 'Klik untuk menonaktifkan dari Asisten AI' : 'Klik untuk mengaktifkan di Asisten AI'"
                                            :class="item.is_active
                                                ? 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c] hover:bg-[#d8efe1]'
                                                : 'border-gray-200 bg-gray-100 text-gray-500 hover:bg-gray-200/70'"
                                            class="inline-flex items-center gap-2 rounded-full border py-1 pl-1.5 pr-3 text-xs font-semibold transition"
                                        >
                                            <span
                                                :class="item.is_active ? 'bg-[#1a6b3c] justify-end' : 'bg-gray-300 justify-start'"
                                                class="flex h-4 w-7 items-center rounded-full p-0.5 transition"
                                            >
                                                <span class="h-3 w-3 rounded-full bg-white shadow-xs"></span>
                                            </span>
                                            <span x-text="item.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                        </button>
                                        <span class="text-[10px] text-gray-400">Klik ubah status</span>
                                    </form>
                                </template>

                                <template x-if="!item.can_manage">
                                    <div class="inline-flex flex-col items-center gap-1">
                                        <span
                                            :class="item.is_active
                                                ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'
                                                : 'bg-gray-100 text-gray-500 ring-1 ring-gray-200'"
                                            class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs font-semibold"
                                        >
                                            <span
                                                :class="item.is_active ? 'bg-emerald-500' : 'bg-gray-400'"
                                                class="h-1.5 w-1.5 rounded-full"
                                            ></span>
                                            <span x-text="item.is_active ? 'Aktif' : 'Nonaktif'"></span>
                                        </span>
                                        <span class="text-[10px] text-gray-400">Tetap</span>
                                    </div>
                                </template>
                            </td>

                            <td class="px-5 py-4 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <button
                                        type="button"
                                        @click="openDetail(item)"
                                        :title="'Lihat detail ' + item.judul"
                                        class="inline-flex items-center gap-1 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                        </svg>
                                        <span x-show="!item.can_manage">Detail</span>
                                    </button>

                                    <template x-if="item.can_manage">
                                        <button
                                            type="button"
                                            @click="openEdit(item)"
                                            title="Edit pedoman"
                                            class="rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                                        >
                                            Edit
                                        </button>
                                    </template>

                                    <template x-if="item.can_manage">
                                        <button
                                            type="button"
                                            @click="openDelete(item)"
                                            title="Hapus pedoman"
                                            aria-label="Hapus pedoman"
                                            class="inline-flex items-center justify-center rounded-lg border border-rose-200 bg-rose-50 p-1.5 text-rose-600 transition hover:bg-rose-100"
                                        >
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                            </svg>
                                        </button>
                                    </template>
                                </div>
                            </td>
                        </tr>
                    </template>

                    <template x-if="filteredItems.length === 0">
                        <tr>
                            <td colspan="3" class="px-6 py-14 text-center">
                                <p class="brand text-base font-bold text-gray-700">Tidak ada basis pengetahuan yang cocok</p>
                                <p class="mx-auto mt-1 max-w-md text-xs text-gray-400">
                                    Coba ubah kata kunci atau klik "Reset Filter", atau tambahkan pedoman baru melalui input manual maupun import PDF/Gambar.
                                </p>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        {{-- =====================================================================
             KARTU MOBILE / TABLET (< lg)
             ===================================================================== --}}
        <div class="space-y-3.5 lg:hidden">
            <template x-for="item in filteredItems" :key="'m-' + item.id">
                <article class="officer-surface min-w-0 p-4 sm:p-5">
                    <div class="flex items-start justify-between gap-2.5">
                        <div class="flex min-w-0 flex-wrap items-center gap-1.5">
                            <span
                                :class="item.is_locked
                                    ? 'border-amber-200 bg-amber-50 text-amber-800'
                                    : 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]'"
                                class="inline-flex items-center rounded-md border px-2 py-0.5 font-mono text-[11px] font-bold"
                                x-text="item.kode_butir || 'UMUM'"
                            ></span>

                            <template x-if="item.is_locked">
                                <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800">
                                    <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                                    </svg>
                                    <span>Terkunci &middot; Super Admin</span>
                                </span>
                            </template>

                            <template x-if="item.has_document">
                                <button
                                    type="button"
                                    @click="openDocPreview(item)"
                                    class="inline-flex items-center gap-1 rounded-full border border-[#c3e6d1] bg-[#f4faf6] px-2 py-0.5 text-[10px] font-semibold text-[#1a6b3c]"
                                >
                                    <svg class="h-3 w-3 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                    </svg>
                                    <span x-text="item.doc_ext"></span>
                                </button>
                            </template>
                        </div>

                        <span
                            :class="item.is_active ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200' : 'bg-gray-100 text-gray-500 ring-1 ring-gray-200'"
                            class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                            x-text="item.is_active ? 'Aktif' : 'Nonaktif'"
                        ></span>
                    </div>

                    <h3
                        @click="openDetail(item)"
                        class="brand mt-2.5 cursor-pointer break-words text-base font-bold leading-snug text-gray-900"
                        x-text="item.judul"
                    ></h3>

                    <p class="mt-1.5 line-clamp-3 break-words text-xs leading-relaxed text-gray-600" x-text="item.konten"></p>

                    <div class="mt-3 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-[11px] text-gray-400">
                        <span class="font-medium text-gray-500" x-text="item.sumber_pedoman || 'Pedoman Internal Bidang'"></span>
                        <span>&middot;</span>
                        <span x-text="item.creator"></span>
                    </div>

                    <div class="mt-3.5 grid gap-2 border-t border-gray-100 pt-3" :class="item.can_manage ? 'grid-cols-2 sm:grid-cols-4' : 'grid-cols-1'">
                        <button
                            type="button"
                            @click="openDetail(item)"
                            class="rounded-xl border border-gray-200 bg-white px-3 py-2 text-center text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                        >
                            Detail
                        </button>

                        <template x-if="item.can_manage">
                            <form method="POST" :action="toggleUrl(item.id)" class="contents">
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    :class="item.is_active
                                        ? 'border-amber-200 bg-amber-50 text-amber-800'
                                        : 'border-[#c3e6d1] bg-[#e8f5ee] text-[#1a6b3c]'"
                                    class="rounded-xl border px-3 py-2 text-xs font-semibold"
                                    x-text="item.is_active ? 'Nonaktifkan' : 'Aktifkan'"
                                ></button>
                            </form>
                        </template>

                        <template x-if="item.can_manage">
                            <button
                                type="button"
                                @click="openEdit(item)"
                                class="rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700"
                            >
                                Edit
                            </button>
                        </template>

                        <template x-if="item.can_manage">
                            <button
                                type="button"
                                @click="openDelete(item)"
                                class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-600"
                            >
                                Hapus
                            </button>
                        </template>
                    </div>
                </article>
            </template>

            <template x-if="filteredItems.length === 0">
                <div class="officer-surface px-6 py-12 text-center">
                    <p class="brand text-base font-bold text-gray-700">Tidak ada data ditemukan</p>
                    <p class="mt-1 text-xs text-gray-400">Coba ubah filter atau tambahkan basis pengetahuan baru.</p>
                </div>
            </template>
        </div>

        {{-- =====================================================================
             MODAL 1: TAMBAH / EDIT BASIS PENGETAHUAN MANUAL
             ===================================================================== --}}
        <div
            x-show="modalOpen"
            x-transition.opacity
            x-cloak
            @keydown.escape.window="modalOpen = false"
            class="fixed inset-0 z-[92] flex items-center justify-center bg-[#0f2419]/55 p-4 backdrop-blur-[1px]"
        >
            <div
                @click.outside="modalOpen = false"
                class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl"
            >
                <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-6 py-4">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">
                            Bidang {{ $category?->nama_kategori ?? 'Umum' }}
                        </p>
                        <h3
                            class="brand mt-0.5 text-lg font-bold text-gray-900"
                            x-text="editMode ? 'Edit Basis Pengetahuan AI' : 'Tambah Basis Pengetahuan AI'"
                        ></h3>
                    </div>
                    <button
                        type="button"
                        @click="modalOpen = false"
                        class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                        aria-label="Tutup modal pengetahuan"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <form
                    method="POST"
                    :action="formAction"
                    @submit="submitting = true"
                    class="space-y-4 p-6"
                >
                    @csrf
                    <input type="hidden" name="_method" :value="editMode ? 'PUT' : 'POST'">
                    <input type="hidden" name="editing_knowledge_id" :value="editMode && editId ? editId : ''">

                    @if ($hasKnowledgeErrors)
                        @include('components.form-alert')
                    @endif

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="kb_kode_butir" class="mb-1.5 block text-sm font-semibold text-gray-700">
                                Kode Butir <span class="font-normal text-gray-400">(opsional)</span>
                            </label>
                            <input
                                id="kb_kode_butir"
                                type="text"
                                name="kode_butir"
                                x-model="form.kode_butir"
                                maxlength="20"
                                placeholder="Contoh: AKD-01 atau KEU-01"
                                class="officer-field w-full rounded-xl px-3.5 py-2.5 font-mono text-sm uppercase placeholder:font-sans placeholder:normal-case placeholder:text-gray-400 @error('kode_butir') is-invalid @enderror"
                            >
                            <p class="mt-1 text-[11px] text-gray-400">Membantu Asisten AI menampilkan rujukan kode secara spesifik.</p>
                        </div>

                        <div>
                            <label for="kb_sumber" class="mb-1.5 block text-sm font-semibold text-gray-700">
                                Sumber Pedoman <span class="font-normal text-gray-400">(opsional)</span>
                            </label>
                            <input
                                id="kb_sumber"
                                type="text"
                                name="sumber_pedoman"
                                x-model="form.sumber_pedoman"
                                maxlength="120"
                                placeholder="Contoh: SOP Prodi SI UINSU 2026"
                                class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm placeholder:text-gray-400 @error('sumber_pedoman') is-invalid @enderror"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="kb_judul" class="mb-1.5 block text-sm font-semibold text-gray-700">
                            Judul Topik / Aturan <span class="text-rose-500">*</span>
                        </label>
                        <input
                            id="kb_judul"
                            type="text"
                            name="judul"
                            x-model="form.judul"
                            required
                            minlength="4"
                            maxlength="150"
                            placeholder="Contoh: Jam Layanan Administrasi Prodi Sistem Informasi"
                            class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm placeholder:text-gray-400 @error('judul') is-invalid @enderror"
                        >
                    </div>

                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="kb_konten" class="text-sm font-semibold text-gray-700">
                                Isi Pedoman / Informasi Lengkap <span class="text-rose-500">*</span>
                            </label>
                            <span class="text-[11px] tabular-nums text-gray-400" x-text="form.konten.length + '/5000 karakter'"></span>
                        </div>
                        <textarea
                            id="kb_konten"
                            name="konten"
                            x-model="form.konten"
                            rows="6"
                            required
                            minlength="10"
                            maxlength="5000"
                            placeholder="Tuliskan ketentuan, syarat, jam layanan, atau alur prosedur secara jelas dan spesifik agar Asisten AI dapat menjelaskannya dengan akurat..."
                            class="officer-field w-full resize-y rounded-xl px-3.5 py-2.5 text-sm leading-relaxed placeholder:text-gray-400 @error('konten') is-invalid @enderror"
                        ></textarea>
                    </div>

                    <div class="rounded-xl border border-gray-200/90 bg-[#f8faf9] px-4 py-3">
                        <input type="hidden" name="is_active" value="0">
                        <label class="flex cursor-pointer items-center gap-3">
                            <input
                                type="checkbox"
                                name="is_active"
                                value="1"
                                x-model="form.is_active"
                                class="h-4 w-4 rounded border-gray-300 text-[#1a6b3c] focus:ring-[#1a6b3c]"
                            >
                            <span class="text-xs font-medium text-gray-700">
                                Aktifkan langsung sebagai rujukan <strong>Asisten AI Mahasiswa</strong>
                            </span>
                        </label>
                    </div>

                    <div class="flex justify-end gap-2.5 border-t border-gray-100 pt-4">
                        <button
                            type="button"
                            @click="modalOpen = false"
                            class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="submitting"
                            class="officer-submit-btn rounded-xl px-5 py-2.5 text-sm font-semibold disabled:opacity-70"
                            x-text="submitting ? 'Menyimpan...' : (editMode ? 'Simpan Perubahan' : 'Simpan Pengetahuan')"
                        ></button>
                    </div>
                </form>
            </div>
        </div>

        {{-- =====================================================================
             MODAL 2: DETAIL BASIS PENGETAHUAN (+ DOKUMEN SUMBER RESMI)
             ===================================================================== --}}
        <div
            x-show="detailItem"
            x-transition.opacity
            x-cloak
            @keydown.escape.window="if (!docPreview) detailItem = null"
            class="fixed inset-0 z-[94] flex items-center justify-center bg-[#0f2419]/55 p-4 backdrop-blur-[1px]"
        >
            <div
                @click.outside="if (!docPreview) detailItem = null"
                class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl"
            >
                <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-6 py-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span
                                x-show="detailItem?.kode_butir"
                                class="rounded-md bg-[#e8f5ee] px-2 py-0.5 font-mono text-xs font-bold text-[#1a6b3c]"
                                x-text="detailItem?.kode_butir"
                            ></span>
                            <span
                                x-show="detailItem?.is_locked"
                                class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800"
                            >
                                Terkunci &middot; Super Admin
                            </span>
                        </div>
                        <h3 class="brand mt-1.5 break-words text-lg font-bold text-gray-900" x-text="detailItem?.judul"></h3>
                    </div>
                    <button
                        type="button"
                        @click="detailItem = null"
                        class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                        aria-label="Tutup detail pengetahuan"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="space-y-4 p-6">
                    <div class="grid grid-cols-2 gap-3 rounded-xl border border-gray-200/80 bg-[#f8faf9] p-4 text-xs sm:grid-cols-4">
                        <div>
                            <p class="text-[11px] text-gray-400">Bidang</p>
                            <p class="mt-0.5 font-semibold text-gray-800" x-text="detailItem?.kategori"></p>
                        </div>
                        <div>
                            <p class="text-[11px] text-gray-400">Status AI</p>
                            <p class="mt-0.5 font-semibold" :class="detailItem?.is_active ? 'text-[#1a6b3c]' : 'text-gray-500'" x-text="detailItem?.is_active ? 'Aktif' : 'Nonaktif'"></p>
                        </div>
                        <div>
                            <p class="text-[11px] text-gray-400">Sumber</p>
                            <p class="mt-0.5 font-semibold text-gray-800" x-text="detailItem?.sumber_pedoman || '-'"></p>
                        </div>
                        <div>
                            <p class="text-[11px] text-gray-400">Pembuat</p>
                            <p class="mt-0.5 font-semibold text-gray-800" x-text="detailItem?.creator"></p>
                        </div>
                    </div>

                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-gray-400">Isi Pedoman / Aturan</p>
                        <div class="mt-2 whitespace-pre-line break-words rounded-xl border border-gray-100 bg-white p-4 text-sm leading-7 text-gray-700" x-text="detailItem?.konten"></div>
                    </div>

                    {{-- Kartu Dokumen Sumber Resmi (Jika Diimpor dari PDF / Gambar) --}}
                    <template x-if="detailItem?.has_document">
                        <div class="rounded-xl border border-[#c3e6d1] bg-[#f4faf6] p-4">
                            <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">
                                Dokumen Sumber Resmi
                            </p>
                            <div class="mt-2.5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                                <div class="flex min-w-0 items-center gap-3">
                                    <span
                                        :class="detailItem?.doc_is_pdf ? 'border-rose-200 bg-rose-50 text-rose-600' : 'border-[#c3e6d1] bg-white text-[#1a6b3c]'"
                                        class="flex h-11 w-11 shrink-0 flex-col items-center justify-center rounded-xl border shadow-2xs"
                                    >
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                        </svg>
                                        <span class="mt-0.5 text-[9px] font-bold tracking-wider" x-text="detailItem?.doc_ext"></span>
                                    </span>
                                    <div class="min-w-0">
                                        <p class="truncate text-sm font-semibold text-[#0f291a]" x-text="detailItem?.doc_name"></p>
                                        <p class="mt-0.5 text-xs text-gray-500">
                                            <span x-text="detailItem?.doc_ext"></span>
                                            <span x-show="detailItem?.doc_size"> &middot; <span x-text="detailItem?.doc_size"></span></span>
                                        </p>
                                    </div>
                                </div>

                                <div class="flex shrink-0 items-center gap-2">
                                    <button
                                        type="button"
                                        @click="openDocPreview(detailItem)"
                                        class="inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl border border-[#c3e6d1] bg-white px-3.5 py-2 text-xs font-semibold text-[#1a6b3c] transition hover:border-[#1a6b3c] hover:bg-[#e8f5ee] sm:flex-none"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                        </svg>
                                        <span>Pratinjau</span>
                                    </button>
                                    <a
                                        :href="detailItem?.doc_download_url"
                                        class="officer-submit-btn inline-flex flex-1 items-center justify-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-semibold sm:flex-none"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12 12 16.5m0 0L7.5 12m4.5 4.5V3" />
                                        </svg>
                                        <span>Unduh</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </template>

                    <template x-if="detailItem?.is_locked">
                        <div class="rounded-xl border border-amber-200 bg-amber-50/80 px-4 py-3 text-xs leading-relaxed text-amber-900">
                            Pedoman ini merupakan aturan baku yang dikunci khusus untuk <strong>Super Admin</strong>. Petugas bidang dapat menjadikannya acuan tanpa mengubah atau menghapusnya.
                        </div>
                    </template>

                    <div class="flex items-center justify-between border-t border-gray-100 pt-4 text-xs text-gray-400">
                        <span x-text="'Terakhir diperbarui: ' + (detailItem?.updated_at || '-')"></span>
                        <button
                            type="button"
                            @click="detailItem = null"
                            class="rounded-xl border border-gray-200 bg-white px-4 py-2 font-semibold text-gray-600 transition hover:bg-gray-50"
                        >
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>

        {{-- =====================================================================
             MODAL 3: KONFIRMASI HAPUS BASIS PENGETAHUAN
             ===================================================================== --}}
        <div
            x-show="deleteTarget"
            x-transition.opacity
            x-cloak
            @keydown.escape.window="deleteTarget = null"
            class="fixed inset-0 z-[96] flex items-center justify-center bg-[#0f2419]/55 p-4 backdrop-blur-[1px]"
        >
            <div
                @click.outside="deleteTarget = null"
                class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"
            >
                <h3 class="brand text-lg font-bold text-gray-900">Hapus Basis Pengetahuan?</h3>
                <p class="mt-2 text-sm text-gray-500">
                    Pedoman berikut akan dihapus permanen dan tidak lagi digunakan oleh Asisten AI Mahasiswa:
                </p>
                <div class="mt-4 rounded-xl border border-rose-100 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-900 break-words">
                    <span x-show="deleteTarget?.kode_butir" class="mr-1.5 font-mono text-xs" x-text="'[' + deleteTarget?.kode_butir + ']'"></span>
                    <span x-text="deleteTarget?.judul"></span>
                </div>

                <form method="POST" :action="deleteTarget ? deleteUrl(deleteTarget.id) : '#'" class="mt-6 flex justify-end gap-2.5">
                    @csrf
                    @method('DELETE')
                    <button
                        type="button"
                        @click="deleteTarget = null"
                        class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700"
                    >
                        Ya, Hapus
                    </button>
                </form>
            </div>
        </div>

        {{-- =====================================================================
             MODAL 4: WIZARD IMPORT DOKUMEN PDF / GAMBAR (3 LANGKAH MULTI-BUTIR)
             ===================================================================== --}}
             <template x-teleport="body">
        <div
            x-show="importModalOpen"
            x-transition.opacity
            x-cloak
            @keydown.escape.window="if (importStep !== 'extracting' && !importSaving) closeImportModal()"
            class="fixed inset-0 z-[95] !m-0 flex items-center justify-center bg-[#0f2419]/60 p-3 backdrop-blur-[2px] sm:p-5"
        >
            <div
                @click.outside="if (importStep !== 'extracting' && !importSaving) closeImportModal()"
                :class="importStep === 'review' ? 'max-w-4xl' : 'max-w-2xl'"
                class="flex max-h-[92vh] w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl transition-all duration-200"
            >
                {{-- Header Sticky Wizard --}}
                <div class="flex items-start justify-between gap-4 border-b border-gray-100 px-5 py-4 sm:px-6">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full bg-[#e8f5ee] px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">
                                Ekstraksi Multimodal AI
                            </span>
                            <span class="text-xs text-gray-400">
                                <span x-show="importStep === 'upload'">Langkah 1 dari 2 &middot; Unggah Dokumen</span>
                                <span x-show="importStep === 'extracting'">Memproses Dokumen dengan Gemini AI</span>
                                <span x-show="importStep === 'review'">Langkah 2 dari 2 &middot; Review &amp; Pilih Butir</span>
                            </span>
                        </div>
                        <h3 class="brand mt-1 text-lg font-bold text-gray-900">
                            <span x-show="importStep !== 'review'">Import Basis Pengetahuan dari PDF / Gambar</span>
                            <span x-show="importStep === 'review'">Review Draf Hasil Ekstraksi AI</span>
                        </h3>
                    </div>

                    <button
                        type="button"
                        @click="closeImportModal()"
                        :disabled="importStep === 'extracting' || importSaving"
                        class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 disabled:opacity-40"
                        aria-label="Tutup modal import"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Body Scrollable Wizard --}}
                <div class="flex-1 overflow-y-auto px-5 py-5 sm:px-6">

                    {{-- Alert Error Inline Wizard --}}
                    <div
                        x-show="importError"
                        x-transition
                        role="alert"
                        class="mb-4 flex items-start gap-3 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium leading-relaxed text-rose-800"
                    >
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                        </svg>
                        <span class="min-w-0 flex-1 break-words" x-text="importError"></span>
                        <button
                            type="button"
                            @click="importError = ''"
                            class="rounded p-0.5 text-rose-500 hover:bg-rose-100"
                            aria-label="Tutup pesan error"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    {{-- LANGKAH 1: UPLOAD DOKUMEN --}}
                    <div x-show="importStep === 'upload'" class="space-y-4">
                        <div class="rounded-xl border border-[#d8eadf] bg-[#f6fbf8] px-4 py-3 text-xs leading-relaxed text-[#2d4a3a]">
                            Unggah <strong>PDF panduan, surat edaran, SK (termasuk hasil scan)</strong>, atau <strong>foto/screenshot pengumuman (JPG/PNG)</strong>. Gemini AI akan membaca isinya dan memecahnya menjadi 1 atau beberapa draf butir pedoman yang dapat Anda koreksi sebelum disimpan.
                        </div>

                        <input
                            x-ref="importFileInput"
                            type="file"
                            accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png"
                            class="hidden"
                            @change="handleImportFile($event)"
                        >

                        {{-- Dropzone --}}
                        <div
                            @click="$refs.importFileInput.click()"
                            @dragover.prevent="importDragOver = true"
                            @dragleave.prevent="importDragOver = false"
                            @drop.prevent="handleImportDrop($event)"
                            :class="importDragOver
                                ? 'border-[#1a6b3c] bg-[#e8f5ee]'
                                : 'border-[#c5dad0] bg-[#f8fbf9] hover:border-[#1a6b3c]/70 hover:bg-[#f0f8f3]'"
                            class="cursor-pointer rounded-2xl border-2 border-dashed p-6 transition"
                        >
                            <template x-if="!importFilePreview">
                                <div class="py-3 text-center">
                                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#e8f5ee] text-[#1a6b3c]">
                                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m6.75 12-3-3m0 0-3 3m3-3v6m-1.5-15H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                        </svg>
                                    </div>
                                    <p class="mt-3 text-sm font-semibold text-gray-800">
                                        Klik untuk memilih file atau seret ke area ini
                                    </p>
                                    <p class="mt-1 text-xs text-gray-400">
                                        Format didukung: <strong>PDF, JPG, JPEG, PNG</strong> &middot; Ukuran maksimal <strong>8 MB</strong>
                                    </p>
                                </div>
                            </template>

                            <template x-if="importFilePreview">
                                <div class="flex items-center gap-4">
                                    <template x-if="importFilePreview.isImage">
                                        <img
                                            :src="importFilePreview.url"
                                            :alt="importFilePreview.name"
                                            class="h-16 w-16 shrink-0 rounded-xl border border-gray-200 object-cover shadow-2xs"
                                        >
                                    </template>
                                    <template x-if="!importFilePreview.isImage">
                                        <div class="flex h-16 w-14 shrink-0 flex-col items-center justify-center rounded-xl border border-rose-200 bg-rose-50 text-rose-600 shadow-2xs">
                                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                            </svg>
                                            <span class="mt-0.5 text-[9px] font-bold tracking-wider" x-text="importFilePreview.ext"></span>
                                        </div>
                                    </template>

                                    <div class="min-w-0 flex-1">
                                        <p class="text-[11px] font-bold uppercase tracking-wide text-[#1a6b3c]">Berkas Siap Dianalisis</p>
                                        <p class="mt-0.5 truncate text-sm font-semibold text-gray-900" x-text="importFilePreview.name"></p>
                                        <p class="mt-0.5 text-xs text-gray-500">
                                            <span x-text="importFilePreview.ext"></span> &middot; <span x-text="importFilePreview.sizeLabel"></span> &middot; Klik area ini untuk mengganti
                                        </p>
                                    </div>

                                    <button
                                        type="button"
                                        @click.stop="clearImportFile()"
                                        class="shrink-0 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-500 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </template>
                        </div>

                        {{-- Opsi Tambahan untuk Membantu AI --}}
                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="import_source_hint" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">
                                    Nama Sumber Pedoman <span class="font-normal normal-case text-gray-400">(opsional)</span>
                                </label>
                                <input
                                    id="import_source_hint"
                                    type="text"
                                    x-model="importSourceHint"
                                    maxlength="120"
                                    placeholder="Contoh: Surat Edaran Rektor No. 14/2026"
                                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm placeholder:text-gray-400"
                                >
                                <p class="mt-1 text-[11px] text-gray-400">Kosongkan agar AI mendeteksi otomatis dari kepala surat/judul.</p>
                            </div>

                            <div>
                                <label for="import_focus_note" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">
                                    Catatan Fokus Ekstraksi <span class="font-normal normal-case text-gray-400">(opsional)</span>
                                </label>
                                <input
                                    id="import_focus_note"
                                    type="text"
                                    x-model="importFocusNote"
                                    maxlength="300"
                                    placeholder="Contoh: Fokus pada jadwal KRS & syarat pengajuan"
                                    class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm placeholder:text-gray-400"
                                >
                                <p class="mt-1 text-[11px] text-gray-400">Bantu AI memprioritaskan bagian tertentu pada dokumen panjang.</p>
                            </div>
                        </div>
                    </div>

                    {{-- LANGKAH 2: PROSES EKSTRAKSI AI --}}
                    <div x-show="importStep === 'extracting'" class="py-12 text-center">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-[#e8f5ee] text-[#1a6b3c]">
                            <svg class="h-8 w-8 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                            </svg>
                        </div>
                        <h4 class="brand mt-5 text-lg font-bold text-gray-900" x-text="importStatusTitle"></h4>
                        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-gray-500" x-text="importStatusText"></p>
                        <p class="mt-4 inline-flex items-center gap-2 rounded-full border border-[#d8eadf] bg-[#f4faf6] px-3.5 py-1.5 text-xs font-medium text-[#1a6b3c]">
                            <span class="h-2 w-2 rounded-full bg-[#1a6b3c]"></span>
                            <span class="max-w-xs truncate" x-text="importFilePreview?.name"></span>
                        </p>
                    </div>

                    {{-- LANGKAH 3: LAYAR REVIEW, CENTANG, & EDIT MULTI-BUTIR --}}
                    <div x-show="importStep === 'review'" class="space-y-4">

                        {{-- Kartu Ringkasan Dokumen yang Diekstrak --}}
                        <div class="rounded-2xl border border-[#c3e6d1] bg-[#f4faf6] p-4">
                            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-md bg-[#1a6b3c] px-2 py-0.5 font-mono text-[10px] font-bold text-white" x-text="importMeta.fileExt"></span>
                                        <p class="truncate text-sm font-bold text-[#0f291a]" x-text="importMeta.fileName"></p>
                                        <span class="text-xs text-gray-500" x-text="'(' + importMeta.fileSizeLabel + ')'"></span>
                                        <span
                                            x-show="importMeta.durationSec"
                                            class="rounded-full border border-[#c3e6d1] bg-white px-2 py-0.5 text-[10px] font-semibold text-[#1a6b3c]"
                                            x-text="'Selesai ' + importMeta.durationSec + ' dtk'"
                                        ></span>
                                    </div>
                                    <p x-show="importMeta.summary" class="mt-1.5 text-xs leading-relaxed text-[#2d4a3a]" x-text="importMeta.summary"></p>
                                    <p class="mt-1.5 text-[11px] text-gray-500">
                                        File asli akan disimpan otomatis sebagai <strong>Dokumen Sumber Resmi</strong> untuk semua butir yang dicentang.
                                    </p>
                                </div>

                                <div class="flex shrink-0 flex-wrap items-center gap-2">
                                    <button
                                        type="button"
                                        @click="toggleAllImportDrafts()"
                                        class="rounded-xl border border-[#c3e6d1] bg-white px-3 py-1.5 text-xs font-semibold text-[#1a6b3c] transition hover:bg-[#e8f5ee]"
                                        x-text="allImportSelected ? 'Batal Pilih Semua' : 'Pilih Semua'"
                                    ></button>
                                    <button
                                        type="button"
                                        @click="addManualDraftItem()"
                                        class="rounded-xl border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                                    >
                                        + Tambah Butir
                                    </button>
                                </div>
                            </div>
                        </div>

                        {{-- Daftar Kartu Draf Multi-Butir --}}
                        <div class="space-y-3.5">
                            <template x-for="(draft, idx) in importDrafts" :key="draft.uid">
                                <div
                                    :class="draft.selected
                                        ? 'border-[#b9dec8] bg-white shadow-2xs'
                                        : 'border-gray-200/80 bg-gray-50/80 opacity-75'"
                                    class="rounded-2xl border p-4 transition"
                                >
                                    {{-- Baris Kepala Kartu Draf --}}
                                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 pb-3">
                                        <label class="flex cursor-pointer items-center gap-2.5">
                                            <input
                                                type="checkbox"
                                                x-model="draft.selected"
                                                class="h-4 w-4 rounded border-gray-300 text-[#1a6b3c] focus:ring-[#1a6b3c]"
                                            >
                                            <span class="brand text-sm font-bold text-gray-900" x-text="'Butir #' + (idx + 1)"></span>
                                            <span
                                                :class="draft.selected ? 'bg-[#e8f5ee] text-[#1a6b3c]' : 'bg-gray-200 text-gray-600'"
                                                class="rounded-full px-2 py-0.5 text-[10px] font-semibold"
                                                x-text="draft.selected ? 'Akan Disimpan' : 'Dilewati'"
                                            ></span>
                                        </label>

                                        <div class="flex items-center gap-3">
                                            <label class="flex cursor-pointer items-center gap-1.5 text-xs text-gray-600">
                                                <input
                                                    type="checkbox"
                                                    x-model="draft.is_active"
                                                    :disabled="!draft.selected"
                                                    class="h-3.5 w-3.5 rounded border-gray-300 text-[#1a6b3c] focus:ring-[#1a6b3c]"
                                                >
                                                <span>Aktif di AI</span>
                                            </label>

                                            <button
                                                type="button"
                                                x-show="importDrafts.length > 1"
                                                @click="removeDraftItem(draft.uid)"
                                                class="rounded-lg p-1 text-gray-400 transition hover:bg-rose-50 hover:text-rose-600"
                                                title="Hapus kartu draf ini"
                                                aria-label="Hapus kartu draf"
                                            >
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Form Edit Inline Draf --}}
                                    <div x-show="draft.selected" class="mt-3.5 space-y-3">
                                        <div class="grid gap-3 sm:grid-cols-12">
                                            <div class="sm:col-span-3">
                                                <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-gray-500">
                                                    Kode Butir <span class="font-normal normal-case text-gray-400">(opsional)</span>
                                                </label>
                                                <input
                                                    type="text"
                                                    x-model="draft.kode_butir"
                                                    maxlength="20"
                                                    placeholder="Mis: KRS-01"
                                                    :class="draft.errors?.kode_butir ? 'is-invalid' : ''"
                                                    class="officer-field w-full rounded-xl px-3 py-2 font-mono text-xs uppercase placeholder:font-sans placeholder:normal-case placeholder:text-gray-400"
                                                >
                                                <p x-show="draft.errors?.kode_butir" class="mt-1 text-[11px] font-medium text-rose-600" x-text="draft.errors?.kode_butir"></p>
                                            </div>

                                            <div class="sm:col-span-5">
                                                <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-gray-500">
                                                    Judul Topik / Aturan <span class="text-rose-500">*</span>
                                                </label>
                                                <input
                                                    type="text"
                                                    x-model="draft.judul"
                                                    maxlength="150"
                                                    placeholder="Judul topik pedoman"
                                                    :class="draft.errors?.judul ? 'is-invalid' : ''"
                                                    class="officer-field w-full rounded-xl px-3 py-2 text-xs font-medium placeholder:text-gray-400"
                                                >
                                                <p x-show="draft.errors?.judul" class="mt-1 text-[11px] font-medium text-rose-600" x-text="draft.errors?.judul"></p>
                                            </div>

                                            <div class="sm:col-span-4">
                                                <label class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-gray-500">
                                                    Sumber Pedoman
                                                </label>
                                                <input
                                                    type="text"
                                                    x-model="draft.sumber_pedoman"
                                                    maxlength="120"
                                                    placeholder="Sumber dokumen"
                                                    :class="draft.errors?.sumber_pedoman ? 'is-invalid' : ''"
                                                    class="officer-field w-full rounded-xl px-3 py-2 text-xs placeholder:text-gray-400"
                                                >
                                                <p x-show="draft.errors?.sumber_pedoman" class="mt-1 text-[11px] font-medium text-rose-600" x-text="draft.errors?.sumber_pedoman"></p>
                                            </div>
                                        </div>

                                        <div>
                                            <div class="mb-1 flex items-center justify-between">
                                                <label class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">
                                                    Isi Pedoman / Informasi <span class="text-rose-500">*</span>
                                                </label>
                                                <span class="text-[10px] tabular-nums text-gray-400" x-text="(draft.konten || '').length + '/5000'"></span>
                                            </div>
                                            <textarea
                                                x-model="draft.konten"
                                                rows="4"
                                                maxlength="5000"
                                                :class="draft.errors?.konten ? 'is-invalid' : ''"
                                                class="officer-field w-full resize-y rounded-xl px-3 py-2 text-xs leading-relaxed placeholder:text-gray-400"
                                            ></textarea>
                                            <p x-show="draft.errors?.konten" class="mt-1 text-[11px] font-medium text-rose-600" x-text="draft.errors?.konten"></p>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- Footer Sticky Wizard --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 bg-[#fafcfb] px-5 py-3.5 sm:px-6">
                    <div class="text-xs text-gray-500">
                        <span x-show="importStep === 'upload'">Teks &amp; gambar scan akan dibaca langsung oleh Gemini AI.</span>
                        <span x-show="importStep === 'extracting'">Jangan tutup jendela ini selama ekstraksi berlangsung.</span>
                        <span x-show="importStep === 'review'">
                            <strong class="font-semibold text-[#1a6b3c]" x-text="selectedImportCount"></strong>
                            dari
                            <strong class="font-semibold text-gray-800" x-text="importDrafts.length"></strong>
                            butir terpilih untuk disimpan
                        </span>
                    </div>

                    <div class="flex items-center gap-2.5">
                        <template x-if="importStep === 'upload'">
                            <div class="flex items-center gap-2.5">
                                <button
                                    type="button"
                                    @click="closeImportModal()"
                                    class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-semibold text-gray-600 transition hover:bg-gray-50"
                                >
                                    Batal
                                </button>
                                <button
                                    type="button"
                                    @click="runImportExtraction()"
                                    :disabled="!importFile"
                                    class="officer-submit-btn inline-flex items-center gap-2 rounded-xl px-5 py-2 text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                                    </svg>
                                    <span>Ekstrak dengan AI</span>
                                </button>
                            </div>
                        </template>

                        <template x-if="importStep === 'review'">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <button
                                    type="button"
                                    @click="backToImportUpload()"
                                    :disabled="importSaving"
                                    class="rounded-xl border border-gray-200 bg-white px-3.5 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50 disabled:opacity-50"
                                >
                                    Ganti Dokumen
                                </button>
                                <button
                                    type="button"
                                    @click="saveSelectedImportDrafts()"
                                    :disabled="importSaving || selectedImportCount === 0"
                                    class="officer-submit-btn inline-flex items-center gap-2 rounded-xl px-5 py-2 text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-55"
                                >
                                    <svg x-show="importSaving" x-cloak class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                        <path class="opacity-85" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                                    </svg>
                                    <span x-text="importSaving ? 'Menyimpan...' : ('Simpan ' + selectedImportCount + ' Pengetahuan Terpilih')"></span>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
        </template>

        {{-- =====================================================================
             MODAL 5: LIGHTBOX PRATINJAU DOKUMEN SUMBER (PDF & GAMBAR)
             ===================================================================== --}}
        <div
            x-show="docPreview"
            x-transition.opacity
            x-cloak
            @keydown.escape.window="docPreview = null"
            class="fixed inset-0 z-[100] flex items-center justify-center bg-[#0f2419]/75 p-4 backdrop-blur-[2px]"
        >
            <div
                @click.outside="docPreview = null"
                class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
            >
                <div class="flex items-center justify-between gap-4 border-b border-gray-100 px-5 py-4">
                    <div class="min-w-0">
                        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">Pratinjau Dokumen Sumber</p>
                        <h3 class="truncate text-sm font-bold text-gray-900" x-text="docPreview?.name"></h3>
                    </div>
                    <button
                        type="button"
                        @click="docPreview = null"
                        class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                        aria-label="Tutup pratinjau dokumen"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <div class="flex flex-1 items-center justify-center overflow-auto bg-[#f3f7f4] p-4">
                    <template x-if="docPreview && docPreview.isPdf">
                        <iframe :src="docPreview.previewUrl" class="h-[68vh] w-full rounded-xl border border-gray-200 bg-white"></iframe>
                    </template>
                    <template x-if="docPreview && !docPreview.isPdf">
                        <img :src="docPreview.previewUrl" :alt="docPreview.name" class="max-h-[68vh] max-w-full rounded-xl object-contain shadow-md">
                    </template>
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-gray-100 px-5 py-3.5">
                    <span class="text-xs text-gray-400" x-text="docPreview?.meta"></span>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            @click="docPreview = null"
                            class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50"
                        >
                            Tutup
                        </button>
                        <a
                            x-show="docPreview?.downloadUrl"
                            :href="docPreview?.downloadUrl"
                            class="officer-submit-btn rounded-xl px-4 py-2 text-xs font-semibold"
                        >
                            Unduh Dokumen
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
    function petugasKnowledgeManager() {
        const itemsData = @js($knowledgeItemsAlpine);
        const storeUrl = @js($knowledgeStoreUrl);
        const extractUrl = @js($knowledgeExtractUrl);
        const bulkStoreUrl = @js($knowledgeBulkStoreUrl);
        const baseUrl = @js($knowledgeBaseUrl);
        const csrfToken = @js(csrf_token());
        const oldEditId = @js($oldKnowledgeEditId);
        const initialForm = @js($initialKnowledgeForm);
        const hasErrors = @js($hasKnowledgeErrors);

        const PDFJS_CDN_URL = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
        const PDFJS_WORKER_URL = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        const TESSERACT_CDN_URL = '[https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js](https://cdn.jsdelivr.net/npm/tesseract.js@5/dist/tesseract.min.js)';

        return {
            items: itemsData,
            search: '',
            filterAccess: 'semua',
            filterStatus: 'semua',
            sortBy: 'kode',
            successVisible: true,

            // Modal Manual CRUD
            modalOpen: hasErrors,
            submitting: false,
            editMode: oldEditId !== null,
            editId: oldEditId,
            formAction: oldEditId !== null ? (baseUrl + '/' + oldEditId) : storeUrl,
            form: initialForm,

            // Modal Detail, Hapus, & Pratinjau Dokumen
            detailItem: null,
            deleteTarget: null,
            docPreview: null,

            // Modal Import PDF / Gambar (Multi-Butir)
            importModalOpen: false,
            importStep: 'upload',
            importStatusTitle: 'Gemini AI Sedang Membaca Dokumen...',
            importStatusText: 'Sistem sedang mengenali teks, tabel, tanggal, serta memecahnya menjadi draf butir pedoman yang terstruktur.',
            importFile: null,
            importFilePreview: null,
            importDragOver: false,
            importSourceHint: '',
            importFocusNote: '',
            importError: '',
            importDraftToken: null,
            importMeta: {
                fileName: '',
                fileExt: '',
                fileSizeLabel: '',
                summary: '',
                detectedSource: '',
                modelUsed: '',
                extractionMode: '',
                durationSec: null,
            },
            importDrafts: [],
            importSaving: false,
            importUidSeed: 1,
            importPreRenderPromise: null,
            importPreRenderFileRef: null,

            get hasActiveFilters() {
                return this.search.trim() !== ''
                    || this.filterAccess !== 'semua'
                    || this.filterStatus !== 'semua'
                    || this.sortBy !== 'kode';
            },

            get activeFilterSummary() {
                const parts = [];
                if (this.filterAccess === 'bidang') parts.push('Dikelola Bidang');
                if (this.filterAccess === 'terkunci') parts.push('Terkunci Super Admin');
                if (this.filterStatus === 'aktif') parts.push('Status Aktif');
                if (this.filterStatus === 'nonaktif') parts.push('Status Nonaktif');
                if (this.search.trim() !== '') parts.push('Cari "' + this.search.trim() + '"');
                return parts.join(', ');
            },

            get filteredItems() {
                const q = this.search.trim().toLowerCase();
                const filtered = this.items.filter((item) => {
                    const accessMatch = this.filterAccess === 'semua'
                        || (this.filterAccess === 'bidang' && item.can_manage)
                        || (this.filterAccess === 'terkunci' && item.is_locked);

                    const statusMatch = this.filterStatus === 'semua'
                        || (this.filterStatus === 'aktif' && item.is_active)
                        || (this.filterStatus === 'nonaktif' && !item.is_active);

                    const searchMatch = !q
                        || item.kode_butir.toLowerCase().includes(q)
                        || item.judul.toLowerCase().includes(q)
                        || item.konten.toLowerCase().includes(q)
                        || item.sumber_pedoman.toLowerCase().includes(q)
                        || (item.doc_name && item.doc_name.toLowerCase().includes(q));

                    return accessMatch && statusMatch && searchMatch;
                });

                return filtered.slice().sort((a, b) => {
                    if (this.sortBy === 'terbaru') {
                        return (b.updated_ts || 0) - (a.updated_ts || 0);
                    }
                    if (this.sortBy === 'judul') {
                        return a.judul.localeCompare(b.judul, 'id');
                    }
                    const codeA = a.kode_butir || 'ZZZ';
                    const codeB = b.kode_butir || 'ZZZ';
                    return codeA.localeCompare(codeB, 'id', { numeric: true });
                });
            },

            get selectedImportCount() {
                return this.importDrafts.filter((d) => d.selected).length;
            },

            get allImportSelected() {
                return this.importDrafts.length > 0 && this.importDrafts.every((d) => d.selected);
            },

            resetFilters() {
                this.search = '';
                this.filterAccess = 'semua';
                this.filterStatus = 'semua';
                this.sortBy = 'kode';
            },

            toggleUrl(id) {
                return baseUrl + '/' + id + '/toggle';
            },

            deleteUrl(id) {
                return baseUrl + '/' + id;
            },

            openCreate() {
                this.editMode = false;
                this.editId = null;
                this.submitting = false;
                this.formAction = storeUrl;
                this.form = {
                    kode_butir: '',
                    judul: '',
                    konten: '',
                    sumber_pedoman: '',
                    is_active: true,
                };
                this.modalOpen = true;
            },

            openEdit(item) {
                if (!item.can_manage) return;
                this.editMode = true;
                this.editId = item.id;
                this.submitting = false;
                this.formAction = baseUrl + '/' + item.id;
                this.form = {
                    kode_butir: item.kode_butir || '',
                    judul: item.judul || '',
                    konten: item.konten || '',
                    sumber_pedoman: item.sumber_pedoman || '',
                    is_active: Boolean(item.is_active),
                };
                this.modalOpen = true;
            },

            openDetail(item) {
                this.detailItem = item;
            },

            openDelete(item) {
                if (!item.can_manage) return;
                this.deleteTarget = item;
            },

            openDocPreview(item) {
                if (!item || !item.has_document || !item.doc_preview_url) return;
                const metaParts = [item.doc_ext];
                if (item.doc_size) metaParts.push(item.doc_size);
                this.docPreview = {
                    name: item.doc_name || 'Dokumen Sumber',
                    meta: metaParts.join(' · '),
                    previewUrl: item.doc_preview_url,
                    downloadUrl: item.doc_download_url,
                    isPdf: Boolean(item.doc_is_pdf),
                };
            },

            // =================================================================
            // LOGIKA IMPORT DOKUMEN PDF / GAMBAR (WIZARD 3 LANGKAH + PDF.JS)
            // =================================================================

            formatBytes(bytes) {
                if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
                if (bytes >= 1024) return (bytes / 1024).toFixed(1) + ' KB';
                return bytes + ' B';
            },

            openImportModal() {
                this.resetImportState();
                this.importModalOpen = true;
            },

            closeImportModal() {
                this.importModalOpen = false;
                this.clearImportFile();
            },

            resetImportState() {
                this.importStep = 'upload';
                this.importStatusTitle = 'Gemini AI Sedang Membaca Dokumen...';
                this.importStatusText = 'Sistem sedang mengenali teks, tabel, tanggal, serta memecahnya menjadi draf butir pedoman yang terstruktur.';
                this.importError = '';
                this.importSourceHint = '';
                this.importFocusNote = '';
                this.importDraftToken = null;
                this.importDrafts = [];
                this.importSaving = false;
                this.importDragOver = false;
                this.clearImportFile();
            },

            handleImportFile(event) {
                const file = event.target.files && event.target.files[0];
                if (file) {
                    this.setImportFile(file);
                }
            },

            handleImportDrop(event) {
                this.importDragOver = false;
                const file = event.dataTransfer && event.dataTransfer.files && event.dataTransfer.files[0];
                if (file) {
                    this.setImportFile(file);
                }
            },

            setImportFile(file) {
                this.importError = '';
                const ext = (file.name.split('.').pop() || '').toLowerCase();
                const allowedExt = ['pdf', 'jpg', 'jpeg', 'png'];
                if (!allowedExt.includes(ext)) {
                    this.importError = 'Format berkas tidak didukung. Gunakan file PDF, JPG, JPEG, atau PNG.';
                    return;
                }
                if (file.size > 8 * 1024 * 1024) {
                    this.importError = 'Ukuran berkas melebihi batas maksimal 8 MB.';
                    return;
                }

                this.clearImportFile();
                this.importFile = file;
                const isImage = file.type.startsWith('image/') || ['jpg', 'jpeg', 'png'].includes(ext);
                this.importFilePreview = {
                    name: file.name,
                    ext: ext.toUpperCase(),
                    sizeLabel: this.formatBytes(file.size),
                    isImage,
                    isPdf: ext === 'pdf',
                    url: isImage ? URL.createObjectURL(file) : null,
                };

                // Mulai deteksi & kompresi halaman scan di latar belakang segera setelah PDF dipilih
                if (ext === 'pdf') {
                    this.importPreRenderFileRef = file;
                    this.importPreRenderPromise = this.prepareOptimizedPdfPages(file, true);
                }
            },

            clearImportFile() {
                if (this.importFilePreview && this.importFilePreview.url) {
                    URL.revokeObjectURL(this.importFilePreview.url);
                }
                this.importFile = null;
                this.importFilePreview = null;
                this.importPreRenderFileRef = null;
                this.importPreRenderPromise = null;
                if (this.$refs.importFileInput) {
                    this.$refs.importFileInput.value = '';
                }
            },

            backToImportUpload() {
                this.importStep = 'upload';
                this.importError = '';
                this.importDraftToken = null;
                this.importDrafts = [];
            },

            ensurePdfJsLoaded() {
                if (window.pdfjsLib) {
                    window.pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS_WORKER_URL;
                    return Promise.resolve(window.pdfjsLib);
                }
                if (window.__silapmaPdfJsPromise) {
                    return window.__silapmaPdfJsPromise;
                }

                window.__silapmaPdfJsPromise = new Promise((resolve) => {
                    const script = document.createElement('script');
                    script.src = PDFJS_CDN_URL;
                    script.async = true;

                    const timer = setTimeout(() => resolve(null), 8000);

                    script.onload = () => {
                        clearTimeout(timer);
                        if (window.pdfjsLib) {
                            window.pdfjsLib.GlobalWorkerOptions.workerSrc = PDFJS_WORKER_URL;
                            resolve(window.pdfjsLib);
                        } else {
                            resolve(null);
                        }
                    };

                    script.onerror = () => {
                        clearTimeout(timer);
                        window.__silapmaPdfJsPromise = null;
                        resolve(null);
                    };

                    document.head.appendChild(script);
                });

                return window.__silapmaPdfJsPromise;
            },

            optimizeScanCanvas(canvas) {
                const w = canvas.width;
                const h = canvas.height;
                const ctx = canvas.getContext('2d', { willReadFrequently: true });
                if (!ctx || w <= 0 || h <= 0) {
                    return canvas;
                }

                const imgData = ctx.getImageData(0, 0, w, h);
                const data = imgData.data;

                let minX = w;
                let minY = h;
                let maxX = 0;
                let maxY = 0;

                for (let y = 0; y < h; y++) {
                    const rowOffset = y * w * 4;
                    for (let x = 0; x < w; x++) {
                        const i = rowOffset + (x << 2);
                        const lum = (data[i] * 77 + data[i + 1] * 150 + data[i + 2] * 29) >> 8;

                        let val;
                        if (lum >= 225) {
                            // Bersihkan noise latar kertas scan menjadi putih murni (#FFFFFF)
                            val = 255;
                        } else {
                            // Pertajam kontras teks & garis tabel
                            val = Math.round((lum - 128) * 1.28 + 128);
                            if (val < 0) val = 0;
                            if (val > 255) val = 255;
                        }

                        data[i] = val;
                        data[i + 1] = val;
                        data[i + 2] = val;

                        if (val < 245) {
                            if (x < minX) minX = x;
                            if (x > maxX) maxX = x;
                            if (y < minY) minY = y;
                            if (y > maxY) maxY = y;
                        }
                    }
                }

                ctx.putImageData(imgData, 0, 0);

                // Potong otomatis margin putih kosong di tepi halaman (sisakan padding 12px)
                if (maxX > minX && maxY > minY) {
                    const pad = 12;
                    const sx = Math.max(0, minX - pad);
                    const sy = Math.max(0, minY - pad);
                    const ex = Math.min(w, maxX + pad + 1);
                    const ey = Math.min(h, maxY + pad + 1);
                    const cw = ex - sx;
                    const ch = ey - sy;

                    const areaSaved = 1 - ((cw * ch) / (w * h));
                    if (cw >= 120 && ch >= 120 && areaSaved >= 0.08) {
                        const cropped = document.createElement('canvas');
                        cropped.width = cw;
                        cropped.height = ch;
                        const cropCtx = cropped.getContext('2d', { alpha: false });
                        if (cropCtx) {
                            cropCtx.fillStyle = '#ffffff';
                            cropCtx.fillRect(0, 0, cw, ch);
                            cropCtx.drawImage(canvas, sx, sy, cw, ch, 0, 0, cw, ch);
                            return cropped;
                        }
                    }
                }

                return canvas;
            },

            canvasToOptimizedBlob(canvas) {
                return new Promise((resolve) => {
                    canvas.toBlob((webpBlob) => {
                        if (webpBlob && webpBlob.type === 'image/webp') {
                            if (webpBlob.size <= 68000) {
                                resolve({ blob: webpBlob, ext: 'webp' });
                                return;
                            }
                            canvas.toBlob((smallerWebp) => {
                                if (smallerWebp && smallerWebp.type === 'image/webp') {
                                    resolve({ blob: smallerWebp, ext: 'webp' });
                                } else {
                                    resolve({ blob: webpBlob, ext: 'webp' });
                                }
                            }, 'image/webp', 0.36);
                            return;
                        }

                        canvas.toBlob((jpgBlob) => {
                            resolve(jpgBlob ? { blob: jpgBlob, ext: 'jpg' } : null);
                        }, 'image/jpeg', 0.55);
                    }, 'image/webp', 0.48);
                });
            },

            async renderSinglePdfPage(pdf, pageNumber, targetWidth) {
                const page = await pdf.getPage(pageNumber);
                const baseViewport = page.getViewport({ scale: 1 });
                const scale = Math.min(1.5, targetWidth / Math.max(1, baseViewport.width));
                const viewport = page.getViewport({ scale });

                const canvas = document.createElement('canvas');
                canvas.width = Math.max(1, Math.round(viewport.width));
                canvas.height = Math.max(1, Math.round(viewport.height));

                const ctx = canvas.getContext('2d', { alpha: false, willReadFrequently: true });
                if (!ctx) {
                    return null;
                }

                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);

                await page.render({ canvasContext: ctx, viewport }).promise;
                if (typeof page.cleanup === 'function') {
                    page.cleanup();
                }

                const optimizedCanvas = this.optimizeScanCanvas(canvas);
                const encoded = await this.canvasToOptimizedBlob(optimizedCanvas);

                canvas.width = 0;
                canvas.height = 0;
                if (optimizedCanvas !== canvas) {
                    optimizedCanvas.width = 0;
                    optimizedCanvas.height = 0;
                }

                if (!encoded || !encoded.blob) {
                    return null;
                }

                return {
                    blob: encoded.blob,
                    filename: 'page-' + pageNumber + '.' + encoded.ext,
                };
            },

            ensureTesseractLoaded() {
                if (window.Tesseract) {
                    return Promise.resolve(window.Tesseract);
                }
                if (window.__silapmaTesseractPromise) {
                    return window.__silapmaTesseractPromise;
                }

                window.__silapmaTesseractPromise = new Promise((resolve) => {
                    const script = document.createElement('script');
                    script.src = TESSERACT_CDN_URL;
                    script.async = true;

                    const timer = setTimeout(() => resolve(null), 12000);
                    script.onload = () => {
                        clearTimeout(timer);
                        resolve(window.Tesseract || null);
                    };
                    script.onerror = () => {
                        clearTimeout(timer);
                        window.__silapmaTesseractPromise = null;
                        resolve(null);
                    };

                    document.head.appendChild(script);
                });

                return window.__silapmaTesseractPromise;
            },

            async runClientSideOcr(file, aiPages) {
                const Tesseract = await this.ensureTesseractLoaded();
                if (!Tesseract || typeof Tesseract.createWorker !== 'function') {
                    console.warn('[SILAPMA OCR] Pustaka Tesseract.js gagal dimuat dari CDN.');
                    return '';
                }

                const isPdf = file && (
                    file.type === 'application/pdf'
                    || (file.name || '').toLowerCase().endsWith('.pdf')
                );
                const isImage = file && (
                    file.type.startsWith('image/')
                    || /\.(jpe?g|png)$/i.test(file.name || '')
                );

                this.importStatusTitle = 'Menyiapkan OCR Lokal di Browser...';
                this.importStatusText = 'Layanan Gemini AI sedang padat/mencapai batas kuota. Memuat mesin OCR lokal Bahasa Indonesia...';

                let worker = null;
                let pdf = null;

                try {
                    try {
                        worker = await Tesseract.createWorker('ind');
                    } catch (e) {
                        console.warn('[SILAPMA OCR] Gagal memuat bahasa ind, beralih ke eng:', e);
                        worker = await Tesseract.createWorker('eng');
                    }

                    const texts = [];

                    if (isPdf) {
                        const pdfjsLib = await this.ensurePdfJsLoaded();
                        if (!pdfjsLib) {
                            console.warn('[SILAPMA OCR] PDF.js tidak tersedia untuk merender halaman scan.');
                            return '';
                        }

                        const buffer = await file.arrayBuffer();
                        pdf = await pdfjsLib.getDocument({ data: buffer }).promise;
                        const maxPages = Math.min(pdf.numPages || 0, 8);

                        for (let p = 1; p <= maxPages; p++) {
                            this.importStatusTitle = 'Membaca Halaman Scan via OCR Lokal (' + p + '/' + maxPages + ')...';
                            this.importStatusText = 'Merender halaman ' + p + ' dalam resolusi tajam agar huruf & angka terbaca akurat...';

                            const page = await pdf.getPage(p);
                            const baseViewport = page.getViewport({ scale: 1 });
                            // Resolusi tajam ~1500px khusus agar Tesseract membaca teks kecil dengan akurat
                            const scale = Math.min(2.2, 1500 / Math.max(1, baseViewport.width));
                            const viewport = page.getViewport({ scale });

                            const canvas = document.createElement('canvas');
                            canvas.width = Math.max(1, Math.round(viewport.width));
                            canvas.height = Math.max(1, Math.round(viewport.height));

                            const ctx = canvas.getContext('2d', { alpha: false });
                            if (!ctx) continue;

                            ctx.fillStyle = '#ffffff';
                            ctx.fillRect(0, 0, canvas.width, canvas.height);
                            await page.render({ canvasContext: ctx, viewport }).promise;

                            if (typeof page.cleanup === 'function') {
                                page.cleanup();
                            }

                            const res = await worker.recognize(canvas);
                            const pageText = (res?.data?.text || '').trim();
                            if (pageText !== '') {
                                texts.push('[Halaman ' + p + ']\n' + pageText);
                            }

                            canvas.width = 0;
                            canvas.height = 0;
                        }
                    } else if (isImage) {
                        this.importStatusTitle = 'Membaca Teks Gambar via OCR Lokal...';
                        this.importStatusText = 'Sedang mengenali huruf dan angka pada gambar. Mohon tunggu sebentar...';
                        const res = await worker.recognize(file);
                        const imgText = (res?.data?.text || '').trim();
                        if (imgText !== '') {
                            texts.push('[Halaman 1]\n' + imgText);
                        }
                    }

                    return texts.join('\n\n').trim();
                } catch (err) {
                    console.warn('[SILAPMA OCR] Error saat menjalankan OCR lokal:', err);
                    return '';
                } finally {
                    if (pdf && typeof pdf.destroy === 'function') {
                        try {
                            await pdf.destroy();
                        } catch (e) {}
                    }
                    if (worker && typeof worker.terminate === 'function') {
                        try {
                            await worker.terminate();
                        } catch (e) {}
                    }
                }
            },

            async prepareOptimizedPdfPages(file, silent = false) {
                const empty = { pages: [], text: '' };
                const ext = (file.name.split('.').pop() || '').toLowerCase();
                if (ext !== 'pdf' && file.type !== 'application/pdf') {
                    return empty;
                }

                const isStale = () => this.importPreRenderFileRef !== file;
                let pdf = null;

                try {
                    const pdfjsLib = await this.ensurePdfJsLoaded();
                    if (!pdfjsLib || isStale()) {
                        return empty;
                    }

                    if (!silent || this.importStep === 'extracting') {
                        this.importStatusTitle = 'Memeriksa Struktur Dokumen PDF...';
                        this.importStatusText = 'Mendeteksi apakah PDF berupa teks digital atau hasil scan gambar untuk memilih jalur ekstraksi tercepat.';
                    }

                    const buffer = await file.arrayBuffer();
                    if (isStale()) return empty;

                    pdf = await pdfjsLib.getDocument({ data: buffer }).promise;
                    const numPages = pdf.numPages || 0;
                    if (numPages <= 0) {
                        return empty;
                    }

                    // 1. Baca lapisan teks dari seluruh halaman (hingga 20 halaman pertama)
                    const textPagesLimit = Math.min(numPages, 20);
                    let totalAlnum = 0;
                    const pageTexts = [];

                    for (let p = 1; p <= textPagesLimit; p++) {
                        if (isStale()) return empty;
                        const page = await pdf.getPage(p);
                        const content = await page.getTextContent();
                        const text = (content.items || []).map((item) => item.str || '').join(' ').replace(/\s+/g, ' ').trim();
                        const alnum = text.replace(/[^\p{L}\p{N}]/gu, '');
                        totalAlnum += alnum.length;
                        if (text !== '') {
                            pageTexts.push('[Halaman ' + p + ']\n' + text);
                        }
                    }

                    const avgPerPage = totalAlnum / Math.max(1, textPagesLimit);
                    if (totalAlnum >= 60 && (avgPerPage >= 25 || totalAlnum >= 200)) {
                        // PDF teks digital -> kirim teks langsung tanpa render gambar
                        return { pages: [], text: pageTexts.join('\n\n') };
                    }

                    // 2. PDF hasil scan (non-OCR) -> render paralel 2 halaman sekaligus (maks. 12 halaman)
                    const renderLimit = Math.min(numPages, 12);
                    const renderedPages = [];
                    let totalBytes = 0;
                    const maxTotalBytes = 3200000;
                    const targetWidth = 880;
                    const batchSize = 2;

                    for (let start = 1; start <= renderLimit; start += batchSize) {
                        if (isStale()) return empty;

                        const batchNums = [];
                        for (let p = start; p < start + batchSize && p <= renderLimit; p++) {
                            batchNums.push(p);
                        }

                        if (!silent || this.importStep === 'extracting') {
                            this.importStatusTitle = 'Mengoptimalkan Halaman Scan (' + Math.min(renderLimit, start + batchSize - 1) + '/' + renderLimit + ')...';
                            this.importStatusText = 'Membersihkan latar kertas scan dan memotong margin kosong agar pembacaan jauh lebih cepat dan tajam.';
                        }

                        const batchResults = await Promise.all(
                            batchNums.map((pageNum) => this.renderSinglePdfPage(pdf, pageNum, targetWidth))
                        );

                        for (const item of batchResults) {
                            if (!item || !item.blob) {
                                return empty;
                            }
                            totalBytes += item.blob.size;
                            if (totalBytes > maxTotalBytes) {
                                return { pages: renderedPages, text: '' };
                            }
                            renderedPages.push(item);
                        }
                    }

                    return isStale() ? empty : { pages: renderedPages, text: '' };
                } catch (err) {
                    return empty;
                } finally {
                    if (pdf && typeof pdf.destroy === 'function') {
                        try {
                            await pdf.destroy();
                        } catch (e) {
                            // Abaikan error pembersihan worker
                        }
                    }
                }
            },

            async runImportExtraction() {
                if (!this.importFile) {
                    this.importError = 'Silakan pilih berkas PDF atau gambar terlebih dahulu.';
                    return;
                }

                this.importError = '';
                this.importStep = 'extracting';
                this.importStatusTitle = 'Menyiapkan Dokumen...';
                this.importStatusText = 'Memeriksa format berkas dan memilih jalur ekstraksi paling cepat.';

                const startedClientAt = performance.now();

                let prepared = { pages: [], text: '' };
                if (this.importPreRenderPromise && this.importPreRenderFileRef === this.importFile) {
                    const res = await this.importPreRenderPromise;
                    prepared = Array.isArray(res) ? { pages: res, text: '' } : (res || prepared);
                } else {
                    this.importPreRenderFileRef = this.importFile;
                    prepared = await this.prepareOptimizedPdfPages(this.importFile, false);
                }

                const aiPages = Array.isArray(prepared.pages) ? prepared.pages : [];
                let extractedOcrText = (prepared.text || '').trim();

                const buildRequestForm = (ocrTextPayload) => {
                    const fd = new FormData();
                    fd.append('document', this.importFile);
                    if (this.importSourceHint.trim() !== '') {
                        fd.append('source_hint', this.importSourceHint.trim());
                    }
                    if (this.importFocusNote.trim() !== '') {
                        fd.append('focus_note', this.importFocusNote.trim());
                    }
                    if (ocrTextPayload && ocrTextPayload.length >= 30) {
                        fd.append('ocr_text', ocrTextPayload.slice(0, 58000));
                    } else if (aiPages.length > 0) {
                        aiPages.forEach((item) => {
                            fd.append('ai_pages[]', item.blob, item.filename);
                        });
                    }
                    return fd;
                };

                const postExtraction = async (formData) => {
                    const response = await fetch(extractUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: formData,
                    });
                    let payload = {};
                    try {
                        payload = await response.json();
                    } catch (e) {
                        payload = {};
                    }
                    return { response, payload };
                };

                if (extractedOcrText !== '') {
                    this.importStatusTitle = 'Mengekstrak Teks Dokumen PDF...';
                    this.importStatusText = 'Teks PDF terdeteksi langsung. Menyusun draf butir pengetahuan yang rapi dan terstruktur...';
                } else if (aiPages.length > 0) {
                    const totalCompressedBytes = aiPages.reduce((sum, item) => sum + item.blob.size, 0);
                    this.importStatusTitle = 'Gemini AI Sedang Membaca Dokumen Scan...';
                    this.importStatusText = 'Mengirim ' + aiPages.length + ' halaman bersih (' + this.formatBytes(totalCompressedBytes) + ') untuk diekstrak.';
                } else {
                    this.importStatusTitle = 'Gemini AI Sedang Membaca Dokumen...';
                    this.importStatusText = 'Sistem sedang mengenali teks, tabel, tanggal, serta memecahnya menjadi draf butir pedoman yang terstruktur.';
                }

                try {
                    let { response, payload } = await postExtraction(buildRequestForm(extractedOcrText));

                    // Jika dokumen berupa scan non-OCR / gambar & server Gemini sedang 503/429 -> otomatis jalankan OCR lokal di browser
                    if (!response.ok && payload?.needs_client_ocr && extractedOcrText === '') {
                        const localOcrText = await this.runClientSideOcr(this.importFile, aiPages);
                        if (localOcrText.replace(/[^\p{L}\p{N}]/gu, '').length >= 40) {
                            extractedOcrText = localOcrText;
                            this.importStatusTitle = 'Menyusun Butir Pengetahuan dari Hasil OCR Lokal...';
                            this.importStatusText = 'Teks berhasil dibaca secara lokal. Merapikan struktur butir pedoman untuk Anda review...';
                            ({ response, payload } = await postExtraction(buildRequestForm(extractedOcrText)));
                        } else {
                            this.importStep = 'upload';
                            this.importError = 'Layanan Gemini AI sedang padat/mencapai batas kuota, dan OCR lokal belum dapat membaca teks pada scan/gambar ini. Pastikan gambar tajam/tidak buram atau coba lagi beberapa saat lagi.';
                            return;
                        }
                    }

                    if (response.status === 429) {
                        this.importStep = 'upload';
                        this.importError = 'Terlalu banyak permintaan ekstraksi dalam 1 menit. Silakan tunggu sebentar sebelum mencoba lagi.';
                        return;
                    }

                    if (response.status === 419 || response.status === 401) {
                        this.importStep = 'upload';
                        this.importError = 'Sesi login Anda telah berakhir. Silakan muat ulang halaman dan masuk kembali.';
                        return;
                    }

                    if (!response.ok) {
                        this.importStep = 'upload';
                        const firstValidationErr = payload?.errors
                            ? Object.values(payload.errors).flat()[0]
                            : null;
                        this.importError = firstValidationErr || payload?.message || 'Gagal mengekstrak dokumen. Silakan coba lagi.';
                        return;
                    }

                    const totalElapsedSec = ((performance.now() - startedClientAt) / 1000).toFixed(1);

                    this.importDraftToken = payload.draft_token || null;
                    this.importMeta = {
                        fileName: payload.file?.name || this.importFilePreview?.name || 'Dokumen',
                        fileExt: payload.file?.ext || this.importFilePreview?.ext || 'PDF',
                        fileSizeLabel: payload.file?.size_label || this.importFilePreview?.sizeLabel || '',
                        summary: payload.document_summary || '',
                        detectedSource: payload.detected_source || '',
                        modelUsed: payload.model_used || '',
                        extractionMode: payload.extraction_mode || '',
                        durationSec: totalElapsedSec,
                    };

                    this.importDrafts = (payload.items || []).map((item) => ({
                        uid: 'd-' + (++this.importUidSeed),
                        selected: item.selected !== false,
                        kode_butir: item.kode_butir || '',
                        judul: item.judul || '',
                        konten: item.konten || '',
                        sumber_pedoman: item.sumber_pedoman || this.importMeta.detectedSource || '',
                        is_active: item.is_active !== false,
                        errors: {},
                    }));

                    this.importStep = 'review';
                } catch (err) {
                    this.importStep = 'upload';
                    this.importError = 'Koneksi ke server terputus atau waktu ekstraksi habis. Coba unggah dokumen yang lebih kecil atau ulangi beberapa saat lagi.';
                }
            },

            toggleAllImportDrafts() {
                const nextState = !this.allImportSelected;
                this.importDrafts.forEach((d) => {
                    d.selected = nextState;
                });
            },

            addManualDraftItem() {
                if (this.importDrafts.length >= 15) {
                    this.importError = 'Maksimal 15 butir pengetahuan dalam satu kali impor.';
                    return;
                }
                this.importDrafts.push({
                    uid: 'd-' + (++this.importUidSeed),
                    selected: true,
                    kode_butir: '',
                    judul: '',
                    konten: '',
                    sumber_pedoman: this.importMeta.detectedSource || this.importSourceHint.trim() || '',
                    is_active: true,
                    errors: {},
                });
            },

            removeDraftItem(uid) {
                if (this.importDrafts.length <= 1) return;
                this.importDrafts = this.importDrafts.filter((d) => d.uid !== uid);
            },

            async saveSelectedImportDrafts() {
                if (this.importSaving) return;

                this.importError = '';
                this.importDrafts.forEach((d) => {
                    d.errors = {};
                });

                const selectedDrafts = this.importDrafts.filter((d) => d.selected);
                if (selectedDrafts.length === 0) {
                    this.importError = 'Centang minimal 1 butir pengetahuan untuk disimpan.';
                    return;
                }

                let hasLocalError = false;
                selectedDrafts.forEach((draft) => {
                    if (!draft.judul || draft.judul.trim().length < 4) {
                        draft.errors.judul = 'Judul minimal 4 karakter.';
                        hasLocalError = true;
                    }
                    if (!draft.konten || draft.konten.trim().length < 10) {
                        draft.errors.konten = 'Isi pedoman minimal 10 karakter.';
                        hasLocalError = true;
                    }
                });

                if (hasLocalError) {
                    this.importError = 'Periksa kembali kolom yang ditandai merah pada butir terpilih.';
                    return;
                }

                this.importSaving = true;

                try {
                    const response = await fetch(bulkStoreUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            draft_token: this.importDraftToken,
                            items: selectedDrafts.map((d) => ({
                                kode_butir: (d.kode_butir || '').trim().toUpperCase() || null,
                                judul: (d.judul || '').trim(),
                                konten: (d.konten || '').trim(),
                                sumber_pedoman: (d.sumber_pedoman || '').trim() || null,
                                is_active: Boolean(d.is_active),
                            })),
                        }),
                    });

                    if (response.status === 419 || response.status === 401) {
                        this.importError = 'Sesi login Anda telah berakhir. Silakan muat ulang halaman dan masuk kembali.';
                        return;
                    }

                    const payload = await response.json();

                    if (!response.ok) {
                        if (payload?.errors && typeof payload.errors === 'object') {
                            Object.entries(payload.errors).forEach(([key, messages]) => {
                                const match = key.match(/^items\.(\d+)\.(.+)$/);
                                if (match) {
                                    const idx = parseInt(match[1], 10);
                                    const field = match[2];
                                    if (selectedDrafts[idx]) {
                                        selectedDrafts[idx].errors[field] = Array.isArray(messages) ? messages[0] : String(messages);
                                    }
                                }
                            });
                        }
                        this.importError = payload?.message || 'Gagal menyimpan butir pengetahuan. Periksa kembali isian Anda.';
                        return;
                    }

                    window.location.href = payload.redirect_url || (window.location.pathname + '?page=pengetahuan');
                } catch (err) {
                    this.importError = 'Koneksi terputus saat menyimpan data ke server. Silakan coba lagi.';
                } finally {
                    this.importSaving = false;
                }
            },
        };
    }
</script>