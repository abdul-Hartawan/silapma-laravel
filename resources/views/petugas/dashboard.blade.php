@extends('layouts.app', ['title' => 'Dashboard Petugas — SILAPMA'])

@section('content')
@php
    $officerInitials = collect(preg_split('/\s+/', trim($user->nama_petugas)))
        ->filter()
        ->take(2)
        ->map(fn (string $part) => strtoupper(substr($part, 0, 1)))
        ->implode('') ?: 'P';

    $hasActiveFilters = filled($filters['q'])
        || filled($filters['date_from'])
        || filled($filters['date_to'])
        || $filters['sort'] !== 'terbaru'
        || $filters['arsip'] !== 'selesai';

    $hasKnowledgeErrors = $errors->hasAny(['kode_butir', 'judul', 'konten', 'sumber_pedoman', 'is_active']);
    $validPages = [
        'dashboard',
        'pending',
        'diproses',
        'selesai',
        'laporan-pengaduan',
        'laporan-ai',
        'laporan-pengetahuan',
        'faq',
        'pengetahuan',
        'staff',
        'profil',
    ];

    // Tentukan halaman aktif awal
    $initialPage = $requestedPage ?? request('page', 'dashboard');
    if ($initialPage === 'laporan') {
        $initialPage = 'laporan-pengaduan';
    }

    if (session()->has('faq_success')) {
        $initialPage = 'faq';
    } elseif (session()->has('knowledge_success')) {
        $initialPage = 'pengetahuan';
    } elseif (session()->has('staff_success')) {
        $initialPage = 'staff';
    } elseif (session()->has('profil_success')) {
        $initialPage = 'profil';
    } elseif ($errors->hasAny(['old_password', 'new_password', 'new_password_confirmation'])) {
        $initialPage = 'profil';
    } elseif ($errors->hasAny(['pertanyaan', 'jawaban'])) {
        $initialPage = 'faq';
    } elseif ($hasKnowledgeErrors) {
        $initialPage = 'pengetahuan';
    } elseif (!in_array($initialPage, $validPages, true)) {
        $initialPage = 'dashboard';
    }

    // Antrean ringkasan di Dashboard Utama
    $oldestPending = $pendingComplaints->sortBy('id_pengaduan')->take(4);
    $inProgressQueue = $diprosesComplaints->sortBy('id_pengaduan')->take(4);

    // Definisi 3 halaman pengaduan terpisah
    $activeClosedList = $filters['arsip'] === 'tidak_valid'
        ? $tidakValidComplaints
        : $selesaiComplaints;

    $complaintPages = [
        [
            'id' => 'pending',
            'eyebrow' => 'Antrean Masuk · ' . ($category?->nama_kategori ?? 'Umum'),
            'title' => 'Pengaduan Pending',
            'subtitle' => 'Daftar laporan baru yang menunggu verifikasi awal dan tindak lanjut dari petugas.',
            'accent' => 'border-l-amber-400',
            'empty_title' => 'Tidak ada pengaduan pending',
            'empty_desc' => 'Seluruh laporan baru pada bidang ini sudah diverifikasi atau tidak sesuai kriteria filter.',
            'items' => $pendingComplaints,
            'show_archive_switch' => false,
        ],
        [
            'id' => 'diproses',
            'eyebrow' => 'Sedang Ditangani · ' . ($category?->nama_kategori ?? 'Umum'),
            'title' => 'Pengaduan Diproses',
            'subtitle' => 'Laporan yang sedang dalam pemeriksaan dan menunggu tanggapan penyelesaian resmi.',
            'accent' => 'border-l-blue-500',
            'empty_title' => 'Tidak ada pengaduan diproses',
            'empty_desc' => 'Belum ada laporan yang sedang berjalan atau tidak ada yang cocok dengan filter aktif.',
            'items' => $diprosesComplaints,
            'show_archive_switch' => false,
        ],
        [
            'id' => 'selesai',
            'eyebrow' => 'Arsip Tuntas · ' . ($category?->nama_kategori ?? 'Umum'),
            'title' => $filters['arsip'] === 'tidak_valid' ? 'Pengaduan Tidak Valid' : 'Pengaduan Selesai',
            'subtitle' => $filters['arsip'] === 'tidak_valid'
                ? 'Arsip laporan yang dinyatakan tidak valid beserta alasan penolakan dari petugas.'
                : 'Arsip laporan mahasiswa yang telah selesai ditangani dan menerima tanggapan resmi.',
            'accent' => $filters['arsip'] === 'tidak_valid' ? 'border-l-rose-500' : 'border-l-[#1a6b3c]',
            'empty_title' => $filters['arsip'] === 'tidak_valid'
                ? 'Tidak ada pengaduan tidak valid'
                : 'Tidak ada pengaduan selesai',
            'empty_desc' => 'Belum ada riwayat laporan pada arsip ini atau tidak sesuai kriteria filter.',
            'items' => $activeClosedList,
            'show_archive_switch' => true,
        ],
    ];

    // Payload pre-computed untuk JS (tanpa @json inline di atribut HTML)
    $faqPayloadMap = $faqs->mapWithKeys(fn ($faq) => [
        $faq->id_faq => [
            'id' => (int) $faq->id_faq,
            'pertanyaan' => $faq->pertanyaan,
            'jawaban' => $faq->jawaban,
            'update_url' => route('petugas.faq.update', $faq),
            'delete_url' => route('petugas.faq.destroy', $faq),
        ],
    ])->all();

    $staffPayloadMap = $staff->mapWithKeys(fn ($member) => [
        $member->id_petugas => [
            'id' => (int) $member->id_petugas,
            'nip' => $member->nip,
            'nama_petugas' => $member->nama_petugas,
            'jabatan' => $member->jabatan,
            'no_hp' => $member->no_hp,
            'email' => $member->email,
            'update_url' => route('petugas.staff.update', $member),
            'delete_url' => route('petugas.staff.destroy', $member),
        ],
    ])->all();

    $analyticsEndpoint = route('petugas.dashboard.analytics');
    $dashboardBaseUrl = route('petugas.dashboard');
    $faqStoreUrl = route('petugas.faq.store');
    $staffStoreUrl = route('petugas.staff.store');
    $knowledgeCount = ($knowledgeBases ?? collect())->count();
@endphp

<div
    x-data="petugasDashboard()"
    x-init="init()"
    x-cloak
    class="min-h-screen overflow-x-clip bg-[#f4f7f5] text-gray-800"
