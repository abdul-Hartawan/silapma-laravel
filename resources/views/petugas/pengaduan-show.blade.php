@extends('layouts.app', ['title' => 'Detail Pengaduan #' . $complaint->id_pengaduan . ' — SILAPMA'])

@section('content')
@php
    $officerInitials = collect(preg_split('/\s+/', trim($user->nama_petugas)))
        ->filter()
        ->take(2)
        ->map(fn (string $part) => strtoupper(substr($part, 0, 1)))
        ->implode('') ?: 'P';

    $status = $complaint->status_pengaduan;
    $isOpen = in_array($status, ['pending', 'diproses'], true);
    $isInvalid = $status === 'tidak_valid';
    $isResolved = $status === 'selesai';
    $isFinal = $isResolved || $isInvalid;
    $wasProcessed = (bool) ($tracking['was_processed'] ?? false);

    // Tautan kembali kontekstual ke halaman status pengaduan yang sesuai
    $backRoute = match ($status) {
        'diproses' => route('petugas.dashboard', ['page' => 'diproses']),
        'selesai' => route('petugas.dashboard', ['page' => 'selesai', 'arsip' => 'selesai']),
        'tidak_valid' => route('petugas.dashboard', ['page' => 'selesai', 'arsip' => 'tidak_valid']),
        default => route('petugas.dashboard', ['page' => 'pending']),
    };

    $backLabel = match ($status) {
        'diproses' => 'Pengaduan Diproses',
        'selesai' => 'Pengaduan Selesai',
        'tidak_valid' => 'Arsip Tidak Valid',
        default => 'Pengaduan Pending',
    };

    $officialReply = $complaint->tanggapan->sortByDesc('id_tanggapan')->first();

    $handlingDuration = null;
    if ($officialReply && $complaint->tanggal_pengaduan && $officialReply->tanggal_tanggapan) {
        $days = (int) $complaint->tanggal_pengaduan->diffInDays($officialReply->tanggal_tanggapan);
        $handlingDuration = $days === 0 ? 'Di hari yang sama' : $days . ' hari';
    }

    $initialDecisionTab = $errors->has('alasan') ? 'invalidate' : 'resolve';
    $oldTanggapan = old('tanggapan', '');
    $oldAlasan = old('alasan', '');

    $timelineDotStyles = [
        'amber' => 'bg-amber-400 ring-amber-100',
        'blue' => 'bg-blue-600 ring-blue-100',
        'green' => 'bg-[#1a6b3c] ring-[#e8f5ee]',
        'rose' => 'bg-rose-600 ring-rose-100',
    ];

    $timelineBadgeStyles = [
        'amber' => 'bg-amber-100 text-amber-800',
        'blue' => 'bg-blue-100 text-blue-800',
        'green' => 'bg-emerald-100 text-emerald-800',
        'rose' => 'bg-rose-100 text-rose-800',
    ];
@endphp

<div
    x-data="officerComplaintDetail()"
    x-cloak
    class="min-h-screen bg-[#f4f7f5] text-gray-800"
