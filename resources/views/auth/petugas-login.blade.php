@extends('layouts.app', ['title' => 'Login Petugas — SILAPMA'])

@section('content')
@php
    $superAdminLoginUrl = \Illuminate\Support\Facades\Route::has('super_admin.login')
        ? route('super_admin.login')
        : url('/super-admin/login');
@endphp

<div class="min-h-screen w-full bg-[#f4f7f5] lg:grid lg:grid-cols-12">

    {{-- Panel Kiri: Ruang Visual Institusi (Desktop — Gambar Lokal) --}}
    <aside class="relative hidden flex-col justify-between overflow-hidden bg-[#0d2318] p-12 text-white lg:col-span-5 lg:flex xl:p-14">
        {{-- Foto Latar Lokal & Lapisan Gradasi Hijau UINSU --}}
        <img
            src="{{ asset('images/petugas.jpg') }}"
            alt=""
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 h-full w-full object-cover object-center"
            loading="lazy" decoding="async" fetchpriority="low"
        >
        <div
            aria-hidden="true"
            class="pointer-events-none absolute inset-0 bg-gradient-to-br from-[#0b2d19]/88 via-[#1a6b3c]/78 to-[#0d2318]/92"
        ></div>

        {{-- Identitas Sistem --}}
        <div class="relative z-10 flex items-center gap-3.5">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl border border-white/20 bg-white/10 backdrop-blur-sm">
                <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4 6.5v5.25c0 4.9 3.4 9.35 8 10.5 4.6-1.15 8-5.6 8-10.5V6.5L12 3Z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="m9.25 12.25 1.85 1.85 3.8-4.1" />
                </svg>
            </div>
            <div>
                <p class="brand text-lg font-bold tracking-wide text-white">SILAPMA</p>
                <p class="text-[11px] font-medium uppercase tracking-[0.16em] text-[#c3e6d1]/90">UIN Sumatera Utara</p>
            </div>
        </div>

        {{-- Pernyataan Akademik Ringkas --}}
        <div class="relative z-10 max-w-md">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#c3e6d1]">
                Portal Pengelolaan Layanan
            </p>
            <h2 class="brand mt-3 text-3xl font-bold leading-snug tracking-tight text-white xl:text-[2.15rem]">
                Penanganan Pengaduan Mahasiswa yang Tertib dan Akuntabel.
            </h2>
            <p class="mt-4 text-sm leading-relaxed text-[#e8f5ee]/85">
                Sistem informasi internal bagi petugas untuk meninjau, memproses, dan menindaklanjuti laporan mahasiswa sesuai bidang layanan.
            </p>

            <div class="mt-8 border-t border-white/15 pt-5 text-xs text-[#c3e6d1]/80">
                Fakultas Sains dan Teknologi &middot; Prodi Sistem Informasi
            </div>
        </div>
    </aside>

    {{-- Panel Kanan: Ruang Autentikasi Bersih --}}
    <main class="flex min-h-screen flex-col items-center justify-center px-5 py-10 sm:px-8 lg:col-span-7 lg:bg-white lg:px-14">
        <div class="w-full max-w-[390px] overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm lg:overflow-visible lg:rounded-none lg:border-0 lg:shadow-none">

            {{-- Garis Aksen Hijau UINSU Khusus Mobile --}}
            <div class="hero-gradient h-1.5 w-full lg:hidden"></div>

            <div class="p-7 sm:p-9 lg:p-0">
                {{-- Identitas Ringkas Khusus Mobile --}}
                <div class="mb-7 flex items-center gap-3 lg:hidden">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#1a6b3c] text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3 4 6.5v5.25c0 4.9 3.4 9.35 8 10.5 4.6-1.15 8-5.6 8-10.5V6.5L12 3Z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9.25 12.25 1.85 1.85 3.8-4.1" />
                        </svg>
                    </div>
                    <div>
                        <p class="brand text-sm font-bold tracking-wide text-gray-900">SILAPMA</p>
                        <p class="text-[11px] text-gray-400">UIN Sumatera Utara</p>
                    </div>
                </div>

                {{-- Heading Form --}}
                <header class="mb-7">
                    <p class="text-xs font-semibold uppercase tracking-[0.15em] text-[#1a6b3c]">
                        Portal Petugas
                    </p>
                    <h1 class="brand mt-1.5 text-2xl font-bold tracking-tight text-gray-900 sm:text-[1.75rem]">
                        Login Petugas
                    </h1>
                    <p class="mt-2 text-sm text-gray-500">
                        Masuk menggunakan NIP dan kata sandi resmi Anda.
                    </p>
                </header>

                {{-- Form Autentikasi --}}
                <form
                    method="POST"
                    action="{{ route('petugas.login.store') }}"
                    x-data="{ showPassword: false, submitting: false }"
                    @submit="submitting = true"
                    class="space-y-5"
                >
                    @csrf

                    @include('components.form-alert')

                    {{-- Input NIP --}}
                    <div>
                        <label for="nip" class="mb-1.5 block text-sm font-semibold text-gray-700">
                            NIP
                        </label>
                        <input
                            id="nip"
                            name="nip"
                            type="text"
                            inputmode="numeric"
                            maxlength="18"
                            value="{{ old('nip') }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="Masukkan NIP petugas"
                            class="officer-auth-input w-full rounded-xl border border-gray-200 bg-[#f8faf9] px-4 py-3 text-sm text-gray-800 placeholder:text-gray-400 @error('nip') is-invalid @enderror"
                        >
                    </div>

                    {{-- Input Kata Sandi --}}
                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-semibold text-gray-700">
                            Kata Sandi
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                :type="showPassword ? 'text' : 'password'"
                                data-password-toggle="true"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi"
                                class="officer-auth-input w-full rounded-xl border border-gray-200 bg-[#f8faf9] py-3 pl-4 pr-11 text-sm text-gray-800 placeholder:text-gray-400 @error('password') is-invalid @enderror"
                            >
                            <button
                                type="button"
                                @click="showPassword = !showPassword"
                                :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-xl text-gray-400 transition hover:text-[#1a6b3c] focus:text-[#1a6b3c] focus:outline-none"
                            >
                                <svg x-show="!showPassword" class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6 9.75-6 9.75 6 9.75 6-3.5 6-9.75 6-9.75-6-9.75-6Z" />
                                    <circle cx="12" cy="12" r="2.5" />
                                </svg>
                                <svg x-show="showPassword" x-cloak class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.6 6.2A10.8 10.8 0 0 1 12 6c6.25 0 9.75 6 9.75 6a18.8 18.8 0 0 1-3.1 3.65M6.2 6.2C3.65 8.1 2.25 12 2.25 12s3.5 6 9.75 6c1.25 0 2.4-.24 3.42-.63" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    {{-- Widget Cloudflare Turnstile --}}
                    @if ($turnstileEnabled)
                        <div class="pt-0.5">
                            <div
                                class="cf-turnstile overflow-hidden rounded-xl @error('cf-turnstile-response') ring-2 ring-rose-500/40 @enderror"
                                data-sitekey="{{ $turnstileSiteKey }}"
                                data-theme="light"
                                data-language="id"
                                data-size="flexible"
                                data-action="petugas_login"
                                data-refresh-expired="auto"
                                data-retry="auto"
                                data-retry-interval="2500"
                                data-refresh-timeout="auto"
                            ></div>
                        </div>
                    @endif

                    {{-- Tombol Masuk --}}
                    <button
                        type="submit"
                        :disabled="submitting"
                        class="officer-submit-btn flex w-full items-center justify-center gap-2 rounded-xl px-5 py-3 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-75"
                    >
                        <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                            <path class="opacity-85" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                        </svg>
                        <span x-text="submitting ? 'Memproses...' : 'Masuk'"></span>
                    </button>
                </form>

                {{-- Catatan Bantuan --}}
                <p class="mt-5 text-center text-xs leading-relaxed text-gray-400">
                    Kendala akses? Hubungi pengelola SILAPMA Prodi Sistem Informasi.
                </p>

                {{-- Penghubung ke Portal Login Lainnya --}}
                <div class="mt-6 border-t border-gray-100 pt-5">
                    <p class="mb-2.5 text-center text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">
                        Masuk ke Portal Lain
                    </p>
                    <div class="grid grid-cols-2 gap-2.5">
                        <a
                            href="{{ route('mahasiswa.login') }}"
                            class="group flex items-center justify-center gap-1.5 rounded-xl border border-gray-200/90 bg-[#f8faf9] px-3 py-2.5 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:bg-[#e8f5ee] hover:text-[#1a6b3c]"
                        >
                            <span>Mahasiswa</span>
                            <svg class="h-3.5 w-3.5 shrink-0 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        </a>

                        <a
                            href="{{ $superAdminLoginUrl }}"
                            class="group flex items-center justify-center gap-1.5 rounded-xl border border-gray-200/90 bg-[#f8faf9] px-3 py-2.5 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:bg-[#e8f5ee] hover:text-[#1a6b3c]"
                        >
                            <span>Super Admin</span>
                            <svg class="h-3.5 w-3.5 shrink-0 transition-transform group-hover:translate-x-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                            </svg>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>
</div>

@if ($turnstileEnabled)
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer fetchpriority="high"></script>
@endif
@endsection