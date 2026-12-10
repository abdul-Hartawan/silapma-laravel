@extends('layouts.app', ['title' => 'Verifikasi OTP — SILAPMA'])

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
                Konfirmasi Email Mahasiswa
            </p>
            <h2 class="brand mt-3 text-3xl font-bold leading-snug tracking-tight text-white xl:text-[2.15rem]">
                Satu Langkah Lagi untuk Mengaktifkan Akun SILAPMA Anda.
            </h2>
            <p class="mt-4 text-sm leading-relaxed text-[#e8f5ee]/80">
                Verifikasi kode OTP memastikan akun pengaduan terhubung dengan email resmi milik Anda sendiri.
            </p>

            <div class="mt-8 border-t border-white/15 pt-5 text-xs text-[#c3e6d1]/75">
                Fakultas Sains dan Teknologi &middot; Prodi Sistem Informasi
            </div>
        </div>
    </aside>

    {{-- Panel Kanan: Input OTP 6 Digit Presisi --}}
    <main class="flex min-h-screen flex-col items-center justify-center px-5 py-10 sm:px-8 lg:col-span-7 lg:bg-white lg:px-14">
        <div class="w-full max-w-[420px] overflow-hidden rounded-2xl border border-gray-200/80 bg-white shadow-sm lg:overflow-visible lg:rounded-none lg:border-0 lg:shadow-none">

            <div class="hero-gradient h-1.5 w-full lg:hidden"></div>

            <div class="p-7 sm:p-9 lg:p-0">
                {{-- Identitas Ringkas Mobile --}}
                <div class="mb-6 flex items-center gap-3 lg:hidden">
                    <div class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#1a6b3c] text-white">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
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
                        Verifikasi Registrasi
                    </p>
                    <h1 class="brand mt-1.5 text-2xl font-bold tracking-tight text-gray-900 sm:text-[1.75rem]">
                        Masukkan Kode OTP
                    </h1>
                    <p class="mt-2 text-sm leading-relaxed text-gray-500">
                        Kami telah mengirimkan 6 digit kode verifikasi ke alamat email
                        @if (!empty($maskedEmail))
                            <strong class="font-semibold text-gray-700">{{ $maskedEmail }}</strong>.
                        @else
                            yang Anda daftarkan.
                        @endif
                    </p>
                </header>

                <form
                    method="POST"
                    action="{{ route('mahasiswa.verify') }}"
                    x-data="otpInputForm()"
                    @submit="handleSubmit($event)"
                    class="space-y-6"
                >
                    @csrf
                    <input type="hidden" name="otp" :value="code">

                    @include('components.form-alert')

                    {{-- 6 Kotak Digit OTP --}}
                    <div>
                        <label for="otp_0" class="mb-2.5 block text-xs font-semibold uppercase tracking-[0.12em] text-gray-500">
                            Kode Verifikasi 6 Digit
                        </label>
                        <div class="grid grid-cols-6 gap-2 sm:gap-2.5" @paste="handlePaste($event)">
                            @for ($i = 0; $i < 6; $i++)
                                <input
                                    id="otp_{{ $i }}"
                                    x-ref="otp{{ $i }}"
                                    type="text"
                                    inputmode="numeric"
                                    pattern="[0-9]*"
                                    maxlength="{{ $i === 0 ? 6 : 2 }}"
                                    @if ($i === 0) autocomplete="one-time-code" autofocus @else autocomplete="off" @endif
                                    aria-label="Digit OTP ke-{{ $i + 1 }}"
                                    :value="digits[{{ $i }}]"
                                    @focus="$event.target.select()"
                                    @input="handleInput({{ $i }}, $event)"
                                    @keydown="handleKeydown({{ $i }}, $event)"
                                    class="otp-digit-input brand h-13 w-full rounded-xl text-center text-xl font-bold text-gray-900 sm:h-14 sm:text-2xl @error('otp') is-invalid @enderror"
                                >
                            @endfor
                        </div>
                        <p class="mt-2.5 text-xs text-gray-400">
                            Kode berlaku selama <strong class="font-semibold text-gray-600">10 menit</strong> (maks. 5 percobaan). Anda dapat langsung menempel (Ctrl+V) 6 digit kode.
                        </p>
                    </div>

                    <button
                        type="submit"
                        :disabled="submitting || code.length !== 6"
                        class="officer-submit-btn flex w-full items-center justify-center gap-2 rounded-xl px-5 py-3 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        <svg x-show="submitting" x-cloak class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                            <path class="opacity-85" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                        </svg>
                        <span x-text="submitting ? 'Memverifikasi...' : 'Verifikasi Akun'"></span>
                    </button>
                </form>

                {{-- Form Kirim Ulang OTP dengan Cooldown 60 Detik --}}
                <div
                    x-data="otpResendBox(@js($resendCooldown ?? 0))"
                    class="mt-5 rounded-xl border border-gray-100 bg-[#f8faf9] px-4 py-3.5 text-center"
                >
                    <p class="text-xs text-gray-500">
                        Kode belum masuk atau sudah kedaluwarsa?
                    </p>

                    <form
                        method="POST"
                        action="{{ route('mahasiswa.verify.resend') }}"
                        @submit="handleResend($event)"
                        class="mt-2.5"
                    >
                        @csrf
                        <button
                            type="submit"
                            :disabled="remaining > 0 || sending"
                            class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-[#c3e6d1] bg-white px-3.5 py-2 text-xs font-semibold text-[#1a6b3c] transition hover:border-[#1a6b3c] hover:bg-[#e8f5ee] disabled:cursor-not-allowed disabled:border-gray-200 disabled:bg-gray-100 disabled:text-gray-400"
                        >
                            <svg x-show="!sending" class="h-3.5 w-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                            </svg>
                            <svg x-show="sending" x-cloak class="h-3.5 w-3.5 shrink-0 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                                <path class="opacity-85" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                            </svg>
                            <span x-show="sending" x-cloak>Mengirim OTP baru...</span>
                            <span x-show="!sending && remaining > 0" x-cloak x-text="'Kirim ulang OTP dalam ' + remaining + ' dtk'"></span>
                            <span x-show="!sending && remaining === 0">Kirim Ulang Kode OTP</span>
                        </button>
                    </form>

                    <p class="mt-2.5 text-[11px] leading-relaxed text-gray-400">
                        Periksa juga tab <span class="font-medium text-gray-500">Utama</span>, <span class="font-medium text-gray-500">Update</span>, atau <span class="font-medium text-gray-500">Spam</span> bila email belum terlihat.
                    </p>
                </div>

                <div class="mt-6 border-t border-gray-100 pt-5 text-center text-sm text-gray-500">
                    Email salah atau ingin kembali?
                    <a href="{{ route('mahasiswa.register') }}" class="font-semibold text-[#1a6b3c] transition hover:text-[#0f3d23] hover:underline">
                        Daftar ulang
                    </a>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
    function otpInputForm() {
        return {
            digits: ['', '', '', '', '', ''],
            submitting: false,
            get code() {
                return this.digits.join('');
            },
            focusBox(idx) {
                const el = this.$refs['otp' + idx];
                if (el) el.focus();
            },
            handleInput(idx, event) {
                const raw = (event.target.value || '').replace(/\D/g, '');
                if (!raw) {
                    this.digits[idx] = '';
                    event.target.value = '';
                    return;
                }
                if (raw.length > 1) {
                    this.fillFrom(idx === 0 && raw.length >= 6 ? 0 : idx, raw);
                    return;
                }
                this.digits[idx] = raw;
                event.target.value = raw;
                if (idx < 5) this.focusBox(idx + 1);
            },
            handleKeydown(idx, event) {
                if (event.key === 'Backspace') {
                    if (this.digits[idx]) {
                        this.digits[idx] = '';
                    } else if (idx > 0) {
                        this.digits[idx - 1] = '';
                        this.focusBox(idx - 1);
                    }
                } else if (event.key === 'ArrowLeft' && idx > 0) {
                    event.preventDefault();
                    this.focusBox(idx - 1);
                } else if (event.key === 'ArrowRight' && idx < 5) {
                    event.preventDefault();
                    this.focusBox(idx + 1);
                }
            },
            handlePaste(event) {
                const pasted = (event.clipboardData || window.clipboardData)
                    .getData('text')
                    .replace(/\D/g, '')
                    .slice(0, 6);
                if (!pasted) return;
                event.preventDefault();
                this.fillFrom(0, pasted);
            },
            fillFrom(startIdx, str) {
                const chars = str.slice(0, 6 - startIdx).split('');
                chars.forEach((ch, offset) => {
                    this.digits[startIdx + offset] = ch;
                });
                const nextIdx = Math.min(startIdx + chars.length, 5);
                this.$nextTick(() => this.focusBox(nextIdx));
            },
            handleSubmit(event) {
                if (this.code.length !== 6) {
                    event.preventDefault();
                    const firstEmpty = this.digits.findIndex((d) => d === '');
                    this.focusBox(firstEmpty === -1 ? 0 : firstEmpty);
                    return;
                }
                this.submitting = true;
            },
        };
    }

    function otpResendBox(initialSeconds) {
        return {
            remaining: Math.max(0, Number(initialSeconds) || 0),
            sending: false,
            timer: null,
            init() {
                if (this.remaining > 0) {
                    this.startTimer();
                }
            },
            startTimer() {
                if (this.timer) clearInterval(this.timer);
                this.timer = setInterval(() => {
                    if (this.remaining > 0) {
                        this.remaining--;
                    } else {
                        clearInterval(this.timer);
                        this.timer = null;
                    }
                }, 1000);
            },
            handleResend(event) {
                if (this.remaining > 0 || this.sending) {
                    event.preventDefault();
                    return;
                }
                this.sending = true;
            },
        };
    }
</script>
@endsection