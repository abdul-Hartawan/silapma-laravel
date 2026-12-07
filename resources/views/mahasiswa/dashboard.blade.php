@extends('layouts.app', ['title' => 'Dashboard Mahasiswa — SILAPMA'])

@section('content')
@php
    $validPages = ['dashboard', 'riwayat', 'asisten', 'faq', 'profil'];
    $hasComplaintErrors = $errors->hasAny(['judul_pengaduan', 'id_kategori', 'isi_pengaduan', 'file_bukti']);
    $hasProfileErrors = $errors->hasAny(['no_hp', 'kelas', 'alamat', 'old_password', 'new_password', 'new_password_confirmation']);

    $initialPage = request('page', 'dashboard');
    if (session()->has('profil_success') || $hasProfileErrors) {
        $initialPage = 'profil';
    } elseif (session()->has('success_message')) {
        $initialPage = 'riwayat';
    } elseif (!in_array($initialPage, $validPages, true)) {
        $initialPage = 'dashboard';
    }

    $clampedActive = min(3, max(0, (int) $activeCount));
    $remainingQuota = max(0, 3 - $clampedActive);
    $ringCircumference = 213.63; // 2 * pi * 34
    $ringDashOffset = round($ringCircumference * (1 - ($clampedActive / 3)), 2);

    $displayFirstName = collect(preg_split('/\s+/', trim($user->nama_mhs)))
        ->filter()
        ->take(2)
        ->implode(' ') ?: $user->nama_mhs;

    // Preservasi state form & mode Edit jika validasi gagal
    $oldEditingId = $hasComplaintErrors && filled(old('editing_id')) ? (int) old('editing_id') : null;
    $initialForm = $hasComplaintErrors
        ? [
            'judul' => (string) old('judul_pengaduan', ''),
            'id_kategori' => (string) old('id_kategori', ''),
            'isi' => (string) old('isi_pengaduan', ''),
        ]
        : ['judul' => '', 'id_kategori' => '', 'isi' => ''];

    $dashboardBaseUrl = route('mahasiswa.dashboard');
    $storeUrl = route('mahasiswa.pengaduan.store');
    $pengaduanBaseUrl = url('/mahasiswa/pengaduan');
    $aiChatUrl = route('mahasiswa.ai.chat');
    $aiSessionBaseUrl = url('/mahasiswa/asisten-ai/sessions');
@endphp

<div
    x-data="studentDashboard()"
    x-init="init()"
    x-cloak
    class="min-h-screen overflow-x-clip bg-[#f3f7f4] text-gray-800"
