@php
    $saUser = $superAdmin ?? auth('super_admin')->user();
    $currentMenu = $activeMenu ?? 'dashboard';
    $pageHeading = $title ?? 'Ringkasan Eksekutif';

    $navGroups = [
        [
            'label' => 'Pengawasan',
            'items' => [
                [
                    'key' => 'dashboard',
                    'label' => 'Ringkasan Eksekutif',
                    'route' => 'super_admin.dashboard',
                    'icon' => 'chart',
                    
                ],
                [
                    'key' => 'pengaduan',
                    'label' => 'Pantauan Pengaduan',
                    'route' => 'super_admin.complaints.index',
                    'icon' => 'inbox',
                    
                ],
            ],
        ],
        [
            'label' => 'Master Data',
            'items' => [
                [
                    'key' => 'bidang',
                    'label' => 'Bidang Pengaduan',
                    'route' => 'super_admin.categories.index',
                    'icon' => 'layers',
                    
                ],
                [
                    'key' => 'petugas',
                    'label' => 'Akun Petugas',
                    'route' => 'super_admin.petugas.index',
                    'icon' => 'shield',
                    
                ],
                [
                    'key' => 'mahasiswa',
                    'label' => 'Akun Mahasiswa',
                    'route' => 'super_admin.mahasiswa.index',
                    'icon' => 'users',
                    
                ],
            ],
        ],
        [
            'label' => 'Pengetahuan & Layanan',
            'items' => [
                [
                    'key' => 'pengetahuan',
                    'label' => 'Basis Pengetahuan AI',
                    'route' => 'super_admin.knowledge.index',
                    'icon' => 'book',
                    
                ],
                [
                    'key' => 'faq',
                    'label' => 'Manajemen FAQ',
                    'route' => 'super_admin.faq.index',
                    'icon' => 'help',
                    
                ],
            ],
        ],
        [
            'label' => 'Laporan',
            'items' => [
                [
                    'key' => 'laporan-pengaduan',
                    'label' => 'Rekap Pengaduan Prodi',
                    'route' => 'super_admin.reports.complaints',
                    'icon' => 'doc',
                   
                ],
                [
                    'key' => 'laporan-petugas',
                    'label' => 'Kinerja Petugas',
                    'route' => 'super_admin.reports.petugas',
                    'icon' => 'award',
                
                ],
                [
                    'key' => 'laporan-ai',
                    'label' => 'Konsultasi AI & Audit',
                    'route' => 'super_admin.reports.ai',
                    'icon' => 'spark',
                    
                ],
            ],
        ],
        [
            'label' => 'Sistem',
            'items' => [
                [
                    'key' => 'pengaturan',
                    'label' => 'Pengaturan Sistem',
                    'route' => 'super_admin.settings.index',
                    'icon' => 'cog',
                    
                ],
                [
                    'key' => 'log-aktivitas',
                    'label' => 'Log Aktivitas',
                    'route' => 'super_admin.audit.index',
                    'icon' => 'clock',
                   
                ],
            ],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageHeading }} — Super Admin SILAPMA</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background-color: #f4f7f5;
            color: #13221a;
        }

        .sa-mono {
            font-family: 'JetBrains Mono', ui-monospace, monospace;
        }

        .sa-sidebar-scroll::-webkit-scrollbar {
            width: 5px;
        }
        .sa-sidebar-scroll::-webkit-scrollbar-track {
            background: transparent;
        }
        .sa-sidebar-scroll::-webkit-scrollbar-thumb {
            background: rgba(17, 24, 39, 0.12);
            border-radius: 9999px;
        }
        .sa-sidebar-scroll::-webkit-scrollbar-thumb:hover {
            background: rgba(26, 107, 60, 0.28);
        }

        /* Animasi Halus Kebal Reduced-Motion Windows */
        @keyframes saStageIn {
            0% {
                opacity: 0;
                transform: translateY(12px);
            }
            100% {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes saSpin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .sa-enter {
            animation: saStageIn 460ms cubic-bezier(0.16, 1, 0.3, 1) both !important;
        }
        .sa-delay-1 { animation-delay: 55ms !important; }
        .sa-delay-2 { animation-delay: 115ms !important; }
        .sa-delay-3 { animation-delay: 175ms !important; }
        .sa-delay-4 { animation-delay: 235ms !important; }

        .sa-spin {
            animation: saSpin 0.85s linear infinite !important;
        }

        .sa-nav-link {
            transition: background-color 160ms ease, color 160ms ease, transform 180ms cubic-bezier(0.16, 1, 0.3, 1) !important;
        }

        .sa-nav-link:hover {
            transform: translateX(2px);
        }

        .sa-card-hover {
            transition: transform 220ms cubic-bezier(0.16, 1, 0.3, 1),
                        border-color 200ms ease,
                        box-shadow 220ms ease !important;
        }

        .sa-card-hover:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 30px -20px rgba(26, 107, 60, 0.25);
        }

        .sa-gauge-ring {
            transition: stroke-dashoffset 750ms cubic-bezier(0.16, 1, 0.3, 1) !important;
        }
    </style>

    @stack('head')
</head>
<body
    x-data="{
        sidebarOpen: false,
        comingSoonNotice: '',
        showStageNotice(label) {
            this.comingSoonNotice = 'Modul ' + label + ' akan diaktifkan pada tahap berikutnya sesuai peta kerja 11 tahap.';
            setTimeout(() => { this.comingSoonNotice = ''; }, 4500);
        }
    }"
    @keydown.escape.window="sidebarOpen = false"
    class="min-h-screen antialiased selection:bg-[#1a6b3c] selection:text-white"
