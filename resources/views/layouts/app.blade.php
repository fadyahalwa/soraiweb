<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | {{ $navCompanyProfile?->brand_name ?: 'SORAIWEB' }} Internal</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preload" href="{{ asset('fonts/general-sans-500.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/manrope-normal-400.woff2') }}" as="font" type="font/woff2" crossorigin>
    <script>
        (function () {
            try {
                // Lemon Chiffon light is default; toggle switches to Baltic Blue dark
                if (localStorage.getItem('sorai_theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#fff6ca] text-[#336699] dark:bg-[#336699] dark:text-[#fff6ca]">
@php
    $user = auth()->user();
    $isFounder = $user?->isFounder() ?? false;
    $canAccessFinance = $user?->hasFinanceAccess() ?? false;
    $avatarUrl = $user?->avatarUrl();
    $ownership = $user?->ownershipPercent();
    $brandLabel = $navCompanyProfile?->brand_name ?: 'SORAIWEB';
    $legalLabel = $navCompanyProfile?->legal_name ?: 'Internal Studio';

    $navGroups = [
        [
            'id' => 'dashboard',
            'label' => 'Dashboard',
            'route' => route('dashboard'),
            'active' => request()->routeIs('dashboard'),
            'icon' => 'grid',
            'show' => true,
            'subs' => [],
        ],
        [
            'id' => 'projects',
            'label' => 'Proyek',
            'route' => route('projects.index'),
            'active' => request()->routeIs('projects.*') || request()->routeIs('tasks.*'),
            'icon' => 'folder',
            'show' => true,
            'subs' => [
                ['label' => 'Board & Proyek', 'url' => route('projects.index', ['tab' => 'board']), 'tab' => 'board'],
                ['label' => 'Semua Tugas', 'url' => route('projects.index', ['tab' => 'tasks']), 'tab' => 'tasks'],
            ],
        ],
        [
            'id' => 'crm',
            'label' => 'Klien & CRM',
            'route' => route('clients.index'),
            'active' => request()->routeIs('clients.*'),
            'icon' => 'users',
            'show' => true,
            'subs' => [
                ['label' => 'Direktori Klien', 'url' => route('clients.index', ['tab' => 'clients']), 'tab' => 'clients'],
                ['label' => 'Penawaran & Kontrak', 'url' => route('clients.index', ['tab' => 'pipeline']), 'tab' => 'pipeline'],
                ['label' => 'Katalog Layanan', 'url' => route('clients.index', ['tab' => 'services']), 'tab' => 'services'],
            ],
        ],
        [
            'id' => 'finance',
            'label' => 'Keuangan',
            'route' => route('finance.index'),
            'active' => request()->routeIs('finance.*'),
            'icon' => 'wallet',
            'show' => $canAccessFinance,
            'subs' => [
                ['label' => 'Buku Besar', 'url' => route('finance.index', ['tab' => 'ledger']), 'tab' => 'ledger'],
                ['label' => 'Tagihan', 'url' => route('finance.index', ['tab' => 'billing']), 'tab' => 'billing'],
                ['label' => 'Anggaran & Aset', 'url' => route('finance.index', ['tab' => 'assets']), 'tab' => 'assets'],
                ['label' => 'Laba Rugi', 'url' => route('finance.index', ['tab' => 'reports']), 'tab' => 'reports'],
            ],
        ],
        [
            'id' => 'founders',
            'label' => 'Tim & Payroll',
            'route' => route('founders.index'),
            'active' => request()->routeIs('founders.*'),
            'icon' => 'chart',
            'show' => $isFounder,
            'subs' => [
                ['label' => 'Tim & Struktur', 'url' => route('founders.index', ['tab' => 'team']), 'tab' => 'team'],
                ['label' => 'Modal & Bagi Hasil', 'url' => route('founders.index', ['tab' => 'equity']), 'tab' => 'equity'],
                ['label' => 'Penggajian', 'url' => route('founders.index', ['tab' => 'payroll']), 'tab' => 'payroll'],
            ],
        ],
        [
            'id' => 'wiki_brand',
            'label' => 'Wiki & Brand',
            'route' => route('documents.index'),
            'active' => request()->routeIs('documents.*') || request()->routeIs('brand.*'),
            'icon' => 'file',
            'show' => true,
            'subs' => [
                ['label' => 'Wiki Legal', 'url' => route('documents.index'), 'tab' => 'documents'],
                ['label' => 'Brand Kit', 'url' => route('brand.index'), 'tab' => 'brand'],
            ],
        ],
        [
            'id' => 'settings',
            'label' => 'Pengaturan',
            'route' => route('settings.index'),
            'active' => request()->routeIs('settings.*'),
            'icon' => 'settings',
            'show' => true,
            'subs' => [],
        ],
    ];

    $activeGroup = collect($navGroups)->firstWhere('active', true) ?? $navGroups[0];
    $currentTabQuery = (string) request()->query('tab', '');
    $effectiveTab = match ($activeGroup['id']) {
        'projects' => $currentTabQuery === 'tasks' ? 'tasks' : 'board',
        'crm' => in_array($currentTabQuery, ['pipeline', 'requests', 'proposals', 'contracts'], true) ? 'pipeline' : ($currentTabQuery === 'services' ? 'services' : 'clients'),
        'finance' => in_array($currentTabQuery, ['billing', 'invoices', 'payments', 'debts'], true) ? 'billing' : (in_array($currentTabQuery, ['assets', 'budgets', 'project_finances', 'reserves'], true) ? 'assets' : ($currentTabQuery === 'reports' ? 'reports' : 'ledger')),
        'founders' => in_array($currentTabQuery, ['equity', 'ownership', 'distributions'], true) ? 'equity' : (in_array($currentTabQuery, ['payroll', 'payroll_history'], true) ? 'payroll' : 'team'),
        'wiki_brand' => request()->routeIs('brand.*') ? 'brand' : 'documents',
        default => '',
    };    $activeSubLabel = null;
    if ($effectiveTab !== '') {
        $foundSub = collect($activeGroup['subs'] ?? [])->firstWhere('tab', $effectiveTab);
        $activeSubLabel = $foundSub['label'] ?? null;
    }

    $initialOpenGroup = $activeGroup['id'] ?? 'dashboard';

    $searchAction = match (true) {
        request()->routeIs('finance.*') => route('finance.index'),
        request()->routeIs('clients.*') => route('clients.index'),
        request()->routeIs('documents.*') => route('documents.index'),
        default => route('projects.index'),
    };
@endphp

<div
    x-data="{
        mobileNavOpen: false,
        profileOpen: false,
        notifOpen: false,
        openGroup: '{{ $initialOpenGroup }}',
        searchQuery: '',
        searchResults: [],
        searchOpen: false,
        searchLoading: false,
        searchTimer: null,
        mobileSearchOpen: false,
        txModalOpen: {{ $errors->has('account_id') || $errors->has('amount') || $errors->has('category') ? 'true' : 'false' }},
        txType: '{{ old('type', 'income') }}',
        dark: window.soraiTheme ? window.soraiTheme.isDark() : document.documentElement.classList.contains('dark'),
        toggleTheme() { this.dark = window.soraiTheme.toggle(); },
        toggleGroup(id) { this.openGroup = (this.openGroup === id ? '' : id); },
        runSearch() {
            clearTimeout(this.searchTimer);
            const q = this.searchQuery.trim();
            if (!q) {
                this.searchResults = [];
                this.searchOpen = false;
                return;
            }
            this.searchLoading = true;
            this.searchOpen = true;
            this.searchTimer = setTimeout(async () => {
                try {
                    const res = await fetch('{{ route('search.global') }}?q=' + encodeURIComponent(q), {
                        headers: { 'Accept': 'application/json' }
                    });
                    if (res.ok) {
                        this.searchResults = await res.json();
                    }
                } catch (e) {
                    this.searchResults = [];
                } finally {
                    this.searchLoading = false;
                }
            }, 200);
        }
    }"
    @keydown.escape.window="mobileNavOpen = false; profileOpen = false; notifOpen = false; searchOpen = false; txModalOpen = false"
    class="min-h-screen lg:flex"
>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-[4px] focus:bg-[#336699] focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-[#fff6ca] dark:focus:bg-[#fff6ca] dark:focus:text-[#336699]">
        Lewati ke konten utama
    </a>

    {{-- Mobile drawer backdrop --}}
    <div
        x-show="mobileNavOpen"
        x-cloak
        @click="mobileNavOpen = false"
        class="sorai-glass-backdrop fixed inset-0 z-40 bg-[#336699]/65 lg:hidden"
        aria-hidden="true"
    ></div>

    {{-- Architectural Sidebar (256px) --}}
    <aside
        :class="mobileNavOpen ? 'translate-x-0 visible' : '-translate-x-full invisible lg:translate-x-0 lg:visible'"
        class="sorai-neu-sidebar fixed inset-y-0 left-0 z-50 flex w-[256px] flex-col justify-between border-r border-[#dfd295] bg-[#f5e9b2] px-3.5 py-5 transition-transform duration-200 lg:sticky lg:top-0 lg:z-20 lg:h-screen lg:shrink-0 dark:border-[#4b79a6] dark:bg-[#2a5682]"
        aria-label="Navigasi utama"
    >
        <div class="flex min-h-0 flex-1 flex-col gap-5">
            {{-- Architectural Wordmark --}}
            <div class="flex items-center justify-between px-1.5">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 rounded-[2px]">
                    <x-brand-mark class="h-6 w-11 shrink-0 text-[#336699] dark:text-[#fff6ca]" />
                    <span class="min-w-0 leading-tight">
                        <span class="font-heading block truncate text-sm font-semibold tracking-[0.06em] text-[#336699] uppercase dark:text-[#fff6ca]">{{ $brandLabel }}</span>
                        <span class="block truncate text-[11px] text-[#466482] dark:text-[#d6e4f2]">{{ $legalLabel }}</span>
                    </span>
                </a>
                <button
                    type="button"
                    @click="mobileNavOpen = false"
                    class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[4px] border border-[#617c96] text-xs font-semibold text-[#336699] lg:hidden dark:border-[#9ec2e6] dark:text-[#fff6ca]"
                    aria-label="Tutup menu navigasi"
                >
                    Tutup
                </button>
            </div>

            {{-- Collapsible 8-Module Navigation --}}
            <nav class="no-scrollbar min-h-0 flex-1 space-y-1 overflow-y-auto">
                @foreach ($navGroups as $group)
                    @if ($group['show'])
                        @php $hasSubs = !empty($group['subs']); @endphp
                        <div>
                            <div class="flex items-center gap-1">
                                <a
                                    href="{{ $group['route'] }}"
                                    @if ($group['active']) aria-current="page" @endif
                                    class="font-heading flex min-h-[40px] min-w-0 flex-1 items-center gap-2.5 rounded-[4px] px-2.5 py-1.5 text-[13px] transition-colors duration-150 {{ $group['active']
                                        ? 'bg-[#336699] font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]'
                                        : 'font-medium text-[#336699] hover:bg-[#fff6ca] dark:text-[#d6e4f2] dark:hover:bg-[#336699] dark:hover:text-[#fff6ca]' }}"
                                >
                                    <svg class="h-[17px] w-[17px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        @switch($group['icon'])
                                            @case('grid')
                                                <rect x="3" y="3" width="7" height="7"></rect>
                                                <rect x="14" y="3" width="7" height="7"></rect>
                                                <rect x="14" y="14" width="7" height="7"></rect>
                                                <rect x="3" y="14" width="7" height="7"></rect>
                                                @break
                                            @case('wallet')
                                                <path d="M21 12V7H4a1 1 0 0 1 0-2h15v2"></path>
                                                <path d="M3 6v13h18v-5"></path>
                                                <path d="M17 11h4v4h-4Z"></path>
                                                @break
                                            @case('folder')
                                                <path d="M3 6h6l2 2h10v10H3Z"></path>
                                                @break
                                            @case('users')
                                                <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"></path>
                                                <circle cx="9" cy="7" r="4"></circle>
                                                <path d="M22 21v-2a4 4 0 0 0-3-3.87"></path>
                                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                                @break
                                            @case('chart')
                                                <path d="M3 3v18h18"></path>
                                                <path d="M8 17v-5"></path>
                                                <path d="M13 17V8"></path>
                                                <path d="M18 17v-3"></path>
                                                @break
                                            @case('file')
                                                <path d="M14 2H6v20h12V6Z"></path>
                                                <path d="M14 2v4h4"></path>
                                                <path d="M9 13h6"></path>
                                                <path d="M9 17h6"></path>
                                                @break
                                            @case('palette')
                                                <circle cx="13.5" cy="6.5" r=".5" fill="currentColor"></circle>
                                                <circle cx="17.5" cy="10.5" r=".5" fill="currentColor"></circle>
                                                <circle cx="8.5" cy="7.5" r=".5" fill="currentColor"></circle>
                                                <circle cx="6.5" cy="12.5" r=".5" fill="currentColor"></circle>
                                                <path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"></path>
                                                @break
                                            @case('settings')
                                                <circle cx="12" cy="12" r="3"></circle>
                                                <path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9c.26.6.77 1.02 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"></path>
                                                @break
                                        @endswitch
                                    </svg>
                                    <span class="truncate">{{ $group['label'] }}</span>
                                </a>

                                @if ($hasSubs)
                                    <button
                                        type="button"
                                        data-no-press
                                        @click="toggleGroup('{{ $group['id'] }}')"
                                        :aria-expanded="(openGroup === '{{ $group['id'] }}').toString()"
                                        aria-label="Toggle submenu {{ $group['label'] }}"
                                        class="inline-flex h-[40px] w-7 shrink-0 items-center justify-center rounded-[4px] text-[#466482] hover:bg-[#fff6ca] hover:text-[#336699] dark:text-[#d6e4f2] dark:hover:bg-[#336699] dark:hover:text-[#fff6ca]"
                                    >
                                        <svg :class="openGroup === '{{ $group['id'] }}' ? 'rotate-180' : ''" class="h-3.5 w-3.5 transition-transform duration-150" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="m6 9 6 6 6-6"></path>
                                        </svg>
                                    </button>
                                @endif
                            </div>

                            @if ($hasSubs)
                                <ul
                                    x-show="openGroup === '{{ $group['id'] }}'"
                                    x-cloak
                                    class="mt-1 ml-4 space-y-0.5 border-l border-[#dfd295] pl-2.5 dark:border-[#4b79a6]"
                                >
                                    @foreach ($group['subs'] as $sub)
                                        @php
                                            $isSubActive = $group['active'] && $effectiveTab === $sub['tab'];
                                        @endphp
                                        <li>
                                            <a
                                                href="{{ $sub['url'] }}"
                                                class="flex min-h-[32px] items-center rounded-[2px] px-2 text-xs whitespace-nowrap transition-colors duration-150 {{ $isSubActive
                                                    ? 'bg-[#fff6ca] font-semibold text-[#204b75] dark:bg-[#336699] dark:text-[#ffe885]'
                                                    : 'font-medium text-[#466482] hover:bg-[#fff6ca] hover:text-[#336699] dark:text-[#d6e4f2] dark:hover:bg-[#336699] dark:hover:text-[#fff6ca]' }}"
                                            >
                                                <span class="truncate">{{ $sub['label'] }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif
                @endforeach
            </nav>
        </div>

        {{-- Bottom Logout Anchor --}}
        <div class="mt-3 border-t border-[#dfd295] pt-3 dark:border-[#4b79a6]">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button
                    type="submit"
                    data-no-press
                    class="flex min-h-[40px] w-full items-center gap-2.5 rounded-[4px] px-2.5 text-sm font-medium text-[#336699] hover:bg-[#fff6ca] dark:text-[#d6e4f2] dark:hover:bg-[#336699] dark:hover:text-[#fff6ca]"
                >
                    <svg class="h-[17px] w-[17px] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 21H5V3h4"></path>
                        <path d="m16 17 5-5-5-5"></path>
                        <path d="M21 12H9"></path>
                    </svg>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    {{-- Right Shell (Top Bar + Main Content) --}}
    <div class="flex min-w-0 flex-1 flex-col">
        <header class="sorai-glass-bar sticky top-0 z-20 border-b border-[#dfd295] bg-[#fff6ca] dark:border-[#4b79a6] dark:bg-[#336699]">
            <div class="flex h-16 items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        @click="mobileNavOpen = true"
                        class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm font-semibold text-[#336699] hover:bg-[#f5e9b2] lg:hidden dark:border-[#9ec2e6] dark:bg-[#2a5682] dark:text-[#fff6ca]"
                        aria-label="Buka menu navigasi"
                    >
                        Menu
                    </button>

                    <div class="hidden min-w-0 items-center gap-2 text-xs text-[#466482] sm:flex dark:text-[#d6e4f2]">
                        <span class="font-heading font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $brandLabel }}</span>
                        <span aria-hidden="true">/</span>
                        <span class="truncate font-medium text-[#336699] dark:text-[#fff6ca]">{{ $activeGroup['label'] }}</span>
                        @if ($activeSubLabel)
                            <span aria-hidden="true" class="hidden xl:inline">/</span>
                            <span class="hidden truncate xl:inline">{{ $activeSubLabel }}</span>
                        @endif
                    </div>
                </div>

                <div class="flex shrink-0 items-center gap-2">
                    {{-- Mobile Search Toggle --}}
                    <button
                        type="button"
                        @click="mobileSearchOpen = !mobileSearchOpen"
                        aria-label="Cari"
                        class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[4px] border border-[#617c96] bg-transparent text-[#336699] hover:bg-[#f5e9b2] md:hidden dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#2a5682]"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="11" cy="11" r="7"></circle>
                            <path d="m20 20-3.5-3.5"></path>
                        </svg>
                    </button>

                    {{-- Live Global Search --}}
                    <div class="relative hidden w-64 md:block lg:w-72" @click.outside="searchOpen = false">
                        <form action="{{ $searchAction }}" method="GET">
                            <label for="global-search" class="sr-only">Pencarian global</label>
                            <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-[#466482] dark:text-[#d6e4f2]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="7"></circle>
                                <path d="m20 20-3.5-3.5"></path>
                            </svg>
                            <input
                                id="global-search"
                                name="q"
                                type="search"
                                x-model="searchQuery"
                                @input="runSearch()"
                                @focus="if (searchQuery.trim()) searchOpen = true"
                                placeholder="Cari proyek, klien, invoice..."
                                autocomplete="off"
                                class="min-h-[40px] w-full rounded-[4px] border border-[#617c96] bg-[#f5e9b2]/60 pr-3 pl-9 text-xs text-[#336699] placeholder:text-[#466482] dark:border-[#9ec2e6] dark:bg-[#2a5682] dark:text-[#fff6ca] dark:placeholder:text-[#d6e4f2]"
                            >
                        </form>
                        <div
                            x-show="searchOpen && searchQuery.trim() !== ''"
                            x-cloak
                            class="sorai-glass-popover absolute left-0 right-0 top-full z-40 mt-1.5 rounded-[10px] border border-[#617c96] bg-[#fff6ca] py-1 shadow-lg dark:border-[#9ec2e6] dark:bg-[#2a5682]"
                        >
                            <div x-show="searchLoading" class="px-3 py-3 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Mencari...</div>
                            <div x-show="!searchLoading && searchResults.length === 0" class="px-3 py-3 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">
                                Tidak ada hasil ditemukan.
                            </div>
                            <template x-for="(item, idx) in searchResults" :key="idx">
                                <a
                                    :href="item.url"
                                    class="block px-3 py-2 hover:bg-[#f5e9b2] dark:hover:bg-[#336699]"
                                >
                                    <span class="block truncate text-xs font-semibold text-[#336699] dark:text-[#fff6ca]" x-text="item.label"></span>
                                    <span class="block truncate text-[11px] text-[#466482] dark:text-[#d6e4f2]" x-text="item.meta"></span>
                                </a>
                            </template>
                        </div>
                    </div>

                    {{-- Notifications Popover --}}
                    <div class="relative" @click.outside="notifOpen = false">
                        <button
                            type="button"
                            @click="notifOpen = !notifOpen"
                            :aria-expanded="notifOpen.toString()"
                            aria-label="Notifikasi"
                            class="relative inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[4px] border border-[#617c96] bg-transparent text-[#336699] hover:bg-[#f5e9b2] sm:min-h-[40px] sm:min-w-[40px] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#2a5682]"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"></path>
                                <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"></path>
                            </svg>
                            @if ($navUnreadNotificationsCount > 0)
                                <span class="absolute -top-1 -right-1 grid min-h-[18px] min-w-[18px] place-items-center rounded-[2px] bg-[#336699] px-1 text-[10px] font-semibold text-[#fff6ca] tabular-nums dark:bg-[#fff6ca] dark:text-[#336699]">
                                    {{ $navUnreadNotificationsCount }}
                                </span>
                            @endif
                        </button>

                        <div
                            x-show="notifOpen"
                            x-cloak
                            x-transition:enter="sorai-popover-enter"
                            x-transition:enter-start="opacity-0 scale-[0.96] -translate-y-1"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="sorai-popover-leave"
                            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                            x-transition:leave-end="opacity-0 scale-[0.96] -translate-y-1"
                            class="sorai-glass-popover absolute right-0 mt-2 w-80 origin-top-right rounded-[10px] border border-[#617c96] bg-[#fff6ca] shadow-lg sm:w-96 dark:border-[#9ec2e6] dark:bg-[#2a5682]"
                        >
                            <div class="flex items-center justify-between border-b border-[#dfd295] px-4 py-3 dark:border-[#4b79a6]">
                                <span class="font-heading text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">
                                    Notifikasi ({{ $navUnreadNotificationsCount }} baru)
                                </span>
                                @if ($navUnreadNotificationsCount > 0)
                                    <form action="{{ route('notifications.readAll') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-[11px] font-semibold text-[#204b75] hover:underline dark:text-[#ffe885]">
                                            Tandai semua
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <div class="max-h-80 divide-y divide-[#dfd295] overflow-y-auto dark:divide-[#4b79a6]">
                                @forelse ($navNotifications as $notif)
                                    <div class="px-4 py-3 {{ $notif->read_at ? 'opacity-70' : '' }}">
                                        <div class="flex items-start justify-between gap-2">
                                            <p class="text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $notif->title }}</p>
                                            @if (!$notif->read_at)
                                                <form action="{{ route('notifications.read', $notif) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="shrink-0 text-[10px] font-semibold text-[#854d0e] hover:underline dark:text-[#ffe082]">
                                                        Tandai dibaca
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 text-[11px] leading-relaxed text-[#466482] dark:text-[#d6e4f2]">{{ $notif->message }}</p>
                                        <p class="mt-1 text-[10px] text-[#466482] tabular-nums dark:text-[#d6e4f2]">{{ $notif->created_at?->diffForHumans() }}</p>
                                    </div>
                                @empty
                                    <div class="px-4 py-6 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">
                                        Belum ada notifikasi.
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="toggleTheme()"
                        :aria-pressed="dark.toString()"
                        aria-label="Ganti permukaan Lemon Chiffon atau Baltic Blue"
                        class="inline-flex min-h-[44px] items-center gap-1.5 rounded-[4px] border border-[#617c96] bg-transparent px-3 text-xs font-semibold text-[#336699] hover:bg-[#f5e9b2] sm:min-h-[40px] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#2a5682]"
                    >
                        <svg x-show="!dark" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"></path>
                        </svg>
                        <svg x-show="dark" x-cloak class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <circle cx="12" cy="12" r="4"></circle>
                            <path d="M12 2v2"></path><path d="M12 20v2"></path>
                            <path d="m4.93 4.93 1.41 1.41"></path><path d="m17.66 17.66 1.41 1.41"></path>
                            <path d="M2 12h2"></path><path d="M20 12h2"></path>
                            <path d="m6.34 17.66-1.41 1.41"></path><path d="m19.07 4.93-1.41 1.41"></path>
                        </svg>
                        <span class="hidden sm:inline" x-text="dark ? 'Chiffon' : 'Baltic'">Baltic</span>
                    </button>

                    @if ($canAccessFinance)
                        <button
                            type="button"
                            @click="txModalOpen = true"
                            class="hidden min-h-[40px] items-center rounded-[4px] border border-[#336699] bg-transparent px-3 text-xs font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] xl:inline-flex dark:border-[#fff6ca] dark:text-[#fff6ca] dark:hover:bg-[#fff6ca] dark:hover:text-[#336699]"
                        >
                            + Transaksi
                        </button>
                    @endif

                    {{-- Profile Avatar Menu --}}
                    <div class="relative" @click.outside="profileOpen = false">
                        <button
                            type="button"
                            @click="profileOpen = !profileOpen"
                            :aria-expanded="profileOpen.toString()"
                            aria-label="Menu profil {{ $user->full_name }}"
                            class="flex min-h-[40px] min-w-[40px] items-center justify-center rounded-[4px] border border-[#617c96] bg-[#f5e9b2] p-0.5 dark:border-[#9ec2e6] dark:bg-[#2a5682]"
                        >
                            @if ($avatarUrl)
                                <img src="{{ $avatarUrl }}" alt="Foto {{ $user->full_name }}" width="32" height="32" class="h-8 w-8 rounded-[2px] object-cover">
                            @else
                                <span class="font-heading grid h-8 w-8 place-items-center rounded-[2px] bg-[#336699] text-xs font-semibold text-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">
                                    {{ $user->initials() }}
                                </span>
                            @endif
                        </button>

                        <div
                            x-show="profileOpen"
                            x-cloak
                            x-transition:enter="sorai-popover-enter"
                            x-transition:enter-start="opacity-0 scale-[0.96] -translate-y-1"
                            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                            x-transition:leave="sorai-popover-leave"
                            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                            x-transition:leave-end="opacity-0 scale-[0.96] -translate-y-1"
                            class="sorai-glass-popover absolute right-0 mt-2 w-60 origin-top-right rounded-[10px] border border-[#617c96] bg-[#fff6ca] p-3 shadow-lg dark:border-[#9ec2e6] dark:bg-[#2a5682]"
                        >
                            <div class="border-b border-[#dfd295] pb-2.5 dark:border-[#4b79a6]">
                                <p class="truncate text-sm font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $user->full_name }}</p>
                                <p class="truncate text-xs text-[#466482] dark:text-[#d6e4f2]">
                                    {{ $user->positionLabel() }}@if ($ownership) ({{ $ownership }})@endif
                                </p>
                            </div>
                            <div class="mt-2.5 space-y-1.5">
                                <a href="{{ route('settings.index', ['tab' => 'account']) }}" class="flex min-h-[38px] w-full items-center justify-center rounded-[4px] border border-[#617c96] bg-transparent px-3 text-xs font-semibold text-[#336699] hover:bg-[#f5e9b2] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#336699]">
                                    Pengaturan Akun
                                </a>
                                <form action="{{ route('profile.avatar') }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    <label for="header-avatar-input" class="flex min-h-[38px] w-full items-center justify-center rounded-[4px] border border-[#617c96] bg-[#f5e9b2] px-3 text-xs font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca] dark:hover:bg-[#fff6ca] dark:hover:text-[#336699]">
                                        Ganti Foto Profil
                                    </label>
                                    <input id="header-avatar-input" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="sr-only" onchange="this.form.submit()">
                                </form>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="min-h-[38px] w-full rounded-[4px] border border-[#a62b2b] bg-transparent px-3 text-xs font-semibold text-[#a62b2b] hover:bg-[#a62b2b] hover:text-[#fff6ca] dark:border-[#ffe0e0] dark:text-[#ffe0e0] dark:hover:bg-[#ffe0e0] dark:hover:text-[#336699]">
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Mobile Global Search Dropdown --}}
            <div x-show="mobileSearchOpen" x-cloak class="border-t border-[#dfd295] px-4 py-3 md:hidden dark:border-[#4b79a6]">
                <form action="{{ $searchAction }}" method="GET">
                    <label for="mobile-global-search" class="sr-only">Pencarian global mobile</label>
                    <input
                        id="mobile-global-search"
                        name="q"
                        type="search"
                        x-model="searchQuery"
                        @input="runSearch()"
                        placeholder="Cari proyek, klien, invoice..."
                        class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#f5e9b2]/60 px-3 text-sm text-[#336699] placeholder:text-[#466482] dark:border-[#9ec2e6] dark:bg-[#2a5682] dark:text-[#fff6ca] dark:placeholder:text-[#d6e4f2]"
                    >
                </form>
                <div x-show="searchOpen && searchQuery.trim() !== ''" class="mt-2 divide-y divide-[#dfd295] rounded-[4px] border border-[#617c96] bg-[#fff6ca] dark:divide-[#4b79a6] dark:border-[#9ec2e6] dark:bg-[#2a5682]">
                    <div x-show="searchLoading" class="px-3 py-3 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Mencari...</div>
                    <div x-show="!searchLoading && searchResults.length === 0" class="px-3 py-3 text-center text-xs text-[#466482] dark:text-[#d6e4f2]">Tidak ada hasil ditemukan.</div>
                    <template x-for="(item, idx) in searchResults" :key="'m-' + idx">
                        <a :href="item.url" class="block px-3 py-2.5">
                            <span class="block truncate text-xs font-semibold text-[#336699] dark:text-[#fff6ca]" x-text="item.label"></span>
                            <span class="block truncate text-[11px] text-[#466482] dark:text-[#d6e4f2]" x-text="item.meta"></span>
                        </a>
                    </template>
                </div>
            </div>
        </header>

        <main id="main-content" class="mx-auto w-full max-w-[1440px] flex-1 space-y-6 px-5 py-6 sm:px-8 lg:px-10 lg:py-8">
            @if (session('success'))
                <div role="status" class="sorai-flash-banner sorai-glass-panel rounded-[10px] border border-[#1f6b48] bg-[#f5e9b2] px-4 py-3 text-sm font-medium text-[#1f6b48] dark:border-[#c2f5d8] dark:bg-[#2a5682] dark:text-[#c2f5d8]">
                    Berhasil: {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div role="alert" class="sorai-flash-banner sorai-glass-panel rounded-[10px] border border-[#a62b2b] bg-[#f5e9b2] px-4 py-3 text-sm font-medium text-[#a62b2b] dark:border-[#ffe0e0] dark:bg-[#2a5682] dark:text-[#ffe0e0]">
                    Gagal: {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="sorai-flash-banner sorai-glass-panel rounded-[10px] border border-[#a62b2b] bg-[#f5e9b2] px-4 py-3 text-sm text-[#a62b2b] dark:border-[#ffe0e0] dark:bg-[#2a5682] dark:text-[#ffe0e0]">
                    <p class="font-semibold">Periksa kembali isian berikut:</p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    @if ($canAccessFinance)
    {{-- Global Modal: Catat Transaksi --}}
    <x-editorial-modal show="txModalOpen" title="Catat Transaksi" subtitle="Tercatat langsung pada buku besar perusahaan." maxWidth="max-w-md">
        <form action="{{ route('finance.transactions.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="modal-account-id" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Akun Keuangan</label>
                <select id="modal-account-id" name="account_id" required class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                    @foreach ($navAccounts as $acc)
                        <option value="{{ $acc->id }}" @selected(old('account_id') == $acc->id)>{{ $acc->name }} ({{ \App\Support\UiLabel::text($acc->account_type) }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="modal-tx-type" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Tipe</label>
                    <select id="modal-tx-type" name="type" x-model="txType" required class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                        <option value="income">Pemasukan</option>
                        <option value="expense">Pengeluaran</option>
                        <option value="equity">Modal Masuk</option>
                        <option value="transfer">Transfer Antar Akun</option>
                    </select>
                </div>

                <div>
                    <label for="modal-tx-date" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Tanggal</label>
                    <input id="modal-tx-date" name="transaction_date" type="date" value="{{ old('transaction_date', now()->toDateString()) }}" required class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                </div>
            </div>

            <div x-show="txType === 'transfer'" x-cloak>
                <label for="modal-counter-account-id" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Akun Tujuan Transfer</label>
                <select id="modal-counter-account-id" name="counter_account_id" :required="txType === 'transfer'" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                    <option value="">Pilih akun tujuan</option>
                    @foreach ($navAccounts as $acc)
                        <option value="{{ $acc->id }}" @selected(old('counter_account_id') == $acc->id)>{{ $acc->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="modal-category" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Kategori</label>
                    <input id="modal-category" name="category" type="text" value="{{ old('category', 'Operasional') }}" required placeholder="Biaya Operasional" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                </div>

                <div>
                    <label for="modal-amount" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Nominal (Rp)</label>
                    <input id="modal-amount" name="amount" type="number" min="1" step="0.01" value="{{ old('amount') }}" required placeholder="500000" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] tabular-nums dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
                </div>
            </div>

            <div>
                <label for="modal-description" class="mb-1 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Catatan</label>
                <input id="modal-description" name="description" type="text" value="{{ old('description') }}" placeholder="Contoh: Perpanjangan domain klien" class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca]">
            </div>

            <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] hover:bg-[#26507a] dark:bg-[#fff6ca] dark:text-[#336699] dark:hover:bg-[#f5e9b2]">
                Simpan Transaksi
            </button>
        </form>
    </x-editorial-modal>
    @endif
</div>
</body>
</html>
