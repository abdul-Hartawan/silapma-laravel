@extends('layouts.app', ['title' => 'Buat Password Baru — SILAPMA'])

@section('content')
<div class="min-h-screen w-full bg-[#f4f7f5] lg:grid lg:grid-cols-12">

    {{-- Panel Kiri: Ruang Visual Institusi (Desktop) --}}
    <aside class="student-visual-panel relative hidden flex-col justify-between p-12 text-white lg:col-span-5 lg:flex xl:p-14">
        <div class="flex items-center gap-3.5">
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

        <div class="max-w-md">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#c3e6d1]">
                Tahap Akhir Pemulihan
            </p>
            <h2 class="brand mt-3 text-3xl font-bold leading-snug tracking-tight text-white xl:text-[2.15rem]">
                Tetapkan Kata Sandi Baru untuk Melindungi Akun Anda.
            </h2>
            <p class="mt-4 text-sm leading-relaxed text-[#e8f5ee]/80">
                Gunakan kombinasi kata sandi yang mudah Anda ingat namun aman dan tidak digunakan pada layanan lain.
            </p>

            <div class="mt-8 border-t border-white/15 pt-5 text-xs text-[#c3e6d1]/75">
                Fakultas Sains dan Teknologi &middot; Prodi Sistem Informasi
            </div>
        </div>
    </aside>

    {{-- Panel Kanan: Form Buat Kata Sandi Baru --}}
    <main class="flex min-h-screen flex-col items-center justify-center px-5 py-10 sm:px-8 lg:col-span-7 lg:bg-white lg:px-14">
        <div class="w-full max-w-[400px] overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm lg:overflow-visible lg:rounded-none lg:border-0 lg:shadow-none">

            <div class="hero-gradient h-1.5 w-full lg:hidden"></div>

            <div class="p-7 sm:p-9 lg:p-0">
                {{-- Identitas Ringkas Mobile --}}
                <div class="mb-6 flex items-center gap-3 lg:hidden">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#1a6b3c] text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                        </svg>
                    </div>
                    <div>
                        <p class="brand text-sm font-bold tracking-wide text-gray-900">SILAPMA</p>
                        <p class="text-[11px] text-gray-400">UIN Sumatera Utara</p>
                    </div>
                </div>

                {{-- Indikator Tahapan Pemulihan (Langkah 3 dari 3) --}}
                <div class="mb-6">
                    <div class="flex items-center justify-between text-[11px] font-semibold uppercase tracking-[0.12em]">
                        <span class="text-[#1a6b3c]">Langkah 3 dari 3</span>
                        <span class="text-gray-400">Kata Sandi Baru</span>
                    </div>
                    <div class="mt-2 grid grid-cols-3 gap-1.5" aria-hidden="true">
                        <span class="h-1 rounded-full bg-[#1a6b3c]"></span>
                        <span class="h-1 rounded-full bg-[#1a6b3c]"></span>
                        <span class="h-1 rounded-full bg-[#1a6b3c]"></span>
                    </div>
                </div>

                {{-- Heading Form --}}
                <header class="mb-7">
                    <h1 class="brand text-2xl font-bold tracking-tight text-gray-900 sm:text-[1.75rem]">
                        Buat Kata Sandi Baru
                    </h1>
                    <p class="mt-2 text-sm text-gray-500">
                        Kode OTP berhasil diverifikasi. Silakan buat kata sandi baru minimal 6 karakter.
                    </p>
                </header>

                <form
                    method="POST"
                    action="{{ route('mahasiswa.password.update') }}"
                    x-data="{ showPassword: false, showConfirm: false, submitting: false }"
                    @submit="submitting = true"
                    class="space-y-5"
                >
                    @csrf

                    @include('components.form-alert')

                    {{-- Kata Sandi Baru --}}
                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-semibold text-gray-700">
                            Kata Sandi Baru
                        </label>
                        <div class="relative">
                            <input
                                id="password"
                                name="password"
                                :type="showPassword ? 'text' : 'password'"
                                data-password-toggle="true"
                                required
                                autofocus
                                minlength="6"
                                autocomplete="new-password"
                                placeholder="Minimal 6 karakter"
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

                    {{-- Konfirmasi Kata Sandi Baru --}}
                    <div>
                        <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold text-gray-700">
                            Konfirmasi Kata Sandi Baru
                        </label>
                        <div class="relative">
                            <input
                                id="password_confirmation"
                                name="password_confirmation"
                                :type="showConfirm ? 'text' : 'password'"
                                data-password-toggle="true"
                                required
                                minlength="6"
                                autocomplete="new-password"
                                placeholder="Ulangi kata sandi baru"
                                class="officer-auth-input w-full rounded-xl py-3 pl-4 pr-11 text-sm text-gray-800 placeholder:text-gray-400"
                            >
                            <button
                                type="button"
                                @click="showConfirm = !showConfirm"
                                :aria-label="showConfirm ? 'Sembunyikan konfirmasi kata sandi' : 'Tampilkan konfirmasi kata sandi'"
                                class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-xl text-gray-400 transition hover:text-[#1a6b3c] focus:text-[#1a6b3c] focus:outline-none"
                            >
                                <svg x-show="!showConfirm" class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6 9.75-6 9.75 6 9.75 6-3.5 6-9.75 6-9.75-6-9.75-6Z" />
                                    <circle cx="12" cy="12" r="2.5" />
                                </svg>
                                <svg x-show="showConfirm" x-cloak class="h-[18px] w-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.6 6.2A10.8 10.8 0 0 1 12 6c6.25 0 9.75 6 9.75 6a18.8 18.8 0 0 1-3.1 3.65M6.2 6.2C3.65 8.1 2.25 12 2.25 12s3.5 6 9.75 6c1.25 0 2.4-.24 3.42-.63" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <button
                        type="submit"
                        :disabled="submitting"
                        class="officer-submit-btn flex w-full items-center justify-center gap-2 rounded-xl px-5 py-3 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-75"
                    >
                        <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                            <path class="opacity-85" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                        </svg>
                        <span x-text="submitting ? 'Menyimpan...' : 'Simpan Kata Sandi Baru'"></span>
                    </button>
                </form>

                <div class="mt-6 border-t border-gray-100 pt-5 text-center text-sm text-gray-500">
                    <a href="{{ route('mahasiswa.login') }}" class="font-semibold text-[#1a6b3c] transition hover:text-[#0f3d23] hover:underline">
                        Kembali ke Login Mahasiswa
                    </a>
                </div>
            </div>
        </div>
    </main>
</div>
@endsection