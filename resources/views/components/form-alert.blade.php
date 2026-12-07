@if (session('auth_success'))
    <div
        x-data="{ open: true }"
        x-show="open"
        x-transition
        role="status"
        class="rounded-xl border border-[#c3e6d1] bg-[#e8f5ee] px-4 py-3 text-sm text-[#0f3d23]"
    >
        <div class="flex items-start gap-3">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-[#1a6b3c]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <div class="min-w-0 flex-1 font-medium leading-relaxed">
                <p>{{ session('auth_success') }}</p>
            </div>
            <button
                type="button"
                @click="open = false"
                class="-mr-1 -mt-0.5 shrink-0 rounded-lg p-1 text-[#1a6b3c]/70 transition hover:bg-[#c3e6d1]/60 hover:text-[#0f3d23]"
                aria-label="Tutup pesan berhasil"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>
@endif

@if ($errors->any())
    <div
        x-data="{ open: true }"
        x-show="open"
        x-transition
        role="alert"
        class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800"
    >
        <div class="flex items-start gap-3">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
            </svg>
            <div class="min-w-0 flex-1 space-y-1 leading-relaxed">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
            <button
                type="button"
                @click="open = false"
                class="-mr-1 -mt-0.5 shrink-0 rounded-lg p-1 text-rose-500 transition hover:bg-rose-100 hover:text-rose-700"
                aria-label="Tutup pesan kesalahan"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
    </div>
@endif