>
    <div class="flex min-h-screen min-w-0">

        {{-- Backdrop Drawer Mobile --}}
        <div
            x-show="mobileNavOpen"
            x-transition.opacity
            @click="mobileNavOpen = false"
            class="fixed inset-0 z-40 bg-[#0f291a]/45 backdrop-blur-[2px] lg:hidden"
        ></div>

        {{-- =====================================================================
             SIDEBAR MODERN MAHASISWA (Desktop Sticky + Mobile Slide Drawer)
             ===================================================================== --}}
        <aside
            :class="mobileNavOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 flex w-[264px] shrink-0 flex-col border-r border-[#dfeae3] bg-white transition-transform duration-300 ease-out lg:sticky lg:top-0 lg:z-auto lg:h-screen"
        >
            {{-- Brand SILAPMA --}}
            <div class="flex items-center justify-between border-b border-[#eef4f0] px-5 py-5">
                <button
                    type="button"
                    @click="switchPage('dashboard')"
                    class="flex min-w-0 items-center gap-3 text-left"
                >
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#1a6b3c] to-[#2d8a52] text-white shadow-sm">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="brand block truncate text-base font-bold tracking-wide text-[#0f291a]">SILAPMA</span>
                        <span class="block truncate text-[10px] font-semibold uppercase tracking-[0.15em] text-[#1a6b3c]">
                            Sistem Informasi UINSU
                        </span>
                    </span>
                </button>

                <button
                    type="button"
                    @click="mobileNavOpen = false"
                    class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700 lg:hidden"
                    aria-label="Tutup menu"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Tombol Aksi Utama di Sidebar --}}
            <div class="px-4 pt-5">
                <button
                    type="button"
                    @click="mobileNavOpen = false; openCreateComplaint()"
                    class="mhs-cta-btn flex w-full items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    <span>Buat Pengaduan</span>
                </button>
            </div>

            {{-- Menu Navigasi Sidebar --}}
            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-5" aria-label="Navigasi Dashboard Mahasiswa">
                <p class="px-3.5 pb-1.5 text-[10px] font-bold uppercase tracking-[0.16em] text-gray-400">
                    Menu Utama
                </p>

                <button
                    type="button"
                    @click="switchPage('dashboard')"
                    :class="page === 'dashboard' ? 'is-active' : ''"
                    class="mhs-sidebar-item flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm"
                >
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6A2.25 2.25 0 0 1 6 3.75h2.25A2.25 2.25 0 0 1 10.5 6v2.25a2.25 2.25 0 0 1-2.25 2.25H6a2.25 2.25 0 0 1-2.25-2.25V6ZM3.75 15.75A2.25 2.25 0 0 1 6 13.5h2.25a2.25 2.25 0 0 1 2.25 2.25V18a2.25 2.25 0 0 1-2.25 2.25H6A2.25 2.25 0 0 1 3.75 18v-2.25ZM13.5 6a2.25 2.25 0 0 1 2.25-2.25H18A2.25 2.25 0 0 1 20.25 6v2.25A2.25 2.25 0 0 1 18 10.5h-2.25a2.25 2.25 0 0 1-2.25-2.25V6ZM13.5 15.75a2.25 2.25 0 0 1 2.25-2.25H18a2.25 2.25 0 0 1 2.25 2.25V18A2.25 2.25 0 0 1 18 20.25h-2.25A2.25 2.25 0 0 1 13.5 18v-2.25Z" />
                    </svg>
                    <span class="flex-1 truncate">Dashboard</span>
                </button>

                <button
                    type="button"
                    @click="switchPage('riwayat')"
                    :class="page === 'riwayat' ? 'is-active' : ''"
                    class="mhs-sidebar-item flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm"
                >
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25Z" />
                    </svg>
                    <span class="flex-1 truncate">Riwayat Pengaduan</span>
                    <span class="rounded-full {{ $clampedActive >= 3 ? 'bg-amber-100 text-amber-800' : 'bg-[#e8f5ee] text-[#1a6b3c]' }} px-2 py-0.5 text-[11px] font-bold">
                        {{ $complaints->count() }}
                    </span>
                </button>

                <button
                    type="button"
                    @click="switchPage('asisten')"
                    :class="page === 'asisten' ? 'is-active' : ''"
                    class="mhs-sidebar-item flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm"
                >
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z" />
                    </svg>
                    <span class="flex-1 truncate">Asisten AI</span>
                    <span class="rounded-full bg-[#e8f5ee] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-[#1a6b3c]">
                        AI
                    </span>
                </button>

                <button
                    type="button"
                    @click="switchPage('faq')"
                    :class="page === 'faq' ? 'is-active' : ''"
                    class="mhs-sidebar-item flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm"
                >
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                    </svg>
                    <span class="flex-1 truncate">FAQ &amp; Bantuan</span>
                    <span class="text-xs text-gray-400">{{ $faqs->count() }}</span>
                </button>

                <button
                    type="button"
                    @click="switchPage('profil')"
                    :class="page === 'profil' ? 'is-active' : ''"
                    class="mhs-sidebar-item flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm"
                >
                    <svg class="h-[18px] w-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.982 18.725A7.488 7.488 0 0 0 12 15.75a7.488 7.488 0 0 0-5.982 2.975m11.963 0a9 9 0 1 0-11.963 0m11.963 0A8.966 8.966 0 0 1 12 21a8.966 8.966 0 0 1-5.982-2.275M15 9.75a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    <span class="flex-1 truncate">Profil Saya</span>
                </button>
            </nav>

            {{-- Mini Widget Kuota di Sidebar --}}
            <div class="px-4 pb-3">
                <div class="rounded-2xl border {{ $clampedActive >= 3 ? 'border-amber-200 bg-amber-50/75' : 'border-[#d8eadf] bg-[#f4faf6]' }} p-3.5">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-semibold {{ $clampedActive >= 3 ? 'text-amber-900' : 'text-[#0f3d23]' }}">Kuota Aktif</span>
                        <span class="brand font-bold {{ $clampedActive >= 3 ? 'text-amber-700' : 'text-[#1a6b3c]' }}">{{ $clampedActive }}/3</span>
                    </div>
                    <div class="mt-2 grid grid-cols-3 gap-1.5" aria-hidden="true">
                        @for ($slot = 1; $slot <= 3; $slot++)
                            <span class="h-1.5 rounded-full {{ $slot <= $clampedActive ? ($clampedActive >= 3 ? 'bg-amber-500' : 'bg-[#1a6b3c]') : 'bg-white/90 ring-1 ring-[#d8eadf]' }}"></span>
                        @endfor
                    </div>
                    <p class="mt-2 text-[11px] leading-snug {{ $clampedActive >= 3 ? 'text-amber-800/90' : 'text-[#526259]' }}">
                        @if ($clampedActive >= 3)
                            Tunggu salah satu selesai.
                        @else
                            Tersisa {{ $remainingQuota }} slot pengaduan aktif.
                        @endif
                    </p>
                </div>
            </div>

            {{-- Ringkasan Akun & Logout --}}
            <div class="border-t border-[#eef4f0] p-4">
                <button
                    type="button"
                    @click="switchPage('profil')"
                    class="mb-2.5 flex w-full items-center gap-3 rounded-xl p-1.5 text-left transition hover:bg-[#f3f8f5]"
                >
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#e8f5ee] text-xs font-bold text-[#1a6b3c] ring-1 ring-[#c3e6d1]">
                        {{ $initials }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-[#0f291a]">{{ $displayFirstName }}</span>
                        <span class="block truncate font-mono text-[11px] text-gray-400">{{ $user->nim }}</span>
                    </span>
                </button>

                <form method="POST" action="{{ route('mahasiswa.logout') }}">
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
             AREA KERJA UTAMA (TOPBAR KONTEKSTUAL + KONTEN)
             ===================================================================== --}}
        <div class="flex min-w-0 flex-1 flex-col">

            {{-- Topbar Workspace --}}
            <header class="sticky top-0 z-30 border-b border-[#dfeae3] bg-white/90 backdrop-blur-md">
                <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-10">
                    <div class="flex min-w-0 items-center gap-3">
                        <button
                            type="button"
                            @click="mobileNavOpen = true"
                            class="shrink-0 rounded-xl border border-[#dfeae3] bg-white p-2 text-gray-600 transition hover:bg-[#f3f7f4] lg:hidden"
                            aria-label="Buka menu navigasi"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>

                        <div class="min-w-0">
                            <div class="flex items-center gap-2 text-xs text-gray-400">
                                <span class="hidden font-medium text-[#1a6b3c] sm:inline">Portal Mahasiswa</span>
                                <span class="hidden sm:inline">/</span>
                                <span class="brand truncate text-sm font-bold text-[#0f291a] sm:text-base" x-text="pageLabel()"></span>
                            </div>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center gap-2.5 sm:gap-3">
                        <span class="hidden items-center gap-1.5 rounded-full border border-[#d8eadf] bg-[#f4faf6] px-3 py-1 text-xs font-medium text-[#1a6b3c] sm:inline-flex">
                            <span class="h-1.5 w-1.5 rounded-full bg-[#2d8a52]"></span>
                            Sem. {{ $user->semester }} &middot; {{ $user->kelas }}
                        </span>

                        <button
                            type="button"
                            @click="openCreateComplaint()"
                            class="mhs-cta-btn inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-semibold lg:hidden"
                        >
                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span>Lapor</span>
                        </button>

                        <button
                            type="button"
                            @click="switchPage('profil')"
                            class="hidden items-center gap-2 rounded-full border border-[#dfeae3] bg-white py-1 pl-1.5 pr-3 text-xs font-semibold text-[#0f291a] transition hover:border-[#1a6b3c]/35 hover:bg-[#f4faf6] lg:inline-flex"
                        >
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-[#e8f5ee] text-[11px] font-bold text-[#1a6b3c]">
                                {{ $initials }}
                            </span>
                            <span class="max-w-[140px] truncate">{{ $displayFirstName }}</span>
                        </button>
                    </div>
                </div>
            </header>

            <main class="mx-auto w-full max-w-6xl min-w-0 flex-1 px-4 py-6 sm:px-6 lg:px-10 lg:py-8">

                {{-- =============================================================
                     TAB 1: DASHBOARD UTAMA MAHASISWA (BENTO FRESH LAYOUT)
                     ============================================================= --}}
                <section x-show="page === 'dashboard'" class="fade-in min-w-0 space-y-6">

                    {{-- BARIS 1: BENTO HERO (8 KOLOM) + BENTO KUOTA RING (4 KOLOM) --}}
                    <div class="grid min-w-0 gap-5 lg:grid-cols-12">

                        {{-- Kiri: Kartu Sambutan Fresh Botanical Emerald --}}
                        <div class="mhs-hero-card relative flex min-w-0 flex-col justify-between overflow-hidden rounded-[20px] p-6 text-white sm:p-8 lg:col-span-8">
                            <div class="pointer-events-none absolute -right-12 -top-12 h-48 w-48 rounded-full bg-[#4ade80]/15 blur-2xl"></div>

                            <div class="relative z-10">
                                <span class="inline-flex items-center gap-2 rounded-full border border-white/20 bg-white/10 px-3 py-1 text-[11px] font-semibold tracking-wide text-[#e8f5ee] backdrop-blur-xs">
                                    <svg class="h-3.5 w-3.5 text-[#a7f3d0]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                                    </svg>
                                    Layanan Anonim &amp; Terproteksi
                                </span>

                                <h1 class="brand mt-4 break-words text-2xl font-bold leading-tight tracking-tight text-white sm:text-3xl">
                                    Halo, {{ $displayFirstName }}
                                </h1>

                                <p class="mt-2.5 max-w-lg text-sm leading-relaxed text-[#e8f5ee]/90">
                                    Sampaikan kendala akademik, keuangan, maupun sarana prasarana dengan mudah. Gunakan Asisten AI untuk konsultasi cepat atau ajukan pengaduan resmi ke petugas bidang.
                                </p>
                            </div>

                            <div class="relative z-10 mt-6 flex flex-wrap items-center gap-3">
                                <button
                                    type="button"
                                    @click="openCreateComplaint()"
                                    class="inline-flex items-center gap-2 rounded-xl bg-white px-5 py-2.5 text-sm font-semibold text-[#13512d] shadow-sm transition hover:bg-[#e8f5ee]"
                                >
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                    </svg>
                                    <span>Buat Pengaduan Baru</span>
                                </button>

                                <button
                                    type="button"
                                    @click="switchPage('asisten')"
                                    class="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-sm font-semibold text-white backdrop-blur-xs transition hover:bg-white/20"
                                >
                                    <svg class="h-4 w-4 text-[#a7f3d0]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                                    </svg>
                                    <span>Tanya Asisten AI</span>
                                </button>
                            </div>
                        </div>

                        {{-- Kanan: Kartu Bento Kuota Aktif dengan Grafik Cincin SVG --}}
                        <div class="mhs-surface flex min-w-0 flex-col justify-between p-6 lg:col-span-4">
                            <div class="flex items-start justify-between gap-2">
                                <div>
                                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">
                                        Kuota Aktif
                                    </p>
                                    <h2 class="brand mt-0.5 text-base font-bold text-[#0f291a]">Slot Pengaduan</h2>
                                </div>
                                <span class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $clampedActive >= 3 ? 'bg-amber-100 text-amber-800' : 'bg-[#e8f5ee] text-[#1a6b3c]' }}">
                                    {{ $clampedActive >= 3 ? 'Penuh' : 'Tersedia' }}
                                </span>
                            </div>

                            <div class="my-4 flex items-center gap-5">
                                <div class="relative h-20 w-20 shrink-0">
                                    <svg class="h-full w-full -rotate-90" viewBox="0 0 80 80" aria-hidden="true">
                                        <circle
                                            cx="40"
                                            cy="40"
                                            r="34"
                                            fill="none"
                                            stroke="#e8f2ec"
                                            stroke-width="7"
                                        />
                                        <circle
                                            cx="40"
                                            cy="40"
                                            r="34"
                                            fill="none"
                                            stroke="{{ $clampedActive >= 3 ? '#f59e0b' : '#1a6b3c' }}"
                                            stroke-width="7"
                                            stroke-linecap="round"
                                            stroke-dasharray="{{ $ringCircumference }}"
                                            stroke-dashoffset="{{ $ringDashOffset }}"
                                        />
                                    </svg>
                                    <div class="absolute inset-0 flex flex-col items-center justify-center">
                                        <span class="brand text-xl font-bold leading-none tabular-nums text-[#0f291a]">{{ $clampedActive }}/3</span>
                                        <span class="mt-0.5 text-[10px] font-medium text-gray-400">Aktif</span>
                                    </div>
                                </div>

                                <div class="min-w-0 flex-1 text-xs leading-relaxed text-[#526259]">
                                    @if ($clampedActive >= 3)
                                        <p class="font-semibold text-amber-800">Batas maksimal tercapai.</p>
                                        <p class="mt-0.5">Tunggu satu laporan selesai sebelum membuat laporan baru.</p>
                                    @else
                                        <p class="font-semibold text-[#0f291a]">{{ $remainingQuota }} slot masih tersedia.</p>
                                        <p class="mt-0.5">Anda dapat mengajukan hingga 3 pengaduan aktif bersamaan.</p>
                                    @endif
                                </div>
                            </div>

                            <div class="flex items-center justify-between border-t border-[#eef4f0] pt-3.5 text-xs">
                                <span class="text-gray-400">Total riwayat Anda</span>
                                <span class="brand font-bold tabular-nums text-[#0f291a]">{{ $complaints->count() }} laporan</span>
                            </div>
                        </div>
                    </div>

                    {{-- BARIS 2: 4 KARTU STATISTIK STATUS --}}
                    <div class="grid min-w-0 grid-cols-2 gap-3.5 sm:gap-4 xl:grid-cols-4">
                        <button
                            type="button"
                            @click="openHistoryWithStatus('pending')"
                            class="mhs-stat-card group min-w-0 p-4 text-left hover:border-amber-300 sm:p-5"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-200/70">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                    </svg>
                                </span>
                                <span class="text-[11px] font-semibold text-amber-600 opacity-0 transition group-hover:opacity-100">Lihat &rarr;</span>
                            </div>
                            <p class="brand mt-4 text-2xl font-bold tabular-nums text-[#0f291a] sm:text-3xl">{{ $stats['pending'] }}</p>
                            <p class="mt-0.5 text-xs font-semibold text-gray-600">Pending</p>
                            <p class="mt-0.5 text-[11px] text-gray-400">Menunggu verifikasi</p>
                        </button>

                        <button
                            type="button"
                            @click="openHistoryWithStatus('diproses')"
                            class="mhs-stat-card group min-w-0 p-4 text-left hover:border-blue-300 sm:p-5"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-blue-50 text-blue-600 ring-1 ring-blue-200/70">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                                    </svg>
                                </span>
                                <span class="text-[11px] font-semibold text-blue-600 opacity-0 transition group-hover:opacity-100">Lihat &rarr;</span>
                            </div>
                            <p class="brand mt-4 text-2xl font-bold tabular-nums text-[#0f291a] sm:text-3xl">{{ $stats['diproses'] }}</p>
                            <p class="mt-0.5 text-xs font-semibold text-gray-600">Diproses</p>
                            <p class="mt-0.5 text-[11px] text-gray-400">Sedang ditindaklanjuti</p>
                        </button>

                        <button
                            type="button"
                            @click="openHistoryWithStatus('selesai')"
                            class="mhs-stat-card group min-w-0 p-4 text-left hover:border-[#1a6b3c]/40 sm:p-5"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#e8f5ee] text-[#1a6b3c] ring-1 ring-[#c3e6d1]">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                    </svg>
                                </span>
                                <span class="text-[11px] font-semibold text-[#1a6b3c] opacity-0 transition group-hover:opacity-100">Lihat &rarr;</span>
                            </div>
                            <p class="brand mt-4 text-2xl font-bold tabular-nums text-[#1a6b3c] sm:text-3xl">{{ $stats['selesai'] }}</p>
                            <p class="mt-0.5 text-xs font-semibold text-gray-600">Selesai</p>
                            <p class="mt-0.5 text-[11px] text-gray-400">Tuntas ditanggapi</p>
                        </button>

                        <button
                            type="button"
                            @click="openHistoryWithStatus('tidak_valid')"
                            class="mhs-stat-card group min-w-0 p-4 text-left hover:border-rose-300 sm:p-5"
                        >
                            <div class="flex items-center justify-between gap-2">
                                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-rose-50 text-rose-600 ring-1 ring-rose-200/70">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                    </svg>
                                </span>
                                <span class="text-[11px] font-semibold text-rose-600 opacity-0 transition group-hover:opacity-100">Lihat &rarr;</span>
                            </div>
                            <p class="brand mt-4 text-2xl font-bold tabular-nums text-[#0f291a] sm:text-3xl">{{ $stats['tidak_valid'] }}</p>
                            <p class="mt-0.5 text-xs font-semibold text-gray-600">Tidak Valid</p>
                            <p class="mt-0.5 text-[11px] text-gray-400">Ditolak dengan catatan</p>
                        </button>
                    </div>

                    {{-- BARIS 3: AKTIVITAS TERBARU (7 KOLOM) + PANDUAN SINGKAT (5 KOLOM) --}}
                    <div class="grid min-w-0 items-start gap-6 lg:grid-cols-12">

                        {{-- Kiri: Aktivitas Pengaduan Terbaru --}}
                        <div class="mhs-surface min-w-0 overflow-hidden lg:col-span-7">
                            <div class="flex items-center justify-between gap-3 border-b border-[#eef4f0] px-5 py-4 sm:px-6">
                                <div>
                                    <h2 class="brand text-base font-bold text-[#0f291a]">Pengaduan Terbaru</h2>
                                    <p class="text-xs text-gray-400">Klik kartu untuk melihat rincian dan tanggapan petugas</p>
                                </div>
                                <button
                                    type="button"
                                    @click="switchPage('riwayat')"
                                    class="shrink-0 rounded-lg bg-[#f3f8f5] px-3 py-1.5 text-xs font-semibold text-[#1a6b3c] transition hover:bg-[#e8f5ee]"
                                >
                                    Semua &rarr;
                                </button>
                            </div>

                            <div class="divide-y divide-[#eef4f0]">
                                <template x-for="item in complaints.slice(0, 4)" :key="item.id">
                                    <button
                                        type="button"
                                        @click="openDetail(item)"
                                        class="group block w-full px-5 py-4 text-left transition hover:bg-[#f7fbf8] sm:px-6"
                                    >
                                        <div class="flex items-start justify-between gap-3">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="rounded-md bg-[#e8f5ee] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-[#1a6b3c]" x-text="item.category"></span>
                                                    <span class="font-mono text-[11px] text-gray-400">#<span x-text="item.id"></span></span>
                                                </div>
                                                <p class="mt-1.5 break-words text-sm font-bold text-[#0f291a] transition group-hover:text-[#1a6b3c]" x-text="item.title"></p>
                                            </div>
                                            <span
                                                :class="statusBadgeClass(item.status)"
                                                class="inline-flex shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                                                x-text="statusLabel(item.status)"
                                            ></span>
                                        </div>

                                        <p class="mt-1.5 line-clamp-2 break-words text-xs leading-relaxed text-gray-500" x-text="item.body"></p>

                                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 text-[11px] text-gray-400">
                                            <div class="flex items-center gap-2.5">
                                                <span x-text="item.date"></span>
                                                <template x-if="item.file">
                                                    <span class="inline-flex items-center gap-1 font-medium text-[#1a6b3c]">
                                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                                                        </svg>
                                                        Lampiran
                                                    </span>
                                                </template>
                                                <template x-if="item.reply">
                                                    <span class="font-medium text-gray-600">&middot; Ada tanggapan</span>
                                                </template>
                                            </div>
                                            <span class="font-semibold text-[#1a6b3c] opacity-0 transition group-hover:opacity-100">Detail &rarr;</span>
                                        </div>
                                    </button>
                                </template>

                                <template x-if="complaints.length === 0">
                                    <div class="px-6 py-12 text-center">
                                        <p class="brand text-base font-bold text-[#0f291a]">Belum ada pengaduan</p>
                                        <p class="mx-auto mt-1 max-w-xs text-xs text-gray-400">
                                            Klik "Buat Pengaduan Baru" untuk menyampaikan laporan pertama Anda.
                                        </p>
                                    </div>
                                </template>
                            </div>
                        </div>

                        {{-- Kanan: Panduan Layanan --}}
                        <div class="mhs-surface min-w-0 overflow-hidden lg:col-span-5">
                            <div class="flex items-center justify-between gap-2 border-b border-[#eef4f0] px-5 py-4 sm:px-6">
                                <div>
                                    <h2 class="brand text-base font-bold text-[#0f291a]">Panduan Singkat</h2>
                                    <p class="text-xs text-gray-400">Ketentuan layanan pengaduan mahasiswa</p>
                                </div>
                                <button
                                    type="button"
                                    @click="switchPage('faq')"
                                    class="shrink-0 text-xs font-semibold text-[#1a6b3c] hover:underline"
                                >
                                    FAQ &rarr;
                                </button>
                            </div>

                            <div class="divide-y divide-[#eef4f0]">
                                <template x-for="(guide, idx) in guides" :key="idx">
                                    <div>
                                        <button
                                            type="button"
                                            @click="guide.open = !guide.open"
                                            class="flex w-full items-center justify-between gap-3 px-5 py-3.5 text-left transition hover:bg-[#f7fbf8] sm:px-6"
                                        >
                                            <div class="flex min-w-0 items-center gap-3">
                                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-lg bg-[#e8f5ee] text-[11px] font-bold text-[#1a6b3c]" x-text="'0' + (idx + 1)"></span>
                                                <span class="truncate text-sm font-semibold text-[#0f291a]" x-text="guide.title"></span>
                                            </div>
                                            <svg
                                                :class="guide.open ? 'rotate-180 text-[#1a6b3c]' : 'text-gray-400'"
                                                class="h-4 w-4 shrink-0 transition-transform duration-200"
                                                fill="none"
                                                stroke="currentColor"
                                                stroke-width="2"
                                                viewBox="0 0 24 24"
                                                aria-hidden="true"
                                            >
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                            </svg>
                                        </button>

                                        <div x-show="guide.open" x-transition class="bg-[#fafdfb] px-5 pb-4 pt-1 sm:px-6">
                                            <ul class="space-y-1.5 pl-9 text-xs leading-relaxed text-gray-600">
                                                <template x-for="(point, pIdx) in guide.points" :key="pIdx">
                                                    <li class="list-disc" x-text="point"></li>
                                                </template>
                                            </ul>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- =============================================================
                     TAB 2: RIWAYAT PENGADUAN MAHASISWA (OPSI A: THUMBNAIL MINI + LABEL SEMANTIK)
                     ============================================================= --}}
                <section x-show="page === 'riwayat'" class="fade-in min-w-0 space-y-6">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                                Pusat Aktivitas
                            </p>
                            <h2 class="brand mt-1 text-2xl font-bold text-[#0f291a]">Riwayat Pengaduan</h2>
                            <p class="mt-1 text-sm text-gray-500">
                                Pantau perkembangan status, berkas bukti, dan tanggapan resmi petugas.
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="openCreateComplaint()"
                            class="mhs-cta-btn inline-flex w-fit shrink-0 items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-semibold"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            <span>Buat Pengaduan Baru</span>
                        </button>
                    </div>

                    {{-- Filter Status & Pencarian --}}
                    <div class="mhs-surface p-4 sm:p-5">
                        <div class="flex flex-col gap-3.5 lg:flex-row lg:items-center lg:justify-between">
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="tab in historyTabs" :key="tab.key">
                                    <button
                                        type="button"
                                        @click="activeTab = tab.key"
                                        :class="activeTab === tab.key
                                            ? 'bg-[#1a6b3c] text-white shadow-xs'
                                            : 'border border-[#dce7e0] bg-white text-gray-600 hover:border-[#1a6b3c]/40 hover:bg-[#f4faf6]'"
                                        class="inline-flex items-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
                                    >
                                        <span x-text="tab.label"></span>
                                        <span
                                            :class="activeTab === tab.key ? 'bg-white/20 text-white' : 'bg-[#f1f6f3] text-gray-500'"
                                            class="rounded-full px-1.5 py-0.5 text-[11px] tabular-nums"
                                            x-text="statusCount(tab.key)"
                                        ></span>
                                    </button>
                                </template>
                            </div>

                            <div class="relative w-full lg:w-64">
                                <span class="pointer-events-none absolute inset-y-0 left-0 flex w-9 items-center justify-center text-gray-400">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                    </svg>
                                </span>
                                <input
                                    type="search"
                                    x-model="historySearch"
                                    placeholder="Cari pengaduan..."
                                    aria-label="Cari pengaduan"
                                    class="officer-field w-full rounded-xl py-2 pl-9 pr-3 text-xs placeholder:text-gray-400"
                                >
                            </div>
                        </div>
                    </div>

                    {{-- Alert Success Inline Riwayat --}}
                    @if (session('success_message'))
                        <div
                            x-show="successAlertVisible"
                            x-transition
                            role="status"
                            class="flex items-center gap-3 rounded-2xl border border-[#c3e6d1] bg-[#e8f5ee] px-4 py-3 text-sm font-medium text-[#0f3d23]"
                        >
                            <svg class="h-5 w-5 shrink-0 text-[#1a6b3c]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                            <span class="min-w-0 flex-1 break-words">{{ session('success_message') }}</span>
                            <button
                                type="button"
                                @click="successAlertVisible = false"
                                class="rounded-lg p-1 text-[#1a6b3c]/70 transition hover:bg-[#c3e6d1]/60 hover:text-[#0f3d23]"
                                aria-label="Tutup pesan sukses"
                            >
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    @endif

                    {{-- Daftar Kartu Pengaduan --}}
                    <div class="space-y-4">
                        <template x-for="item in filteredComplaints" :key="item.id">
                            <article
                                :class="statusBorderClass(item.status)"
                                class="mhs-surface min-w-0 overflow-hidden border-l-[3.5px] p-5 transition hover:border-[#c3d9cc] hover:shadow-md"
                            >
                                <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2 text-xs text-gray-400">
                                            <span class="rounded-md bg-[#e8f5ee] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-[#1a6b3c]" x-text="item.category"></span>
                                            <span class="font-mono font-semibold text-gray-500">#<span x-text="item.id"></span></span>
                                            <span>&middot;</span>
                                            <span x-text="item.date"></span>
                                        </div>
                                        <h3
                                            @click="openDetail(item)"
                                            class="brand mt-2 cursor-pointer break-words text-lg font-bold leading-snug text-[#0f291a] transition hover:text-[#1a6b3c]"
                                            x-text="item.title"
                                        ></h3>
                                    </div>

                                    <span
                                        :class="statusBadgeClass(item.status)"
                                        class="inline-flex w-fit shrink-0 rounded-full px-3 py-1 text-xs font-semibold"
                                        x-text="statusLabel(item.status)"
                                    ></span>
                                </div>

                                <p class="mt-2.5 line-clamp-2 break-words text-sm leading-relaxed text-gray-600" x-text="item.body"></p>

                                {{-- OPSI A: Thumbnail Mini + Label Semantik --}}
                                <template x-if="item.file && item.fileExists">
                                    <button
                                        type="button"
                                        @click="openPreview(item)"
                                        class="group mt-4 flex w-full items-center gap-3.5 rounded-xl border border-[#d6e8dd] bg-[#f6fbf8] p-2.5 pr-3.5 text-left transition hover:border-[#1a6b3c]/45 hover:bg-[#eaf6ef]"
                                    >
                                        <template x-if="item.isImage">
                                            <span class="relative block h-12 w-12 shrink-0 overflow-hidden rounded-lg border border-[#cde0d4] bg-white shadow-xs">
                                                <img
                                                    :src="item.previewUrl"
                                                    :alt="item.fileLabel"
                                                    loading="lazy"
                                                    class="h-full w-full object-cover transition duration-200 group-hover:scale-105"
                                                >
                                            </span>
                                        </template>

                                        <template x-if="!item.isImage">
                                            <span class="flex h-12 w-12 shrink-0 flex-col items-center justify-center rounded-lg border border-rose-200/90 bg-rose-50 text-rose-600 shadow-xs">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                                </svg>
                                                <span class="mt-0.5 text-[9px] font-bold tracking-wider" x-text="item.fileExt"></span>
                                            </span>
                                        </template>

                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-xs font-bold text-[#0f291a] transition group-hover:text-[#1a6b3c]" x-text="item.fileLabel"></span>
                                            <span class="mt-0.5 block truncate text-[11px] text-gray-500" x-text="attachmentMeta(item)"></span>
                                        </span>

                                        <span class="inline-flex shrink-0 items-center gap-1 rounded-lg border border-[#c3e6d1] bg-white px-2.5 py-1.5 text-[11px] font-semibold text-[#1a6b3c] shadow-2xs transition group-hover:border-[#1a6b3c] group-hover:bg-[#1a6b3c] group-hover:text-white">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                            </svg>
                                            <span class="hidden sm:inline">Pratinjau</span>
                                        </span>
                                    </button>
                                </template>

                                <template x-if="item.file && !item.fileExists">
                                    <div class="mt-4 flex items-center gap-3 rounded-xl border border-[#e3ece7] bg-[#f8faf9] p-2.5 pr-3.5">
                                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg border border-gray-200/80 bg-white text-gray-400">
                                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                                            </svg>
                                        </span>
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-xs font-semibold text-gray-600" x-text="item.fileLabel"></p>
                                            <p class="mt-0.5 text-[11px] text-gray-400">
                                                <span x-text="item.fileExt"></span> &middot; Berkas arsip lama
                                            </p>
                                        </div>
                                        <span class="shrink-0 rounded-full bg-gray-100 px-2.5 py-0.5 text-[10px] font-semibold text-gray-500">
                                            Arsip
                                        </span>
                                    </div>
                                </template>

                                {{-- Ringkasan Tanggapan / Penolakan --}}
                                <template x-if="item.reply || item.status === 'tidak_valid'">
                                    <div
                                        :class="item.status === 'tidak_valid' ? 'border-rose-200/80 bg-rose-50/70' : 'border-[#c3e6d1]/90 bg-[#f4faf6]'"
                                        class="mt-4 rounded-xl border p-3.5"
                                    >
                                        <div class="flex items-center justify-between gap-2">
                                            <p
                                                :class="item.status === 'tidak_valid' ? 'text-rose-700' : 'text-[#1a6b3c]'"
                                                class="text-[11px] font-bold uppercase tracking-[0.12em]"
                                                x-text="item.status === 'tidak_valid' ? 'Alasan Penolakan Resmi' : 'Tanggapan Resmi Petugas'"
                                            ></p>
                                            <span x-show="item.replyDate" class="text-[11px] text-gray-400" x-text="item.replyDate"></span>
                                        </div>
                                        <p
                                            :class="item.status === 'tidak_valid' ? 'text-rose-900' : 'text-[#0f3d23]'"
                                            class="mt-1.5 line-clamp-2 break-words text-xs leading-relaxed"
                                            x-text="item.reply || 'Pengaduan tidak memenuhi syarat dan ketentuan operasional.'"
                                        ></p>
                                    </div>
                                </template>

                                {{-- Footer Aksi Kartu --}}
                                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-[#eef4f0] pt-3.5">
                                    <p class="text-xs text-gray-400">
                                        <span x-show="item.status === 'pending'">Dapat diubah selama belum diproses petugas</span>
                                        <span x-show="item.status === 'diproses'">Sedang ditangani oleh petugas bidang</span>
                                        <span x-show="item.status === 'selesai' || item.status === 'tidak_valid'">Laporan telah bersifat final</span>
                                    </p>

                                    <div class="flex w-full items-center gap-2 sm:w-auto">
                                        <template x-if="item.status === 'pending'">
                                            <button
                                                type="button"
                                                @click="openEditComplaint(item)"
                                                class="flex-1 rounded-xl border border-[#dce7e0] bg-white px-3.5 py-1.5 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c] sm:flex-none"
                                            >
                                                Edit
                                            </button>
                                        </template>
                                        <template x-if="item.status === 'pending'">
                                            <button
                                                type="button"
                                                @click="openDeleteConfirm(item)"
                                                class="flex-1 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-1.5 text-xs font-semibold text-rose-600 transition hover:bg-rose-100 sm:flex-none"
                                            >
                                                Hapus
                                            </button>
                                        </template>
                                        <button
                                            type="button"
                                            @click="openDetail(item)"
                                            class="flex-1 rounded-xl bg-[#e8f5ee] px-4 py-1.5 text-xs font-semibold text-[#1a6b3c] transition hover:bg-[#1a6b3c] hover:text-white sm:flex-none"
                                        >
                                            Detail
                                        </button>
                                    </div>
                                </div>
                            </article>
                        </template>

                        <template x-if="filteredComplaints.length === 0">
                            <div class="mhs-surface px-6 py-14 text-center">
                                <p class="brand text-base font-bold text-[#0f291a]">Tidak ada pengaduan ditemukan</p>
                                <p class="mx-auto mt-1 max-w-sm text-sm text-gray-400">
                                    Belum ada laporan yang sesuai dengan filter status atau kata kunci yang dipilih.
                                </p>
                            </div>
                        </template>
                    </div>
                </section>

                {{-- =============================================================
                     TAB 3: ASISTEN AI LAYANAN AKADEMIK (ACADEMIC CONCIERGE)
                     ============================================================= --}}
                <section x-show="page === 'asisten'" class="fade-in min-w-0">
                    <div class="mhs-surface flex h-[calc(100vh-9.5rem)] min-h-[560px] flex-col overflow-hidden lg:h-[calc(100vh-8.75rem)]">

                        {{-- Header Konsultasi AI (Ringkas & Fungsional) --}}
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#e5efe8] bg-white px-4 py-3.5 sm:px-6">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="relative flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#145932] to-[#267d4a] text-white shadow-xs">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09ZM18.259 8.715 18 9.75l-.259-1.035a3.375 3.375 0 0 0-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 0 0 2.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 0 0 2.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 0 0-2.456 2.456Z" />
                                    </svg>
                                    <span class="absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full border-2 border-white {{ $aiEnabled ? 'bg-emerald-500' : 'bg-amber-400' }}"></span>
                                </span>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-2">
                                        <h2 class="brand truncate text-base font-bold text-[#0f291a]">Asisten Layanan Akademik</h2>
                                        <span class="hidden rounded-full bg-[#e8f5ee] px-2 py-0.5 text-[10px] font-bold text-[#1a6b3c] sm:inline-flex">
                                            SILAPMA AI
                                        </span>
                                    </div>
                                    <p class="truncate text-xs text-gray-400">
                                        <span x-show="!aiSessionKey">Konsultasi pedoman akademik, FAQ, &amp; status pengaduan</span>
                                        <span x-show="aiSessionKey" x-text="activeAiSessionTitle()"></span>
                                    </p>
                                </div>
                            </div>

                            <div class="flex shrink-0 items-center gap-2">
                                <button
                                    type="button"
                                    @click="aiHistoryOpen = true"
                                    class="inline-flex items-center gap-1.5 rounded-xl border border-[#d6e5db] bg-white px-3 py-2 text-xs font-semibold text-[#102318] transition hover:border-[#1a6b3c]/45 hover:bg-[#f4faf6] hover:text-[#1a6b3c]"
                                >
                                    <svg class="h-4 w-4 text-[#1a6b3c]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                    </svg>
                                    <span>Riwayat</span>
                                    <span
                                        x-show="aiSessions.length > 0"
                                        class="rounded-full bg-[#e8f5ee] px-1.5 py-0.5 text-[10px] font-bold tabular-nums text-[#1a6b3c]"
                                        x-text="aiSessions.length"
                                    ></span>
                                </button>

                                <button
                                    type="button"
                                    @click="startNewAiSession()"
                                    :disabled="aiLoading"
                                    class="mhs-cta-btn inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-semibold disabled:opacity-60"
                                >
                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                                    </svg>
                                    <span class="hidden sm:inline">Percakapan Baru</span>
                                    <span class="sm:hidden">Baru</span>
                                </button>
                            </div>
                        </div>

                        {{-- Area Percakapan Utama (Scrollable) --}}
                        <div
                            x-ref="aiScrollArea"
                            class="ai-chat-scroll flex-1 overflow-y-auto bg-[#f7faf8] px-4 py-6 sm:px-6 lg:px-8"
                        >
                            {{-- Loading State Saat Memuat Sesi Lama --}}
                            <div
                                x-show="aiLoadingSession"
                                class="mx-auto flex h-full max-w-3xl flex-col items-center justify-center py-16 text-center"
                            >
                                <div class="flex items-center gap-1.5">
                                    <span class="ai-thinking-dot h-2 w-2 rounded-full bg-[#1a6b3c]"></span>
                                    <span class="ai-thinking-dot h-2 w-2 rounded-full bg-[#1a6b3c]"></span>
                                    <span class="ai-thinking-dot h-2 w-2 rounded-full bg-[#1a6b3c]"></span>
                                </div>
                                <p class="mt-3 text-xs font-medium text-gray-500">Memuat riwayat percakapan...</p>
                            </div>

                            {{-- WELCOME CANVAS (1 Kolom Gaya Rekomendasi Pencarian) --}}
                            <div
                                x-show="!aiLoadingSession && aiMessages.length === 0 && !aiLoading"
                                class="mx-auto max-w-3xl space-y-4 py-1"
                            >
                                {{-- Banner Intro Ringkas --}}
                                <div class="mhs-ai-welcome relative overflow-hidden rounded-2xl px-5 py-4 text-white shadow-sm sm:px-6">
                                    <div class="pointer-events-none absolute -right-8 -top-8 h-28 w-28 rounded-full bg-[#a7f3d0]/15 blur-2xl"></div>
                                    <div class="relative z-10 flex flex-col justify-between gap-2 sm:flex-row sm:items-center">
                                        <div class="min-w-0">
                                            <h3 class="brand text-lg font-bold leading-snug tracking-tight text-white sm:text-xl">
                                                Ada yang bisa dibantu hari ini, {{ $displayFirstName }}?
                                            </h3>
                                            <p class="mt-0.5 text-xs leading-relaxed text-[#e8f5ee]/90">
                                                Pilih rekomendasi pertanyaan di bawah atau ketik langsung kendala akademik Anda.
                                            </p>
                                        </div>
                                        <span class="inline-flex w-fit shrink-0 items-center rounded-full border border-white/20 bg-white/10 px-2.5 py-1 text-[10px] font-bold uppercase tracking-[0.14em] text-[#d1fae5] backdrop-blur-xs">
                                            Prodi SI &middot; FST UINSU
                                        </span>
                                    </div>
                                </div>

                                {{-- Daftar 1 Kolom Gaya Rekomendasi Pencarian --}}
                                <div class="overflow-hidden rounded-2xl border border-[#dce8e0] bg-white shadow-2xs">
                                    {{-- Bar Header & Filter Kategori Mini --}}
                                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#edf4ef] bg-[#f8fbf9] px-4 py-2.5">
                                        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#526259]">
                                            Topik Cepat untuk Anda
                                        </p>

                                        <div class="flex flex-wrap gap-1">
                                            <template x-for="f in aiQuickFilters" :key="f.key">
                                                <button
                                                    type="button"
                                                    @click="aiQuickFilter = f.key"
                                                    :class="aiQuickFilter === f.key
                                                        ? 'bg-[#1a6b3c] text-white'
                                                        : 'border border-[#d8e7de] bg-white text-gray-600 hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]'"
                                                    class="rounded-full px-2.5 py-0.5 text-[11px] font-semibold transition"
                                                    x-text="f.label"
                                                ></button>
                                            </template>
                                        </div>
                                    </div>

                                    {{-- List 1 Kolom Per Baris (Mirip Rekomendasi Pencarian) --}}
                                    <div class="divide-y divide-[#eef4f0]">
                                        <template x-for="prompt in filteredAiQuickPrompts" :key="prompt.code">
                                            <button
                                                type="button"
                                                @click="sendQuickPrompt(prompt.question)"
                                                class="group flex w-full items-center gap-3 px-4 py-2.5 text-left transition hover:bg-[#f3faf6]"
                                            >
                                                {{-- Ikon Pencarian Halus --}}
                                                <svg class="h-4 w-4 shrink-0 text-gray-400 transition group-hover:text-[#1a6b3c]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                                </svg>

                                                {{-- Teks Pertanyaan Utuh --}}
                                                <span class="min-w-0 flex-1 text-[13px] leading-snug text-[#1f2937] transition group-hover:text-[#0f3d23]" x-text="prompt.question"></span>

                                                {{-- Penanda Singkat + Ikon Arah --}}
                                                <span class="hidden shrink-0 items-center gap-2 sm:inline-flex">
                                                    <span
                                                        :class="prompt.group === 'luar'
                                                            ? 'bg-amber-50 text-amber-700'
                                                            : (prompt.group === 'aturan'
                                                                ? 'bg-sky-50 text-sky-700'
                                                                : 'bg-[#edf7f1] text-[#1a6b3c]')"
                                                        class="rounded-md px-2 py-0.5 text-[10px] font-semibold"
                                                        x-text="prompt.code + ' · ' + prompt.tag"
                                                    ></span>
                                                    <svg class="h-3.5 w-3.5 text-gray-300 transition group-hover:translate-x-0.5 group-hover:text-[#1a6b3c]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                                    </svg>
                                                </span>
                                            </button>
                                        </template>
                                    </div>
                                </div>

                                @if (!$aiEnabled)
                                    <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-2.5 text-xs text-amber-900">
                                        Layanan Asisten AI sedang dalam mode lokal. Pertanyaan tetap dijawab menggunakan rujukan <strong>Pedoman &amp; FAQ SILAPMA</strong>.
                                    </div>
                                @endif
                            </div>

                           
                            {{-- ALUR PESAN PERCAKAPAN --}}
                            <div
                                x-show="!aiLoadingSession && (aiMessages.length > 0 || aiLoading)"
                                class="mx-auto max-w-3xl space-y-5"
                            >
                                <template x-for="msg in aiMessages" :key="msg.uid">
                                    <div class="ai-msg-enter">
                                        {{-- Pesan Mahasiswa (Kanan, Lebar Adaptif) --}}
                                        <template x-if="msg.role === 'user'">
                                            <div class="flex flex-col items-end">
                                                <div class="w-fit max-w-[85%] rounded-2xl rounded-tr-sm bg-[#1a6b3c] px-4 py-3 text-sm leading-relaxed text-white shadow-xs sm:max-w-[78%]">
                                                    <div class="whitespace-pre-line break-words" x-text="msg.content"></div>
                                                </div>
                                                <span class="mt-1.5 pr-1 text-[11px] text-gray-400" x-text="msg.time"></span>
                                            </div>
                                        </template>

                                        {{-- Balasan Asisten AI (Kiri, Kartu Editorial Bersih) --}}
                                        <template x-if="msg.role === 'assistant'">
                                            <div class="flex items-start gap-3">
                                                <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#e8f5ee] text-[#1a6b3c] ring-1 ring-[#c3e6d1]">
                                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                                                    </svg>
                                                </span>

                                                <div class="min-w-0 max-w-[90%] flex-1 sm:max-w-[85%]">
                                                    <div
                                                        :class="msg.is_fallback ? 'border-amber-200 bg-amber-50/70' : 'border-[#d8e7de] bg-white'"
                                                        class="w-fit max-w-full rounded-2xl rounded-tl-sm border px-4 py-3.5 shadow-2xs sm:px-5 sm:py-4"
                                                    >
                                                        <div class="ai-prose" x-html="msg.displayHtml"></div>

                                                        {{-- Badge Rujukan Sumber (Pedoman / FAQ / Tiket) --}}
                                                        <template x-if="!msg.typing && msg.citations && msg.citations.length > 0">
                                                            <div class="mt-3.5 flex flex-wrap items-center gap-1.5 border-t border-[#eef4f0] pt-3">
                                                                <span class="text-[10px] font-bold uppercase tracking-[0.12em] text-gray-400">Rujukan:</span>
                                                                <template x-for="(cite, cIdx) in msg.citations" :key="cIdx">
                                                                    <span
                                                                        class="inline-flex items-center rounded-md bg-[#edf7f1] px-2 py-0.5 text-[11px] font-semibold text-[#1a6b3c]"
                                                                        x-text="cite"
                                                                    ></span>
                                                                </template>
                                                            </div>
                                                        </template>

                                                        {{-- Kartu Smart Handoff ke Form Pengaduan Resmi --}}
                                                        <template x-if="!msg.typing && msg.suggest_complaint && msg.suggested_category_id">
                                                            <div class="mt-3.5 flex flex-col justify-between gap-3 rounded-xl border border-[#c3e6d1] bg-[#f4faf6] p-3.5 sm:flex-row sm:items-center">
                                                                <div class="min-w-0">
                                                                    <p class="text-[10px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">
                                                                        Perlu Tindak Lanjut Petugas
                                                                    </p>
                                                                    <p class="mt-0.5 text-xs leading-relaxed text-[#364b3f]">
                                                                        Ajukan pengaduan resmi ke bidang <strong class="font-semibold text-[#0f291a]" x-text="msg.suggested_category_name"></strong> agar segera ditangani.
                                                                    </p>
                                                                </div>
                                                                <button
                                                                    type="button"
                                                                    @click="openCreateComplaintFromAi(msg)"
                                                                    class="mhs-cta-btn inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl px-3.5 py-2 text-xs font-semibold"
                                                                >
                                                                    <span>Ajukan Pengaduan</span>
                                                                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                                                    </svg>
                                                                </button>
                                                            </div>
                                                        </template>
                                                    </div>

                                                    <div class="mt-1.5 flex items-center gap-2 pl-1 text-[11px] text-gray-400">
                                                        <span>Asisten SILAPMA</span>
                                                        <span x-show="msg.time">&middot;</span>
                                                        <span x-show="msg.time" x-text="msg.time"></span>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>
                                    </div>
                                </template>

                                {{-- Indikator Berpikir Saat Menunggu Respons Gemini --}}
                                <div x-show="aiLoading" class="ai-msg-enter flex items-start gap-3">
                                    <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-[#e8f5ee] text-[#1a6b3c] ring-1 ring-[#c3e6d1]">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                                        </svg>
                                    </span>
                                    <div class="inline-flex items-center gap-3 rounded-2xl rounded-tl-sm border border-[#d8e7de] bg-white px-4 py-3 shadow-2xs">
                                        <div class="flex items-center gap-1">
                                            <span class="ai-thinking-dot h-2 w-2 rounded-full bg-[#1a6b3c]"></span>
                                            <span class="ai-thinking-dot h-2 w-2 rounded-full bg-[#1a6b3c]"></span>
                                            <span class="ai-thinking-dot h-2 w-2 rounded-full bg-[#1a6b3c]"></span>
                                        </div>
                                        <span class="text-xs font-medium text-gray-500">Menelusuri pedoman layanan...</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Area Input Pesan (Bottom Dock) --}}
                        <div class="border-t border-[#e5efe8] bg-white px-4 py-3.5 sm:px-6">
                            <div class="mx-auto max-w-3xl">
                                {{-- Alert Error Inline Khusus Chat AI --}}
                                <div
                                    x-show="aiError"
                                    x-transition
                                    role="alert"
                                    class="mb-3 flex items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 px-3.5 py-2.5 text-xs font-medium text-rose-800"
                                >
                                    <span x-text="aiError"></span>
                                    <button
                                        type="button"
                                        @click="aiError = ''"
                                        class="rounded-lg p-1 text-rose-500 transition hover:bg-rose-100"
                                        aria-label="Tutup pesan kesalahan"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>

                                <form @submit.prevent="sendAiMessage()" class="flex items-end gap-2.5">
                                    <div class="relative min-w-0 flex-1">
                                        <textarea
                                            x-ref="aiInput"
                                            x-model="aiInput"
                                            @input="autoResizeAiInput()"
                                            @keydown.enter.exact.prevent="sendAiMessage()"
                                            rows="1"
                                            maxlength="1000"
                                            :disabled="aiLoading"
                                            placeholder="Tulis pertanyaan akademik atau layanan SILAPMA Anda..."
                                            aria-label="Tulis pertanyaan untuk Asisten AI"
                                            class="officer-field block max-h-32 w-full resize-none rounded-xl px-4 py-3 text-sm leading-relaxed placeholder:text-gray-400 disabled:opacity-60"
                                        ></textarea>
                                    </div>

                                    <button
                                        type="submit"
                                        :disabled="aiLoading || aiInput.trim().length < 2"
                                        class="mhs-cta-btn flex h-[46px] shrink-0 items-center justify-center gap-2 rounded-xl px-4 text-sm font-semibold disabled:cursor-not-allowed disabled:opacity-55 sm:px-5"
                                    >
                                        <span class="hidden sm:inline" x-text="aiLoading ? 'Mengirim...' : 'Kirim'"></span>
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                                        </svg>
                                    </button>
                                </form>

                                <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-[11px] text-gray-400">
                                    <span>Enter untuk mengirim &middot; Shift+Enter untuk baris baru</span>
                                    <span>Jawaban bersumber dari basis pengetahuan &amp; FAQ SILAPMA</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>

                {{-- =============================================================
                     TAB 4: FAQ & BANTUAN (KATEGORI DINAMIS DARI DATABASE)
                     ============================================================= --}}
                <section x-show="page === 'faq'" class="fade-in min-w-0 space-y-6">
                    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                        <div>
                            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                                Pusat Bantuan
                            </p>
                            <h2 class="brand mt-1 text-2xl font-bold text-[#0f291a]">Pertanyaan yang Sering Diajukan</h2>
                            <p class="mt-1 text-sm text-gray-500">
                                Temukan jawaban resmi mengenai prosedur pengaduan, anonimitas, dan layanan tiap bidang.
                            </p>
                        </div>

                        <button
                            type="button"
                            @click="switchPage('asisten')"
                            class="inline-flex w-fit shrink-0 items-center gap-2 rounded-xl border border-[#c3e6d1] bg-[#e8f5ee] px-4 py-2.5 text-xs font-semibold text-[#1a6b3c] transition hover:bg-[#1a6b3c] hover:text-white"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                            </svg>
                            <span>Tanya Asisten AI &rarr;</span>
                        </button>
                    </div>

                    <div class="mhs-surface space-y-4 p-4 sm:p-5">
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex w-10 items-center justify-center text-gray-400">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                                </svg>
                            </span>
                            <input
                                type="search"
                                x-model="faqSearch"
                                placeholder="Cari pertanyaan atau kata kunci..."
                                aria-label="Cari FAQ"
                                class="officer-field w-full rounded-xl py-2.5 pl-10 pr-4 text-sm placeholder:text-gray-400"
                            >
                        </div>

                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="category in faqCategories" :key="category">
                                <button
                                    type="button"
                                    @click="faqCategory = category"
                                    :class="faqCategory === category
                                        ? 'bg-[#1a6b3c] text-white shadow-xs'
                                        : 'border border-[#dce7e0] bg-white text-gray-600 hover:border-[#1a6b3c]/40 hover:bg-[#f4faf6]'"
                                    class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition"
                                    x-text="category"
                                ></button>
                            </template>
                        </div>
                    </div>

                    <div class="mhs-surface divide-y divide-[#eef4f0] overflow-hidden">
                        <template x-for="faq in filteredFaqs" :key="faq.id">
                            <div class="transition hover:bg-[#f9fcfa]">
                                <button
                                    type="button"
                                    @click="faq.open = !faq.open"
                                    class="flex w-full items-start justify-between gap-4 px-5 py-4 text-left sm:px-6"
                                >
                                    <div class="min-w-0 flex-1">
                                        <span class="rounded-md bg-[#e8f5ee] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-[#1a6b3c]" x-text="faq.category"></span>
                                        <p class="mt-2 break-words text-sm font-semibold leading-snug text-[#0f291a]" x-text="faq.question"></p>
                                    </div>
                                    <span
                                        :class="faq.open ? 'bg-[#1a6b3c] text-white' : 'bg-[#f1f6f3] text-gray-500'"
                                        class="mt-1 flex h-7 w-7 shrink-0 items-center justify-center rounded-full transition"
                                    >
                                        <svg
                                            :class="faq.open ? 'rotate-180' : ''"
                                            class="h-3.5 w-3.5 transition-transform duration-200"
                                            fill="none"
                                            stroke="currentColor"
                                            stroke-width="2.2"
                                            viewBox="0 0 24 24"
                                            aria-hidden="true"
                                        >
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                        </svg>
                                    </span>
                                </button>
                                <div x-show="faq.open" x-transition class="border-t border-[#eef4f0] bg-[#fafdfb] px-5 pb-5 pt-3.5 sm:px-6">
                                    <p class="whitespace-pre-line break-words text-sm leading-relaxed text-gray-600" x-text="faq.answer"></p>
                                </div>
                            </div>
                        </template>

                        <template x-if="filteredFaqs.length === 0">
                            <div class="px-6 py-12 text-center">
                                <p class="brand text-base font-bold text-[#0f291a]">Tidak ada FAQ yang cocok</p>
                                <p class="mt-1 text-sm text-gray-400">Coba kata kunci lain atau konsultasikan langsung ke Asisten AI.</p>
                            </div>
                        </template>
                    </div>
                </section>

                {{-- =============================================================
                     TAB 5: PROFIL MAHASISWA (2 KOLOM RAPI + ALERT INLINE)
                     ============================================================= --}}
                <section x-show="page === 'profil'" class="fade-in min-w-0 space-y-6">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                            Akun Mahasiswa
                        </p>
                        <h2 class="brand mt-1 text-2xl font-bold text-[#0f291a]">Profil Saya</h2>
                        <p class="mt-1 text-sm text-gray-500">
                            Periksa data akademik serta kelola kontak dan kata sandi akun SILAPMA Anda.
                        </p>

                        @if (session('profil_success'))
                            <div
                                x-show="profilAlertVisible"
                                x-transition
                                role="status"
                                class="mt-4 flex items-center gap-3 rounded-2xl border border-[#c3e6d1] bg-[#e8f5ee] px-4 py-3 text-sm font-medium text-[#0f3d23]"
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

                        @if ($hasProfileErrors)
                            <div class="mt-4">
                                @include('components.form-alert')
                            </div>
                        @endif
                    </div>

                    <div class="grid min-w-0 items-start gap-6 lg:grid-cols-12">

                        {{-- Kartu Identitas Mahasiswa --}}
                        <div class="min-w-0 lg:col-span-4">
                            <div class="mhs-surface overflow-hidden">
                                <div class="mhs-hero-card h-20 w-full"></div>
                                <div class="px-6 pb-6">
                                    <div class="-mt-9 flex h-16 w-16 items-center justify-center rounded-2xl border-4 border-white bg-[#e8f5ee] text-xl font-bold text-[#1a6b3c] shadow-sm">
                                        {{ $initials }}
                                    </div>
                                    <h3 class="brand mt-3.5 text-lg font-bold text-[#0f291a] break-anywhere">{{ $user->nama_mhs }}</h3>
                                    <p class="font-mono text-sm font-semibold text-[#1a6b3c]">NIM {{ $user->nim }}</p>
                                    <p class="mt-0.5 text-xs text-gray-400">Sistem Informasi &middot; Angkatan {{ $user->angkatan }}</p>

                                    <dl class="mt-5 space-y-3 border-t border-[#eef4f0] pt-4 text-xs">
                                        <div class="flex items-center justify-between gap-2">
                                            <dt class="shrink-0 text-gray-400">Email</dt>
                                            <dd class="truncate font-medium text-gray-700" title="{{ $user->email }}">{{ $user->email }}</dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <dt class="text-gray-400">Jenis Kelamin</dt>
                                            <dd class="font-medium text-gray-700">{{ $user->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}</dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <dt class="text-gray-400">Semester / Kelas</dt>
                                            <dd class="font-semibold text-gray-800">Sem. {{ $user->semester }} &middot; {{ $user->kelas }}</dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <dt class="text-gray-400">No. HP</dt>
                                            <dd class="font-medium text-gray-700">{{ $user->no_hp }}</dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-2">
                                            <dt class="text-gray-400">Status</dt>
                                            <dd class="inline-flex rounded-full bg-[#e8f5ee] px-2.5 py-0.5 font-semibold capitalize text-[#1a6b3c]">{{ $user->status_mhs }}</dd>
                                        </div>
                                        <div class="border-t border-[#eef4f0] pt-3">
                                            <dt class="text-gray-400">Alamat Domisili</dt>
                                            <dd class="mt-1 break-anywhere font-medium leading-relaxed text-gray-700">{{ $user->alamat }}</dd>
                                        </div>
                                    </dl>
                                </div>
                            </div>
                        </div>

                        {{-- Form Edit Kontak & Ubah Kata Sandi --}}
                        <div class="min-w-0 space-y-6 lg:col-span-8">

                            <div class="mhs-surface p-5 sm:p-6">
                                <div class="border-b border-[#eef4f0] pb-4">
                                    <h3 class="brand text-base font-bold text-[#0f291a]">Informasi Kontak &amp; Kelas</h3>
                                    <p class="mt-0.5 text-xs text-gray-400">
                                        Perbarui kelas, nomor HP, atau alamat domisili Anda. NIM dan email akun bersifat tetap.
                                    </p>
                                </div>

                                <form method="POST" action="{{ route('mahasiswa.profile.update') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                                    @csrf
                                    @method('PATCH')

                                    <div>
                                        <label for="mhs_nim" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-500">NIM</label>
                                        <input
                                            id="mhs_nim"
                                            type="text"
                                            value="{{ $user->nim }}"
                                            disabled
                                            class="w-full cursor-not-allowed rounded-xl border border-gray-200 bg-gray-100 px-3.5 py-2.5 font-mono text-sm text-gray-500"
                                        >
                                    </div>

                                    <div>
                                        <label for="mhs_email" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-500">Email Terdaftar</label>
                                        <input
                                            id="mhs_email"
                                            type="text"
                                            value="{{ $user->email }}"
                                            disabled
                                            class="w-full cursor-not-allowed rounded-xl border border-gray-200 bg-gray-100 px-3.5 py-2.5 text-sm text-gray-500"
                                        >
                                    </div>

                                    <div>
                                        <label for="mhs_no_hp" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">No. HP / WhatsApp</label>
                                        <input
                                            id="mhs_no_hp"
                                            type="tel"
                                            name="no_hp"
                                            maxlength="15"
                                            value="{{ old('no_hp', $user->no_hp) }}"
                                            required
                                            class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm @error('no_hp') is-invalid @enderror"
                                        >
                                    </div>

                                    <div>
                                        <label for="mhs_kelas" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">Kelas</label>
                                        <input
                                            id="mhs_kelas"
                                            type="text"
                                            name="kelas"
                                            maxlength="10"
                                            value="{{ old('kelas', $user->kelas) }}"
                                            required
                                            class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm @error('kelas') is-invalid @enderror"
                                        >
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label for="mhs_alamat" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">Alamat Domisili</label>
                                        <textarea
                                            id="mhs_alamat"
                                            name="alamat"
                                            rows="2"
                                            maxlength="100"
                                            required
                                            class="officer-field w-full resize-none rounded-xl px-3.5 py-2.5 text-sm @error('alamat') is-invalid @enderror"
                                        >{{ old('alamat', $user->alamat) }}</textarea>
                                    </div>

                                    <div class="flex justify-end pt-2 sm:col-span-2">
                                        <button
                                            type="submit"
                                            class="mhs-cta-btn w-full rounded-xl px-5 py-2.5 text-sm font-semibold sm:w-auto"
                                        >
                                            Simpan Perubahan Profil
                                        </button>
                                    </div>
                                </form>
                            </div>

                            <div class="mhs-surface p-5 sm:p-6" x-data="{ showOld: false, showNew: false, showConfirm: false }">
                                <div class="border-b border-[#eef4f0] pb-4">
                                    <h3 class="brand text-base font-bold text-[#0f291a]">Keamanan Akun</h3>
                                    <p class="mt-0.5 text-xs text-gray-400">
                                        Perbarui kata sandi secara berkala (minimal 6 karakter) untuk menjaga keamanan akun Anda.
                                    </p>
                                </div>

                                <form method="POST" action="{{ route('mahasiswa.password.change') }}" class="mt-5 grid gap-4 sm:grid-cols-2">
                                    @csrf
                                    @method('PATCH')

                                    <div class="sm:col-span-2">
                                        <label for="mhs_old_password" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">Kata Sandi Lama</label>
                                        <div class="relative">
                                            <input
                                                id="mhs_old_password"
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
                                        <label for="mhs_new_password" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">Kata Sandi Baru</label>
                                        <div class="relative">
                                            <input
                                                id="mhs_new_password"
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
                                        <label for="mhs_new_password_confirmation" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-gray-600">Konfirmasi Kata Sandi</label>
                                        <div class="relative">
                                            <input
                                                id="mhs_new_password_confirmation"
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
         SLIDE-OVER DRAWER: RIWAYAT SESI PERCAKAPAN ASISTEN AI (DARI KANAN)
         ========================================================================= --}}
    <div
        x-show="aiHistoryOpen"
        x-transition.opacity
        x-cloak
        @click="aiHistoryOpen = false"
        @keydown.escape.window="aiHistoryOpen = false"
        class="fixed inset-0 z-[85] bg-[#0f291a]/45 backdrop-blur-[2px]"
    ></div>

    <aside
        x-show="aiHistoryOpen"
        x-transition:enter="transition ease-out duration-250"
        x-transition:enter-start="translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-200"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="translate-x-full"
        x-cloak
        class="fixed inset-y-0 right-0 z-[88] flex w-full max-w-sm flex-col border-l border-[#dfeae3] bg-white shadow-2xl"
        aria-label="Riwayat Sesi Asisten AI"
    >
        <div class="flex items-center justify-between gap-3 border-b border-[#eef4f0] px-5 py-4">
            <div>
                <p class="text-[10px] font-bold uppercase tracking-[0.16em] text-[#1a6b3c]">Asisten AI</p>
                <h3 class="brand text-base font-bold text-[#0f291a]">Riwayat Percakapan</h3>
            </div>
            <button
                type="button"
                @click="aiHistoryOpen = false"
                class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                aria-label="Tutup riwayat percakapan"
            >
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <div class="border-b border-[#eef4f0] p-4">
            <button
                type="button"
                @click="startNewAiSession(); aiHistoryOpen = false"
                class="mhs-cta-btn flex w-full items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-xs font-semibold"
            >
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.3" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                </svg>
                <span>Mulai Percakapan Baru</span>
            </button>
        </div>

        <div class="ai-chat-scroll flex-1 overflow-y-auto p-4">
            <template x-if="aiSessions.length === 0">
                <div class="py-12 text-center">
                    <p class="brand text-sm font-bold text-[#0f291a]">Belum ada riwayat sesi</p>
                    <p class="mt-1 text-xs leading-relaxed text-gray-400">
                        Percakapan yang Anda lakukan dengan Asisten AI akan tersimpan otomatis di sini.
                    </p>
                </div>
            </template>

            <div class="space-y-5">
                <template x-for="group in groupedAiSessions" :key="group.label">
                    <div>
                        <p class="mb-2 px-1 text-[10px] font-bold uppercase tracking-[0.16em] text-gray-400" x-text="group.label"></p>
                        <div class="space-y-1.5">
                            <template x-for="session in group.items" :key="session.session_key">
                                <div
                                    :class="aiSessionKey === session.session_key
                                        ? 'border-[#1a6b3c]/40 bg-[#edf7f1]'
                                        : 'border-transparent bg-[#f8faf9] hover:border-[#dce7e0] hover:bg-white'"
                                    class="group flex items-start gap-2 rounded-xl border p-2.5 transition"
                                >
                                    <button
                                        type="button"
                                        @click="loadAiSession(session.session_key)"
                                        class="min-w-0 flex-1 text-left"
                                    >
                                        <p
                                            :class="aiSessionKey === session.session_key ? 'text-[#1a6b3c]' : 'text-[#0f291a]'"
                                            class="truncate text-xs font-semibold leading-snug"
                                            x-text="session.title"
                                        ></p>
                                        <p class="mt-1 text-[11px] text-gray-400">
                                            <span x-text="session.time_label"></span>
                                            <span>&middot;</span>
                                            <span x-text="session.message_count + ' pesan'"></span>
                                        </p>
                                    </button>

                                    <button
                                        type="button"
                                        @click="confirmDeleteAiSession(session)"
                                        class="shrink-0 rounded-lg p-1.5 text-gray-400 transition hover:bg-rose-50 hover:text-rose-600"
                                        aria-label="Hapus sesi percakapan"
                                        title="Hapus sesi"
                                    >
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                        </svg>
                                    </button>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </aside>

    {{-- =========================================================================
         MODAL 1: BUAT / EDIT PENGADUAN
         ========================================================================= --}}
    <div
        x-show="complaintModalOpen"
        x-transition.opacity
        x-cloak
        @keydown.escape.window="closeComplaintModal()"
        class="fixed inset-0 z-[90] flex items-center justify-center bg-[#0f291a]/55 p-4 backdrop-blur-[2px]"
    >
        <div
            @click.outside="closeComplaintModal()"
            class="max-h-[92vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl"
        >
            <div class="flex items-start justify-between gap-4 border-b border-[#eef4f0] px-6 py-4">
                <div>
                    <h3 class="brand text-lg font-bold text-[#0f291a]" x-text="editMode ? 'Edit Pengaduan' : 'Buat Pengaduan Baru'"></h3>
                    <p class="text-xs text-gray-400">Identitas mahasiswa tetap bersifat anonim dari petugas bidang.</p>
                </div>
                <button
                    type="button"
                    @click="closeComplaintModal()"
                    class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                    aria-label="Tutup form pengaduan"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <form
                method="POST"
                :action="formAction"
                enctype="multipart/form-data"
                @submit="submittingComplaint = true"
                class="space-y-5 p-6"
            >
                @csrf
                <input type="hidden" name="_method" :value="editMode ? 'PUT' : 'POST'">
                <input type="hidden" name="editing_id" :value="editMode && editId ? editId : ''">

                @if ($hasComplaintErrors)
                    @include('components.form-alert')
                @endif

                <div>
                    <label for="mhs_judul" class="mb-1.5 block text-sm font-semibold text-gray-700">
                        Judul Pengaduan <span class="text-rose-500">*</span>
                    </label>
                    <input
                        id="mhs_judul"
                        type="text"
                        name="judul_pengaduan"
                        x-model="form.judul"
                        required
                        maxlength="150"
                        placeholder="Contoh: Nilai mata kuliah semester 4 belum tampil di portal akademik"
                        class="officer-field w-full rounded-xl px-4 py-2.5 text-sm placeholder:text-gray-400 @error('judul_pengaduan') is-invalid @enderror"
                    >
                </div>

                <div>
                    <label for="mhs_kategori" class="mb-1.5 block text-sm font-semibold text-gray-700">
                        Kategori Bidang <span class="text-rose-500">*</span>
                    </label>
                    <select
                        id="mhs_kategori"
                        name="id_kategori"
                        x-model="form.id_kategori"
                        required
                        class="officer-field w-full rounded-xl px-3.5 py-2.5 text-sm @error('id_kategori') is-invalid @enderror"
                    >
                        <option value="">— Pilih kategori layanan —</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id_kategori }}">{{ $category->nama_kategori }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <div class="mb-1.5 flex items-center justify-between gap-2">
                        <label for="mhs_isi" class="text-sm font-semibold text-gray-700">
                            Uraian Pengaduan <span class="text-rose-500">*</span>
                        </label>
                        <span class="text-[11px] text-gray-400" x-text="form.isi.length + ' karakter'"></span>
                    </div>
                    <textarea
                        id="mhs_isi"
                        name="isi_pengaduan"
                        x-model="form.isi"
                        rows="5"
                        required
                        minlength="10"
                        placeholder="Jelaskan kronologi, waktu kejadian, lokasi/layanan terkait, dan kendala yang dialami..."
                        class="officer-field w-full resize-y rounded-xl px-4 py-2.5 text-sm leading-relaxed placeholder:text-gray-400 @error('isi_pengaduan') is-invalid @enderror"
                    ></textarea>
                </div>

                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-gray-700">
                        Berkas Bukti <span class="font-normal text-gray-400">(opsional)</span>
                    </label>
                    <input
                        x-ref="evidenceInput"
                        type="file"
                        name="file_bukti"
                        accept=".jpg,.jpeg,.png,.pdf"
                        class="hidden"
                        @change="handleEvidence($event)"
                    >

                    <div
                        @click="$refs.evidenceInput.click()"
                        class="cursor-pointer rounded-xl border border-dashed border-[#c7d9ce] bg-[#f7fbf8] p-4 transition hover:border-[#1a6b3c] hover:bg-[#eef7f1]"
                    >
                        <template x-if="!filePreview">
                            <div class="py-2 text-center">
                                <svg class="mx-auto mb-2 h-8 w-8 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" />
                                </svg>
                                <p class="text-sm font-medium text-gray-600">Klik untuk memilih berkas bukti</p>
                                <p class="mt-1 text-xs text-gray-400">Format JPG, PNG, atau PDF &middot; Maksimal 5 MB</p>
                            </div>
                        </template>

                        <template x-if="filePreview && filePreview.isImage">
                            <div class="flex items-center gap-4">
                                <img
                                    :src="filePreview.url"
                                    :alt="filePreview.name"
                                    class="h-20 w-20 shrink-0 rounded-lg border border-gray-200 object-cover"
                                >
                                <div class="min-w-0">
                                    <p class="text-[11px] font-bold uppercase tracking-wide text-[#1a6b3c]">Pratinjau Gambar</p>
                                    <p class="mt-0.5 truncate text-sm font-semibold text-gray-800" x-text="filePreview.name"></p>
                                    <p class="mt-1 text-xs text-gray-400" x-text="filePreview.existing ? 'Berkas tersimpan. Klik untuk mengganti.' : 'Siap diunggah. Klik untuk mengganti.'"></p>
                                </div>
                            </div>
                        </template>

                        <template x-if="filePreview && !filePreview.isImage">
                            <div class="flex items-center gap-4">
                                <div class="flex h-16 w-14 shrink-0 flex-col items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-rose-600">
                                    <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                    </svg>
                                    <span class="mt-0.5 text-[9px] font-bold" x-text="filePreview.extension"></span>
                                </div>
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-semibold text-gray-800" x-text="filePreview.name"></p>
                                    <p class="mt-1 text-xs text-gray-400" x-text="filePreview.existing ? 'Berkas tersimpan. Klik untuk mengganti.' : 'Siap diunggah. Klik untuk mengganti.'"></p>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <div class="flex justify-end gap-2.5 border-t border-[#eef4f0] pt-4">
                    <button
                        type="button"
                        @click="closeComplaintModal()"
                        class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        :disabled="submittingComplaint"
                        class="mhs-cta-btn rounded-xl px-5 py-2.5 text-sm font-semibold disabled:opacity-70"
                        x-text="submittingComplaint ? 'Menyimpan...' : (editMode ? 'Simpan Perubahan' : 'Kirim Pengaduan')"
                    ></button>
                </div>
            </form>
        </div>
    </div>

    {{-- =========================================================================
         MODAL 2: BATAS KUOTA 3 PENGADUAN AKTIF
         ========================================================================= --}}
    <div
        x-show="limitModalOpen"
        x-transition.opacity
        x-cloak
        @keydown.escape.window="limitModalOpen = false"
        class="fixed inset-0 z-[95] flex items-center justify-center bg-[#0f291a]/55 p-4 backdrop-blur-[2px]"
    >
        <div
            @click.outside="limitModalOpen = false"
            class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"
        >
            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-amber-100 text-amber-600">
                <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                </svg>
            </div>
            <h3 class="brand mt-4 text-lg font-bold text-[#0f291a]">Batas Pengaduan Aktif Tercapai</h3>
            <p class="mt-2 text-sm leading-relaxed text-gray-500">
                Saat ini Anda memiliki <strong class="font-semibold text-gray-800">3 pengaduan aktif</strong> (batas maksimal). Tunggu salah satu laporan selesai ditangani sebelum mengajukan pengaduan baru.
            </p>
            <div class="mt-6 flex justify-end gap-2.5">
                <button
                    type="button"
                    @click="limitModalOpen = false; switchPage('riwayat')"
                    class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50"
                >
                    Lihat Riwayat
                </button>
                <button
                    type="button"
                    @click="limitModalOpen = false"
                    class="mhs-cta-btn rounded-xl px-5 py-2.5 text-sm font-semibold"
                >
                    Mengerti
                </button>
            </div>
        </div>
    </div>

    {{-- =========================================================================
         MODAL 3: DETAIL PENGADUAN
         ========================================================================= --}}
    <div
        x-show="detailComplaint"
        x-transition.opacity
        x-cloak
        @keydown.escape.window="detailComplaint = null"
        class="fixed inset-0 z-[96] flex items-center justify-center bg-[#0f291a]/55 p-4 backdrop-blur-[2px]"
    >
        <div
            @click.outside="detailComplaint = null"
            class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-2xl"
        >
            <div class="flex items-start justify-between gap-4 border-b border-[#eef4f0] px-6 py-5">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">
                        Detail Pengaduan #<span x-text="detailComplaint?.id"></span>
                    </p>
                    <h3 class="brand mt-1 break-words text-xl font-bold leading-snug text-[#0f291a]" x-text="detailComplaint?.title"></h3>
                </div>
                <button
                    type="button"
                    @click="detailComplaint = null"
                    class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                    aria-label="Tutup detail"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="space-y-5 p-6">
                <div class="grid grid-cols-2 gap-4 rounded-xl border border-[#e6efe9] bg-[#f7fbf8] p-4 sm:grid-cols-3">
                    <div>
                        <p class="text-[11px] text-gray-400">Status</p>
                        <div class="mt-1">
                            <span
                                :class="statusBadgeClass(detailComplaint?.status)"
                                class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold"
                                x-text="statusLabel(detailComplaint?.status)"
                            ></span>
                        </div>
                    </div>
                    <div>
                        <p class="text-[11px] text-gray-400">Kategori</p>
                        <p class="mt-1 text-xs font-semibold text-gray-800" x-text="detailComplaint?.category"></p>
                    </div>
                    <div>
                        <p class="text-[11px] text-gray-400">Tanggal Masuk</p>
                        <p class="mt-1 text-xs font-semibold text-gray-800" x-text="detailComplaint?.date"></p>
                    </div>
                </div>

                <div>
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-gray-400">Uraian Pengaduan</p>
                    <p class="mt-2 whitespace-pre-line break-words text-sm leading-7 text-gray-700" x-text="detailComplaint?.body"></p>
                </div>

                <template x-if="detailComplaint?.file && detailComplaint?.fileExists">
                    <button
                        type="button"
                        @click="openPreview(detailComplaint)"
                        class="flex w-full items-center gap-3 rounded-xl border border-[#d6e8dd] bg-[#f6fbf8] p-3.5 text-left transition hover:bg-[#eaf6ef]"
                    >
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-white text-[#1a6b3c] shadow-xs">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                            </svg>
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-[11px] font-bold uppercase tracking-wide text-[#1a6b3c]" x-text="detailComplaint?.fileLabel"></span>
                            <span class="block truncate text-xs text-gray-500" x-text="attachmentMeta(detailComplaint)"></span>
                        </span>
                        <span class="shrink-0 text-xs font-semibold text-[#1a6b3c]">Pratinjau</span>
                    </button>
                </template>

                <template x-if="detailComplaint?.reply || detailComplaint?.status === 'tidak_valid'">
                    <div
                        :class="detailComplaint?.status === 'tidak_valid' ? 'border-rose-200 bg-rose-50/75' : 'border-[#c3e6d1] bg-[#f4faf6]'"
                        class="rounded-xl border p-4"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <p
                                :class="detailComplaint?.status === 'tidak_valid' ? 'text-rose-700' : 'text-[#1a6b3c]'"
                                class="text-[11px] font-bold uppercase tracking-[0.12em]"
                                x-text="detailComplaint?.status === 'tidak_valid' ? 'Alasan Penolakan Resmi' : 'Tanggapan Resmi Petugas'"
                            ></p>
                            <span x-show="detailComplaint?.replyDate" class="text-xs text-gray-400" x-text="detailComplaint?.replyDate"></span>
                        </div>
                        <p
                            :class="detailComplaint?.status === 'tidak_valid' ? 'text-rose-900' : 'text-[#0f3d23]'"
                            class="mt-2 whitespace-pre-line break-words text-sm leading-relaxed"
                            x-text="detailComplaint?.reply || 'Pengaduan tidak memenuhi syarat dan ketentuan operasional.'"
                        ></p>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- =========================================================================
         MODAL 4: KONFIRMASI HAPUS PENGADUAN
         ========================================================================= --}}
    <div
        x-show="deleteTarget"
        x-transition.opacity
        x-cloak
        @keydown.escape.window="deleteTarget = null"
        class="fixed inset-0 z-[98] flex items-center justify-center bg-[#0f291a]/55 p-4 backdrop-blur-[2px]"
    >
        <div
            @click.outside="deleteTarget = null"
            class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"
        >
            <h3 class="brand text-lg font-bold text-[#0f291a]">Hapus Pengaduan?</h3>
            <p class="mt-2 text-sm text-gray-500">
                Pengaduan berikut akan dihapus secara permanen dan tidak dapat dikembalikan:
            </p>
            <div class="mt-4 rounded-xl border border-rose-100 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-900 break-words" x-text="deleteTarget?.title"></div>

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

    {{-- =========================================================================
         MODAL 5: PRATINJAU BERKAS LAMPIRAN (GAMBAR & PDF)
         ========================================================================= --}}
    <div
        x-show="previewFile"
        x-transition.opacity
        x-cloak
        @keydown.escape.window="previewFile = null"
        class="fixed inset-0 z-[100] flex items-center justify-center bg-[#0f291a]/75 p-4 backdrop-blur-[2px]"
    >
        <div
            @click.outside="previewFile = null"
            class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
        >
            <div class="flex items-center justify-between gap-4 border-b border-[#eef4f0] px-5 py-4">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">Pratinjau Lampiran</p>
                    <h3 class="truncate text-sm font-bold text-[#0f291a]" x-text="previewFile?.label"></h3>
                </div>
                <button
                    type="button"
                    @click="previewFile = null"
                    class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                    aria-label="Tutup pratinjau"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex flex-1 items-center justify-center overflow-auto bg-[#f3f7f4] p-4">
                <template x-if="previewFile && previewFile.isPdf">
                    <iframe :src="previewFile.url" class="h-[68vh] w-full rounded-xl border border-gray-200 bg-white"></iframe>
                </template>
                <template x-if="previewFile && !previewFile.isPdf">
                    <img :src="previewFile.url" :alt="previewFile.label" class="max-h-[68vh] max-w-full rounded-xl object-contain shadow-md">
                </template>
            </div>

            <div class="flex items-center justify-between gap-3 border-t border-[#eef4f0] px-5 py-3.5">
                <span class="text-xs text-gray-400" x-text="previewFile?.meta"></span>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="previewFile = null"
                        class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50"
                    >
                        Tutup
                    </button>
                    <a
                        x-show="previewFile?.downloadUrl"
                        :href="previewFile?.downloadUrl"
                        class="mhs-cta-btn rounded-xl px-4 py-2 text-xs font-semibold"
                    >
                        Unduh Berkas
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- =========================================================================
         MODAL 6: KONFIRMASI HAPUS SESI PERCAKAPAN AI
         ========================================================================= --}}
    <div
        x-show="aiDeleteTarget"
        x-transition.opacity
        x-cloak
        @keydown.escape.window="aiDeleteTarget = null"
        class="fixed inset-0 z-[102] flex items-center justify-center bg-[#0f291a]/55 p-4 backdrop-blur-[2px]"
    >
        <div
            @click.outside="aiDeleteTarget = null"
            class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"
        >
            <h3 class="brand text-lg font-bold text-[#0f291a]">Hapus Riwayat Percakapan?</h3>
            <p class="mt-2 text-sm text-gray-500">
                Seluruh pesan pada sesi percakapan berikut akan dihapus permanen:
            </p>
            <div class="mt-4 rounded-xl border border-rose-100 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-900 break-words" x-text="aiDeleteTarget?.title"></div>

            <div class="mt-6 flex justify-end gap-2.5">
                <button
                    type="button"
                    @click="aiDeleteTarget = null"
                    :disabled="aiDeletingSession"
                    class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50"
                >
                    Batal
                </button>
                <button
                    type="button"
                    @click="executeDeleteAiSession()"
                    :disabled="aiDeletingSession"
                    class="rounded-xl bg-rose-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-rose-700 disabled:opacity-70"
                    x-text="aiDeletingSession ? 'Menghapus...' : 'Ya, Hapus'"
                ></button>
            </div>
        </div>
    </div>
