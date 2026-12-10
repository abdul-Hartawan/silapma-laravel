<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'SILAPMA — Sistem Layanan Pengaduan Mahasiswa' }}</title>
    @if (config('services.turnstile.enabled') && request()->is('*login*', '*register*', '*daftar*'))
        <link rel="dns-prefetch" href="https://challenges.cloudflare.com">
        <link rel="preconnect" href="https://challenges.cloudflare.com" crossorigin>
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f4f7f5] text-gray-800 antialiased">
    @if (session('status'))
        <div class="fixed right-4 top-4 z-[100] max-w-sm rounded-xl bg-green-700 px-4 py-3 text-sm font-medium text-white shadow-xl" x-data="{ open: true }" x-show="open" x-transition x-cloak>
            <div class="flex items-start gap-3"><span>✓</span><span>{{ session('status') }}</span><button type="button" @click="open = false" class="ml-2 text-lg leading-none text-green-100">&times;</button></div>
        </div>
    @endif
    @yield('content')
    <script>
        (() => {
            const initPasswordToggles = () => {
                const eyeOpen = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.5-6 9.75-6 9.75 6 9.75 6-3.5 6-9.75 6-9.75-6-9.75-6Z"/><circle cx="12" cy="12" r="2.5"/></svg>';
                const eyeClosed = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m3 3 18 18M10.6 6.2A10.8 10.8 0 0 1 12 6c6.25 0 9.75 6 9.75 6a18.8 18.8 0 0 1-3.1 3.65M6.2 6.2C3.65 8.1 2.25 12 2.25 12s3.5 6 9.75 6c1.25 0 2.4-.24 3.42-.63"/></svg>';

                document.querySelectorAll('input[type="password"]:not([data-password-toggle])').forEach((input) => {
                    input.dataset.passwordToggle = 'true';
                    const wrapper = document.createElement('div');
                    wrapper.className = 'relative';
                    input.classList.add('pr-11');
                    input.parentNode.insertBefore(wrapper, input);
                    wrapper.appendChild(input);

                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'absolute inset-y-0 right-0 flex w-11 items-center justify-center text-gray-400 transition hover:text-green-700';
                    button.setAttribute('aria-label', 'Tampilkan password');
                    button.innerHTML = eyeOpen;
                    button.querySelector('svg').classList.add('h-5', 'w-5');
                    button.addEventListener('click', () => {
                        const isVisible = input.type === 'text';
                        input.type = isVisible ? 'password' : 'text';
                        button.innerHTML = isVisible ? eyeOpen : eyeClosed;
                        button.querySelector('svg').classList.add('h-5', 'w-5');
                        button.setAttribute('aria-label', isVisible ? 'Tampilkan password' : 'Sembunyikan password');
                    });
                    wrapper.appendChild(button);
                });
            };

            const initTurnstileOptimizer = () => {
                document.querySelectorAll('.cf-turnstile').forEach((widget) => {
                    if (widget.dataset.tsOptimized === '1') return;
                    widget.dataset.tsOptimized = '1';

                    // Percepat interval retry bawaan Turnstile (dari 8 dtk -> 2,5 dtk)
                    if (!widget.hasAttribute('data-retry')) {
                        widget.setAttribute('data-retry', 'auto');
                    }
                    if (!widget.hasAttribute('data-retry-interval')) {
                        widget.setAttribute('data-retry-interval', '2500');
                    }
                    if (!widget.hasAttribute('data-refresh-timeout')) {
                        widget.setAttribute('data-refresh-timeout', 'auto');
                    }

                    const statusBox = document.createElement('div');
                    statusBox.className = 'mt-1.5 flex items-center justify-between gap-2 text-xs text-gray-500';
                    widget.insertAdjacentElement('afterend', statusBox);

                    const hasToken = () => {
                        const input = widget.querySelector('input[name="cf-turnstile-response"]');
                        return Boolean(input && input.value && input.value.trim().length > 0);
                    };

                    const hasIframe = () => Boolean(widget.querySelector('iframe'));

                    const setLoadingState = () => {
                        statusBox.style.display = 'flex';
                        statusBox.innerHTML = '<span class="inline-flex items-center gap-1.5 text-gray-400"><span class="inline-block h-3 w-3 animate-spin rounded-full border-2 border-gray-300 border-t-[#1a6b3c]"></span>Memuat verifikasi keamanan...</span>';
                    };

                    const showRetryHint = () => {
                        if (hasToken()) {
                            statusBox.style.display = 'none';
                            return;
                        }
                        statusBox.style.display = 'flex';
                        statusBox.innerHTML = '<span class="text-amber-700">Koneksi lambat? Verifikasi belum selesai.</span><button type="button" data-ts-retry class="shrink-0 font-semibold text-[#1a6b3c] underline hover:text-[#0f3d23]">Muat ulang</button>';
                        const btn = statusBox.querySelector('[data-ts-retry]');
                        if (btn) {
                            btn.addEventListener('click', reloadWidget);
                        }
                    };

                    let slowTimer = null;
                    const armSlowTimer = () => {
                        if (slowTimer) clearTimeout(slowTimer);
                        slowTimer = setTimeout(showRetryHint, 10000);
                    };

                    const reloadWidget = () => {
                        setLoadingState();
                        armSlowTimer();

                        if (window.turnstile) {
                            try {
                                if (hasIframe()) {
                                    window.turnstile.reset(widget);
                                } else {
                                    window.turnstile.render(widget, {
                                        sitekey: widget.dataset.sitekey,
                                        theme: widget.dataset.theme || 'light',
                                        language: widget.dataset.language || 'id',
                                        size: widget.dataset.size || 'flexible',
                                        action: widget.dataset.action || undefined,
                                        retry: 'auto',
                                        'retry-interval': 2500,
                                        'refresh-expired': widget.dataset.refreshExpired || 'auto',
                                        'refresh-timeout': 'auto',
                                    });
                                }
                                return;
                            } catch (e) {
                                // Jatuh ke muat ulang skrip di bawah
                            }
                        }

                        widget.innerHTML = '';
                        const script = document.createElement('script');
                        script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?retry=' + Date.now();
                        script.async = true;
                        document.head.appendChild(script);
                    };

                    if (!hasIframe()) {
                        setLoadingState();
                    } else {
                        statusBox.style.display = 'none';
                    }

                    armSlowTimer();

                    const poll = setInterval(() => {
                        if (hasToken()) {
                            statusBox.style.display = 'none';
                            if (slowTimer) clearTimeout(slowTimer);
                            clearInterval(poll);
                        } else if (hasIframe() && !statusBox.querySelector('[data-ts-retry]')) {
                            statusBox.style.display = 'none';
                        }
                    }, 700);
                });
            };

            const boot = () => {
                initPasswordToggles();
                initTurnstileOptimizer();
            };

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', boot);
            } else {
                boot();
            }
        })();
    </script>
</body>
</html>