>
    <div class="flex min-h-screen min-w-0">

        {{-- Backdrop Drawer Mobile --}}
        <div
            x-show="mobileNavOpen"
            x-transition.opacity
            @click="mobileNavOpen = false"
            class="fixed inset-0 z-40 bg-[#0f2419]/45 backdrop-blur-[1px] lg:hidden"
        ></div>

        {{-- =====================================================================
             SIDEBAR NAVIGASI PETUGAS
             ===================================================================== --}}
        <aside
            :class="mobileNavOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 flex w-64 shrink-0 flex-col border-r border-gray-200/80 bg-white transition-transform duration-300 ease-out lg:sticky lg:top-0 lg:z-auto lg:h-screen"
        >
            {{-- Brand --}}
            <div class="flex items-center justify-between border-b border-gray-100 px-5 py-5">
                <div class="flex min-w-0 items-center gap-3">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#1a6b3c] text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4 6.5v5.25c0 4.9 3.4 9.35 8 10.5 4.6-1.15 8-5.6 8-10.5V6.5L12 3Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9.25 12.25 1.85 1.85 3.8-4.1" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="brand truncate text-base font-bold tracking-wide text-gray-900">SILAPMA</p>
                        <p class="truncate text-[11px] font-medium uppercase tracking-[0.14em] text-[#1a6b3c]">Portal Petugas</p>
                    </div>
                </div>

                <button
                    type="button"
                    @click="mobileNavOpen = false"
                    class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 lg:hidden"
                    aria-label="Tutup navigasi"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Penanda Bidang --}}
            <div class="px-5 pt-4">
                <div class="rounded-xl border border-[#c3e6d1]/80 bg-[#f4faf6] px-3.5 py-2.5">
                    <p class="text-[10px] font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]/80">Bidang Layanan</p>
                    <p class="mt-0.5 truncate text-sm font-semibold text-[#0f3d23]">{{ $category?->nama_kategori ?? 'Umum' }}</p>
                </div>
            </div>

            {{-- Menu Navigasi Terstruktur --}}
            <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-5" aria-label="Navigasi Petugas">

                {{-- Grup 1: Utama --}}
                <div class="space-y-1">
                    <p class="px-3.5 pb-1 text-[10px] font-bold uppercase tracking-[0.16em] text-gray-400">Utama</p>
                    <button
                        type="button"
                        @click="switchPage('dashboard')"
                        :class="page === 'dashboard' ? 'is-active' : ''"
                        class="officer-nav-btn flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm"
                    >
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                        </svg>
                        <span class="flex-1 truncate">Ringkasan</span>
                    </button>
                </div>

                {{-- Grup 2: Pengaduan per Status --}}
                <div class="space-y-1">
                    <p class="px-3.5 pb-1 text-[10px] font-bold uppercase tracking-[0.16em] text-gray-400">Pengaduan</p>

                    <button
                        type="button"
                        @click="switchPage('pending')"
                        :class="page === 'pending' ? 'is-active' : ''"
                        class="officer-nav-btn flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm"
                    >
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        <span class="flex-1 truncate">Pengaduan Pending</span>
                        <span
                            x-show="analytics.stats.pending > 0"
                            x-text="analytics.stats.pending"
                            class="rounded-full bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-amber-800"
                        >{{ $stats['pending'] }}</span>
                    </button>

                    <button
                        type="button"
                        @click="switchPage('diproses')"
                        :class="page === 'diproses' ? 'is-active' : ''"
                        class="officer-nav-btn flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm"
                    >
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                        </svg>
                        <span class="flex-1 truncate">Pengaduan Diproses</span>
                        <span
                            x-show="analytics.stats.diproses > 0"
                            x-text="analytics.stats.diproses"
                            class="rounded-full bg-blue-100 px-2 py-0.5 text-[11px] font-bold text-blue-800"
                        >{{ $stats['diproses'] }}</span>
                    </button>

                    <button
                        type="button"
                        @click="switchPage('selesai')"
                        :class="page === 'selesai' ? 'is-active' : ''"
                        class="officer-nav-btn flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm"
                    >
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        <span class="flex-1 truncate">Pengaduan Selesai</span>
                        <span
                            x-text="analytics.stats.selesai"
                            class="text-xs text-gray-400"
                        >{{ $stats['selesai'] }}</span>
                    </button>
                </div>

                {{-- Grup 3: Laporan (3 Halaman Mandiri) --}}
                <div class="space-y-1">
                    <p class="px-3.5 pb-1 text-[10px] font-bold uppercase tracking-[0.16em] text-gray-400">Laporan</p>

                    <button
                        type="button"
                        @click="switchPage('laporan-pengaduan')"
                        :class="page === 'laporan-pengaduan' ? 'is-active' : ''"
                        class="officer-nav-btn flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm"
                    >
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                        </svg>
                        <span class="flex-1 truncate">Rekap Pengaduan</span>
                    </button>

                    <button
                        type="button"
                        @click="switchPage('laporan-ai')"
                        :class="page === 'laporan-ai' ? 'is-active' : ''"
                        class="officer-nav-btn flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm"
                    >
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 8.25h9m-9 3H12m-9.75 1.51c0 1.6 1.123 2.994 2.707 3.227 1.129.166 2.27.293 3.423.379.35.026.67.21.865.501L12 21l2.755-4.133a1.14 1.14 0 0 1 .865-.501 48.172 48.172 0 0 0 3.423-.379c1.584-.233 2.707-1.626 2.707-3.228V6.741c0-1.602-1.123-2.995-2.707-3.228A48.394 48.394 0 0 0 12 3c-2.392 0-4.744.175-7.043.513C3.373 3.746 2.25 5.14 2.25 6.741v6.018Z" />
                        </svg>
                        <span class="flex-1 truncate">Konsultasi AI</span>
                    </button>

                    <button
                        type="button"
                        @click="switchPage('laporan-pengetahuan')"
                        :class="page === 'laporan-pengetahuan' ? 'is-active' : ''"
                        class="officer-nav-btn flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm"
                    >
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                        </svg>
                        <span class="flex-1 truncate">Audit Pengetahuan</span>
                    </button>
                </div>

                {{-- Grup 4: Pengelolaan & Akun --}}
                <div class="space-y-1">
                    <p class="px-3.5 pb-1 text-[10px] font-bold uppercase tracking-[0.16em] text-gray-400">Pengelolaan</p>

                    <button
                        type="button"
                        @click="switchPage('faq')"
                        :class="page === 'faq' ? 'is-active' : ''"
                        class="officer-nav-btn flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm"
                    >
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                        </svg>
                        <span class="flex-1 truncate">Kelola FAQ</span>
                        <span class="text-xs text-gray-400">{{ $faqs->count() }}</span>
                    </button>

                    <button
                        type="button"
                        @click="switchPage('pengetahuan')"
                        :class="page === 'pengetahuan' ? 'is-active' : ''"
                        class="officer-nav-btn flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm"
                    >
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z" />
                        </svg>
                        <span class="flex-1 truncate">Basis Pengetahuan AI</span>
                        <span class="rounded-full bg-[#e8f5ee] px-2 py-0.5 text-[11px] font-bold text-[#1a6b3c]">
                            {{ $knowledgeCount }}
                        </span>
                    </button>

                    <button
                        type="button"
                        @click="switchPage('staff')"
                        :class="page === 'staff' ? 'is-active' : ''"
                        class="officer-nav-btn flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm"
                    >
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                        </svg>
                        <span class="flex-1 truncate">Data Petugas</span>
                        <span class="text-xs text-gray-400">{{ $staff->count() }}</span>
                    </button>

                    <button
                        type="button"
                        @click="switchPage('profil')"
                        :class="page === 'profil' ? 'is-active' : ''"
                        class="officer-nav-btn flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm"
                    >
                        <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                        </svg>
                        <span class="flex-1 truncate">Profil</span>
                    </button>
                </div>
            </nav>

            {{-- Ringkasan Profil Petugas & Keluar --}}
            <div class="border-t border-gray-100 p-4">
                <button
                    type="button"
                    @click="switchPage('profil')"
                    class="mb-3 flex w-full items-center gap-3 rounded-xl p-1.5 text-left transition hover:bg-[#f4f7f5]"
                >
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#e8f5ee] text-xs font-bold text-[#1a6b3c]">
                        {{ $officerInitials }}
                    </div>
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-gray-800">{{ $user->nama_petugas }}</p>
                        <p class="truncate text-xs text-gray-400">{{ $user->jabatan }}</p>
                    </div>
                </button>
                <form method="POST" action="{{ route('petugas.logout') }}">
                    @csrf
                    <button
                        type="submit"
                        class="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-sm font-medium text-rose-600 transition hover:bg-rose-50"
                    >
                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        {{-- =====================================================================
             AREA KONTEN UTAMA
             ===================================================================== --}}
        <div class="flex min-w-0 flex-1 flex-col">

            {{-- Header Mobile Sticky --}}
            <header class="sticky top-0 z-30 flex items-center justify-between gap-3 border-b border-gray-200/80 bg-white/95 px-4 py-3 backdrop-blur lg:hidden">
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        @click="mobileNavOpen = true"
                        class="shrink-0 rounded-lg p-2 text-gray-600 transition hover:bg-gray-100"
                        aria-label="Buka navigasi"
                    >
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                        </svg>
                    </button>
                    <div class="min-w-0">
                        <p class="brand truncate text-sm font-bold text-gray-900">SILAPMA Petugas</p>
                        <p class="truncate text-[11px] text-[#1a6b3c]">{{ $category?->nama_kategori }}</p>
                    </div>
                </div>
                <span class="shrink-0 rounded-full bg-[#e8f5ee] px-2.5 py-1 text-[11px] font-semibold text-[#1a6b3c]" x-text="pageLabel()"></span>
            </header>

            <main class="mx-auto w-full max-w-6xl min-w-0 flex-1 px-4 py-6 sm:px-6 lg:px-10 lg:py-9">

                {{-- Alert Error Validasi Global (kecuali error knowledge yang tampil di modalnya) --}}
                @if ($errors->any() && !$hasKnowledgeErrors)
                    <div class="mb-6">
                        @include('components.form-alert')
                    </div>
                @endif

                {{-- =============================================================
                     TAB 1: RINGKASAN DASHBOARD + GRAFIK REAL-TIME RESPONSIF
                     ============================================================= --}}
                <section x-show="page === 'dashboard'" class="fade-in min-w-0 space-y-7">

                    {{-- Banner Institusi Ringkas --}}
                    <div class="officer-banner relative overflow-hidden rounded-2xl px-5 py-6 text-white shadow-sm sm:px-8 sm:py-8">
                        <div class="relative z-10 flex flex-col justify-between gap-5 md:flex-row md:items-end">
                            <div class="min-w-0 max-w-xl">
                                <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#c3e6d1]">
                                    Dashboard Petugas &middot; {{ $category?->nama_kategori }}
                                </p>
                                <h1 class="brand mt-2 break-words text-2xl font-bold tracking-tight text-white sm:text-3xl">
                                    Halo, {{ $user->nama_petugas }}
                                </h1>
                                <p class="mt-2 text-sm leading-relaxed text-[#e8f5ee]/85">
                                    Pantau antrean laporan mahasiswa pada bidang {{ $category?->nama_kategori }} dan berikan tanggapan resmi secara terukur.
                                </p>
                            </div>

                            <div class="shrink-0">
                                <button
                                    type="button"
                                    @click="switchPage('pending')"
                                    class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-[#0f3d23] shadow-sm transition hover:bg-[#e8f5ee] md:w-auto"
                                >
                                    <span>Tinjau Pengaduan Pending</span>
                                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    {{-- Baris Metrik KPI (Tersinkronisasi Real-Time) --}}
                    <div class="grid min-w-0 grid-cols-2 gap-3.5 sm:gap-4 xl:grid-cols-4">
                        <a
                            href="{{ route('petugas.dashboard', ['page' => 'pending']) }}"
                            class="officer-surface group block min-w-0 p-4 transition hover:border-amber-300 hover:shadow-md sm:p-5"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <p class="truncate text-xs font-semibold uppercase tracking-[0.1em] text-gray-400">Pending</p>
                                <span class="h-2 w-2 shrink-0 rounded-full bg-amber-400"></span>
                            </div>
                            <p class="brand mt-2.5 text-2xl font-bold text-amber-600 sm:mt-3 sm:text-3xl" x-text="analytics.stats.pending">{{ $stats['pending'] }}</p>
                            <p class="mt-1.5 text-xs text-gray-500 group-hover:text-amber-700">Menunggu verifikasi</p>
                        </a>

                        <a
                            href="{{ route('petugas.dashboard', ['page' => 'diproses']) }}"
                            class="officer-surface group block min-w-0 p-4 transition hover:border-blue-300 hover:shadow-md sm:p-5"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <p class="truncate text-xs font-semibold uppercase tracking-[0.1em] text-gray-400">Diproses</p>
                                <span class="h-2 w-2 shrink-0 rounded-full bg-blue-500"></span>
                            </div>
                            <p class="brand mt-2.5 text-2xl font-bold text-blue-600 sm:mt-3 sm:text-3xl" x-text="analytics.stats.diproses">{{ $stats['diproses'] }}</p>
                            <p class="mt-1.5 text-xs text-gray-500 group-hover:text-blue-700">Sedang ditindaklanjuti</p>
                        </a>

                        <a
                            href="{{ route('petugas.dashboard', ['page' => 'selesai']) }}"
                            class="officer-surface group block min-w-0 p-4 transition hover:border-[#1a6b3c]/40 hover:shadow-md sm:p-5"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <p class="truncate text-xs font-semibold uppercase tracking-[0.1em] text-gray-400">Selesai</p>
                                <span class="h-2 w-2 shrink-0 rounded-full bg-[#1a6b3c]"></span>
                            </div>
                            <p class="brand mt-2.5 text-2xl font-bold text-[#1a6b3c] sm:mt-3 sm:text-3xl" x-text="analytics.stats.selesai">{{ $stats['selesai'] }}</p>
                            <p class="mt-1.5 text-xs text-gray-500 group-hover:text-[#1a6b3c]">Tuntas ditanggapi</p>
                        </a>

                        <a
                            href="{{ route('petugas.dashboard', ['page' => 'selesai', 'arsip' => 'tidak_valid']) }}"
                            class="officer-surface group block min-w-0 p-4 transition hover:border-gray-300 hover:shadow-md sm:p-5"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <p class="truncate text-xs font-semibold uppercase tracking-[0.1em] text-gray-400">Total Ditangani</p>
                                <span class="h-2 w-2 shrink-0 rounded-full bg-gray-400"></span>
                            </div>
                            <p class="brand mt-2.5 text-2xl font-bold text-gray-800 sm:mt-3 sm:text-3xl" x-text="analytics.stats.total_ditangani">{{ $stats['total_ditangani'] }}</p>
                            <p class="mt-1.5 text-xs text-gray-500">
                                Termasuk <span class="font-semibold text-rose-600" x-text="analytics.stats.tidak_valid">{{ $stats['tidak_valid'] }}</span> tidak valid
                            </p>
                        </a>
                    </div>

                    {{-- Analitik Pengaduan Real-Time (Terkunci min-w-0 & Bounded Wrapper) --}}
                    <div class="grid min-w-0 grid-cols-1 gap-6 lg:grid-cols-12">

                        {{-- Grafik 1: Tren Volume & Penyelesaian Pengaduan --}}
                        <div class="officer-surface flex min-w-0 flex-col overflow-hidden p-4 sm:p-6 lg:col-span-7 xl:col-span-8">
                            <div class="flex min-w-0 flex-col gap-3.5 border-b border-gray-100 pb-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="brand text-base font-bold text-gray-900">Tren Pengaduan Bidang</h2>
                                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[#e8f5ee] px-2 py-0.5 text-[11px] font-semibold text-[#1a6b3c]">
                                            <span class="relative flex h-1.5 w-1.5">
                                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-[#2d8a52] opacity-75"></span>
                                                <span class="relative inline-flex h-1.5 w-1.5 rounded-full bg-[#1a6b3c]"></span>
                                            </span>
                                            Live
                                        </span>
                                    </div>
                                    <p class="mt-1 text-xs leading-relaxed text-gray-400">
                                        Laporan masuk vs selesai &middot; Diperbarui
                                        <span class="font-medium text-gray-600" x-text="analytics.updated_at"></span>
                                    </p>
                                </div>

                                <div class="flex shrink-0 flex-wrap items-center justify-between gap-2 sm:justify-end">
                                    <div class="inline-flex rounded-lg border border-gray-200 bg-[#f8faf9] p-0.5 text-xs font-semibold">
                                        <button
                                            type="button"
                                            @click="setChartRange('30d')"
                                            :class="chartRange === '30d' ? 'bg-white text-[#1a6b3c] shadow-xs' : 'text-gray-500 hover:text-gray-700'"
                                            class="rounded-md px-2.5 py-1 transition"
                                        >
                                            30 Hari
                                        </button>
                                        <button
                                            type="button"
                                            @click="setChartRange('6m')"
                                            :class="chartRange === '6m' ? 'bg-white text-[#1a6b3c] shadow-xs' : 'text-gray-500 hover:text-gray-700'"
                                            class="rounded-md px-2.5 py-1 transition"
                                        >
                                            6 Bulan
                                        </button>
                                        <button
                                            type="button"
                                            @click="setChartRange('12m')"
                                            :class="chartRange === '12m' ? 'bg-white text-[#1a6b3c] shadow-xs' : 'text-gray-500 hover:text-gray-700'"
                                            class="rounded-md px-2.5 py-1 transition"
                                        >
                                            12 Bulan
                                        </button>
                                    </div>

                                    <button
                                        type="button"
                                        @click="fetchAnalytics()"
                                        :disabled="analyticsLoading"
                                        title="Perbarui data grafik sekarang"
                                        aria-label="Perbarui data grafik"
                                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-500 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c] disabled:opacity-50"
                                    >
                                        <svg
                                            :class="analyticsLoading ? 'animate-spin text-[#1a6b3c]' : ''"
                                            class="h-3.5 w-3.5"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2"
                                            viewBox="0 0 24 24"
                                            aria-hidden="true"
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <div class="mt-3.5 flex flex-wrap items-center gap-x-5 gap-y-1.5 text-xs text-gray-500">
                                <span class="inline-flex items-center gap-2">
                                    <span class="h-2 w-2 rounded-full bg-slate-600"></span>
                                    Laporan Masuk
                                </span>
                                <span class="inline-flex items-center gap-2">
                                    <span class="h-2 w-2 rounded-full bg-[#1a6b3c]"></span>
                                    Berstatus Selesai
                                </span>
                            </div>

                            {{-- Pembungkus Kanvas Wajib display:block + relative + tinggi eksplisit agar tidak overflow --}}
                            <div class="relative mt-4 block h-[220px] w-full min-w-0 overflow-hidden sm:h-[260px] lg:h-[280px]">
                                <canvas x-ref="trendCanvas" class="block h-full w-full"></canvas>
                            </div>
                        </div>

                        {{-- Grafik 2: Distribusi Status & Rasio Penyelesaian --}}
                        <div class="officer-surface flex min-w-0 flex-col justify-between overflow-hidden p-4 sm:p-6 lg:col-span-5 xl:col-span-4">
                            <div class="border-b border-gray-100 pb-4">
                                <h2 class="brand text-base font-bold text-gray-900">Komposisi Status</h2>
                                <p class="mt-1 text-xs text-gray-400">
                                    Proporsi dari <span class="font-semibold text-gray-600" x-text="analytics.stats.total">{{ $stats['total'] }}</span> total laporan bidang
                                </p>
                            </div>

                            {{-- Donut dibungkus block container terpisah agar tidak bentrok dengan flex --}}
                            <div class="my-5 flex justify-center">
                                <div class="relative block h-44 w-44 max-w-full sm:h-48 sm:w-48">
                                    <canvas x-ref="statusCanvas" class="block h-full w-full"></canvas>
                                    <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                                        <span class="brand text-2xl font-bold text-gray-900 sm:text-3xl" x-text="analytics.stats.completion_rate + '%'">{{ $stats['completion_rate'] }}%</span>
                                        <span class="mt-0.5 text-[10px] font-medium uppercase tracking-[0.12em] text-gray-400 sm:text-[11px]">Ditangani</span>
                                    </div>
                                </div>
                            </div>

                            <div class="space-y-2.5 border-t border-gray-100 pt-4 text-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-2 text-gray-600">
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-amber-500"></span>
                                        Pending
                                    </span>
                                    <span class="font-semibold text-gray-900" x-text="analytics.stats.pending">{{ $stats['pending'] }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-2 text-gray-600">
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-blue-600"></span>
                                        Diproses
                                    </span>
                                    <span class="font-semibold text-gray-900" x-text="analytics.stats.diproses">{{ $stats['diproses'] }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-2 text-gray-600">
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-[#1a6b3c]"></span>
                                        Selesai
                                    </span>
                                    <span class="font-semibold text-gray-900" x-text="analytics.stats.selesai">{{ $stats['selesai'] }}</span>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="inline-flex items-center gap-2 text-gray-600">
                                        <span class="h-2.5 w-2.5 shrink-0 rounded-full bg-rose-600"></span>
                                        Tidak Valid
                                    </span>
                                    <span class="font-semibold text-gray-900" x-text="analytics.stats.tidak_valid">{{ $stats['tidak_valid'] }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Dua Kolom Antrean Operasional --}}
                    <div class="grid min-w-0 gap-6 lg:grid-cols-2">
                        {{-- Kolom 1: Pending Terlama --}}
                        <div class="officer-surface min-w-0 overflow-hidden">
                            <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-5 py-4">
                                <div class="min-w-0">
                                    <h2 class="brand text-base font-bold text-gray-900">Pending Terlama</h2>
                                    <p class="text-xs text-gray-400">Prioritas laporan yang paling lama menunggu</p>
                                </div>
                                <a
                                    href="{{ route('petugas.dashboard', ['page' => 'pending', 'sort' => 'terlama']) }}"
                                    class="shrink-0 text-xs font-semibold text-[#1a6b3c] hover:underline"
                                >
                                    Semua &rarr;
                                </a>
                            </div>

                            <div class="divide-y divide-gray-100">
                                @forelse ($oldestPending as $complaint)
                                    <a
                                        href="{{ route('petugas.pengaduan.show', $complaint) }}"
                                        class="group block px-5 py-4 transition hover:bg-[#f8faf9]"
                                    >
                                        <div class="flex items-start justify-between gap-3">
                                            <p class="min-w-0 flex-1 break-words text-sm font-semibold text-gray-900 transition group-hover:text-[#1a6b3c]">
                                                {{ $complaint->judul_pengaduan }}
                                            </p>
                                            <x-status-badge :status="$complaint->status_pengaduan" class="shrink-0" />
                                        </div>
                                        <p class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-gray-500">
                                            {{ $complaint->isi_pengaduan }}
                                        </p>
                                        <div class="mt-2.5 flex items-center justify-between gap-2 text-[11px] text-gray-400">
                                            <span>#{{ $complaint->id_pengaduan }} &middot; Pelapor Anonim</span>
                                            <span class="shrink-0">{{ optional($complaint->tanggal_pengaduan)->format('d M Y') }}</span>
                                        </div>
                                    </a>
                                @empty
                                    <div class="px-5 py-10 text-center">
                                        <p class="text-sm font-medium text-gray-500">Tidak ada antrean pending.</p>
                                        <p class="mt-1 text-xs text-gray-400">Seluruh laporan baru pada bidang ini sudah ditinjau.</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        {{-- Kolom 2: Sedang Diproses --}}
                        <div class="officer-surface min-w-0 overflow-hidden">
                            <div class="flex items-center justify-between gap-3 border-b border-gray-100 px-5 py-4">
                                <div class="min-w-0">
                                    <h2 class="brand text-base font-bold text-gray-900">Sedang Diproses</h2>
                                    <p class="text-xs text-gray-400">Laporan aktif yang menunggu tanggapan akhir</p>
                                </div>
                                <a
                                    href="{{ route('petugas.dashboard', ['page' => 'diproses']) }}"
                                    class="shrink-0 text-xs font-semibold text-[#1a6b3c] hover:underline"
                                >
                                    Semua &rarr;
                                </a>
                            </div>

                            <div class="divide-y divide-gray-100">
                                @forelse ($inProgressQueue as $complaint)
                                    <a
                                        href="{{ route('petugas.pengaduan.show', $complaint) }}"
                                        class="group block px-5 py-4 transition hover:bg-[#f8faf9]"
                                    >
                                        <div class="flex items-start justify-between gap-3">
                                            <p class="min-w-0 flex-1 break-words text-sm font-semibold text-gray-900 transition group-hover:text-[#1a6b3c]">
                                                {{ $complaint->judul_pengaduan }}
                                            </p>
                                            <x-status-badge :status="$complaint->status_pengaduan" class="shrink-0" />
                                        </div>
                                        <p class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-gray-500">
                                            {{ $complaint->isi_pengaduan }}
                                        </p>
                                        <div class="mt-2.5 flex items-center justify-between gap-2 text-[11px] text-gray-400">
                                            <span>#{{ $complaint->id_pengaduan }} &middot; Pelapor Anonim</span>
                                            <span class="shrink-0">{{ optional($complaint->tanggal_pengaduan)->format('d M Y') }}</span>
                                        </div>
                                    </a>
                                @empty
                                    <div class="px-5 py-10 text-center">
                                        <p class="text-sm font-medium text-gray-500">Belum ada pengaduan diproses.</p>
                                        <p class="mt-1 text-xs text-gray-400">Pilih laporan dari antrean pending untuk mulai menindaklanjuti.</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                </section>

                {{-- =============================================================
                     TAB 2, 3, & 4: PENGADUAN PENDING, DIPROSES, & SELESAI (TERPISAH)
                     ============================================================= --}}
                @foreach ($complaintPages as $cp)
                    <section x-show="page === '{{ $cp['id'] }}'" class="fade-in min-w-0 space-y-6">
                        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                                    {{ $cp['eyebrow'] }}
                                </p>
                                <h2 class="brand mt-1 text-2xl font-bold text-gray-900">{{ $cp['title'] }}</h2>
                                <p class="mt-1 text-sm text-gray-500">
                                    {{ $cp['subtitle'] }}
                                    <span class="font-semibold text-gray-700">({{ $cp['items']->count() }} laporan)</span>
                                </p>
                            </div>

                            @if ($cp['show_archive_switch'])
                                <div class="inline-flex w-fit shrink-0 rounded-xl border border-gray-200 bg-white p-1 text-xs font-semibold shadow-xs">
                                    <a
                                        href="{{ route('petugas.dashboard', ['page' => 'selesai', 'arsip' => 'selesai', 'q' => $filters['q'], 'date_from' => $filters['date_from'], 'date_to' => $filters['date_to'], 'sort' => $filters['sort']]) }}"
                                        class="rounded-lg px-3.5 py-1.5 transition {{ $filters['arsip'] === 'selesai' ? 'bg-[#1a6b3c] text-white' : 'text-gray-600 hover:bg-gray-50' }}"
                                    >
                                        Selesai ({{ $stats['selesai'] }})
                                    </a>
                                    <a
                                        href="{{ route('petugas.dashboard', ['page' => 'selesai', 'arsip' => 'tidak_valid', 'q' => $filters['q'], 'date_from' => $filters['date_from'], 'date_to' => $filters['date_to'], 'sort' => $filters['sort']]) }}"
                                        class="rounded-lg px-3.5 py-1.5 transition {{ $filters['arsip'] === 'tidak_valid' ? 'bg-rose-600 text-white' : 'text-gray-600 hover:bg-gray-50' }}"
                                    >
                                        Tidak Valid ({{ $stats['tidak_valid'] }})
                                    </a>
                                </div>
                            @endif
                        </div>

                        {{-- Filter Lengkap: Cari Judul/Isi, Dari Tanggal, Sampai Tanggal, Urutkan --}}
                        <form
                            method="GET"
                            action="{{ route('petugas.dashboard') }}"
                            class="officer-surface p-4 sm:p-5"
                        >
                            <input type="hidden" name="page" value="{{ $cp['id'] }}">
                            @if ($cp['show_archive_switch'])
                                <input type="hidden" name="arsip" value="{{ $filters['arsip'] }}">
                            @endif

                            <div class="grid gap-3.5 md:grid-cols-2 lg:grid-cols-12">
                                <div class="md:col-span-2 lg:col-span-4">
                                    <label for="filter_q_{{ $cp['id'] }}" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                                        Kata Kunci
                                    </label>
                                    <div class="relative">
                                        <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-gray-400">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                            </svg>
                                        </span>
                                        <input
                                            id="filter_q_{{ $cp['id'] }}"
                                            type="search"
                                            name="q"
                                            value="{{ $filters['q'] }}"
                                            placeholder="Cari judul atau isi pengaduan..."
                                            class="officer-field w-full rounded-xl py-2.5 pl-10 pr-3.5 text-sm placeholder:text-gray-400"
                                        >
                                    </div>
                                </div>

                                <div class="lg:col-span-3">
                                    <label for="filter_from_{{ $cp['id'] }}" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                                        Dari Tanggal
                                    </label>
                                    <input
                                        id="filter_from_{{ $cp['id'] }}"
                                        type="date"
                                        name="date_from"
                                        value="{{ $filters['date_from'] }}"
                                        class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                                    >
                                </div>

                                <div class="lg:col-span-3">
                                    <label for="filter_to_{{ $cp['id'] }}" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                                        Sampai Tanggal
                                    </label>
                                    <input
                                        id="filter_to_{{ $cp['id'] }}"
                                        type="date"
                                        name="date_to"
                                        value="{{ $filters['date_to'] }}"
                                        class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm"
                                    >
                                </div>

                                <div class="md:col-span-2 lg:col-span-2">
                                    <label for="filter_sort_{{ $cp['id'] }}" class="mb-1.5 block text-[11px] font-bold uppercase tracking-[0.08em] text-gray-500">
                                        Urutkan
                                    </label>
                                    <select
                                        id="filter_sort_{{ $cp['id'] }}"
                                        name="sort"
                                        class="officer-field w-full rounded-xl px-3 py-2.5 text-sm"
                                    >
                                        <option value="terbaru" @selected($filters['sort'] === 'terbaru')>Terbaru</option>
                                        <option value="terlama" @selected($filters['sort'] === 'terlama')>Terlama</option>
                                    </select>
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-3.5">
                                <p class="text-xs text-gray-400">
                                    Urutan aktif: <strong class="font-semibold text-gray-600">{{ $filters['sort'] === 'terlama' ? 'Pengaduan Terlama' : 'Pengaduan Terbaru' }}</strong>
                                    @if (filled($filters['date_from']) || filled($filters['date_to']))
                                        &middot; Rentang:
                                        <span class="font-medium text-gray-600">
                                            {{ $filters['date_from'] ?: 'Awal' }} s/d {{ $filters['date_to'] ?: 'Sekarang' }}
                                        </span>
                                    @endif
                                </p>

                                <div class="flex items-center gap-2">
                                    @if (filled($filters['q']) || filled($filters['date_from']) || filled($filters['date_to']) || $filters['sort'] !== 'terbaru')
                                        <a
                                            href="{{ route('petugas.dashboard', $cp['show_archive_switch'] ? ['page' => $cp['id'], 'arsip' => $filters['arsip']] : ['page' => $cp['id']]) }}"
                                            class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600 transition hover:border-gray-300 hover:bg-gray-50"
                                        >
                                            Reset
                                        </a>
                                    @endif
                                    <button
                                        type="submit"
                                        class="officer-submit-btn rounded-xl px-5 py-2 text-xs font-semibold"
                                    >
                                        Terapkan Filter
                                    </button>
                                </div>
                            </div>
                        </form>

                        {{-- Daftar Kartu Pengaduan --}}
                        <div class="space-y-3.5">
                            @forelse ($cp['items'] as $complaint)
                                <article class="officer-surface {{ $cp['accent'] }} border-l-[3px] p-5 transition hover:border-gray-300 hover:shadow-md">
                                    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-gray-400">
                                                <span class="font-semibold text-gray-500">#{{ $complaint->id_pengaduan }}</span>
                                                <span>&middot;</span>
                                                <span>Pelapor Anonim</span>
                                                <span>&middot;</span>
                                                <span>{{ optional($complaint->tanggal_pengaduan)->format('d M Y') }}</span>
                                                @if (filled($complaint->file_bukti))
                                                    <span>&middot;</span>
                                                    <span class="inline-flex items-center gap-1 font-medium text-[#1a6b3c]">
                                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                                                        </svg>
                                                        Lampiran
                                                    </span>
                                                @endif
                                            </div>

                                            <a
                                                href="{{ route('petugas.pengaduan.show', $complaint) }}"
                                                class="brand mt-1.5 block break-words text-lg font-bold text-gray-900 transition hover:text-[#1a6b3c]"
                                            >
                                                {{ $complaint->judul_pengaduan }}
                                            </a>
                                        </div>

                                        <x-status-badge :status="$complaint->status_pengaduan" class="w-fit shrink-0" />
                                    </div>

                                    <p class="mt-2.5 line-clamp-2 text-sm leading-relaxed text-gray-600">
                                        {{ $complaint->isi_pengaduan }}
                                    </p>

                                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 pt-3.5">
                                        <span class="text-xs text-gray-400">
                                            @if ($complaint->tanggapan->isNotEmpty())
                                                Ditanggapi {{ optional($complaint->tanggapan->last()?->tanggal_tanggapan)->format('d M Y') }}
                                            @else
                                                Belum ada tanggapan resmi
                                            @endif
                                        </span>

                                        <a
                                            href="{{ route('petugas.pengaduan.show', $complaint) }}"
                                            class="inline-flex items-center gap-1.5 rounded-lg bg-[#e8f5ee] px-3.5 py-2 text-xs font-semibold text-[#1a6b3c] transition hover:bg-[#1a6b3c] hover:text-white"
                                        >
                                            <span>Tinjau Laporan</span>
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                            </svg>
                                        </a>
                                    </div>
                                </article>
                            @empty
                                <div class="officer-surface px-6 py-14 text-center">
                                    <p class="brand text-base font-bold text-gray-700">{{ $cp['empty_title'] }}</p>
                                    <p class="mt-1 text-sm text-gray-400">{{ $cp['empty_desc'] }}</p>
                                </div>
                            @endforelse
                        </div>
                    </section>
                @endforeach

                {{-- =============================================================
                     TAB 5: KELOLA FAQ BIDANG
                     ============================================================= --}}
                <section x-show="page === 'faq'" class="fade-in min-w-0 space-y-6">
                    <div>
                        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                                    Pusat Bantuan
                                </p>
                                <h2 class="brand mt-1 text-2xl font-bold text-gray-900">Kelola FAQ</h2>
                                <p class="mt-1 text-sm text-gray-500">
                                    Daftar pertanyaan umum untuk bidang {{ $category?->nama_kategori }} yang tampil di portal mahasiswa.
                                </p>
                            </div>

                            <button
                                type="button"
                                @click="openCreateFaq()"
                                class="officer-submit-btn inline-flex w-fit shrink-0 items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                <span>Tambah FAQ</span>
                            </button>
                        </div>

                        {{-- Alert Success Inline FAQ --}}
                        @if (session('faq_success'))
                            <div
                                x-show="faqAlertVisible"
                                x-transition
                                role="alert"
                                class="mt-4 flex items-center gap-3 rounded-xl border border-[#c3e6d1] bg-[#e8f5ee] px-4 py-3 text-sm font-medium text-[#0f3d23]"
                            >
                                <svg class="h-5 w-5 shrink-0 text-[#1a6b3c]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                                <span class="min-w-0 flex-1">{{ session('faq_success') }}</span>
                                <button
                                    type="button"
                                    @click="faqAlertVisible = false"
                                    class="rounded-lg p-1 text-[#1a6b3c]/70 transition hover:bg-[#c3e6d1]/60 hover:text-[#0f3d23]"
                                    aria-label="Tutup pesan sukses FAQ"
                                >
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="officer-surface divide-y divide-gray-100 overflow-hidden">
                        @forelse ($faqs as $faq)
                            @php
                                $isFaqOwner = (int) $faq->id_petugas === (int) $user->id_petugas;
                            @endphp
                            <div x-data="{ open: false }" class="transition hover:bg-[#fafcfb]">
                                <button
                                    type="button"
                                    @click="open = !open"
                                    class="flex w-full items-start justify-between gap-4 px-5 py-4 text-left"
                                >
                                    <div class="min-w-0 flex-1">
                                        <p class="break-words text-sm font-semibold leading-snug text-gray-900">{{ $faq->pertanyaan }}</p>
                                        <p class="mt-1 text-xs text-gray-400">
                                            Disusun oleh {{ $faq->petugas?->nama_petugas ?? 'Petugas' }}
                                            @if ($isFaqOwner)
                                                &middot; <span class="font-medium text-[#1a6b3c]">Anda</span>
                                            @endif
                                        </p>
                                    </div>
                                    <svg
                                        :class="open ? 'rotate-180 text-[#1a6b3c]' : 'text-gray-400'"
                                        class="mt-1 h-4 w-4 shrink-0 transition-transform duration-200"
                                        fill="none"
                                        stroke="currentColor"
                                        stroke-width="2"
                                        viewBox="0 0 24 24"
                                        aria-hidden="true"
                                    >
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </button>

                                <div x-show="open" x-transition class="border-t border-gray-100/80 bg-[#fbfdfc] px-5 pb-5 pt-3.5">
                                    <p class="whitespace-pre-line break-words text-sm leading-relaxed text-gray-600">{{ $faq->jawaban }}</p>

                                    @if ($isFaqOwner)
                                        <div class="mt-4 flex items-center gap-2.5 border-t border-gray-100 pt-3.5">
                                            <button
                                                type="button"
                                                @click="openEditFaq({{ $faq->id_faq }})"
                                                class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                type="button"
                                                @click="openDeleteFaq({{ $faq->id_faq }})"
                                                class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-100"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="px-6 py-14 text-center">
                                <p class="brand text-base font-bold text-gray-700">Belum ada FAQ terdaftar</p>
                                <p class="mt-1 text-sm text-gray-400">Tambahkan pertanyaan yang sering diajukan mahasiswa agar penanganan lebih efisien.</p>
                            </div>
                        @endforelse
                    </div>
                </section>

                {{-- =============================================================
                     TAB 6: BASIS PENGETAHUAN AI BIDANG (PARTIAL MANDIRI)
                     ============================================================= --}}
                @include('petugas.partials.knowledge-section')

                {{-- =============================================================
                     HALAMAN LAPORAN BIDANG (3 HALAMAN MANDIRI: PENGADUAN, AI, PENGETAHUAN)
                     ============================================================= --}}
                @include('petugas.partials.reports-section')

                {{-- =============================================================
                     TAB 7: DATA PETUGAS BIDANG (CARD DI MOBILE, TABEL DI DESKTOP)
                     ============================================================= --}}
                <section x-show="page === 'staff'" class="fade-in min-w-0 space-y-6">
                    <div>
                        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                            <div class="min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                                    Manajemen Tim
                                </p>
                                <h2 class="brand mt-1 text-2xl font-bold text-gray-900">Data Petugas</h2>
                                <p class="mt-1 text-sm text-gray-500">
                                    Daftar petugas aktif pada bidang {{ $category?->nama_kategori }}.
                                </p>
                            </div>

                            <button
                                type="button"
                                @click="openCreateStaff()"
                                class="officer-submit-btn inline-flex w-fit shrink-0 items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                </svg>
                                <span>Tambah Petugas</span>
                            </button>
                        </div>

                        {{-- Alert Success Inline Petugas --}}
                        @if (session('staff_success'))
                            <div
                                x-show="staffAlertVisible"
                                x-transition
                                role="alert"
                                class="mt-4 flex items-center gap-3 rounded-xl border border-[#c3e6d1] bg-[#e8f5ee] px-4 py-3 text-sm font-medium text-[#0f3d23]"
                            >
                                <svg class="h-5 w-5 shrink-0 text-[#1a6b3c]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                                <span class="min-w-0 flex-1">{{ session('staff_success') }}</span>
                                <button
                                    type="button"
                                    @click="staffAlertVisible = false"
                                    class="rounded-lg p-1 text-[#1a6b3c]/70 transition hover:bg-[#c3e6d1]/60 hover:text-[#0f3d23]"
                                    aria-label="Tutup pesan sukses petugas"
                                >
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        @endif
                    </div>

                    {{-- TAMPILAN MOBILE (< 768px): Kartu Petugas Rapi & Profesional --}}
                    <div class="space-y-3.5 md:hidden">
                        @forelse ($staff as $member)
                            @php
                                $memberInitials = collect(preg_split('/\s+/', trim($member->nama_petugas)))
                                    ->filter()
                                    ->take(2)
                                    ->map(fn (string $part) => strtoupper(substr($part, 0, 1)))
                                    ->implode('') ?: 'P';
                                $isSelf = (int) $member->id_petugas === (int) $user->id_petugas;
                            @endphp
                            <article class="officer-surface overflow-hidden p-4 sm:p-5">
                                {{-- Header Kartu: Avatar, Nama, Jabatan, & Penanda Akun --}}
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-[#e8f5ee] text-sm font-bold text-[#1a6b3c]">
                                            {{ $memberInitials }}
                                        </div>
                                        <div class="min-w-0">
                                            <h3 class="brand break-words text-base font-bold leading-snug text-gray-900">
                                                {{ $member->nama_petugas }}
                                            </h3>
                                            <p class="mt-0.5 truncate text-xs font-medium text-[#1a6b3c]">
                                                {{ $member->jabatan }}
                                            </p>
                                        </div>
                                    </div>

                                    @if ($isSelf)
                                        <span class="shrink-0 rounded-full bg-[#e8f5ee] px-2.5 py-1 text-[11px] font-semibold text-[#1a6b3c]">
                                            Akun Anda
                                        </span>
                                    @endif
                                </div>

                                {{-- Rincian Metadata Petugas --}}
                                <dl class="mt-4 space-y-2.5 border-t border-gray-100 pt-3.5 text-xs">
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="inline-flex shrink-0 items-center gap-1.5 text-gray-400">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
                                            </svg>
                                            <span>NIP</span>
                                        </dt>
                                        <dd class="min-w-0 truncate font-mono font-semibold text-gray-700">{{ $member->nip }}</dd>
                                    </div>

                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="inline-flex shrink-0 items-center gap-1.5 text-gray-400">
                                            <svg class="mt-0.5 h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                                            </svg>
                                            <span>Email</span>
                                        </dt>
                                        <dd class="min-w-0 break-all text-right font-medium text-gray-700">{{ $member->email }}</dd>
                                    </div>

                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="inline-flex shrink-0 items-center gap-1.5 text-gray-400">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" />
                                            </svg>
                                            <span>No. HP</span>
                                        </dt>
                                        <dd class="min-w-0 truncate font-medium text-gray-700">{{ $member->no_hp }}</dd>
                                    </div>
                                </dl>

                                {{-- Baris Aksi Mobile --}}
                                <div class="mt-4 border-t border-gray-100 pt-3.5">
                                    @if ($isSelf)
                                        <button
                                            type="button"
                                            @click="switchPage('profil')"
                                            class="flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#e8f5ee] px-4 py-2 text-xs font-semibold text-[#1a6b3c] transition hover:bg-[#c3e6d1]"
                                        >
                                            <span>Kelola Profil Saya</span>
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                            </svg>
                                        </button>
                                    @else
                                        <div class="grid grid-cols-2 gap-2.5">
                                            <button
                                                type="button"
                                                @click="openEditStaff({{ $member->id_petugas }})"
                                                class="rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                                            >
                                                Edit
                                            </button>
                                            <button
                                                type="button"
                                                @click="openDeleteStaff({{ $member->id_petugas }})"
                                                class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-600 transition hover:bg-rose-100"
                                            >
                                                Hapus
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </article>
                        @empty
                            <div class="officer-surface px-6 py-12 text-center">
                                <p class="brand text-base font-bold text-gray-700">Belum ada data petugas</p>
                                <p class="mt-1 text-sm text-gray-400">Tambahkan akun petugas baru untuk bidang layanan ini.</p>
                            </div>
                        @endforelse
                    </div>

                    {{-- TAMPILAN TABLET & DESKTOP (>= 768px): Tabel Terstruktur --}}
                    <div class="officer-surface hidden overflow-hidden md:block">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[680px] text-left text-sm">
                                <thead class="border-b border-gray-100 bg-[#f8faf9] text-[11px] font-bold uppercase tracking-[0.1em] text-gray-500">
                                    <tr>
                                        <th class="px-5 py-3.5">Petugas</th>
                                        <th class="px-5 py-3.5">NIP</th>
                                        <th class="px-5 py-3.5">Kontak</th>
                                        <th class="px-5 py-3.5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100">
                                    @forelse ($staff as $member)
                                        @php
                                            $memberInitials = collect(preg_split('/\s+/', trim($member->nama_petugas)))
                                                ->filter()
                                                ->take(2)
                                                ->map(fn (string $part) => strtoupper(substr($part, 0, 1)))
                                                ->implode('') ?: 'P';
                                            $isSelf = (int) $member->id_petugas === (int) $user->id_petugas;
                                        @endphp
                                        <tr class="transition hover:bg-[#fafcfb]">
                                            <td class="px-5 py-4">
                                                <div class="flex items-center gap-3">
                                                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#e8f5ee] text-xs font-bold text-[#1a6b3c]">
                                                        {{ $memberInitials }}
                                                    </div>
                                                    <div class="min-w-0">
                                                        <p class="font-semibold text-gray-900">{{ $member->nama_petugas }}</p>
                                                        <p class="text-xs text-gray-500">{{ $member->jabatan }}</p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-5 py-4 font-mono text-xs text-gray-600">{{ $member->nip }}</td>
                                            <td class="px-5 py-4">
                                                <p class="text-sm text-gray-700">{{ $member->email }}</p>
                                                <p class="text-xs text-gray-400">{{ $member->no_hp }}</p>
                                            </td>
                                            <td class="px-5 py-4 text-right">
                                                @if ($isSelf)
                                                    <button
                                                        type="button"
                                                        @click="switchPage('profil')"
                                                        class="inline-flex rounded-full bg-[#e8f5ee] px-2.5 py-1 text-xs font-semibold text-[#1a6b3c] transition hover:bg-[#c3e6d1]"
                                                    >
                                                        Akun Anda
                                                    </button>
                                                @else
                                                    <div class="inline-flex items-center gap-2">
                                                        <button
                                                            type="button"
                                                            @click="openEditStaff({{ $member->id_petugas }})"
                                                            class="rounded-lg border border-gray-200 bg-white px-3 py-1.5 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                                                        >
                                                            Edit
                                                        </button>
                                                        <button
                                                            type="button"
                                                            @click="openDeleteStaff({{ $member->id_petugas }})"
                                                            class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-100"
                                                        >
                                                            Hapus
                                                        </button>
                                                    </div>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="px-6 py-12 text-center text-sm text-gray-400">
                                                Belum ada data petugas pada bidang ini.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                {{-- =============================================================
                     TAB 8: PROFIL PETUGAS (LIHAT & EDIT PROFIL + GANTI PASSWORD)
                     ============================================================= --}}
                <section x-show="page === 'profil'" class="fade-in min-w-0 space-y-6">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                            Akun Petugas
                        </p>
                        <h2 class="brand mt-1 text-2xl font-bold text-gray-900">Profil Saya</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Kelola informasi pribadi dan keamanan akun petugas Anda pada bidang {{ $category?->nama_kategori }}.
                        </p>

                        {{-- Alert Success Inline Profil --}}
                        @if (session('profil_success'))
                            <div
                                x-show="profilAlertVisible"
                                x-transition
                                role="alert"
                                class="mt-4 flex items-center gap-3 rounded-xl border border-[#c3e6d1] bg-[#e8f5ee] px-4 py-3 text-sm font-medium text-[#0f3d23]"
                            >
                                <svg class="h-5 w-5 shrink-0 text-[#1a6b3c]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                                <span class="min-w-0 flex-1">{{ session('profil_success') }}</span>
                                <button
                                    type="button"
                                    @click="profilAlertVisible = false"
                                    class="rounded-lg p-1 text-[#1a6b3c]/70 transition hover:bg-[#c3e6d1]/60 hover:text-[#0f3d23]"
                                    aria-label="Tutup pesan sukses profil"
                                >
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="grid min-w-0 gap-6 lg:grid-cols-12">

                        {{-- Kolom Kiri: Kartu Ringkasan Identitas Petugas --}}
                        <div class="min-w-0 space-y-6 lg:col-span-4">
                            <div class="officer-surface overflow-hidden">
                                <div class="officer-banner h-20 w-full"></div>
                                <div class="px-6 pb-6">
                                    <div class="-mt-9 flex h-16 w-16 items-center justify-center rounded-2xl border-4 border-white bg-[#e8f5ee] text-xl font-bold text-[#1a6b3c] shadow-sm">
                                        {{ $officerInitials }}
                                    </div>
                                    <h3 class="brand mt-3.5 text-lg font-bold text-gray-900 break-anywhere">{{ $user->nama_petugas }}</h3>
                                    <p class="text-sm font-medium text-[#1a6b3c]">{{ $user->jabatan }}</p>

                                    <dl class="mt-5 space-y-3 border-t border-gray-100 pt-4 text-xs">
                                        <div class="flex items-center justify-between gap-2">
                                            <dt class="text-gray-400">NIP</dt>
                                            <dd class="font-mono font-semibold text-gray-700">{{ $user->nip }}</dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <dt class="text-gray-400">Bidang Layanan</dt>
                                            <dd class="font-semibold text-gray-700">{{ $category?->nama_kategori ?? 'Umum' }}</dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <dt class="shrink-0 text-gray-400">Email</dt>
                                            <dd class="truncate font-medium text-gray-700" title="{{ $user->email }}">{{ $user->email }}</dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <dt class="text-gray-400">No. HP</dt>
                                            <dd class="font-medium text-gray-700">{{ $user->no_hp }}</dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <dt class="text-gray-400">Terverifikasi</dt>
                                            <dd class="font-medium text-gray-700">{{ optional($user->verifikasi_email)->format('d M Y') ?? '-' }}</dd>
                                        </div>
                                    </dl>
                                </div>
                            </div>
                        </div>

                        {{-- Kolom Kanan: Form Edit Profil & Keamanan Kata Sandi --}}
                        <div class="min-w-0 space-y-6 lg:col-span-8">

                            {{-- Form Informasi Profil --}}
                            <div class="officer-surface p-5 sm:p-6">
                                <div class="border-b border-gray-100 pb-4">
                                    <h3 class="brand text-base font-bold text-gray-900">Informasi Pribadi</h3>
                                    <p class="mt-0.5 text-xs text-gray-400">
                                        Perbarui nama, jabatan, email, atau nomor kontak Anda. NIP dan bidang layanan dikelola oleh koordinator sistem.
                                    </p>
                                </div>

                                <form method="POST" action="{{ route('petugas.profile.update') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                                    @csrf
                                    @method('PATCH')

                                    <div>
                                        <label for="profil_nip" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-500">
                                            NIP
                                        </label>
                                        <input
                                            id="profil_nip"
                                            type="text"
                                            value="{{ $user->nip }}"
                                            disabled
                                            class="w-full cursor-not-allowed rounded-xl border border-gray-200 bg-gray-100 px-3.5 py-2.5 font-mono text-sm text-gray-500"
                                        >
                                    </div>

                                    <div>
                                        <label for="profil_kategori" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-500">
                                            Bidang Layanan
                                        </label>
                                        <input
                                            id="profil_kategori"
                                            type="text"
                                            value="{{ $category?->nama_kategori ?? 'Umum' }}"
                                            disabled
                                            class="w-full cursor-not-allowed rounded-xl border border-gray-200 bg-gray-100 px-3.5 py-2.5 text-sm text-gray-500"
                                        >
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label for="profil_nama" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">
                                            Nama Lengkap
                                        </label>
                                        <input
                                            id="profil_nama"
                                            type="text"
                                            name="nama_petugas"
                                            value="{{ old('nama_petugas', $user->nama_petugas) }}"
                                            required
                                            maxlength="100"
                                            class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm @error('nama_petugas') is-invalid @enderror"
                                        >
                                    </div>

                                    <div>
                                        <label for="profil_jabatan" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">
                                            Jabatan
                                        </label>
                                        <input
                                            id="profil_jabatan"
                                            type="text"
                                            name="jabatan"
                                            value="{{ old('jabatan', $user->jabatan) }}"
                                            required
                                            maxlength="50"
                                            class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm @error('jabatan') is-invalid @enderror"
                                        >
                                    </div>

                                    <div>
                                        <label for="profil_hp" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">
                                            No. HP
                                        </label>
                                        <input
                                            id="profil_hp"
                                            type="text"
                                            name="no_hp"
                                            value="{{ old('no_hp', $user->no_hp) }}"
                                            required
                                            maxlength="15"
                                            class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm @error('no_hp') is-invalid @enderror"
                                        >
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label for="profil_email" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">
                                            Email
                                        </label>
                                        <input
                                            id="profil_email"
                                            type="email"
                                            name="email"
                                            value="{{ old('email', $user->email) }}"
                                            required
                                            maxlength="100"
                                            class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm @error('email') is-invalid @enderror"
                                        >
                                    </div>

                                    <div class="flex justify-end pt-2 sm:col-span-2">
                                        <button
                                            type="submit"
                                            class="officer-submit-btn w-full rounded-xl px-5 py-2.5 text-sm font-semibold sm:w-auto"
                                        >
                                            Simpan Perubahan Profil
                                        </button>
                                    </div>
                                </form>
                            </div>

                            {{-- Form Ubah Kata Sandi --}}
                            <div class="officer-surface p-5 sm:p-6" x-data="{ showOld: false, showNew: false, showConfirm: false }">
                                <div class="border-b border-gray-100 pb-4">
                                    <h3 class="brand text-base font-bold text-gray-900">Keamanan Akun</h3>
                                    <p class="mt-0.5 text-xs text-gray-400">
                                        Gunakan kata sandi yang kuat (minimal 6 karakter) untuk melindungi akses portal petugas.
                                    </p>
                                </div>

                                <form method="POST" action="{{ route('petugas.password.change') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                                    @csrf
                                    @method('PATCH')

                                    <div class="sm:col-span-2">
                                        <label for="old_password" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">
                                            Kata Sandi Lama
                                        </label>
                                        <div class="relative">
                                            <input
                                                id="old_password"
                                                :type="showOld ? 'text' : 'password'"
                                                data-password-toggle="true"
                                                name="old_password"
                                                required
                                                autocomplete="current-password"
                                                placeholder="Masukkan kata sandi saat ini"
                                                class="officer-field w-full rounded-xl py-2.5 pl-3.5 pr-10 text-sm placeholder:text-gray-400 @error('old_password') is-invalid @enderror"
                                            >
                                            <button
                                                type="button"
                                                @click="showOld = !showOld"
                                                :aria-label="showOld ? 'Sembunyikan kata sandi lama' : 'Tampilkan kata sandi lama'"
                                                class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-gray-400 transition hover:text-[#1a6b3c]"
                                            >
                                                <svg x-show="!showOld" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6 9.75-6 9.75 6 9.75 6-3.5 6-9.75 6-9.75-6-9.75-6Z" />
                                                    <circle cx="12" cy="12" r="2.5" />
                                                </svg>
                                                <svg x-show="showOld" x-cloak class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.6 6.2A10.8 10.8 0 0 1 12 6c6.25 0 9.75 6 9.75 6a18.8 18.8 0 0 1-3.1 3.65M6.2 6.2C3.65 8.1 2.25 12 2.25 12s3.5 6 9.75 6c1.25 0 2.4-.24 3.42-.63" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>

                                    <div>
                                        <label for="new_password" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">
                                            Kata Sandi Baru
                                        </label>
                                        <div class="relative">
                                            <input
                                                id="new_password"
                                                :type="showNew ? 'text' : 'password'"
                                                data-password-toggle="true"
                                                name="new_password"
                                                required
                                                minlength="6"
                                                autocomplete="new-password"
                                                placeholder="Minimal 6 karakter"
                                                class="officer-field w-full rounded-xl py-2.5 pl-3.5 pr-10 text-sm placeholder:text-gray-400 @error('new_password') is-invalid @enderror"
                                            >
                                            <button
                                                type="button"
                                                @click="showNew = !showNew"
                                                :aria-label="showNew ? 'Sembunyikan kata sandi baru' : 'Tampilkan kata sandi baru'"
                                                class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-gray-400 transition hover:text-[#1a6b3c]"
                                            >
                                                <svg x-show="!showNew" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6 9.75-6 9.75 6 9.75 6-3.5 6-9.75 6-9.75-6-9.75-6Z" />
                                                    <circle cx="12" cy="12" r="2.5" />
                                                </svg>
                                                <svg x-show="showNew" x-cloak class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.6 6.2A10.8 10.8 0 0 1 12 6c6.25 0 9.75 6 9.75 6a18.8 18.8 0 0 1-3.1 3.65M6.2 6.2C3.65 8.1 2.25 12 2.25 12s3.5 6 9.75 6c1.25 0 2.4-.24 3.42-.63" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>

                                    <div>
                                        <label for="new_password_confirmation" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">
                                            Konfirmasi Kata Sandi Baru
                                        </label>
                                        <div class="relative">
                                            <input
                                                id="new_password_confirmation"
                                                :type="showConfirm ? 'text' : 'password'"
                                                data-password-toggle="true"
                                                name="new_password_confirmation"
                                                required
                                                minlength="6"
                                                autocomplete="new-password"
                                                placeholder="Ulangi kata sandi baru"
                                                class="officer-field w-full rounded-xl py-2.5 pl-3.5 pr-10 text-sm placeholder:text-gray-400"
                                            >
                                            <button
                                                type="button"
                                                @click="showConfirm = !showConfirm"
                                                :aria-label="showConfirm ? 'Sembunyikan konfirmasi kata sandi' : 'Tampilkan konfirmasi kata sandi'"
                                                class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-gray-400 transition hover:text-[#1a6b3c]"
                                            >
                                                <svg x-show="!showConfirm" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6 9.75-6 9.75 6 9.75 6-3.5 6-9.75 6-9.75-6-9.75-6Z" />
                                                    <circle cx="12" cy="12" r="2.5" />
                                                </svg>
                                                <svg x-show="showConfirm" x-cloak class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.6 6.2A10.8 10.8 0 0 1 12 6c6.25 0 9.75 6 9.75 6a18.8 18.8 0 0 1-3.1 3.65M6.2 6.2C3.65 8.1 2.25 12 2.25 12s3.5 6 9.75 6c1.25 0 2.4-.24 3.42-.63" />
                                                </svg>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="flex justify-end pt-2 sm:col-span-2">
                                        <button
                                            type="submit"
                                            class="w-full rounded-xl border border-[#1a6b3c] bg-white px-5 py-2.5 text-sm font-semibold text-[#1a6b3c] transition hover:bg-[#e8f5ee] sm:w-auto"
                                        >
                                            Perbarui Kata Sandi
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </section>
            </main>
        </div>
    </div>

    {{-- =========================================================================
         MODAL 1: TAMBAH / EDIT FAQ
         ========================================================================= --}}
    <div
        x-show="faqModalOpen"
        x-transition.opacity
        x-cloak
        @keydown.escape.window="faqModalOpen = false"
        class="fixed inset-0 z-[90] flex items-center justify-center bg-[#0f2419]/55 p-4 backdrop-blur-[1px]"
    >
        <div
            @click.outside="faqModalOpen = false"
            class="w-full max-w-lg overflow-hidden rounded-2xl bg-white shadow-2xl"
        >
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                <h3 class="brand text-lg font-bold text-gray-900" x-text="faqEditMode ? 'Edit FAQ' : 'Tambah FAQ Baru'"></h3>
                <button
                    type="button"
                    @click="faqModalOpen = false"
                    class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                    aria-label="Tutup modal FAQ"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" :action="faqAction" class="space-y-4 p-6">
                @csrf
                <input type="hidden" name="_method" :value="faqEditMode ? 'PUT' : 'POST'">

                <div>
                    <label for="faq_pertanyaan" class="mb-1.5 block text-sm font-semibold text-gray-700">Pertanyaan</label>
                    <input
                        id="faq_pertanyaan"
                        type="text"
                        name="pertanyaan"
                        x-model="faqForm.pertanyaan"
                        required
                        maxlength="255"
                        placeholder="Contoh: Berapa lama waktu verifikasi pengaduan?"
                        class="officer-field w-full rounded-xl px-4 py-2.5 text-sm placeholder:text-gray-400"
                    >
                </div>

                <div>
                    <label for="faq_jawaban" class="mb-1.5 block text-sm font-semibold text-gray-700">Jawaban</label>
                    <textarea
                        id="faq_jawaban"
                        name="jawaban"
                        x-model="faqForm.jawaban"
                        rows="5"
                        required
                        placeholder="Tuliskan penjelasan yang ringkas, jelas, dan resmi bagi mahasiswa..."
                        class="officer-field w-full resize-none rounded-xl px-4 py-2.5 text-sm placeholder:text-gray-400"
                    ></textarea>
                </div>

                <div class="flex justify-end gap-2.5 pt-2">
                    <button
                        type="button"
                        @click="faqModalOpen = false"
                        class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="officer-submit-btn rounded-xl px-5 py-2.5 text-sm font-semibold"
                        x-text="faqEditMode ? 'Simpan Perubahan' : 'Simpan FAQ'"
                    ></button>
                </div>
            </form>
        </div>
    </div>

    {{-- =========================================================================
         MODAL 2: TAMBAH / EDIT PETUGAS
         ========================================================================= --}}
    <div
        x-show="staffModalOpen"
        x-transition.opacity
        x-cloak
        @keydown.escape.window="staffModalOpen = false"
        class="fixed inset-0 z-[90] flex items-center justify-center bg-[#0f2419]/55 p-4 backdrop-blur-[1px]"
    >
        <div
            @click.outside="staffModalOpen = false"
            class="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl bg-white shadow-2xl"
        >
            <div class="flex items-center justify-between border-b border-gray-100 px-6 py-4">
                <div>
                    <h3 class="brand text-lg font-bold text-gray-900" x-text="staffEditMode ? 'Edit Data Petugas' : 'Tambah Petugas Baru'"></h3>
                    <p class="text-xs text-gray-400">Bidang {{ $category?->nama_kategori }}</p>
                </div>
                <button
                    type="button"
                    @click="staffModalOpen = false"
                    class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                    aria-label="Tutup modal petugas"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form method="POST" :action="staffAction" class="grid gap-4 p-6 sm:grid-cols-2">
                @csrf
                <input type="hidden" name="_method" :value="staffEditMode ? 'PUT' : 'POST'">

                <div>
                    <label for="staff_nip" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">NIP</label>
                    <input
                        id="staff_nip"
                        type="text"
                        name="nip"
                        x-model="staffForm.nip"
                        required
                        maxlength="18"
                        placeholder="Nomor Induk Pegawai"
                        class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm placeholder:text-gray-400"
                    >
                </div>

                <div>
                    <label for="staff_nama" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">Nama Lengkap</label>
                    <input
                        id="staff_nama"
                        type="text"
                        name="nama_petugas"
                        x-model="staffForm.nama_petugas"
                        required
                        maxlength="100"
                        placeholder="Nama petugas"
                        class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm placeholder:text-gray-400"
                    >
                </div>

                <div>
                    <label for="staff_jabatan" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">Jabatan</label>
                    <input
                        id="staff_jabatan"
                        type="text"
                        name="jabatan"
                        x-model="staffForm.jabatan"
                        required
                        maxlength="50"
                        placeholder="Contoh: Petugas Akademik"
                        class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm placeholder:text-gray-400"
                    >
                </div>

                <div>
                    <label for="staff_hp" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">No. HP</label>
                    <input
                        id="staff_hp"
                        type="text"
                        name="no_hp"
                        x-model="staffForm.no_hp"
                        required
                        maxlength="15"
                        placeholder="08xxxxxxxxxx"
                        class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm placeholder:text-gray-400"
                    >
                </div>

                <div>
                    <label for="staff_email" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">Email</label>
                    <input
                        id="staff_email"
                        type="email"
                        name="email"
                        x-model="staffForm.email"
                        required
                        maxlength="100"
                        placeholder="nama@uinsu.ac.id"
                        class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm placeholder:text-gray-400"
                    >
                </div>

                <div>
                    <label for="staff_password" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">
                        <span x-text="staffEditMode ? 'Kata Sandi Baru (Opsional)' : 'Kata Sandi'"></span>
                    </label>
                    <div class="relative">
                        <input
                            id="staff_password"
                            :type="staffShowPassword ? 'text' : 'password'"
                            data-password-toggle="true"
                            name="password"
                            x-model="staffForm.password"
                            :required="!staffEditMode"
                            minlength="6"
                            autocomplete="new-password"
                            :placeholder="staffEditMode ? 'Kosongkan jika tetap' : 'Minimal 6 karakter'"
                            class="officer-field w-full rounded-xl py-2.5 pl-3.5 pr-10 text-sm placeholder:text-gray-400"
                        >
                        <button
                            type="button"
                            @click="staffShowPassword = !staffShowPassword"
                            :aria-label="staffShowPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                            class="absolute inset-y-0 right-0 flex w-10 items-center justify-center text-gray-400 transition hover:text-[#1a6b3c]"
                        >
                            <svg x-show="!staffShowPassword" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6 9.75-6 9.75 6 9.75 6-3.5 6-9.75 6-9.75-6-9.75-6Z" />
                                <circle cx="12" cy="12" r="2.5" />
                            </svg>
                            <svg x-show="staffShowPassword" x-cloak class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.6 6.2A10.8 10.8 0 0 1 12 6c6.25 0 9.75 6 9.75 6a18.8 18.8 0 0 1-3.1 3.65M6.2 6.2C3.65 8.1 2.25 12 2.25 12s3.5 6 9.75 6c1.25 0 2.4-.24 3.42-.63" />
                            </svg>
                        </button>
                    </div>
                </div>

                <div class="flex justify-end gap-2.5 pt-2 sm:col-span-2">
                    <button
                        type="button"
                        @click="staffModalOpen = false"
                        class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="officer-submit-btn rounded-xl px-5 py-2.5 text-sm font-semibold"
                        x-text="staffEditMode ? 'Simpan Perubahan' : 'Simpan Petugas'"
                    ></button>
                </div>
            </form>
        </div>
    </div>

    {{-- =========================================================================
         MODAL 3: KONFIRMASI HAPUS (FAQ & PETUGAS)
         ========================================================================= --}}
    <div
        x-show="deleteModal"
        x-transition.opacity
        x-cloak
        @keydown.escape.window="deleteModal = null"
        class="fixed inset-0 z-[95] flex items-center justify-center bg-[#0f2419]/55 p-4 backdrop-blur-[1px]"
    >
        <div
            @click.outside="deleteModal = null"
            class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"
        >
            <h3 class="brand text-lg font-bold text-gray-900" x-text="deleteModal?.title"></h3>
            <p class="mt-2 text-sm text-gray-500">
                Data berikut akan dihapus secara permanen dan tidak dapat dikembalikan:
            </p>
            <div class="mt-4 rounded-xl border border-rose-100 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-900 break-words" x-text="deleteModal?.label"></div>

            <form method="POST" :action="deleteModal ? deleteModal.action : '#'" class="mt-6 flex justify-end gap-2.5">
                @csrf
                @method('DELETE')
                <button
                    type="button"
                    @click="deleteModal = null"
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
</div>

{{-- Chart.js v4 untuk visualisasi analitik real-time --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>

<script>
    let officerTrendChart = null;
    let officerStatusChart = null;
    let officerPollTimer = null;
    let officerResizeTimer = null;

    function petugasDashboard() {
        const faqMap = @js($faqPayloadMap);
        const staffMap = @js($staffPayloadMap);
        const initialAnalytics = @js($initialAnalytics);
        const analyticsEndpoint = @js($analyticsEndpoint);
        const dashboardBaseUrl = @js($dashboardBaseUrl);
        const faqStoreUrl = @js($faqStoreUrl);
        const staffStoreUrl = @js($staffStoreUrl);

        return {
            page: @js($initialPage),
            hasActiveFilters: @js($hasActiveFilters),
            mobileNavOpen: false,

            // Alert Inline
            faqAlertVisible: true,
            staffAlertVisible: true,
            profilAlertVisible: true,

            // State Analitik Real-Time
            analytics: initialAnalytics,
            chartRange: initialAnalytics.range || '6m',
            analyticsLoading: false,

            // State Modal FAQ
            faqModalOpen: false,
            faqEditMode: false,
            faqAction: faqStoreUrl,
            faqForm: { pertanyaan: '', jawaban: '' },

            // State Modal Petugas
            staffModalOpen: false,
            staffEditMode: false,
            staffShowPassword: false,
            staffAction: staffStoreUrl,
            staffForm: { nip: '', nama_petugas: '', jabatan: '', no_hp: '', email: '', password: '' },

            // State Modal Hapus
            deleteModal: null,

            pageLabel() {
                const labels = {
                    dashboard: 'Ringkasan',
                    pending: 'Pengaduan Pending',
                    diproses: 'Pengaduan Diproses',
                    selesai: 'Pengaduan Selesai',
                    'laporan-pengaduan': 'Rekap Pengaduan',
                    'laporan-ai': 'Laporan Konsultasi AI',
                    'laporan-pengetahuan': 'Audit Pengetahuan',
                    faq: 'Kelola FAQ',
                    pengetahuan: 'Basis Pengetahuan AI',
                    staff: 'Data Petugas',
                    profil: 'Profil Saya',
                };
                return labels[this.page] || 'Ringkasan';
            },

            switchPage(target) {
                this.mobileNavOpen = false;
                if (this.page === target) return;

                const nextUrl = target === 'dashboard'
                    ? dashboardBaseUrl
                    : dashboardBaseUrl + '?page=' + encodeURIComponent(target);

                if (this.hasActiveFilters) {
                    window.location.href = nextUrl;
                    return;
                }

                this.page = target;
                window.history.replaceState({}, '', nextUrl);
            },

            openCreateFaq() {
                this.faqEditMode = false;
                this.faqAction = faqStoreUrl;
                this.faqForm = { pertanyaan: '', jawaban: '' };
                this.faqModalOpen = true;
            },

            openEditFaq(id) {
                const item = faqMap[id];
                if (!item) return;
                this.faqEditMode = true;
                this.faqAction = item.update_url;
                this.faqForm = { pertanyaan: item.pertanyaan, jawaban: item.jawaban };
                this.faqModalOpen = true;
            },

            openDeleteFaq(id) {
                const item = faqMap[id];
                if (!item) return;
                this.deleteModal = {
                    title: 'Hapus FAQ?',
                    label: item.pertanyaan,
                    action: item.delete_url,
                };
            },

            openCreateStaff() {
                this.staffEditMode = false;
                this.staffShowPassword = false;
                this.staffAction = staffStoreUrl;
                this.staffForm = { nip: '', nama_petugas: '', jabatan: '', no_hp: '', email: '', password: '' };
                this.staffModalOpen = true;
            },

            openEditStaff(id) {
                const member = staffMap[id];
                if (!member) return;
                this.staffEditMode = true;
                this.staffShowPassword = false;
                this.staffAction = member.update_url;
                this.staffForm = {
                    nip: member.nip,
                    nama_petugas: member.nama_petugas,
                    jabatan: member.jabatan,
                    no_hp: member.no_hp,
                    email: member.email,
                    password: '',
                };
                this.staffModalOpen = true;
            },

            openDeleteStaff(id) {
                const member = staffMap[id];
                if (!member) return;
                this.deleteModal = {
                    title: 'Hapus Data Petugas?',
                    label: member.nama_petugas + ' (NIP ' + member.nip + ')',
                    action: member.delete_url,
                };
            },

            setChartRange(range) {
                if (this.chartRange === range) return;
                this.chartRange = range;
                this.fetchAnalytics();
            },

            async fetchAnalytics() {
                if (this.analyticsLoading) return;
                this.analyticsLoading = true;
                try {
                    const url = analyticsEndpoint + '?range=' + encodeURIComponent(this.chartRange);
                    const response = await fetch(url, {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    if (!response.ok) return;
                    const payload = await response.json();
                    this.analytics = payload;
                    this.syncCharts();
                } catch (error) {
                    // Abaikan sementara jika koneksi lokal terputus
                } finally {
                    this.analyticsLoading = false;
                }
            },

            applyResponsiveChartOptions() {
                if (!officerTrendChart) return;
                const isCompact = window.innerWidth < 640;
                const xTicks = officerTrendChart.options.scales.x.ticks;
                const yTicks = officerTrendChart.options.scales.y.ticks;

                xTicks.maxTicksLimit = isCompact ? 4 : 8;
                xTicks.font = { size: isCompact ? 10 : 11, family: 'Plus Jakarta Sans, sans-serif' };
                yTicks.maxTicksLimit = isCompact ? 5 : 6;
                yTicks.font = { size: isCompact ? 10 : 11, family: 'Plus Jakarta Sans, sans-serif' };
            },

            resizeCharts() {
                if (this.page !== 'dashboard') return;
                this.applyResponsiveChartOptions();
                if (officerTrendChart) {
                    officerTrendChart.resize();
                    officerTrendChart.update('none');
                }
                if (officerStatusChart) {
                    officerStatusChart.resize();
                    officerStatusChart.update('none');
                }
            },

            ensureChartsRendered() {
                if (typeof window.Chart === 'undefined') return;
                if (this.page !== 'dashboard') return;

                const trendEl = this.$refs.trendCanvas;
                const statusEl = this.$refs.statusCanvas;
                if (!trendEl || !statusEl) return;

                const isCompact = window.innerWidth < 640;

                if (!officerTrendChart) {
                    const ctx = trendEl.getContext('2d');
                    const greenGradient = ctx.createLinearGradient(0, 0, 0, 260);
                    greenGradient.addColorStop(0, 'rgba(26, 107, 60, 0.18)');
                    greenGradient.addColorStop(1, 'rgba(26, 107, 60, 0.0)');

                    const slateGradient = ctx.createLinearGradient(0, 0, 0, 260);
                    slateGradient.addColorStop(0, 'rgba(71, 85, 105, 0.10)');
                    slateGradient.addColorStop(1, 'rgba(71, 85, 105, 0.0)');

                    officerTrendChart = new window.Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: this.analytics.trend.labels,
                            datasets: [
                                {
                                    label: 'Laporan Masuk',
                                    data: this.analytics.trend.incoming,
                                    borderColor: '#475569',
                                    backgroundColor: slateGradient,
                                    borderWidth: 2,
                                    borderDash: [5, 4],
                                    fill: true,
                                    tension: 0.35,
                                    pointRadius: 2.5,
                                    pointHoverRadius: 5,
                                    pointBackgroundColor: '#ffffff',
                                    pointBorderColor: '#475569',
                                    pointBorderWidth: 2,
                                },
                                {
                                    label: 'Berstatus Selesai',
                                    data: this.analytics.trend.resolved,
                                    borderColor: '#1a6b3c',
                                    backgroundColor: greenGradient,
                                    borderWidth: 2.5,
                                    fill: true,
                                    tension: 0.35,
                                    pointRadius: 3,
                                    pointHoverRadius: 6,
                                    pointBackgroundColor: '#1a6b3c',
                                    pointBorderColor: '#ffffff',
                                    pointBorderWidth: 2,
                                },
                            ],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            layout: {
                                padding: { top: 6, right: 6, bottom: 0, left: 0 },
                            },
                            interaction: {
                                mode: 'index',
                                intersect: false,
                            },
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    backgroundColor: '#0f2419',
                                    titleColor: '#e8f5ee',
                                    bodyColor: '#ffffff',
                                    padding: 10,
                                    cornerRadius: 10,
                                    displayColors: true,
                                    boxPadding: 4,
                                },
                            },
                            scales: {
                                x: {
                                    grid: { display: false },
                                    border: { display: false },
                                    ticks: {
                                        color: '#6b7280',
                                        font: { size: isCompact ? 10 : 11, family: 'Plus Jakarta Sans, sans-serif' },
                                        maxRotation: 0,
                                        minRotation: 0,
                                        autoSkip: true,
                                        maxTicksLimit: isCompact ? 4 : 8,
                                        padding: 6,
                                    },
                                },
                                y: {
                                    beginAtZero: true,
                                    suggestedMax: 4,
                                    border: { display: false },
                                    grid: {
                                        color: 'rgba(209, 219, 213, 0.55)',
                                        drawTicks: false,
                                    },
                                    ticks: {
                                        precision: 0,
                                        maxTicksLimit: isCompact ? 5 : 6,
                                        color: '#9ca3af',
                                        padding: 8,
                                        font: { size: isCompact ? 10 : 11, family: 'Plus Jakarta Sans, sans-serif' },
                                    },
                                },
                            },
                        },
                    });
                }

                if (!officerStatusChart) {
                    const stats = this.analytics.stats;
                    const hasData = stats.total > 0;
                    const values = hasData
                        ? [stats.pending, stats.diproses, stats.selesai, stats.tidak_valid]
                        : [1];
                    const colors = hasData
                        ? ['#f59e0b', '#2563eb', '#1a6b3c', '#e11d48']
                        : ['#e5e7eb'];

                    officerStatusChart = new window.Chart(statusEl.getContext('2d'), {
                        type: 'doughnut',
                        data: {
                            labels: hasData
                                ? ['Pending', 'Diproses', 'Selesai', 'Tidak Valid']
                                : ['Belum Ada Data'],
                            datasets: [
                                {
                                    data: values,
                                    backgroundColor: colors,
                                    borderWidth: 2,
                                    borderColor: '#ffffff',
                                    hoverOffset: hasData ? 4 : 0,
                                },
                            ],
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            cutout: '74%',
                            plugins: {
                                legend: { display: false },
                                tooltip: {
                                    enabled: hasData,
                                    backgroundColor: '#0f2419',
                                    titleColor: '#e8f5ee',
                                    bodyColor: '#ffffff',
                                    padding: 10,
                                    cornerRadius: 10,
                                },
                            },
                        },
                    });
                }

                this.syncCharts();
            },

            syncCharts() {
                if (officerTrendChart) {
                    this.applyResponsiveChartOptions();
                    officerTrendChart.data.labels = this.analytics.trend.labels;
                    officerTrendChart.data.datasets[0].data = this.analytics.trend.incoming;
                    officerTrendChart.data.datasets[1].data = this.analytics.trend.resolved;
                    officerTrendChart.update('none');
                }

                if (officerStatusChart) {
                    const stats = this.analytics.stats;
                    const hasData = stats.total > 0;
                    officerStatusChart.data.labels = hasData
                        ? ['Pending', 'Diproses', 'Selesai', 'Tidak Valid']
                        : ['Belum Ada Data'];
                    officerStatusChart.data.datasets[0].data = hasData
                        ? [stats.pending, stats.diproses, stats.selesai, stats.tidak_valid]
                        : [1];
                    officerStatusChart.data.datasets[0].backgroundColor = hasData
                        ? ['#f59e0b', '#2563eb', '#1a6b3c', '#e11d48']
                        : ['#e5e7eb'];
                    officerStatusChart.options.plugins.tooltip.enabled = hasData;
                    officerStatusChart.update('none');
                }
            },

            startRealtimePolling() {
                if (officerPollTimer) clearInterval(officerPollTimer);
                officerPollTimer = setInterval(() => {
                    if (document.visibilityState === 'visible' && this.page === 'dashboard') {
                        this.fetchAnalytics();
                    }
                }, 15000);
            },

            init() {
                window.addEventListener('resize', () => {
                    if (window.innerWidth >= 1024) {
                        this.mobileNavOpen = false;
                    }
                    clearTimeout(officerResizeTimer);
                    officerResizeTimer = setTimeout(() => {
                        this.resizeCharts();
                    }, 120);
                });

                this.$watch('page', (value) => {
                    window.dispatchEvent(new CustomEvent('silapma:petugas-page-changed', {
                        detail: { page: value },
                    }));

                    if (value === 'dashboard') {
                        this.$nextTick(() => {
                            requestAnimationFrame(() => {
                                this.ensureChartsRendered();
                                this.resizeCharts();
                                this.fetchAnalytics();
                            });
                        });
                    }
                });

                this.$nextTick(() => {
                    requestAnimationFrame(() => {
                        this.ensureChartsRendered();
                        this.resizeCharts();
                        this.startRealtimePolling();

                        window.dispatchEvent(new CustomEvent('silapma:petugas-page-changed', {
                            detail: { page: this.page },
                        }));
                    });
                });
            },
        };
    }
</script>
@endsection