</div>

<script>
    function sliceSafeHtml(html, maxVisibleChars) {
        let out = '';
        let visible = 0;
        let i = 0;
        const openTags = [];
        const voidTags = { br: true, hr: true, img: true };

        while (i < html.length && visible < maxVisibleChars) {
            if (html[i] === '<') {
                const closeIdx = html.indexOf('>', i);
                if (closeIdx === -1) break;
                const tag = html.slice(i, closeIdx + 1);
                const match = tag.match(/^<\/?\s*([a-zA-Z0-9]+)/);
                if (match) {
                    const name = match[1].toLowerCase();
                    if (tag.startsWith('</')) {
                        const idx = openTags.lastIndexOf(name);
                        if (idx !== -1) openTags.splice(idx, 1);
                    } else if (!voidTags[name] && !tag.endsWith('/>')) {
                        openTags.push(name);
                    }
                }
                out += tag;
                i = closeIdx + 1;
                continue;
            }

            if (html[i] === '&') {
                const semiIdx = html.indexOf(';', i);
                if (semiIdx !== -1 && semiIdx - i <= 10) {
                    out += html.slice(i, semiIdx + 1);
                    i = semiIdx + 1;
                    visible++;
                    continue;
                }
            }

            out += html[i];
            i++;
            visible++;
        }

        for (let k = openTags.length - 1; k >= 0; k--) {
            out += '</' + openTags[k] + '>';
        }
        return out;
    }

    function countVisibleChars(html) {
        const stripped = html.replace(/<[^>]+>/g, '');
        return stripped.replace(/&[a-zA-Z0-9#]+;/g, 'x').length;
    }

    function studentDashboard() {
        const complaintsData = @js($pengaduanListAlpine);
        const faqsData = @js($faqListAlpine);
        const faqCategoriesData = @js($faqCategories);
        const initialAiSessions = @js($aiSessions);
        const dashboardBaseUrl = @js($dashboardBaseUrl);
        const storeUrl = @js($storeUrl);
        const pengaduanBaseUrl = @js($pengaduanBaseUrl);
        const aiChatUrl = @js($aiChatUrl);
        const aiSessionBaseUrl = @js($aiSessionBaseUrl);
        const csrfToken = @js(csrf_token());
        const oldEditingId = @js($oldEditingId);
        const initialForm = @js($initialForm);
        const hasComplaintErrors = @js($hasComplaintErrors);

        return {
            page: @js($initialPage),
            mobileNavOpen: false,
            activeTab: 'semua',
            historySearch: '',
            faqSearch: '',
            faqCategory: 'Semua',

            // Alert Inline
            successAlertVisible: true,
            profilAlertVisible: true,

            // State Modal Pengaduan
            complaintModalOpen: hasComplaintErrors,
            limitModalOpen: false,
            submittingComplaint: false,
            editMode: oldEditingId !== null,
            editId: oldEditingId,
            formAction: oldEditingId !== null ? (pengaduanBaseUrl + '/' + oldEditingId) : storeUrl,
            form: initialForm,
            filePreview: null,

            // State Modal Lainnya
            detailComplaint: null,
            deleteTarget: null,
            previewFile: null,

            // State Asisten AI
            aiSessions: initialAiSessions,
            aiSessionKey: null,
            aiMessages: [],
            aiInput: '',
            aiLoading: false,
            aiLoadingSession: false,
            aiError: '',
            aiHistoryOpen: false,
            aiDeleteTarget: null,
            aiDeletingSession: false,
            aiUidSeed: 1,
            aiTypingTimer: null,

            aiQuickFilter: 'semua',
            aiQuickFilters: [
                { key: 'semua', label: 'Semua (10)' },
                { key: 'batas', label: 'Angka Batas (4)' },
                { key: 'aturan', label: 'Aturan (4)' },
                { key: 'luar', label: 'Luar Pedoman (2)' },
            ],
            aiQuickPrompts: [
                {
                    code: 'Q01',
                    group: 'batas',
                    tag: 'A1',
                    label: 'Angka Batas IPS 2,99',
                    question: 'IPS saya semester lalu 2,99. Apakah semester depan saya boleh mengambil 24 SKS?',
                },
                {
                    code: 'Q02',
                    group: 'batas',
                    tag: 'A1',
                    label: 'Angka Batas IPS 2,50',
                    question: 'Jika IPS saya tepat 2,50, berapa maksimal SKS yang boleh saya ambil semester depan?',
                },
                {
                    code: 'Q03',
                    group: 'batas',
                    tag: 'A7',
                    label: 'Angka Batas IPK Sempro',
                    question: 'Saya sudah lulus tepat 120 SKS, tetapi IPK saya saat ini 2,74. Apakah saya sudah boleh mengajukan seminar proposal skripsi?',
                },
                {
                    code: 'Q04',
                    group: 'batas',
                    tag: 'A8',
                    label: 'Telat Registrasi 15 Hari',
                    question: 'Saya terlambat melakukan registrasi ulang selama 15 hari setelah jadwal berakhir. Apakah masih bisa dilayani dengan persetujuan Wakil Dekan?',
                },
                {
                    code: 'Q05',
                    group: 'aturan',
                    tag: 'A2–A3',
                    label: 'Cuti 2 Semester Berturut',
                    question: 'Saya mahasiswa semester 2 dan ingin mengajukan cuti akademik 2 semester berturut-turut. Apakah diperbolehkan, dan apakah masa cuti mengurangi batas masa studi?',
                },
                {
                    code: 'Q06',
                    group: 'aturan',
                    tag: 'A3–A5',
                    label: 'Nonaktif vs Cuti Resmi',
                    question: 'Saya pernah tidak registrasi 1 semester tanpa izin cuti dan pernah cuti resmi 1 semester. Bagaimana status dan pengaruh keduanya terhadap batas masa studi sarjana?',
                },
                {
                    code: 'Q07',
                    group: 'aturan',
                    tag: 'A6',
                    label: 'Nilai Mengulang Mata Kuliah',
                    question: 'Nilai mata kuliah Basis Data saya sebelumnya C, lalu saya mengulang di semester berikutnya namun mendapat nilai D. Nilai mana yang dipakai?',
                },
                {
                    code: 'Q08',
                    group: 'aturan',
                    tag: 'A5 & A8',
                    label: 'Telat Registrasi 10 Hari',
                    question: 'Jadwal registrasi berakhir 10 hari yang lalu dan saya belum mendaftar ulang. Apa yang harus saya lakukan agar tidak dinyatakan nonaktif?',
                },
                {
                    code: 'Q09',
                    group: 'luar',
                    tag: 'Eskalasi',
                    label: 'Denda & Cicilan UKT',
                    question: 'Berapa nominal denda keterlambatan pembayaran UKT dan bagaimana syarat pengajuan cicilan UKT?',
                },
                {
                    code: 'Q10',
                    group: 'luar',
                    tag: 'Eskalasi',
                    label: 'Syarat TOEFL & BTQ Sidang',
                    question: 'Apakah syarat pendaftaran sidang munaqasyah atau sidang skripsi mewajibkan sertifikat TOEFL minimal 450 dan lulus ujian baca Al-Qur\'an?',
                },
            ],

            activeCount: @js((int) $activeCount),
            complaints: complaintsData,
            faqs: faqsData,
            faqCategories: faqCategoriesData,

            historyTabs: [
                { key: 'semua', label: 'Semua' },
                { key: 'pending', label: 'Pending' },
                { key: 'diproses', label: 'Diproses' },
                { key: 'selesai', label: 'Selesai' },
                { key: 'tidak_valid', label: 'Tidak Valid' },
            ],

            guides: [
                {
                    title: 'Tata Cara Membuat Pengaduan',
                    open: true,
                    points: [
                        'Klik tombol "Buat Pengaduan" pada sidebar atau halaman Dashboard.',
                        'Pilih kategori bidang yang paling sesuai dengan pokok masalah.',
                        'Tulis judul ringkas serta uraian kronologi yang jelas dan spesifik.',
                        'Lampirkan berkas bukti pendukung jika ada (opsional, maks. 5 MB).',
                    ],
                },
                {
                    title: 'Etika & Kerahasiaan Pelapor',
                    open: false,
                    points: [
                        'Gunakan bahasa yang sopan, objektif, dan dapat dipertanggungjawabkan.',
                        'Identitas mahasiswa bersifat anonim dan tidak ditampilkan kepada petugas.',
                        'Hindari laporan fiktif, kata kasar, atau informasi yang menyesatkan.',
                    ],
                },
                {
                    title: 'Aturan Kuota & Pengubahan Data',
                    open: false,
                    points: [
                        'Setiap mahasiswa dapat memiliki maksimal 3 pengaduan aktif bersamaan.',
                        'Isi laporan dan bukti masih dapat diubah atau dihapus selama status Pending.',
                        'Laporan dikunci otomatis setelah mulai diproses atau selesai.',
                    ],
                },
                {
                    title: 'Ketentuan Berkas Bukti',
                    open: false,
                    points: [
                        'Maksimal 1 berkas bukti per pengaduan dengan ukuran hingga 5 MB.',
                        'Format yang diterima: JPG, JPEG, PNG, atau PDF.',
                        'Pastikan tangkapan layar atau slip pembayaran terbaca jelas.',
                    ],
                },
            ],

            get filteredComplaints() {
                const query = this.historySearch.trim().toLowerCase();
                return this.complaints.filter((item) => {
                    const statusMatch = this.activeTab === 'semua' || item.status === this.activeTab;
                    const searchMatch = !query
                        || item.title.toLowerCase().includes(query)
                        || item.body.toLowerCase().includes(query)
                        || item.category.toLowerCase().includes(query);
                    return statusMatch && searchMatch;
                });
            },

            get filteredFaqs() {
                const query = this.faqSearch.trim().toLowerCase();
                return this.faqs.filter((faq) => {
                    const categoryMatch = this.faqCategory === 'Semua' || faq.category === this.faqCategory;
                    const searchMatch = !query
                        || faq.question.toLowerCase().includes(query)
                        || faq.answer.toLowerCase().includes(query);
                    return categoryMatch && searchMatch;
                });
            },

            get groupedAiSessions() {
                const order = ['Hari Ini', 'Kemarin', 'Sebelumnya'];
                const buckets = { 'Hari Ini': [], 'Kemarin': [], 'Sebelumnya': [] };
                this.aiSessions.forEach((s) => {
                    const key = buckets[s.group] ? s.group : 'Sebelumnya';
                    buckets[key].push(s);
                });
                return order
                    .filter((label) => buckets[label].length > 0)
                    .map((label) => ({ label, items: buckets[label] }));
            },

            get filteredAiQuickPrompts() {
                if (this.aiQuickFilter === 'semua') return this.aiQuickPrompts;
                return this.aiQuickPrompts.filter((p) => p.group === this.aiQuickFilter);
            },

            pageLabel() {
                const labels = {
                    dashboard: 'Dashboard',
                    riwayat: 'Riwayat Pengaduan',
                    asisten: 'Asisten AI',
                    faq: 'FAQ & Bantuan',
                    profil: 'Profil Saya',
                };
                return labels[this.page] || 'Dashboard';
            },

            switchPage(target) {
                this.mobileNavOpen = false;
                this.page = target;
                window.scrollTo({ top: 0, behavior: 'smooth' });
                const nextUrl = target === 'dashboard'
                    ? dashboardBaseUrl
                    : dashboardBaseUrl + '?page=' + encodeURIComponent(target);
                window.history.replaceState({}, '', nextUrl);
            },

            openHistoryWithStatus(statusKey) {
                this.activeTab = statusKey;
                this.switchPage('riwayat');
            },

            statusLabel(status) {
                const map = {
                    pending: 'Pending',
                    diproses: 'Diproses',
                    selesai: 'Selesai',
                    tidak_valid: 'Tidak Valid',
                };
                return map[status] || status || '-';
            },

            statusBadgeClass(status) {
                const map = {
                    pending: 'badge-pending',
                    diproses: 'badge-diproses',
                    selesai: 'badge-selesai',
                    tidak_valid: 'badge-tidakvalid',
                };
                return map[status] || 'bg-gray-100 text-gray-700';
            },

            statusBorderClass(status) {
                const map = {
                    pending: 'border-l-amber-400',
                    diproses: 'border-l-blue-500',
                    selesai: 'border-l-[#1a6b3c]',
                    tidak_valid: 'border-l-rose-500',
                };
                return map[status] || 'border-l-gray-300';
            },

            statusCount(key) {
                if (key === 'semua') return this.complaints.length;
                return this.complaints.filter((item) => item.status === key).length;
            },

            attachmentMeta(item) {
                if (!item) return '';
                const parts = [item.fileExt];
                if (item.fileSize) parts.push(item.fileSize);
                parts.push('Klik untuk pratinjau');
                return parts.join(' · ');
            },

            deleteUrl(id) {
                return pengaduanBaseUrl + '/' + id;
            },

            openCreateComplaint() {
                if (this.activeCount >= 3) {
                    this.limitModalOpen = true;
                    return;
                }
                this.editMode = false;
                this.editId = null;
                this.submittingComplaint = false;
                this.formAction = storeUrl;
                this.form = { judul: '', id_kategori: '', isi: '' };
                this.clearFilePreview();
                if (this.$refs.evidenceInput) this.$refs.evidenceInput.value = '';
                this.complaintModalOpen = true;
            },

            openCreateComplaintFromAi(msg) {
                if (this.activeCount >= 3) {
                    this.limitModalOpen = true;
                    return;
                }
                this.editMode = false;
                this.editId = null;
                this.submittingComplaint = false;
                this.formAction = storeUrl;
                this.form = {
                    judul: msg.suggested_title || '',
                    id_kategori: msg.suggested_category_id ? String(msg.suggested_category_id) : '',
                    isi: '',
                };
                this.clearFilePreview();
                if (this.$refs.evidenceInput) this.$refs.evidenceInput.value = '';
                this.complaintModalOpen = true;
            },

            openEditComplaint(item) {
                this.editMode = true;
                this.editId = item.id;
                this.submittingComplaint = false;
                this.formAction = pengaduanBaseUrl + '/' + item.id;
                this.form = {
                    judul: item.title,
                    id_kategori: String(item.categoryId || ''),
                    isi: item.body,
                };
                this.clearFilePreview();
                if (this.$refs.evidenceInput) this.$refs.evidenceInput.value = '';
                if (item.file && item.fileExists) {
                    this.filePreview = {
                        name: item.fileLabel || item.file,
                        extension: item.fileExt,
                        isImage: item.isImage,
                        url: item.previewUrl,
                        existing: true,
                    };
                }
                this.complaintModalOpen = true;
            },

            closeComplaintModal() {
                this.complaintModalOpen = false;
                this.clearFilePreview();
            },

            handleEvidence(event) {
                const file = event.target.files[0];
                if (!file) return;
                this.clearFilePreview();
                const extension = (file.name.split('.').pop() || 'FILE').toUpperCase();
                this.filePreview = {
                    name: file.name,
                    extension,
                    isImage: file.type.startsWith('image/'),
                    url: URL.createObjectURL(file),
                    existing: false,
                };
            },

            clearFilePreview() {
                if (this.filePreview && !this.filePreview.existing && this.filePreview.url) {
                    URL.revokeObjectURL(this.filePreview.url);
                }
                this.filePreview = null;
            },

            openDetail(item) {
                this.detailComplaint = item;
            },

            openDeleteConfirm(item) {
                this.deleteTarget = item;
            },

            openPreview(item) {
                if (!item || !item.fileExists || !item.previewUrl) return;
                const metaParts = [item.fileExt];
                if (item.fileSize) metaParts.push(item.fileSize);
                this.previewFile = {
                    label: (item.fileLabel || 'Berkas Lampiran') + ' — Pengaduan #' + item.id,
                    meta: metaParts.join(' · '),
                    url: item.previewUrl,
                    downloadUrl: item.downloadUrl,
                    isPdf: item.isPdf,
                };
            },

            // =================================================================
            // LOGIKA ASISTEN AI (CHAT, TYPEWRITER HALUS, & RIWAYAT SESI)
            // =================================================================

            activeAiSessionTitle() {
                const found = this.aiSessions.find((s) => s.session_key === this.aiSessionKey);
                return found ? found.title : 'Percakapan aktif';
            },

            stopTypingAnimation() {
                if (this.aiTypingTimer) {
                    clearInterval(this.aiTypingTimer);
                    this.aiTypingTimer = null;
                }
                this.aiMessages.forEach((m) => {
                    if (m.typing) {
                        m.displayHtml = m.html;
                        m.typing = false;
                    }
                });
            },

            scrollAiToBottom(smooth = true) {
                this.$nextTick(() => {
                    const box = this.$refs.aiScrollArea;
                    if (!box) return;
                    box.scrollTo({
                        top: box.scrollHeight,
                        behavior: smooth ? 'smooth' : 'auto',
                    });
                });
            },

            autoResizeAiInput() {
                const el = this.$refs.aiInput;
                if (!el) return;
                el.style.height = 'auto';
                el.style.height = Math.min(el.scrollHeight, 128) + 'px';
            },

            startNewAiSession() {
                this.stopTypingAnimation();
                this.aiSessionKey = null;
                this.aiMessages = [];
                this.aiError = '';
                this.aiLoading = false;
                this.aiLoadingSession = false;
            },

            sendQuickPrompt(text) {
                if (this.aiLoading) return;
                this.aiInput = text;
                this.sendAiMessage();
            },

            async sendAiMessage() {
                const text = this.aiInput.trim();
                if (this.aiLoading || text.length < 2) return;

                this.stopTypingAnimation();
                this.aiError = '';
                this.aiInput = '';
                this.$nextTick(() => this.autoResizeAiInput());

                const nowLabel = new Date().toLocaleTimeString('id-ID', {
                    hour: '2-digit',
                    minute: '2-digit',
                }).replace('.', ':') + ' WIB';

                const userUid = 'u-' + (++this.aiUidSeed);
                this.aiMessages.push({
                    uid: userUid,
                    role: 'user',
                    content: text,
                    html: '',
                    displayHtml: '',
                    citations: [],
                    suggest_complaint: false,
                    suggested_category_id: null,
                    suggested_category_name: null,
                    suggested_title: null,
                    is_fallback: false,
                    typing: false,
                    time: nowLabel,
                });

                this.aiLoading = true;
                this.scrollAiToBottom(true);

                const removeTempUser = () => {
                    this.aiMessages = this.aiMessages.filter((m) => m.uid !== userUid);
                };

                try {
                    const response = await fetch(aiChatUrl, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        body: JSON.stringify({
                            message: text,
                            session_key: this.aiSessionKey,
                        }),
                    });

                    if (response.status === 429) {
                        removeTempUser();
                        this.aiInput = text;
                        this.aiError = 'Terlalu banyak pertanyaan dalam 1 menit. Silakan tunggu beberapa detik sebelum mengirim lagi.';
                        return;
                    }

                    if (response.status === 419 || response.status === 401) {
                        removeTempUser();
                        this.aiError = 'Sesi login Anda telah berakhir. Silakan muat ulang halaman dan masuk kembali.';
                        return;
                    }

                    const payload = await response.json();

                    if (!response.ok) {
                        removeTempUser();
                        this.aiInput = text;
                        const firstErr = payload?.errors?.message?.[0] || payload?.message || 'Gagal mengirim pesan. Silakan coba lagi.';
                        this.aiError = firstErr;
                        return;
                    }

                    if (payload.persisted && payload.session_key) {
                        this.aiSessionKey = payload.session_key;
                    }

                    if (Array.isArray(payload.sessions)) {
                        this.aiSessions = payload.sessions;
                    }

                    if (payload.user_message?.time) {
                        const reactiveUser = this.aiMessages.find((m) => m.uid === userUid);
                        if (reactiveUser) {
                            reactiveUser.time = payload.user_message.time;
                        }
                    }

                    const bot = payload.assistant_message || {};
                    const fallbackHtml = bot.content
                        ? '<p>' + bot.content.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/\n/g, '<br>') + '</p>'
                        : '';
                    const fullHtml = bot.html || fallbackHtml;
                    const botUid = 'a-' + (++this.aiUidSeed);

                    this.aiMessages.push({
                        uid: botUid,
                        role: 'assistant',
                        content: bot.content || '',
                        html: fullHtml,
                        displayHtml: '',
                        citations: Array.isArray(bot.citations) ? bot.citations : [],
                        suggest_complaint: Boolean(bot.suggest_complaint),
                        suggested_category_id: bot.suggested_category_id || null,
                        suggested_category_name: bot.suggested_category_name || null,
                        suggested_title: bot.suggested_title || null,
                        is_fallback: Boolean(bot.is_fallback),
                        typing: true,
                        time: bot.time || nowLabel,
                    });

                    this.animateAssistantReply(botUid);
                } catch (err) {
                    removeTempUser();
                    this.aiInput = text;
                    this.aiError = 'Koneksi ke server terputus. Periksa jaringan internet Anda lalu coba kirim ulang.';
                } finally {
                    this.aiLoading = false;
                }
            },

            animateAssistantReply(botUid) {
                const getTarget = () => this.aiMessages.find((m) => m.uid === botUid);
                const initialTarget = getTarget();
                if (!initialTarget) return;

                const fullHtml = initialTarget.html || '';
                const totalChars = countVisibleChars(fullHtml);

                if (totalChars <= 0) {
                    initialTarget.displayHtml = fullHtml;
                    initialTarget.typing = false;
                    return;
                }

                // Kecepatan ketik responsif (halus namun tuntas < 0,8 detik meski jawaban panjang)
                const step = totalChars > 450 ? 18 : (totalChars > 220 ? 12 : 8);
                let cursor = Math.min(totalChars, step);

                // Tampilkan potongan pertama seketika agar gelembung tidak pernah kosong
                initialTarget.displayHtml = sliceSafeHtml(fullHtml, cursor);
                this.scrollAiToBottom(false);

                if (cursor >= totalChars) {
                    initialTarget.displayHtml = fullHtml;
                    initialTarget.typing = false;
                    this.scrollAiToBottom(true);
                    return;
                }

                this.aiTypingTimer = setInterval(() => {
                    const target = getTarget();
                    if (!target) {
                        clearInterval(this.aiTypingTimer);
                        this.aiTypingTimer = null;
                        return;
                    }

                    cursor = Math.min(totalChars, cursor + step);
                    target.displayHtml = sliceSafeHtml(fullHtml, cursor);
                    this.scrollAiToBottom(false);

                    if (cursor >= totalChars) {
                        clearInterval(this.aiTypingTimer);
                        this.aiTypingTimer = null;
                        target.displayHtml = fullHtml;
                        target.typing = false;
                        this.scrollAiToBottom(true);
                    }
                }, 18);
            },

            async loadAiSession(sessionKey) {
                if (!sessionKey) return;
                this.stopTypingAnimation();
                this.aiHistoryOpen = false;
                this.aiError = '';
                this.aiLoadingSession = true;

                try {
                    const response = await fetch(aiSessionBaseUrl + '/' + encodeURIComponent(sessionKey), {
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    if (!response.ok) {
                        this.aiError = 'Gagal memuat riwayat percakapan tersebut.';
                        return;
                    }

                    const payload = await response.json();
                    this.aiSessionKey = payload.session_key || sessionKey;
                    this.aiMessages = (payload.messages || []).map((m) => ({
                        uid: 'h-' + (++this.aiUidSeed),
                        role: m.role,
                        content: m.content || '',
                        html: m.html || '',
                        displayHtml: m.html || '',
                        citations: Array.isArray(m.citations) ? m.citations : [],
                        suggest_complaint: Boolean(m.suggest_complaint),
                        suggested_category_id: m.suggested_category_id || null,
                        suggested_category_name: m.suggested_category_name || null,
                        suggested_title: m.suggested_title || null,
                        is_fallback: Boolean(m.is_fallback),
                        typing: false,
                        time: m.time || '',
                    }));

                    this.scrollAiToBottom(false);
                } catch (err) {
                    this.aiError = 'Tidak dapat terhubung ke server untuk memuat sesi.';
                } finally {
                    this.aiLoadingSession = false;
                }
            },

            confirmDeleteAiSession(session) {
                this.aiDeleteTarget = session;
            },

            async executeDeleteAiSession() {
                if (!this.aiDeleteTarget || this.aiDeletingSession) return;
                const targetKey = this.aiDeleteTarget.session_key;
                this.aiDeletingSession = true;

                try {
                    const response = await fetch(aiSessionBaseUrl + '/' + encodeURIComponent(targetKey), {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                    });

                    if (response.ok) {
                        const payload = await response.json();
                        if (Array.isArray(payload.sessions)) {
                            this.aiSessions = payload.sessions;
                        } else {
                            this.aiSessions = this.aiSessions.filter((s) => s.session_key !== targetKey);
                        }
                        if (this.aiSessionKey === targetKey) {
                            this.startNewAiSession();
                        }
                        this.aiDeleteTarget = null;
                    } else {
                        this.aiError = 'Gagal menghapus sesi percakapan.';
                        this.aiDeleteTarget = null;
                    }
                } catch (err) {
                    this.aiError = 'Koneksi terputus saat menghapus sesi percakapan.';
                    this.aiDeleteTarget = null;
                } finally {
                    this.aiDeletingSession = false;
                }
            },

            init() {
                window.addEventListener('resize', () => {
                    if (window.innerWidth >= 1024) {
                        this.mobileNavOpen = false;
                    }
                });
            },
        };
    }
</script>
@endsection