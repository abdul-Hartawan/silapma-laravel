@extends('layouts.app', ['title' => 'Registrasi Mahasiswa — SILAPMA'])

@section('content')
<div class="min-h-screen w-full bg-[#f4f7f5] lg:grid lg:grid-cols-12">

    {{-- Panel Kiri: Sticky Editorial Showcase (Desktop) --}}
    <aside class="student-visual-panel relative hidden flex-col justify-between p-12 text-white lg:sticky lg:top-0 lg:col-span-4 lg:flex lg:h-screen xl:col-span-5 xl:p-14">
        {{-- Identitas Sistem --}}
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

        {{-- Pernyataan Pendaftaran --}}
        <div class="max-w-md">
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-[#c3e6d1]">
                Pendaftaran Akun Mahasiswa
            </p>
            <h2 class="brand mt-3 text-3xl font-bold leading-snug tracking-tight text-white">
                Satu Akun Resmi untuk Menyampaikan dan Memantau Pengaduan.
            </h2>
            <p class="mt-4 text-sm leading-relaxed text-[#e8f5ee]/80">
                Pastikan alamat email yang didaftarkan aktif untuk menerima kode OTP verifikasi akun dan pemulihan kata sandi.
            </p>

            <div class="mt-8 border-t border-white/15 pt-5 text-xs text-[#c3e6d1]/75">
                Khusus Mahasiswa Prodi Sistem Informasi &middot; UINSU
            </div>
        </div>
    </aside>

    {{-- Panel Kanan: Form Registrasi Terstruktur 3 Seksi --}}
    <main class="flex min-h-screen flex-col items-center justify-center px-5 py-10 sm:px-8 lg:col-span-8 lg:bg-white lg:px-14 lg:py-12 xl:col-span-7">
        <div class="w-full max-w-[600px] overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm lg:overflow-visible lg:rounded-none lg:border-0 lg:shadow-none">

            {{-- Garis Aksen Hijau UINSU Khusus Mobile --}}
            <div class="hero-gradient h-1.5 w-full lg:hidden"></div>

            <div class="p-6 sm:p-9 lg:p-0">
                {{-- Identitas Ringkas Khusus Mobile --}}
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

                {{-- Heading Form --}}
                <header class="mb-7">
                    <p class="text-xs font-semibold uppercase tracking-[0.15em] text-[#1a6b3c]">
                        Portal Mahasiswa
                    </p>
                    <h1 class="brand mt-1.5 text-2xl font-bold tracking-tight text-gray-900 sm:text-[1.75rem]">
                        Registrasi Mahasiswa
                    </h1>
                    <p class="mt-2 text-sm text-gray-500">
                        Lengkapi data mahasiswa sesuai identitas akademik Anda. Kode OTP 6 digit akan dikirim ke email aktif setelah pendaftaran.
                    </p>
                </header>

                <form
                    method="POST"
                    action="{{ route('mahasiswa.register.store') }}"
                    x-data="{ showPassword: false, showConfirm: false, submitting: false }"
                    @submit="submitting = true"
                    class="space-y-7"
                >
                    @csrf

                    @include('components.form-alert')

                    {{-- SEKSI 01: IDENTITAS AKADEMIK --}}
                    <fieldset class="space-y-4">
                        <legend class="mb-1 flex w-full items-center gap-3 border-b border-gray-100 pb-2.5 text-xs font-bold uppercase tracking-[0.14em] text-gray-500">
                            <span class="text-[#1a6b3c]">01</span>
                            <span>Identitas Akademik</span>
                        </legend>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <label for="nama_mhs" class="mb-1.5 block text-sm font-semibold text-gray-700">
                                    Nama Lengkap
                                </label>
                                <input
                                    id="nama_mhs"
                                    name="nama_mhs"
                                    type="text"
                                    maxlength="100"
                                    value="{{ old('nama_mhs') }}"
                                    required
                                    autofocus
                                    autocomplete="name"
                                    placeholder="Nama lengkap sesuai KTM / KTP"
                                    class="officer-auth-input w-full rounded-xl px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 @error('nama_mhs') is-invalid @enderror"
                                >
                            </div>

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
                                    placeholder="Contoh: 0702242129"
                                    class="officer-auth-input w-full rounded-xl px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 @error('nim') is-invalid @enderror"
                                >
                            </div>

                            <div>
                                <label for="jk" class="mb-1.5 block text-sm font-semibold text-gray-700">
                                    Jenis Kelamin
                                </label>
                                <select
                                    id="jk"
                                    name="jk"
                                    required
                                    class="officer-auth-input w-full rounded-xl px-3.5 py-2.5 text-sm text-gray-800 @error('jk') is-invalid @enderror"
                                >
                                    <option value="">Pilih jenis kelamin</option>
                                    <option value="L" @selected(old('jk') === 'L')>Laki-laki</option>
                                    <option value="P" @selected(old('jk') === 'P')>Perempuan</option>
                                </select>
                            </div>

                            <div>
                                <label for="angkatan" class="mb-1.5 block text-sm font-semibold text-gray-700">
                                    Angkatan
                                </label>
                                <input
                                    id="angkatan"
                                    name="angkatan"
                                    type="number"
                                    min="2015"
                                    max="{{ date('Y') }}"
                                    value="{{ old('angkatan') }}"
                                    required
                                    placeholder="Contoh: 2024"
                                    class="officer-auth-input w-full rounded-xl px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 @error('angkatan') is-invalid @enderror"
                                >
                            </div>

                            <div>
                                <label for="semester" class="mb-1.5 block text-sm font-semibold text-gray-700">
                                    Semester
                                </label>
                                <select
                                    id="semester"
                                    name="semester"
                                    required
                                    class="officer-auth-input w-full rounded-xl px-3.5 py-2.5 text-sm text-gray-800 @error('semester') is-invalid @enderror"
                                >
                                    <option value="">Pilih semester</option>
                                    @for ($i = 1; $i <= 14; $i++)
                                        <option value="{{ $i }}" @selected((string) old('semester') === (string) $i)>Semester {{ $i }}</option>
                                    @endfor
                                </select>
                            </div>

                            <div class="sm:col-span-2">
                                <label for="kelas" class="mb-1.5 block text-sm font-semibold text-gray-700">
                                    Kelas
                                </label>
                                <input
                                    id="kelas"
                                    name="kelas"
                                    type="text"
                                    maxlength="10"
                                    value="{{ old('kelas') }}"
                                    required
                                    placeholder="Contoh: SI-6"
                                    class="officer-auth-input w-full rounded-xl px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 @error('kelas') is-invalid @enderror"
                                >
                            </div>
                        </div>
                    </fieldset>

                    {{-- SEKSI 02: KONTAK & DOMISILI --}}
                    <fieldset class="space-y-4">
                        <legend class="mb-1 flex w-full items-center gap-3 border-b border-gray-100 pb-2.5 text-xs font-bold uppercase tracking-[0.14em] text-gray-500">
                            <span class="text-[#1a6b3c]">02</span>
                            <span>Kontak &amp; Domisili</span>
                        </legend>

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="email" class="mb-1.5 block text-sm font-semibold text-gray-700">
                                    Email Aktif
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
                                    class="officer-auth-input w-full rounded-xl px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 @error('email') is-invalid @enderror"
                                >
                            </div>

                            <div>
                                <label for="no_hp" class="mb-1.5 block text-sm font-semibold text-gray-700">
                                    No. HP / WhatsApp
                                </label>
                                <input
                                    id="no_hp"
                                    name="no_hp"
                                    type="tel"
                                    maxlength="15"
                                    value="{{ old('no_hp') }}"
                                    required
                                    autocomplete="tel"
                                    placeholder="08xxxxxxxxxx"
                                    class="officer-auth-input w-full rounded-xl px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 @error('no_hp') is-invalid @enderror"
                                >
                            </div>

                            <div class="sm:col-span-2">
                                <label for="alamat" class="mb-1.5 block text-sm font-semibold text-gray-700">
                                    Alamat Domisili
                                </label>
                                <textarea
                                    id="alamat"
                                    name="alamat"
                                    rows="2"
                                    maxlength="100"
                                    required
                                    placeholder="Alamat tempat tinggal saat ini (maks. 100 karakter)"
                                    class="officer-auth-input w-full resize-none rounded-xl px-4 py-2.5 text-sm text-gray-800 placeholder:text-gray-400 @error('alamat') is-invalid @enderror"
                                >{{ old('alamat') }}</textarea>
                            </div>
                        </div>
                    </fieldset>

                    {{-- SEKSI 03: KEAMANAN AKUN --}}
                    <fieldset class="space-y-4">
                        <legend class="mb-1 flex w-full items-center gap-3 border-b border-gray-100 pb-2.5 text-xs font-bold uppercase tracking-[0.14em] text-gray-500">
                            <span class="text-[#1a6b3c]">03</span>
                            <span>Keamanan Akun</span>
                        </legend>

                        <div class="grid gap-4 sm:grid-cols-2">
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
                                        minlength="6"
                                        autocomplete="new-password"
                                        placeholder="Minimal 6 karakter"
                                        class="officer-auth-input w-full rounded-xl py-2.5 pl-4 pr-11 text-sm text-gray-800 placeholder:text-gray-400 @error('password') is-invalid @enderror"
                                    >
                                    <button
                                        type="button"
                                        @click="showPassword = !showPassword"
                                        :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                                        class="absolute inset-y-0 right-0 flex w-10 items-center justify-center rounded-r-xl text-gray-400 transition hover:text-[#1a6b3c] focus:text-[#1a6b3c] focus:outline-none"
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

                            <div>
                                <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold text-gray-700">
                                    Konfirmasi Kata Sandi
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
                                        placeholder="Ulangi kata sandi"
                                        class="officer-auth-input w-full rounded-xl py-2.5 pl-4 pr-11 text-sm text-gray-800 placeholder:text-gray-400"
                                    >
                                    <button
                                        type="button"
                                        @click="showConfirm = !showConfirm"
                                        :aria-label="showConfirm ? 'Sembunyikan konfirmasi kata sandi' : 'Tampilkan konfirmasi kata sandi'"
                                        class="absolute inset-y-0 right-0 flex w-10 items-center justify-center rounded-r-xl text-gray-400 transition hover:text-[#1a6b3c] focus:text-[#1a6b3c] focus:outline-none"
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
                        </div>
                    </fieldset>

                    {{-- Widget Cloudflare Turnstile --}}
                    @if ($turnstileEnabled)
                        <div class="pt-0.5">
                            <div
                                class="cf-turnstile overflow-hidden rounded-xl @error('cf-turnstile-response') ring-2 ring-rose-500/40 @enderror"
                                data-sitekey="{{ $turnstileSiteKey }}"
                                data-theme="light"
                                data-language="id"
                                data-size="flexible"
                                data-action="mahasiswa_register"
                                data-refresh-expired="auto"
                            ></div>
                        </div>
                    @endif

                    {{-- Tombol Daftar --}}
                    <div class="pt-1">
                        <button
                            type="submit"
                            :disabled="submitting"
                            class="officer-submit-btn flex w-full items-center justify-center gap-2 rounded-xl px-5 py-3 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-75"
                        >
                            <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-85" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                            </svg>
                            <span x-text="submitting ? 'Mengirim Kode OTP...' : 'Daftar & Kirim OTP'"></span>
                        </button>
                    </div>
                </form>

                <div class="mt-6 border-t border-gray-100 pt-5 text-center text-sm text-gray-500">
                    Sudah memiliki akun?
                    <a href="{{ route('mahasiswa.login') }}" class="font-semibold text-[#1a6b3c] transition hover:text-[#0f3d23] hover:underline">
                        Masuk di sini
                    </a>
                </div>
            </div>
        </div>
    </main>
</div>

@if ($turnstileEnabled)
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer fetchpriority="high"></script>
@endif
@endsection