@extends('layouts.app', ['title' => 'Login Mahasiswa — SILAPMA'])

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
            src="{{ asset('images/mahasiswa.png') }}"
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
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                </svg>
            </div>
            <div>
                <p class="brand text-lg font-bold tracking-wide text-white">SILAPMA</p>
                <p class="text-[11px] font-medium uppercase tracking-[0.16em] text-[#c3e6d1]/90">UIN Sumatera Utara</p>
            </div>
        </div>

        {{-- Pernyataan Layanan Mahasiswa --}}
        <div class="relative z-10 max-w-md">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#c3e6d1]">
                Layanan Pengaduan Mahasiswa
            </p>
            <h2 class="brand mt-3 text-3xl font-bold leading-snug tracking-tight text-white xl:text-[2.15rem]">
                Saluran Resmi Aspirasi dan Pengaduan yang Aman serta Terpantau.
            </h2>
            <p class="mt-4 text-sm leading-relaxed text-[#e8f5ee]/85">
                Sampaikan kendala akademik, keuangan, maupun sarana prasarana secara tertib. Identitas pelapor dijaga kerahasiaannya dari petugas.
            </p>

            <div class="mt-8 border-t border-white/15 pt-5 text-xs text-[#c3e6d1]/80">
                Fakultas Sains dan Teknologi &middot; Prodi Sistem Informasi
            </div>
        </div>
    </aside>

    {{-- Panel Kanan: Ruang Autentikasi Bersih --}}
    <main class="flex min-h-screen flex-col items-center justify-center px-5 py-10 sm:px-8 lg:col-span-7 lg:bg-white lg:px-14">
        <div class="w-full max-w-[400px] overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm lg:overflow-visible lg:rounded-none lg:border-0 lg:shadow-none">

            {{-- Garis Aksen Hijau UINSU Khusus Mobile --}}
            <div class="hero-gradient h-1.5 w-full lg:hidden"></div>

            <div class="p-7 sm:p-9 lg:p-0">
                {{-- Identitas Ringkas Khusus Mobile --}}
                <div class="mb-7 flex items-center gap-3 lg:hidden">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#1a6b3c] text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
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
                        Portal Mahasiswa
                    </p>
                    <h1 class="brand mt-1.5 text-2xl font-bold tracking-tight text-gray-900 sm:text-[1.75rem]">
                        Login Mahasiswa
                    </h1>
                    <p class="mt-2 text-sm text-gray-500">
                        Masuk menggunakan NIM dan kata sandi akun SILAPMA Anda.
                    </p>
                </header>

                {{-- Form Autentikasi --}}
                <form
                    method="POST"
                    action="{{ route('mahasiswa.login.store') }}"
                    x-data="{ showPassword: false, submitting: false }"
                    @submit="submitting = true"
                    class="space-y-5"
                >
                    @csrf

                    @include('components.form-alert')
                    @if (session('unverified_registration'))
                        <div
                            role="alert"
                            class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3.5 text-sm text-amber-900"
                        >
                            <div class="flex items-start gap-2.5">
                                <svg class="mt-0.5 h-4 w-4 shrink-0 text-amber-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                                </svg>
                                <div class="min-w-0 flex-1 space-y-2.5">
                                    <p class="leading-relaxed">
                                        {{ session('unverified_registration') }}
                                    </p>
                                    <a
                                        href="{{ route('mahasiswa.verify.show') }}"
                                        class="inline-flex items-center gap-1.5 rounded-lg bg-[#1a6b3c] px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-[#0f3d23]"
                                    >
                                        <span>Verifikasi OTP Sekarang</span>
                                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                                        </svg>
                                    </a>
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Input NIM --}}
                    <div>
                        <label for="nim" class="mb-1.5 block text-sm font-semibold text-gray-700">
                            NIM
                        </label>
                        <input
                            id="nim"
                            name="nim"
                            type="text"
                            inputmode="numeric"
                            maxlength="10"
                            value="{{ old('nim') }}"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="Masukkan NIM Anda"
                            class="officer-auth-input w-full rounded-xl px-4 py-3 text-sm text-gray-800 placeholder:text-gray-400 @error('nim') is-invalid @enderror"
                        >
                    </div>

                    {{-- Input Kata Sandi --}}
                    <div>
                        <div class="mb-1.5 flex items-center justify-between gap-2">
                            <label for="password" class="block text-sm font-semibold text-gray-700">
                                Kata Sandi
                            </label>
                            <a
                                href="{{ route('mahasiswa.password.request') }}"
                                class="text-xs font-semibold text-[#1a6b3c] transition hover:text-[#0f3d23] hover:underline"
                            >
                                Lupa kata sandi?
                            </a>
                        </div>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                :type="showPassword ? 'text' : 'password'"
                                data-password-toggle="true"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi"
                                class="officer-auth-input w-full rounded-xl py-3 pl-4 pr-11 text-sm text-gray-800 placeholder:text-gray-400 @error('password') is-invalid @enderror"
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

                    {{-- Ingat Saya --}}
                    <div class="flex items-center justify-between gap-3">
                        <label for="remember" class="inline-flex cursor-pointer items-center gap-2.5 text-xs text-gray-600 select-none">
                            <input
                                id="remember"
                                type="checkbox"
                                name="remember"
                                value="1"
                                @checked(old('remember'))
                                class="h-4 w-4 rounded border-gray-300 text-[#1a6b3c] accent-[#1a6b3c] focus:ring-[#1a6b3c]"
                            >
                            <span>Ingat saya selama <span class="font-medium text-gray-700">7 hari</span></span>
                        </label>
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
                                data-action="mahasiswa_login"
                                data-refresh-expired="auto"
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

                {{-- Registrasi --}}
                <p class="mt-6 text-center text-sm text-gray-500">
                    Belum memiliki akun?
                    <a href="{{ route('mahasiswa.register') }}" class="font-semibold text-[#1a6b3c] transition hover:text-[#0f3d23] hover:underline">
                        Daftar di sini
                    </a>
                </p>

                {{-- Penghubung ke Portal Login Lainnya --}}
                <div class="mt-6 border-t border-gray-100 pt-5">
                    <p class="mb-2.5 text-center text-[11px] font-semibold uppercase tracking-[0.12em] text-gray-400">
                        Masuk ke Portal Lain
                    </p>
                    <div class="grid grid-cols-2 gap-2.5">
                        <a
                            href="{{ route('petugas.login') }}"
                            class="group flex items-center justify-center gap-1.5 rounded-xl border border-gray-200/90 bg-[#f8faf9] px-3 py-2.5 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:bg-[#e8f5ee] hover:text-[#1a6b3c]"
                        >
                            <span>Admin Petugas</span>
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