>
    {{-- =====================================================================
         TOPBAR INSTITUSI RINGKAS
         ===================================================================== --}}
    <header class="sticky top-0 z-30 border-b border-gray-200/80 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-3.5 sm:px-6 lg:px-10">
            <div class="flex min-w-0 items-center gap-3">
                <a
                    href="{{ route('petugas.dashboard') }}"
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#1a6b3c] text-white transition hover:bg-[#0f3d23]"
                    aria-label="Kembali ke Dashboard Petugas"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4 6.5v5.25c0 4.9 3.4 9.35 8 10.5 4.6-1.15 8-5.6 8-10.5V6.5L12 3Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="m9.25 12.25 1.85 1.85 3.8-4.1" />
                    </svg>
                </a>
                <div class="min-w-0">
                    <div class="flex items-center gap-2">
                        <a href="{{ route('petugas.dashboard') }}" class="brand truncate text-sm font-bold tracking-wide text-gray-900 sm:text-base">
                            SILAPMA
                        </a>
                        <span class="hidden text-gray-300 sm:inline">/</span>
                        <span class="hidden truncate text-xs font-semibold text-[#1a6b3c] sm:inline">
                            Bidang {{ $category?->nama_kategori ?? 'Umum' }}
                        </span>
                    </div>
                    <p class="truncate text-[11px] text-gray-400 sm:hidden">
                        Bidang {{ $category?->nama_kategori ?? 'Umum' }}
                    </p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-3">
                <a
                    href="{{ route('petugas.dashboard', ['page' => 'profil']) }}"
                    class="flex items-center gap-2.5 rounded-xl px-2 py-1 transition hover:bg-[#f4f7f5]"
                >
                    <div class="flex h-8 w-8 items-center justify-center rounded-full bg-[#e8f5ee] text-xs font-bold text-[#1a6b3c]">
                        {{ $officerInitials }}
                    </div>
                    <div class="hidden text-left sm:block">
                        <p class="max-w-[160px] truncate text-xs font-semibold text-gray-800">{{ $user->nama_petugas }}</p>
                        <p class="max-w-[160px] truncate text-[11px] text-gray-400">{{ $user->jabatan }}</p>
                    </div>
                </a>
            </div>
        </div>
    </header>

    {{-- =====================================================================
         KONTEN UTAMA: BERKAS PENGADUAN (8 KOLOM) + PANEL TINDAK LANJUT (4 KOLOM)
         ===================================================================== --}}
    <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-10 lg:py-9">

        {{-- Baris Navigasi Kembali & Nomor Tiket --}}
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <a
                href="{{ $backRoute }}"
                class="group inline-flex items-center gap-2 text-sm font-semibold text-[#1a6b3c] transition hover:text-[#0f3d23]"
            >
                <svg class="h-4 w-4 transition-transform group-hover:-translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
                </svg>
                <span>Kembali ke {{ $backLabel }}</span>
            </a>

            <div class="flex items-center gap-2 text-xs text-gray-400">
                <span>Tiket</span>
                <span class="rounded-md bg-white px-2 py-0.5 font-mono font-semibold text-gray-700 ring-1 ring-gray-200">
                    #{{ str_pad((string) $complaint->id_pengaduan, 4, '0', STR_PAD_LEFT) }}
                </span>
            </div>
        </div>

        {{-- Alert Success Inline --}}
        @if (session('complaint_success'))
            <div
                x-show="alertVisible"
                x-transition
                role="alert"
                class="mb-6 flex items-center gap-3 rounded-xl border border-[#c3e6d1] bg-[#e8f5ee] px-4 py-3.5 text-sm font-medium text-[#0f3d23]"
            >
                <svg class="h-5 w-5 shrink-0 text-[#1a6b3c]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                </svg>
                <span class="min-w-0 flex-1">{{ session('complaint_success') }}</span>
                <button
                    type="button"
                    @click="alertVisible = false"
                    class="rounded-lg p-1 text-[#1a6b3c]/70 transition hover:bg-[#c3e6d1]/60 hover:text-[#0f3d23]"
                    aria-label="Tutup pemberitahuan"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        @endif

        {{-- Alert Error Validasi --}}
        @if ($errors->any())
            <div class="mb-6">
                @include('components.form-alert')
            </div>
        @endif

        <div class="grid items-start gap-6 lg:grid-cols-12">

            {{-- =================================================================
                 KOLOM KIRI (8 KOLOM): BERKAS PENGADUAN, TANGGAPAN, & JEJAK STATUS
                 ================================================================= --}}
            <div class="min-w-0 space-y-6 lg:col-span-8">

                {{-- Kartu Dossier Utama --}}
                <article class="officer-surface overflow-hidden">
                    <div class="h-1 w-full {{ $isInvalid ? 'bg-rose-500' : ($isResolved ? 'bg-[#1a6b3c]' : ($status === 'diproses' ? 'bg-blue-500' : 'bg-amber-400')) }}"></div>

                    <div class="p-5 sm:p-8">
                        {{-- Header Berkas --}}
                        <div class="flex flex-wrap items-start justify-between gap-4">
                            <div class="min-w-0 flex-1">
                                <p class="text-xs font-semibold uppercase tracking-[0.16em] text-[#1a6b3c]">
                                    Bidang {{ $complaint->kategori?->nama_kategori ?? 'Umum' }}
                                </p>
                                <h1 class="brand mt-2 break-words text-2xl font-bold leading-snug tracking-tight text-gray-900 sm:text-[1.75rem]">
                                    {{ $complaint->judul_pengaduan }}
                                </h1>
                            </div>

                            <x-status-badge :status="$status" class="shrink-0 px-3 py-1.5 text-xs" />
                        </div>

                        {{-- Strip Metadata Pelapor (Menjaga Anonimitas SILAPMA) --}}
                        <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 border-y border-gray-100 py-3.5 text-xs text-gray-500">
                            <span class="inline-flex items-center gap-1.5 font-medium text-gray-700">
                                <svg class="h-4 w-4 text-[#1a6b3c]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z" />
                                </svg>
                                Pelapor Anonim (Mahasiswa SI UINSU)
                            </span>

                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                </svg>
                                Diajukan {{ optional($complaint->tanggal_pengaduan)->format('d M Y') }}
                            </span>

                            <span class="inline-flex items-center gap-1.5">
                                <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13" />
                                </svg>
                                {{ $evidence['has_record'] ? 'Dengan Lampiran Bukti' : 'Tanpa Lampiran' }}
                            </span>
                        </div>

                        {{-- Alur Progres Penanganan 3 Tahap (Reflektif terhadap Riwayat Diproses) --}}
                        <div class="mt-6 rounded-xl border border-gray-100 bg-[#f8faf9] px-4 py-3.5 sm:px-5">
                            <ol class="grid grid-cols-3 gap-2 text-xs">
                                {{-- Tahap 1: Diterima --}}
                                <li class="flex items-center gap-2">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#1a6b3c] text-[11px] font-bold text-white">
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                        </svg>
                                    </span>
                                    <span class="min-w-0 truncate font-semibold text-gray-800">Diterima</span>
                                </li>

                                {{-- Tahap 2: Diproses --}}
                                <li class="flex items-center gap-2">
                                    @if ($status === 'diproses')
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-blue-600 text-[11px] font-bold text-white">
                                            2
                                        </span>
                                        <span class="min-w-0 truncate font-semibold text-blue-700">Diproses</span>
                                    @elseif ($wasProcessed && $isFinal)
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#1a6b3c] text-[11px] font-bold text-white">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                            </svg>
                                        </span>
                                        <span class="min-w-0 truncate font-semibold text-gray-800">Pernah Diproses</span>
                                    @elseif ($isFinal)
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-dashed border-gray-300 bg-white text-[11px] font-semibold text-gray-400">
                                            &ndash;
                                        </span>
                                        <span class="min-w-0 truncate text-gray-400">Tanpa Proses</span>
                                    @else
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-gray-300 bg-white text-[11px] font-bold text-gray-400">
                                            2
                                        </span>
                                        <span class="min-w-0 truncate text-gray-400">Diproses</span>
                                    @endif
                                </li>

                                {{-- Tahap 3: Keputusan Akhir --}}
                                <li class="flex items-center gap-2">
                                    @if ($isResolved)
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#1a6b3c] text-[11px] font-bold text-white">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                                            </svg>
                                        </span>
                                        <span class="min-w-0 truncate font-semibold text-[#1a6b3c]">Selesai</span>
                                    @elseif ($isInvalid)
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-rose-600 text-[11px] font-bold text-white">
                                            <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                                            </svg>
                                        </span>
                                        <span class="min-w-0 truncate font-semibold text-rose-700">Tidak Valid</span>
                                    @else
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-gray-300 bg-white text-[11px] font-bold text-gray-400">
                                            3
                                        </span>
                                        <span class="min-w-0 truncate text-gray-400">Selesai</span>
                                    @endif
                                </li>
                            </ol>
                        </div>

                        {{-- Isi Pengaduan --}}
                        <div class="mt-7">
                            <h2 class="text-[11px] font-bold uppercase tracking-[0.14em] text-gray-400">
                                Uraian Pengaduan
                            </h2>
                            <div class="mt-3 whitespace-pre-line break-words text-[15px] leading-7 text-gray-700">
                                {{ $complaint->isi_pengaduan }}
                            </div>
                        </div>

                        {{-- Bagian Lampiran Bukti --}}
                        <div class="mt-8 border-t border-gray-100 pt-6">
                            <h2 class="text-[11px] font-bold uppercase tracking-[0.14em] text-gray-400">
                                Berkas Lampiran Bukti
                            </h2>

                            @if ($evidence['exists'])
                                <div class="mt-3 flex flex-col gap-4 rounded-xl border border-[#c3e6d1]/90 bg-[#f6fbf8] p-4 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="flex min-w-0 items-center gap-3.5">
                                        @if ($evidence['is_image'])
                                            <button
                                                type="button"
                                                @click="openEvidenceModal()"
                                                class="group relative h-14 w-14 shrink-0 overflow-hidden rounded-lg border border-gray-200 bg-white shadow-xs"
                                                aria-label="Pratinjau gambar bukti"
                                            >
                                                <img
                                                    src="{{ $evidence['preview_url'] }}"
                                                    alt="Lampiran bukti pengaduan"
                                                    class="h-full w-full object-cover transition duration-200 group-hover:scale-105"
                                                >
                                            </button>
                                        @else
                                            <div class="flex h-14 w-12 shrink-0 flex-col items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-rose-600">
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m2.25 0H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                                </svg>
                                                <span class="mt-0.5 text-[9px] font-bold tracking-wider">{{ $evidence['extension'] }}</span>
                                            </div>
                                        @endif

                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-semibold text-gray-800" title="{{ $evidence['name'] }}">
                                                {{ $evidence['name'] }}
                                            </p>
                                            <p class="mt-0.5 text-xs text-gray-500">
                                                {{ $evidence['extension'] }}
                                                @if ($evidence['size_label'])
                                                    &middot; {{ $evidence['size_label'] }}
                                                @endif
                                                &middot; Penyimpanan Terproteksi
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex shrink-0 items-center gap-2">
                                        @if ($evidence['is_image'] || $evidence['is_pdf'])
                                            <button
                                                type="button"
                                                @click="openEvidenceModal()"
                                                class="flex-1 rounded-xl border border-[#1a6b3c]/30 bg-white px-3.5 py-2 text-xs font-semibold text-[#1a6b3c] transition hover:bg-[#e8f5ee] sm:flex-none"
                                            >
                                                Pratinjau
                                            </button>
                                        @endif
                                        <a
                                            href="{{ $evidence['download_url'] }}"
                                            class="officer-submit-btn flex-1 rounded-xl px-3.5 py-2 text-center text-xs font-semibold sm:flex-none"
                                        >
                                            Unduh
                                        </a>
                                    </div>
                                </div>
                            @elseif ($evidence['has_record'])
                                <div class="mt-3 flex items-start gap-3 rounded-xl border border-amber-200/80 bg-amber-50/70 p-4 text-xs text-amber-900">
                                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                                    </svg>
                                    <div class="min-w-0">
                                        <p class="font-semibold">Berkas lampiran tidak ditemukan di server</p>
                                        <p class="mt-0.5 break-all text-amber-800/85">
                                            Tercatat sebagai <span class="font-mono">{{ $evidence['name'] }}</span>, namun file fisik belum tersedia pada penyimpanan lokal.
                                        </p>
                                    </div>
                                </div>
                            @else
                                <div class="mt-3 rounded-xl border border-dashed border-gray-200 bg-[#f8faf9] px-4 py-3.5 text-xs text-gray-500">
                                    Mahasiswa tidak melampirkan berkas bukti pada pengaduan ini.
                                </div>
                            @endif
                        </div>
                    </div>
                </article>

                {{-- Kartu Tanggapan Resmi Petugas (Tampil Jika Sudah Ditanggapi) --}}
                @if ($officialReply)
                    <section class="officer-surface overflow-hidden">
                        <div class="border-l-4 {{ $isInvalid ? 'border-l-rose-500 bg-rose-50/35' : 'border-l-[#1a6b3c] bg-[#f5fbf7]' }} p-5 sm:p-7">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-bold uppercase tracking-[0.14em] {{ $isInvalid ? 'text-rose-700' : 'text-[#1a6b3c]' }}">
                                    {{ $isInvalid ? 'Alasan Penolakan Resmi' : 'Tanggapan Resmi Petugas' }}
                                </p>
                                <span class="text-xs text-gray-400">
                                    {{ $tracking['final_at'] ?? optional($officialReply->tanggal_tanggapan)->format('d M Y') }}
                                </span>
                            </div>

                            <div class="mt-3.5 whitespace-pre-line break-words text-[15px] leading-7 text-gray-800">
                                {{ $officialReply->tanggapan }}
                            </div>

                            <div class="mt-5 flex items-center gap-3 border-t border-gray-200/70 pt-4 text-xs">
                                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full {{ $isInvalid ? 'bg-rose-100 text-rose-700' : 'bg-[#e8f5ee] text-[#1a6b3c]' }} font-bold">
                                    {{ strtoupper(substr($officialReply->petugas?->nama_petugas ?? 'P', 0, 1)) }}
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900">{{ $officialReply->petugas?->nama_petugas ?? 'Petugas SILAPMA' }}</p>
                                    <p class="text-gray-500">{{ $officialReply->petugas?->jabatan ?? 'Petugas Bidang' }}</p>
                                </div>
                            </div>
                        </div>
                    </section>
                @endif

                {{-- =============================================================
                     JEJAK STATUS & PENANGGUNG JAWAB (KRONOLOGI LENGKAP)
                     ============================================================= --}}
                <section class="officer-surface p-5 sm:p-7">
                    <div class="border-b border-gray-100 pb-4">
                        <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">
                            Riwayat Penanganan
                        </p>
                        <h2 class="brand mt-1 text-lg font-bold text-gray-900">
                            Jejak Status &amp; Penanggung Jawab
                        </h2>
                        <p class="mt-0.5 text-xs text-gray-400">
                            Catatan kronologis setiap perubahan status beserta petugas yang bertanggung jawab.
                        </p>
                    </div>

                    <ol class="mt-6 space-y-0">
                        @foreach ($tracking['timeline'] as $index => $event)
                            @php
                                $isLastRecorded = $loop->last && $isFinal;
                                $dotClass = $timelineDotStyles[$event['tone']] ?? 'bg-gray-400 ring-gray-100';
                                $badgeClass = $timelineBadgeStyles[$event['tone']] ?? 'bg-gray-100 text-gray-700';
                            @endphp
                            <li class="relative flex gap-4 {{ $isLastRecorded ? '' : 'pb-6' }}">
                                {{-- Garis Penghubung Vertikal --}}
                                @if (!$isLastRecorded)
                                    <span class="absolute left-[7px] top-4 bottom-0 w-px bg-gray-200" aria-hidden="true"></span>
                                @endif

                                {{-- Titik Status --}}
                                <span class="relative z-10 mt-1 h-3.5 w-3.5 shrink-0 rounded-full ring-4 {{ $dotClass }}" aria-hidden="true"></span>

                                {{-- Konten Peristiwa --}}
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between sm:gap-3">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h3 class="text-sm font-bold text-gray-900">{{ $event['title'] }}</h3>
                                            <span class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $badgeClass }}">
                                                {{ $event['badge'] }}
                                            </span>
                                        </div>
                                        <span class="shrink-0 text-xs font-medium text-gray-400">{{ $event['time'] }}</span>
                                    </div>

                                    <p class="mt-1.5 text-xs leading-relaxed text-gray-500">
                                        {{ $event['note'] }}
                                    </p>

                                    <div class="mt-2.5 inline-flex flex-wrap items-center gap-x-2 gap-y-1 rounded-lg border border-gray-100 bg-[#f8faf9] px-3 py-1.5 text-xs">
                                        <span class="text-gray-400">Penanggung jawab:</span>
                                        <span class="font-semibold {{ $event['recorded'] ? 'text-gray-800' : 'italic text-gray-500' }}">
                                            {{ $event['actor_name'] }}
                                        </span>
                                        @if (filled($event['actor_role']))
                                            <span class="text-gray-300">&middot;</span>
                                            <span class="text-gray-500">{{ $event['actor_role'] }}</span>
                                        @endif
                                    </div>
                                </div>
                            </li>
                        @endforeach

                        {{-- Tahap Berikutnya (Bila Laporan Masih Terbuka) --}}
                        @if ($isOpen)
                            <li class="relative flex gap-4">
                                <span class="relative z-10 mt-1 h-3.5 w-3.5 shrink-0 rounded-full border-2 border-dashed border-gray-300 bg-white" aria-hidden="true"></span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold text-gray-400">
                                        {{ $status === 'pending' ? 'Menunggu Verifikasi & Penanganan Petugas' : 'Menunggu Keputusan Akhir Petugas' }}
                                    </p>
                                    <p class="mt-0.5 text-xs text-gray-400">
                                        {{ $status === 'pending'
                                            ? 'Ubah status ke Diproses atau langsung tetapkan keputusan akhir melalui panel di samping.'
                                            : 'Berikan tanggapan penyelesaian atau alasan penolakan pada panel tindak lanjut.' }}
                                    </p>
                                </div>
                            </li>
                        @endif
                    </ol>
                </section>
            </div>

            {{-- =================================================================
                 KOLOM KANAN (4 KOLOM): PANEL TINDAK LANJUT STICKY
                 ================================================================= --}}
            <aside class="min-w-0 space-y-5 lg:sticky lg:top-20 lg:col-span-4">

                @if ($isOpen)
                    {{-- Bagian 1: Tahap Penanganan (Kontekstual Pending vs Diproses) --}}
                    @if ($status === 'pending')
                        <div class="officer-surface p-5 sm:p-6">
                            <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">
                                Langkah 1 &middot; Verifikasi Awal
                            </p>
                            <h2 class="brand mt-1.5 text-lg font-bold text-gray-900">Mulai Penanganan</h2>
                            <p class="mt-1.5 text-xs leading-relaxed text-gray-500">
                                Tandai laporan sebagai sedang diproses agar mahasiswa mengetahui pengaduan telah diterima dan penanggung jawab tercatat di sistem.
                            </p>

                            <form
                                method="POST"
                                action="{{ route('petugas.pengaduan.process', $complaint) }}"
                                @submit="submittingProcess = true"
                                class="mt-4"
                            >
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    :disabled="submittingProcess"
                                    class="flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-700 disabled:opacity-70"
                                >
                                    <svg x-show="!submittingProcess" class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.347a1.125 1.125 0 0 1 0 1.972l-11.54 6.347a1.125 1.125 0 0 1-1.667-.986V5.653Z" />
                                    </svg>
                                    <span x-text="submittingProcess ? 'Memperbarui Status...' : 'Tandai Sedang Diproses'"></span>
                                </button>
                            </form>
                        </div>
                    @else
                        {{-- Kartu Penanggung Jawab Aktif Saat Status Diproses --}}
                        <div class="officer-surface overflow-hidden">
                            <div class="border-b border-blue-100 bg-blue-50/70 px-5 py-4">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-blue-700">
                                        Penanganan Berjalan
                                    </p>
                                    <x-status-badge status="diproses" />
                                </div>
                                <p class="mt-1.5 text-xs leading-relaxed text-blue-900/80">
                                    Laporan dikunci dari perubahan mahasiswa sampai keputusan akhir diberikan.
                                </p>
                            </div>

                            <dl class="space-y-3 px-5 py-4 text-xs">
                                <div class="flex items-start justify-between gap-3">
                                    <dt class="shrink-0 text-gray-400">Diproses Oleh</dt>
                                    <dd class="text-right">
                                        @if ($tracking['has_processed_log'])
                                            <p class="font-semibold text-gray-900">{{ $tracking['processed_actor_name'] ?? 'Petugas' }}</p>
                                            @if (filled($tracking['processed_actor_role']))
                                                <p class="text-[11px] text-gray-400">{{ $tracking['processed_actor_role'] }}</p>
                                            @endif
                                        @else
                                            <p class="italic text-gray-500">Tidak tercatat (data lama)</p>
                                        @endif
                                    </dd>
                                </div>

                                <div class="flex items-center justify-between gap-3 border-t border-gray-100 pt-3">
                                    <dt class="shrink-0 text-gray-400">Waktu Diproses</dt>
                                    <dd class="text-right font-medium {{ $tracking['has_processed_log'] ? 'text-gray-700' : 'italic text-gray-400' }}">
                                        {{ $tracking['processed_at'] ?? 'Belum tercatat' }}
                                    </dd>
                                </div>
                            </dl>
                        </div>
                    @endif

                    {{-- Bagian 2: Panel Keputusan Akhir (Tabbed Selesaikan vs Tidak Valid) --}}
                    <div class="officer-surface overflow-hidden">
                        <div class="border-b border-gray-100 px-5 pt-5 pb-4 sm:px-6">
                            <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-gray-400">
                                {{ $status === 'pending' ? 'Langkah 2 · Keputusan Akhir' : 'Keputusan Akhir' }}
                            </p>
                            <h2 class="brand mt-1 text-lg font-bold text-gray-900">Berikan Tanggapan Resmi</h2>

                            <div class="mt-4 grid grid-cols-2 rounded-xl border border-gray-200 bg-[#f8faf9] p-1 text-xs font-semibold">
                                <button
                                    type="button"
                                    @click="decisionTab = 'resolve'"
                                    :class="decisionTab === 'resolve' ? 'bg-[#1a6b3c] text-white shadow-xs' : 'text-gray-600 hover:text-gray-900'"
                                    class="rounded-lg px-3 py-2 transition"
                                >
                                    Selesaikan
                                </button>
                                <button
                                    type="button"
                                    @click="decisionTab = 'invalidate'"
                                    :class="decisionTab === 'invalidate' ? 'bg-rose-600 text-white shadow-xs' : 'text-gray-600 hover:text-gray-900'"
                                    class="rounded-lg px-3 py-2 transition"
                                >
                                    Tidak Valid
                                </button>
                            </div>
                        </div>

                        <div class="p-5 sm:p-6">
                            {{-- Form Selesaikan Pengaduan --}}
                            <form
                                x-show="decisionTab === 'resolve'"
                                x-ref="resolveForm"
                                method="POST"
                                action="{{ route('petugas.pengaduan.resolve', $complaint) }}"
                                @submit.prevent="requestConfirm('resolve')"
                                class="space-y-4"
                            >
                                @csrf

                                <div>
                                    <div class="mb-1.5 flex items-center justify-between gap-2">
                                        <label for="input_tanggapan" class="text-xs font-semibold uppercase tracking-wide text-gray-600">
                                            Tanggapan Penyelesaian
                                        </label>
                                        <span class="text-[11px] text-gray-400" x-text="tanggapanText.length + ' / 5000'"></span>
                                    </div>
                                    <textarea
                                        id="input_tanggapan"
                                        name="tanggapan"
                                        x-model="tanggapanText"
                                        rows="6"
                                        required
                                        minlength="5"
                                        maxlength="5000"
                                        placeholder="Jelaskan hasil pemeriksaan, tindakan perbaikan, atau solusi resmi yang telah dilakukan..."
                                        class="officer-field w-full resize-y rounded-xl px-3.5 py-3 text-sm leading-relaxed placeholder:text-gray-400 @error('tanggapan') is-invalid @enderror"
                                    ></textarea>
                                    <p class="mt-1.5 text-[11px] leading-relaxed text-gray-400">
                                        Satu pengaduan hanya memiliki satu tanggapan resmi. Pastikan isi sudah jelas dan tuntas.
                                    </p>
                                </div>

                                <button
                                    type="submit"
                                    class="officer-submit-btn w-full rounded-xl px-4 py-3 text-sm font-semibold"
                                >
                                    Kirim Tanggapan &amp; Selesaikan
                                </button>
                            </form>

                            {{-- Form Tandai Tidak Valid --}}
                            <form
                                x-show="decisionTab === 'invalidate'"
                                x-ref="invalidateForm"
                                method="POST"
                                action="{{ route('petugas.pengaduan.invalidate', $complaint) }}"
                                @submit.prevent="requestConfirm('invalidate')"
                                class="space-y-4"
                            >
                                @csrf

                                <div>
                                    <div class="mb-1.5 flex items-center justify-between gap-2">
                                        <label for="input_alasan" class="text-xs font-semibold uppercase tracking-wide text-gray-600">
                                            Alasan Penolakan
                                        </label>
                                        <span class="text-[11px] text-gray-400" x-text="alasanText.length + ' / 5000'"></span>
                                    </div>
                                    <textarea
                                        id="input_alasan"
                                        name="alasan"
                                        x-model="alasanText"
                                        rows="6"
                                        required
                                        minlength="5"
                                        maxlength="5000"
                                        placeholder="Jelaskan secara sopan dan objektif mengapa laporan ini dinyatakan tidak valid..."
                                        class="officer-field w-full resize-y rounded-xl px-3.5 py-3 text-sm leading-relaxed placeholder:text-gray-400 @error('alasan') is-invalid @enderror"
                                    ></textarea>
                                    <p class="mt-1.5 text-[11px] leading-relaxed text-gray-400">
                                        Alasan ini akan ditampilkan kepada mahasiswa sebagai catatan resmi penolakan.
                                    </p>
                                </div>

                                <button
                                    type="submit"
                                    class="w-full rounded-xl bg-rose-600 px-4 py-3 text-sm font-semibold text-white transition hover:bg-rose-700"
                                >
                                    Tandai Tidak Valid
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    {{-- Panel Ringkasan Arsip (Lengkap dengan Riwayat Proses & Keputusan Akhir) --}}
                    <div class="officer-surface p-5 sm:p-6">
                        <div class="flex items-center gap-3 border-b border-gray-100 pb-4">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $isInvalid ? 'bg-rose-100 text-rose-600' : 'bg-[#e8f5ee] text-[#1a6b3c]' }}">
                                @if ($isInvalid)
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 0 0 5.636 5.636m12.728 12.728A9 9 0 0 1 5.636 5.636m12.728 12.728L5.636 5.636" />
                                    </svg>
                                @else
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                    </svg>
                                @endif
                            </span>
                            <div>
                                <h2 class="brand text-base font-bold text-gray-900">Ringkasan Arsip</h2>
                                <p class="text-xs text-gray-400">Laporan telah bersifat final</p>
                            </div>
                        </div>

                        <dl class="mt-4 space-y-3 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-gray-400">Status Akhir</dt>
                                <dd><x-status-badge :status="$status" /></dd>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <dt class="text-gray-400">Tanggal Masuk</dt>
                                <dd class="font-medium text-gray-700">{{ optional($complaint->tanggal_pengaduan)->format('d M Y') }}</dd>
                            </div>
                            @if ($handlingDuration)
                                <div class="flex items-center justify-between gap-2">
                                    <dt class="text-gray-400">Durasi Penanganan</dt>
                                    <dd class="font-semibold text-gray-800">{{ $handlingDuration }}</dd>
                                </div>
                            @endif

                            {{-- Blok Riwayat Tahap Diproses (Tampil Jika Pernah Diproses Sebelum Final) --}}
                            @if ($wasProcessed)
                                <div class="border-t border-gray-100 pt-3">
                                    <p class="mb-2 text-[10px] font-bold uppercase tracking-[0.14em] text-blue-700">
                                        Tahap Diproses Sebelumnya
                                    </p>
                                    <div class="space-y-2">
                                        <div class="flex items-start justify-between gap-3">
                                            <dt class="shrink-0 text-gray-400">Diproses Oleh</dt>
                                            <dd class="text-right font-semibold text-gray-800">
                                                {{ $tracking['processed_actor_name'] ?? 'Tidak tercatat' }}
                                            </dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-3">
                                            <dt class="shrink-0 text-gray-400">Waktu Diproses</dt>
                                            <dd class="text-right font-medium text-gray-700">
                                                {{ $tracking['processed_at'] ?? '-' }}
                                            </dd>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            {{-- Blok Keputusan Akhir --}}
                            <div class="border-t border-gray-100 pt-3">
                                <p class="mb-2 text-[10px] font-bold uppercase tracking-[0.14em] {{ $isInvalid ? 'text-rose-700' : 'text-[#1a6b3c]' }}">
                                    {{ $isInvalid ? 'Keputusan Tidak Valid' : 'Keputusan Penyelesaian' }}
                                </p>
                                <div class="space-y-2">
                                    <div class="flex items-start justify-between gap-3">
                                        <dt class="shrink-0 text-gray-400">{{ $isInvalid ? 'Ditolak Oleh' : 'Diselesaikan Oleh' }}</dt>
                                        <dd class="text-right font-semibold text-gray-800">
                                            {{ $tracking['final_actor_name'] ?? '-' }}
                                        </dd>
                                    </div>
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="shrink-0 text-gray-400">Waktu Keputusan</dt>
                                        <dd class="text-right font-medium text-gray-700">
                                            {{ $tracking['final_at'] ?? '-' }}
                                        </dd>
                                    </div>
                                </div>
                            </div>
                        </dl>

                        <p class="mt-5 rounded-xl border border-gray-100 bg-[#f8faf9] p-3.5 text-[11px] leading-relaxed text-gray-500">
                            Pengaduan yang sudah berstatus final dikunci secara otomatis untuk menjaga keutuhan jejak audit layanan.
                        </p>

                        <a
                            href="{{ $backRoute }}"
                            class="mt-4 flex w-full items-center justify-center rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                        >
                            Kembali ke {{ $backLabel }}
                        </a>
                    </div>
                @endif
            </aside>
        </div>
    </main>

    {{-- =========================================================================
         MODAL 1: PRATINJAU BERKAS LAMPIRAN (GAMBAR & PDF)
         ========================================================================= --}}
    <div
        x-show="evidenceModalOpen"
        x-transition.opacity
        x-cloak
        @keydown.escape.window="evidenceModalOpen = false"
        class="fixed inset-0 z-[95] flex items-center justify-center bg-[#0f2419]/70 p-4 backdrop-blur-[1px]"
    >
        <div
            @click.outside="evidenceModalOpen = false"
            class="flex max-h-[90vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
        >
            <div class="flex items-center justify-between gap-4 border-b border-gray-100 px-5 py-4">
                <div class="min-w-0">
                    <p class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#1a6b3c]">Pratinjau Lampiran</p>
                    <h3 class="truncate text-sm font-bold text-gray-900" x-text="evidence.name"></h3>
                </div>
                <button
                    type="button"
                    @click="evidenceModalOpen = false"
                    class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700"
                    aria-label="Tutup pratinjau"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="flex flex-1 items-center justify-center overflow-auto bg-[#f4f7f5] p-4">
                <template x-if="evidence.exists && evidence.is_pdf">
                    <iframe :src="evidence.preview_url" class="h-[68vh] w-full rounded-xl border border-gray-200 bg-white"></iframe>
                </template>
                <template x-if="evidence.exists && evidence.is_image">
                    <img :src="evidence.preview_url" :alt="evidence.name" class="max-h-[68vh] max-w-full rounded-xl object-contain shadow-md">
                </template>
            </div>

            <div class="flex items-center justify-between gap-3 border-t border-gray-100 px-5 py-3.5">
                <span class="text-xs text-gray-400" x-text="evidence.size_label ? evidence.extension + ' · ' + evidence.size_label : evidence.extension"></span>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        @click="evidenceModalOpen = false"
                        class="rounded-xl border border-gray-200 bg-white px-4 py-2 text-xs font-semibold text-gray-600 transition hover:bg-gray-50"
                    >
                        Tutup
                    </button>
                    <a
                        x-show="evidence.download_url"
                        :href="evidence.download_url"
                        class="officer-submit-btn rounded-xl px-4 py-2 text-xs font-semibold"
                    >
                        Unduh Berkas
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- =========================================================================
         MODAL 2: KONFIRMASI KEPUTUSAN FINAL (SELESAI / TIDAK VALID)
         ========================================================================= --}}
    <div
        x-show="confirmModal"
        x-transition.opacity
        x-cloak
        @keydown.escape.window="confirmModal = null"
        class="fixed inset-0 z-[98] flex items-center justify-center bg-[#0f2419]/55 p-4 backdrop-blur-[1px]"
    >
        <div
            @click.outside="confirmModal = null"
            class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl"
        >
            <h3 class="brand text-lg font-bold text-gray-900" x-text="confirmModal === 'invalidate' ? 'Tandai Pengaduan Tidak Valid?' : 'Selesaikan Pengaduan Ini?'"></h3>
            <p class="mt-2 text-sm leading-relaxed text-gray-500" x-text="confirmModal === 'invalidate'
                ? 'Laporan akan ditutup dengan status Tidak Valid dan alasan penolakan akan dikirimkan kepada mahasiswa. Keputusan ini tidak dapat dibatalkan.'
                : 'Laporan akan ditutup dengan status Selesai dan tanggapan resmi akan ditampilkan kepada mahasiswa. Keputusan ini tidak dapat dibatalkan.'">
            </p>

            <div class="mt-6 flex justify-end gap-2.5">
                <button
                    type="button"
                    @click="confirmModal = null"
                    :disabled="submittingDecision"
                    class="rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-semibold text-gray-600 transition hover:bg-gray-50"
                >
                    Periksa Lagi
                </button>
                <button
                    type="button"
                    @click="executeDecision()"
                    :disabled="submittingDecision"
                    :class="confirmModal === 'invalidate' ? 'bg-rose-600 hover:bg-rose-700 text-white' : 'officer-submit-btn'"
                    class="rounded-xl px-5 py-2.5 text-sm font-semibold transition disabled:opacity-70"
                    x-text="submittingDecision ? 'Menyimpan...' : (confirmModal === 'invalidate' ? 'Ya, Tandai Tidak Valid' : 'Ya, Selesaikan')"
                ></button>
            </div>
        </div>
    </div>
</div>

<script>
    function officerComplaintDetail() {
        return {
            alertVisible: true,
            decisionTab: @js($initialDecisionTab),
            tanggapanText: @js($oldTanggapan),
            alasanText: @js($oldAlasan),
            evidence: @js($evidence),
            evidenceModalOpen: false,
            confirmModal: null,
            submittingProcess: false,
            submittingDecision: false,

            openEvidenceModal() {
                if (!this.evidence || !this.evidence.exists) return;
                this.evidenceModalOpen = true;
            },

            requestConfirm(mode) {
                const form = mode === 'invalidate' ? this.$refs.invalidateForm : this.$refs.resolveForm;
                if (form && !form.reportValidity()) {
                    return;
                }
                this.confirmModal = mode;
            },

            executeDecision() {
                if (!this.confirmModal || this.submittingDecision) return;
                this.submittingDecision = true;
                const form = this.confirmModal === 'invalidate'
                    ? this.$refs.invalidateForm
                    : this.$refs.resolveForm;
                if (form) {
                    form.submit();
                }
            },
        };
    }
</script>
@endsection