>
    <div class="flex min-h-screen w-full">

        {{-- BACKDROP MOBILE SIDEBAR --}}
        <div
            x-show="sidebarOpen"
            x-transition.opacity
            x-cloak
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-[#0d2318]/45 backdrop-blur-[2px] lg:hidden"
        ></div>

        {{-- SIDEBAR SUPER ADMIN (SELARAS PENUH DENGAN SIDEBAR ADMIN PETUGAS) --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 flex w-64 shrink-0 flex-col border-r border-gray-200/80 bg-white shadow-xl transition-transform duration-300 ease-out lg:sticky lg:top-0 lg:z-auto lg:h-screen lg:shadow-none"
        >
            {{-- Brand --}}
            <div class="flex shrink-0 items-center justify-between border-b border-gray-100 px-5 py-5">
                <a href="{{ route('super_admin.dashboard') }}" class="flex min-w-0 items-center gap-3">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#1a6b3c] text-white shadow-2xs">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21v-8.25M15.75 21v-8.25M8.25 21v-8.25M3 9l9-6 9 6m-1.5 12V10.332A48.36 48.36 0 0 0 12 9.75c-2.551 0-5.056.2-7.5.582V21M3 21h18M12 6.75h.008v.008H12V6.75Z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <p class="brand truncate text-base font-bold tracking-wide text-gray-900">SILAPMA</p>
                        <p class="truncate text-[11px] font-medium uppercase tracking-[0.14em] text-[#1a6b3c]">Super Admin</p>
                    </div>
                </a>

                <button
                    type="button"
                    @click="sidebarOpen = false"
                    class="rounded-lg p-1.5 text-gray-500 transition hover:bg-gray-100 hover:text-gray-800 lg:hidden"
                    aria-label="Tutup menu navigasi"
                >
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            {{-- Daftar Navigasi 5 Kelompok (Kontras Penuh Seperti Sidebar Petugas) --}}
            <nav class="sa-sidebar-scroll flex-1 space-y-5 overflow-y-auto px-3 py-4" aria-label="Menu Super Admin">
                @foreach ($navGroups as $group)
                    <div>
                        <p class="mb-1.5 px-3 text-[10px] font-bold uppercase tracking-[0.14em] text-gray-500">
                            {{ $group['label'] }}
                        </p>
                        <ul class="space-y-1">
                            @foreach ($group['items'] as $item)
                                @php
                                    $routeExists = \Illuminate\Support\Facades\Route::has($item['route']);
                                    $isActive = $currentMenu === $item['key'];
                                @endphp
                                <li>
                                    @if ($routeExists)
                                        <a
                                            href="{{ route($item['route']) }}"
                                            @class([
                                                'officer-nav-btn sa-nav-link group relative flex items-center gap-3 rounded-xl px-3 py-2.5 text-[13px] font-medium',
                                                'is-active' => $isActive,
                                            ])
                                        >
                                            @if ($isActive)
                                                <span class="absolute inset-y-2 left-0 w-[3px] rounded-r-full bg-[#1a6b3c]"></span>
                                            @endif
                                            @include('super-admin.partials.nav-icon', ['icon' => $item['icon'], 'active' => $isActive])
                                            <span class="min-w-0 flex-1 truncate">{{ $item['label'] }}</span>
                                        </a>
                                    @else
                                        <button
                                            type="button"
                                            @click="showStageNotice(@js($item['label'])); sidebarOpen = false"
                                            class="officer-nav-btn sa-nav-link group flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left text-[13px] font-medium"
                                        >
                                            @include('super-admin.partials.nav-icon', ['icon' => $item['icon'], 'active' => false])
                                            <span class="min-w-0 flex-1 truncate">{{ $item['label'] }}</span>
                                            @if (!empty($item['stage']))
                                                <span class="sa-mono rounded-md bg-gray-100 px-1.5 py-0.5 text-[9px] font-semibold text-gray-500">
                                                    {{ $item['stage'] }}
                                                </span>
                                            @endif
                                        </button>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </nav>

            {{-- Footer Profil Pimpinan & Tombol Keluar --}}
            <div class="shrink-0 border-t border-gray-100 bg-[#fafcfb] p-3">
                <div class="flex items-center gap-2.5 rounded-xl border border-gray-200/80 bg-white p-2.5 shadow-2xs">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-[#e8f5ee] text-xs font-bold text-[#1a6b3c] ring-1 ring-[#c3e6d1]">
                        {{ $saUser?->initials() ?? 'SA' }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-xs font-bold text-gray-900">{{ $saUser?->nama_super_admin ?? 'Super Admin' }}</p>
                        <p class="truncate text-[10px] font-semibold text-[#8a651a]">{{ $saUser?->unitLevelLabel() ?? 'Pihak Prodi' }}</p>
                    </div>
                    <form method="POST" action="{{ route('super_admin.logout') }}">
                        @csrf
                        <button
                            type="submit"
                            title="Keluar Sesi"
                            aria-label="Keluar Sesi"
                            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-gray-200 bg-white text-gray-600 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-600"
                        >
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15m3 0 3-3m0 0-3-3m3 3H9" />
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- KOLOM UTAMA (TANPA NAVBAR DESKTOP) --}}
        <div class="flex min-w-0 flex-1 flex-col">
            {{-- Tombol Drawer Khusus Mobile/Tablet (< lg) --}}
            <div class="flex items-center justify-between gap-3 border-b border-gray-200/80 bg-white px-4 py-3 lg:hidden">
                <button
                    type="button"
                    @click="sidebarOpen = true"
                    class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-3 py-2 text-xs font-semibold text-gray-700 transition hover:border-[#1a6b3c]/40 hover:text-[#1a6b3c]"
                    aria-label="Buka menu navigasi"
                >
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                    <span>Menu</span>
                </button>

                <span class="inline-flex items-center gap-1.5 rounded-full border border-[#e6d7b1] bg-[#fcf8ee] px-2.5 py-1 text-[11px] font-bold text-[#8a651a]">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#c89b3c]"></span>
                    <span>{{ $saUser?->unitLevelLabel() ?? 'Pihak Prodi' }}</span>
                </span>
            </div>

            <main class="mx-auto w-full max-w-[1400px] flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div
                    x-show="comingSoonNotice !== ''"
                    x-transition
                    x-cloak
                    role="status"
                    class="mb-5 flex items-center justify-between gap-3 rounded-xl border border-[#e6d7b1] bg-[#fcf8ee] px-4 py-3 text-xs font-medium text-[#7a5813]"
                >
                    <span x-text="comingSoonNotice"></span>
                    <button type="button" @click="comingSoonNotice = ''" class="font-bold opacity-70 hover:opacity-100">&times;</button>
                </div>

                @if (session('super_admin_success'))
                    <div
                        x-data="{ open: true }"
                        x-show="open"
                        x-transition
                        role="status"
                        class="mb-6 flex items-center gap-3 rounded-xl border border-[#c3e6d1] bg-[#e8f5ee] px-4 py-3 text-sm font-medium text-[#0f3d23]"
                    >
                        <svg class="h-5 w-5 shrink-0 text-[#1a6b3c]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        <span class="min-w-0 flex-1">{{ session('super_admin_success') }}</span>
                        <button type="button" @click="open = false" class="rounded-lg p-1 opacity-70 hover:opacity-100" aria-label="Tutup">&times;</button>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>

    <script>
    (function () {
        const STORAGE_KEY = 'silapma_sa_sidebar_scroll';

        function findSidebarScroller() {
            const candidates = document.querySelectorAll('aside nav, aside [class*="overflow-y"], aside');
            for (const el of candidates) {
                const style = window.getComputedStyle(el);
                if (
                    (style.overflowY === 'auto' || style.overflowY === 'scroll')
                    && el.scrollHeight > el.clientHeight
                ) {
                    return el;
                }
            }
            return document.querySelector('aside nav') || document.querySelector('aside');
        }

        function findActiveLink(container) {
            if (!container) return null;

            const currentPath = window.location.pathname.replace(/\/+$/, '') || '/';
            const links = Array.from(container.querySelectorAll('a[href]'));
            let bestMatch = null;
            let bestLen = -1;

            for (const link of links) {
                try {
                    const url = new URL(link.href, window.location.origin);
                    if (url.origin !== window.location.origin) continue;
                    const linkPath = url.pathname.replace(/\/+$/, '') || '/';

                    if (linkPath === currentPath) {
                        return link;
                    }
                    if (linkPath !== '/' && currentPath.startsWith(linkPath + '/') && linkPath.length > bestLen) {
                        bestMatch = link;
                        bestLen = linkPath.length;
                    }
                } catch (e) {
                    // abaikan href non-URL
                }
            }

            return bestMatch || container.querySelector('a[aria-current="page"]');
        }

        function syncSidebarScroll() {
            const scroller = findSidebarScroller();
            if (!scroller) return;

            // 1. Pulihkan posisi scroll terakhir agar tidak melompat ke atas
            const saved = sessionStorage.getItem(STORAGE_KEY);
            if (saved !== null && !Number.isNaN(Number(saved))) {
                scroller.scrollTop = Number(saved);
            }

            // 2. Pastikan menu halaman aktif selalu berada di area pandang sidebar
            const activeLink = findActiveLink(scroller);
            if (activeLink) {
                const cRect = scroller.getBoundingClientRect();
                const lRect = activeLink.getBoundingClientRect();
                const pad = 48;

                if (lRect.top < cRect.top + pad || lRect.bottom > cRect.bottom - pad) {
                    const targetTop =
                        scroller.scrollTop
                        + (lRect.top - cRect.top)
                        - (scroller.clientHeight / 2)
                        + (lRect.height / 2);
                    scroller.scrollTop = Math.max(0, targetTop);
                }
            }

            sessionStorage.setItem(STORAGE_KEY, String(scroller.scrollTop));

            // 3. Rekam posisi scroll secara terus-menerus saat pengguna menggulir atau klik menu
            let scrollTimer = null;
            scroller.addEventListener('scroll', () => {
                if (scrollTimer) clearTimeout(scrollTimer);
                scrollTimer = setTimeout(() => {
                    sessionStorage.setItem(STORAGE_KEY, String(scroller.scrollTop));
                }, 60);
            }, { passive: true });

            scroller.addEventListener('click', (e) => {
                if (e.target.closest('a[href]')) {
                    sessionStorage.setItem(STORAGE_KEY, String(scroller.scrollTop));
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', syncSidebarScroll);
        } else {
            syncSidebarScroll();
        }
    })();
</script>

    @stack('scripts')

    
</body>
</html>