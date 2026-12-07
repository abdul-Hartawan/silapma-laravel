<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'SILAPMA — Sistem Layanan Pengaduan Mahasiswa' }}</title>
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

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initPasswordToggles);
            } else {
                initPasswordToggles();
            }
        })();
    </script>
</body>
</html>
