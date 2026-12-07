@extends('layouts.app', ['title' => 'Lupa Password — SILAPMA'])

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
                Pemulihan Akses Akun
            </p>
            <h2 class="brand mt-3 text-3xl font-bold leading-snug tracking-tight text-white xl:text-[2.15rem]">
                Verifikasi Identitas untuk Mengatur Ulang Kata Sandi.
            </h2>
            <p class="mt-4 text-sm leading-relaxed text-[#e8f5ee]/80">
                Masukkan NIM dan email terdaftar Anda. Sistem akan mengirimkan 6 digit kode OTP sekali pakai ke email tersebut.
            </p>

            <div class="mt-8 border-t border-white/15 pt-5 text-xs text-[#c3e6d1]/75">
                Fakultas Sains dan Teknologi &middot; Prodi Sistem Informasi
            </div>
        </div>
    </aside>

    {{-- Panel Kanan: Form Lupa Password --}}
    <main class="flex min-h-screen flex-col items-center justify-center px-5 py-10 sm:px-8 lg:col-span-7 lg:bg-white lg:px-14">
        <div class="w-full max-w-[400px] overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm lg:overflow-visible lg:rounded-none lg:border-0 lg:shadow-none">

            <div class="hero-gradient h-1.5 w-full lg:hidden"></div>

            <div class="p-7 sm:p-9 lg:p-0">
                {{-- Identitas Ringkas Mobile --}}
                <div class="mb-6 flex items-center gap-3 lg:hidden">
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

                {{-- Indikator Tahapan Pemulihan (Langkah 1 dari 3) --}}
                <div class="mb-6">
                    <div class="flex items-center justify-between text-[11px] font-semibold uppercase tracking-[0.12em]">
                        <span class="text-[#1a6b3c]">Langkah 1 dari 3</span>
                        <span class="text-gray-400">Identitas Akun</span>
                    </div>
                    <div class="mt-2 grid grid-cols-3 gap-1.5" aria-hidden="true">
                        <span class="h-1 rounded-full bg-[#1a6b3c]"></span>
                        <span class="h-1 rounded-full bg-gray-200"></span>
                        <span class="h-1 rounded-full bg-gray-200"></span>
                    </div>
                </div>

                {{-- Heading Form --}}
                <header class="mb-7">
                    <h1 class="brand text-2xl font-bold tracking-tight text-gray-900 sm:text-[1.75rem]">
                        Lupa Kata Sandi
                    </h1>
                    <p class="mt-2 text-sm text-gray-500">
                        Masukkan NIM dan alamat email yang terdaftar pada akun mahasiswa Anda.
                    </p>
                </header>

                <form
                    method="POST"
                    action="{{ route('mahasiswa.password.email') }}"
                    x-data="{ submitting: false }"
                    @submit="submitting = true"
                    class="space-y-5"
                >
                    @csrf

                    @include('components.form-alert')

                    {{-- Input NIM (dengan old() agar tidak hilang saat error) --}}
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
                            placeholder="Masukkan NIM Anda"
                            class="officer-auth-input w-full rounded-xl px-4 py-3 text-sm text-gray-800 placeholder:text-gray-400 @error('nim') is-invalid @enderror"
                        >
                    </div>

                    {{-- Input Email Terdaftar (dengan old() agar tidak hilang saat error) --}}
                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-semibold text-gray-700">
                            Email Terdaftar
                        </label>
                        <input
                            id="email"
                            name="email"
                            type="email"
                            maxlength="100"
                            value="{{ old('email') }}"
                            required
                            autocomplete="email"
                            placeholder="nama@email.com"
                            class="officer-auth-input w-full rounded-xl px-4 py-3 text-sm text-gray-800 placeholder:text-gray-400 @error('email') is-invalid @enderror"
                        >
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
                        <span x-text="submitting ? 'Mengirim Kode OTP...' : 'Kirim Kode OTP'"></span>
                    </button>
                </form>

                <div class="mt-6 border-t border-gray-100 pt-5 text-center text-sm text-gray-500">
                    Ingat kata sandi Anda?
                    <a href="{{ route('mahasiswa.login') }}" class="font-semibold text-[#1a6b3c] transition hover:text-[#0f3d23] hover:underline">
                        Kembali ke Login
                    </a>
                </div>
            </div>
        </div>
    </main>
</div>
@endsection