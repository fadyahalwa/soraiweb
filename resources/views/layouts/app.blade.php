<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') | Soraistudio Internal</title>
    <link rel="preload" href="{{ asset('fonts/general-sans-500.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/manrope-normal-400.woff2') }}" as="font" type="font/woff2" crossorigin>
    <script>
        (function () {
            try {
                // Warm Ivory light is default (DESIGN.md v1.1 §3.2); toggle switches to Obsidian dark
                if (localStorage.getItem('sorai_theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f2efe8] text-[#171717] dark:bg-[#171717] dark:text-[#f2efe8]">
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
            'id' => 'finance',
            'label' => 'Keuangan & Pembukuan',
            'route' => route('finance.index'),
            'active' => request()->routeIs('finance.*'),
            'icon' => 'wallet',
            'show' => $canAccessFinance,
            'subs' => [
                ['label' => 'Ringkasan', 'url' => route('finance.index', ['tab' => 'summary']), 'tab' => 'summary'],
                ['label' => 'Pemasukan', 'url' => route('finance.index', ['tab' => 'income']), 'tab' => 'income'],
                ['label' => 'Pengeluaran', 'url' => route('finance.index', ['tab' => 'expense']), 'tab' => 'expense'],
                ['label' => 'Transaksi & Rekening', 'url' => route('finance.index', ['tab' => 'transactions']), 'tab' => 'transactions'],
                ['label' => 'Kategori Transaksi', 'url' => route('finance.index', ['tab' => 'categories']), 'tab' => 'categories'],
                ['label' => 'Invoice', 'url' => route('finance.index', ['tab' => 'invoices']), 'tab' => 'invoices'],
                ['label' => 'Pembayaran', 'url' => route('finance.index', ['tab' => 'payments']), 'tab' => 'payments'],
                ['label' => 'Utang & Piutang', 'url' => route('finance.index', ['tab' => 'debts']), 'tab' => 'debts'],
                ['label' => 'Anggaran', 'url' => route('finance.index', ['tab' => 'budgets']), 'tab' => 'budgets'],
                ['label' => 'Keuangan Proyek', 'url' => route('finance.index', ['tab' => 'project_finances']), 'tab' => 'project_finances'],
                ['label' => 'Modal Founder', 'url' => route('finance.index', ['tab' => 'capital']), 'tab' => 'capital'],
                ['label' => 'Cadangan & Aset', 'url' => route('finance.index', ['tab' => 'reserves']), 'tab' => 'reserves'],
                ['label' => 'Laporan & Laba Rugi', 'url' => route('finance.index', ['tab' => 'reports']), 'tab' => 'reports'],
            ],
        ],
        [
            'id' => 'projects',
            'label' => 'Proyek & Operasional',
            'route' => route('projects.index'),
            'active' => request()->routeIs('projects.*'),
            'icon' => 'folder',
            'show' => true,
            'subs' => [
                ['label' => 'Board Kanban', 'url' => route('projects.index', ['tab' => 'board']), 'tab' => 'board'],
                ['label' => 'Daftar Proyek', 'url' => route('projects.index', ['tab' => 'list']), 'tab' => 'list'],
                ['label' => 'Anggota Proyek', 'url' => route('projects.index', ['tab' => 'members']), 'tab' => 'members'],
                ['label' => 'Tugas & Subtask', 'url' => route('projects.index', ['tab' => 'tasks']), 'tab' => 'tasks'],
                ['label' => 'Komentar Tugas', 'url' => route('projects.index', ['tab' => 'comments']), 'tab' => 'comments'],
                ['label' => 'Riwayat Revisi', 'url' => route('projects.index', ['tab' => 'revisions']), 'tab' => 'revisions'],
                ['label' => 'File & Dokumentasi', 'url' => route('projects.index', ['tab' => 'files']), 'tab' => 'files'],
                ['label' => 'Evaluasi Proyek', 'url' => route('projects.index', ['tab' => 'evaluations']), 'tab' => 'evaluations'],
            ],
        ],
        [
            'id' => 'crm',
            'label' => 'Layanan Klien & CRM',
            'route' => route('clients.index'),
            'active' => request()->routeIs('clients.*'),
            'icon' => 'users',
            'show' => true,
            'subs' => [
                ['label' => 'Daftar Klien', 'url' => route('clients.index', ['tab' => 'clients']), 'tab' => 'clients'],
                ['label' => 'Kontak Klien', 'url' => route('clients.index', ['tab' => 'contacts']), 'tab' => 'contacts'],
                ['label' => 'Riwayat Komunikasi', 'url' => route('clients.index', ['tab' => 'communications']), 'tab' => 'communications'],
                ['label' => 'Permintaan Layanan', 'url' => route('clients.index', ['tab' => 'requests']), 'tab' => 'requests'],
                ['label' => 'Katalog & Paket', 'url' => route('clients.index', ['tab' => 'services']), 'tab' => 'services'],
                ['label' => 'Proposal', 'url' => route('clients.index', ['tab' => 'proposals']), 'tab' => 'proposals'],
                ['label' => 'Kontrak', 'url' => route('clients.index', ['tab' => 'contracts']), 'tab' => 'contracts'],
                ['label' => 'Feedback & Komplain', 'url' => route('clients.index', ['tab' => 'feedback']), 'tab' => 'feedback'],
            ],
        ],
        [
            'id' => 'founders',
            'label' => 'Founder & Payroll',
            'route' => route('founders.index'),
            'active' => request()->routeIs('founders.*'),
            'icon' => 'chart',
            'show' => $isFounder,
            'subs' => [
                ['label' => 'Data Founder', 'url' => route('founders.index', ['tab' => 'founders']), 'tab' => 'founders'],
                ['label' => 'Data Karyawan', 'url' => route('founders.index', ['tab' => 'employees']), 'tab' => 'employees'],
                ['label' => 'Struktur & Jabatan', 'url' => route('founders.index', ['tab' => 'organization']), 'tab' => 'organization'],
                ['label' => 'Pembagian Tugas', 'url' => route('founders.index', ['tab' => 'tasks_split']), 'tab' => 'tasks_split'],
                ['label' => 'Kepemilikan & Modal', 'url' => route('founders.index', ['tab' => 'ownership']), 'tab' => 'ownership'],
                ['label' => 'Bagi Hasil & Approval', 'url' => route('founders.index', ['tab' => 'distributions']), 'tab' => 'distributions'],
                ['label' => 'Penggajian', 'url' => route('founders.index', ['tab' => 'payroll']), 'tab' => 'payroll'],
                ['label' => 'Riwayat Pembayaran', 'url' => route('founders.index', ['tab' => 'payroll_history']), 'tab' => 'payroll_history'],
            ],
        ],
        [
            'id' => 'documents',
            'label' => 'Wiki Legal',
            'route' => route('documents.index'),
            'active' => request()->routeIs('documents.*'),
            'icon' => 'file',
            'show' => true,
            'subs' => array_merge(
                [
                    ['label' => 'Semua Dokumen', 'url' => route('documents.index'), 'tab' => 'all'],
                    ['label' => 'Kategori Dokumen', 'url' => route('documents.index', ['tab' => 'categories']), 'tab' => 'categories'],
                ],
                $navDocumentCategories->map(fn ($cat) => [
                    'label' => $cat->name,
                    'url' => route('documents.index', ['category_id' => $cat->id]),
                    'tab' => 'cat-' . $cat->id,
                ])->all()
            ),
        ],
        [
            'id' => 'brand',
            'label' => 'Brand',
            'route' => route('brand.index'),
            'active' => request()->routeIs('brand.*'),
            'icon' => 'palette',
            'show' => true,
            'subs' => [
                ['label' => 'Identitas Perusahaan', 'url' => route('brand.index', ['tab' => 'identity']), 'tab' => 'identity'],
                ['label' => 'Logo & Variasi', 'url' => route('brand.index', ['tab' => 'logo']), 'tab' => 'logo'],
                ['label' => 'Palet Warna', 'url' => route('brand.index', ['tab' => 'colors']), 'tab' => 'colors'],
                ['label' => 'Tipografi', 'url' => route('brand.index', ['tab' => 'typography']), 'tab' => 'typography'],
                ['label' => 'Brand Guideline', 'url' => route('brand.index', ['tab' => 'guidelines']), 'tab' => 'guidelines'],
                ['label' => 'Template & Aset', 'url' => route('brand.index', ['tab' => 'templates']), 'tab' => 'templates'],
            ],
        ],
        [
            'id' => 'settings',
            'label' => 'Pengaturan',
            'route' => route('settings.index'),
            'active' => request()->routeIs('settings.*'),
            'icon' => 'settings',
            'show' => true,
            'subs' => [
                ['label' => 'Profil Perusahaan', 'url' => route('settings.index', ['tab' => 'company']), 'tab' => 'company'],
                ['label' => 'Pengaturan Akun', 'url' => route('settings.index', ['tab' => 'account']), 'tab' => 'account'],
                ['label' => 'Manajemen Pengguna', 'url' => route('settings.index', ['tab' => 'users']), 'tab' => 'users'],
                ['label' => 'Role & Hak Akses', 'url' => route('settings.index', ['tab' => 'roles']), 'tab' => 'roles'],
                ['label' => 'Notifikasi', 'url' => route('settings.index', ['tab' => 'notifications']), 'tab' => 'notifications'],
            ],
        ],
    ];

    $activeGroup = collect($navGroups)->firstWhere('active', true) ?? $navGroups[0];
    $defaultTabs = [
        'finance' => 'summary',
        'projects' => 'board',
        'crm' => 'clients',
        'founders' => 'founders',
        'documents' => 'all',
        'brand' => 'identity',
        'settings' => 'company',
    ];
    $currentTabQuery = (string) request()->query('tab', '');
    $effectiveTab = $currentTabQuery !== ''
        ? $currentTabQuery
        : ($activeGroup['id'] === 'documents' && request()->query('category_id')
            ? 'cat-' . request()->query('category_id')
            : ($defaultTabs[$activeGroup['id']] ?? ''));
    $activeSubLabel = null;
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
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-[4px] focus:bg-[#171717] focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-[#f2efe8] dark:focus:bg-[#f2efe8] dark:focus:text-[#171717]">
        Lewati ke konten utama
    </a>

    {{-- Mobile drawer backdrop --}}
    <div
        x-show="mobileNavOpen"
        x-cloak
        @click="mobileNavOpen = false"
        class="fixed inset-0 z-40 bg-[#171717]/65 lg:hidden"
        aria-hidden="true"
    ></div>

    {{-- Architectural Sidebar (256px) --}}
    <aside
        :class="mobileNavOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
        class="fixed inset-y-0 left-0 z-50 flex w-[256px] flex-col justify-between border-r border-[#c6bbaa] bg-[#eae5dc] px-3.5 py-5 transition-transform duration-200 lg:sticky lg:top-0 lg:z-20 lg:h-screen lg:shrink-0 dark:border-[#33312e] dark:bg-[#1f1e1c]"
        aria-label="Navigasi utama"
    >
        <div class="flex min-h-0 flex-1 flex-col gap-5">
            {{-- Architectural Wordmark --}}
            <div class="flex items-center justify-between px-1.5">
                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 rounded-[2px]">
                    <span class="font-heading grid h-8 w-8 shrink-0 place-items-center rounded-[2px] border border-[#171717] text-[11px] font-semibold tracking-tight text-[#171717] dark:border-[#f2efe8] dark:text-[#f2efe8]">SW</span>
                    <span class="min-w-0 leading-tight">
                        <span class="font-heading block truncate text-sm font-semibold tracking-[0.06em] text-[#171717] uppercase dark:text-[#f2efe8]">{{ $brandLabel }}</span>
                        <span class="block truncate text-[11px] text-[#66625b] dark:text-[#b5b0a6]">{{ $legalLabel }}</span>
                    </span>
                </a>
                <button
                    type="button"
                    @click="mobileNavOpen = false"
                    class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[4px] border border-[#857a69] text-xs font-semibold text-[#171717] lg:hidden dark:border-[#8b877e] dark:text-[#f2efe8]"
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
                                        ? 'bg-[#171717] font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]'
                                        : 'font-medium text-[#171717] hover:bg-[#f2efe8] dark:text-[#b5b0a6] dark:hover:bg-[#171717] dark:hover:text-[#f2efe8]' }}"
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
                                        @click="toggleGroup('{{ $group['id'] }}')"
                                        :aria-expanded="(openGroup === '{{ $group['id'] }}').toString()"
                                        aria-label="Toggle submenu {{ $group['label'] }}"
                                        class="inline-flex h-[40px] w-7 shrink-0 items-center justify-center rounded-[4px] text-[#66625b] hover:bg-[#f2efe8] hover:text-[#171717] dark:text-[#b5b0a6] dark:hover:bg-[#171717] dark:hover:text-[#f2efe8]"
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
                                    class="mt-1 ml-4 space-y-0.5 border-l border-[#c6bbaa] pl-2.5 dark:border-[#33312e]"
                                >
                                    @foreach ($group['subs'] as $sub)
                                        @php
                                            $isSubActive = $group['active'] && $effectiveTab === $sub['tab'];
                                        @endphp
                                        <li>
                                            <a
                                                href="{{ $sub['url'] }}"
                                                class="flex min-h-[32px] items-center rounded-[2px] px-2 text-xs whitespace-nowrap transition-colors duration-150 {{ $isSubActive
                                                    ? 'bg-[#f2efe8] font-semibold text-[#735e46] dark:bg-[#171717] dark:text-[#a18c72]'
                                                    : 'font-medium text-[#66625b] hover:bg-[#f2efe8] hover:text-[#171717] dark:text-[#b5b0a6] dark:hover:bg-[#171717] dark:hover:text-[#f2efe8]' }}"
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
        <div class="mt-3 border-t border-[#c6bbaa] pt-3 dark:border-[#33312e]">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button
                    type="submit"
                    class="flex min-h-[40px] w-full items-center gap-2.5 rounded-[4px] px-2.5 text-sm font-medium text-[#171717] hover:bg-[#f2efe8] dark:text-[#b5b0a6] dark:hover:bg-[#171717] dark:hover:text-[#f2efe8]"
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
        <header class="sticky top-0 z-20 border-b border-[#c6bbaa] bg-[#f2efe8] dark:border-[#33312e] dark:bg-[#171717]">
            <div class="flex h-16 items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                <div class="flex min-w-0 items-center gap-3">
                    <button
                        type="button"
                        @click="mobileNavOpen = true"
                        class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm font-semibold text-[#171717] hover:bg-[#eae5dc] lg:hidden dark:border-[#8b877e] dark:bg-[#1f1e1c] dark:text-[#f2efe8]"
                        aria-label="Buka menu navigasi"
                    >
                        Menu
                    </button>

                    <div class="hidden min-w-0 items-center gap-2 text-xs text-[#66625b] sm:flex dark:text-[#b5b0a6]">
                        <span class="font-heading font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $brandLabel }}</span>
                        <span aria-hidden="true">/</span>
                        <span class="truncate font-medium text-[#171717] dark:text-[#f2efe8]">{{ $activeGroup['label'] }}</span>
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
                        class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[4px] border border-[#857a69] bg-transparent text-[#171717] hover:bg-[#eae5dc] md:hidden dark:border-[#8b877e] dark:text-[#f2efe8] dark:hover:bg-[#1f1e1c]"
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
                            <svg class="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-[#66625b] dark:text-[#b5b0a6]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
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
                                class="min-h-[40px] w-full rounded-[4px] border border-[#857a69] bg-[#eae5dc]/60 pr-3 pl-9 text-xs text-[#171717] placeholder:text-[#66625b] dark:border-[#8b877e] dark:bg-[#1f1e1c] dark:text-[#f2efe8] dark:placeholder:text-[#b5b0a6]"
                            >
                        </form>
                        <div
                            x-show="searchOpen && searchQuery.trim() !== ''"
                            x-cloak
                            class="absolute left-0 right-0 top-full z-40 mt-1.5 rounded-[4px] border border-[#857a69] bg-[#f2efe8] py-1 shadow-lg dark:border-[#8b877e] dark:bg-[#1f1e1c]"
                        >
                            <div x-show="searchLoading" class="px-3 py-3 text-center text-xs text-[#66625b] dark:text-[#b5b0a6]">Mencari...</div>
                            <div x-show="!searchLoading && searchResults.length === 0" class="px-3 py-3 text-center text-xs text-[#66625b] dark:text-[#b5b0a6]">
                                Tidak ada hasil ditemukan.
                            </div>
                            <template x-for="(item, idx) in searchResults" :key="idx">
                                <a
                                    :href="item.url"
                                    class="block px-3 py-2 hover:bg-[#eae5dc] dark:hover:bg-[#171717]"
                                >
                                    <span class="block truncate text-xs font-semibold text-[#171717] dark:text-[#f2efe8]" x-text="item.label"></span>
                                    <span class="block truncate text-[11px] text-[#66625b] dark:text-[#b5b0a6]" x-text="item.meta"></span>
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
                            class="relative inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[4px] border border-[#857a69] bg-transparent text-[#171717] hover:bg-[#eae5dc] sm:min-h-[40px] sm:min-w-[40px] dark:border-[#8b877e] dark:text-[#f2efe8] dark:hover:bg-[#1f1e1c]"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"></path>
                                <path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"></path>
                            </svg>
                            @if ($navUnreadNotificationsCount > 0)
                                <span class="absolute -top-1 -right-1 grid min-h-[18px] min-w-[18px] place-items-center rounded-[2px] bg-[#171717] px-1 text-[10px] font-semibold text-[#f2efe8] tabular-nums dark:bg-[#f2efe8] dark:text-[#171717]">
                                    {{ $navUnreadNotificationsCount }}
                                </span>
                            @endif
                        </button>

                        <div
                            x-show="notifOpen"
                            x-cloak
                            class="absolute right-0 mt-2 w-80 rounded-[4px] border border-[#857a69] bg-[#f2efe8] shadow-lg sm:w-96 dark:border-[#8b877e] dark:bg-[#1f1e1c]"
                        >
                            <div class="flex items-center justify-between border-b border-[#c6bbaa] px-4 py-3 dark:border-[#33312e]">
                                <span class="font-heading text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">
                                    Notifikasi ({{ $navUnreadNotificationsCount }} baru)
                                </span>
                                @if ($navUnreadNotificationsCount > 0)
                                    <form action="{{ route('notifications.readAll') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="text-[11px] font-semibold text-[#735e46] hover:underline dark:text-[#a18c72]">
                                            Tandai semua
                                        </button>
                                    </form>
                                @endif
                            </div>

                            <div class="max-h-80 divide-y divide-[#c6bbaa] overflow-y-auto dark:divide-[#33312e]">
                                @forelse ($navNotifications as $notif)
                                    <div class="px-4 py-3 {{ $notif->read_at ? 'opacity-70' : '' }}">
                                        <div class="flex items-start justify-between gap-2">
                                            <p class="text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $notif->title }}</p>
                                            @if (!$notif->read_at)
                                                <form action="{{ route('notifications.read', $notif) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="shrink-0 text-[10px] font-semibold text-[#7a5210] hover:underline dark:text-[#e6b86a]">
                                                        Tandai dibaca
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                        <p class="mt-0.5 text-[11px] leading-relaxed text-[#66625b] dark:text-[#b5b0a6]">{{ $notif->message }}</p>
                                        <p class="mt-1 text-[10px] text-[#66625b] tabular-nums dark:text-[#b5b0a6]">{{ $notif->created_at?->diffForHumans() }}</p>
                                    </div>
                                @empty
                                    <div class="px-4 py-6 text-center text-xs text-[#66625b] dark:text-[#b5b0a6]">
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
                        aria-label="Ganti permukaan Warm Ivory atau Obsidian"
                        class="inline-flex min-h-[44px] items-center gap-1.5 rounded-[4px] border border-[#857a69] bg-transparent px-3 text-xs font-semibold text-[#171717] hover:bg-[#eae5dc] sm:min-h-[40px] dark:border-[#8b877e] dark:text-[#f2efe8] dark:hover:bg-[#1f1e1c]"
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
                        <span class="hidden sm:inline" x-text="dark ? 'Ivory' : 'Obsidian'">Obsidian</span>
                    </button>

                    @if ($canAccessFinance)
                        <button
                            type="button"
                            @click="txModalOpen = true"
                            class="hidden min-h-[40px] items-center rounded-[4px] border border-[#171717] bg-transparent px-3 text-xs font-semibold text-[#171717] hover:bg-[#171717] hover:text-[#f2efe8] xl:inline-flex dark:border-[#f2efe8] dark:text-[#f2efe8] dark:hover:bg-[#f2efe8] dark:hover:text-[#171717]"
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
                            class="flex min-h-[40px] min-w-[40px] items-center justify-center rounded-[4px] border border-[#857a69] bg-[#eae5dc] p-0.5 dark:border-[#8b877e] dark:bg-[#1f1e1c]"
                        >
                            @if ($avatarUrl)
                                <img src="{{ $avatarUrl }}" alt="Foto {{ $user->full_name }}" width="32" height="32" class="h-8 w-8 rounded-[2px] object-cover">
                            @else
                                <span class="font-heading grid h-8 w-8 place-items-center rounded-[2px] bg-[#171717] text-xs font-semibold text-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">
                                    {{ $user->initials() }}
                                </span>
                            @endif
                        </button>

                        <div
                            x-show="profileOpen"
                            x-cloak
                            class="absolute right-0 mt-2 w-60 rounded-[4px] border border-[#857a69] bg-[#f2efe8] p-3 shadow-lg dark:border-[#8b877e] dark:bg-[#1f1e1c]"
                        >
                            <div class="border-b border-[#c6bbaa] pb-2.5 dark:border-[#33312e]">
                                <p class="truncate text-sm font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $user->full_name }}</p>
                                <p class="truncate text-xs text-[#66625b] dark:text-[#b5b0a6]">
                                    {{ $user->positionLabel() }}@if ($ownership) ({{ $ownership }})@endif
                                </p>
                            </div>
                            <div class="mt-2.5 space-y-1.5">
                                <a href="{{ route('settings.index', ['tab' => 'account']) }}" class="flex min-h-[38px] w-full items-center justify-center rounded-[4px] border border-[#857a69] bg-transparent px-3 text-xs font-semibold text-[#171717] hover:bg-[#eae5dc] dark:border-[#8b877e] dark:text-[#f2efe8] dark:hover:bg-[#171717]">
                                    Pengaturan Akun
                                </a>
                                <form action="{{ route('profile.avatar') }}" method="POST" enctype="multipart/form-data">
                                    @csrf
                                    <label for="header-avatar-input" class="flex min-h-[38px] w-full items-center justify-center rounded-[4px] border border-[#857a69] bg-[#eae5dc] px-3 text-xs font-semibold text-[#171717] hover:bg-[#171717] hover:text-[#f2efe8] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8] dark:hover:bg-[#f2efe8] dark:hover:text-[#171717]">
                                        Ganti Foto Profil
                                    </label>
                                    <input id="header-avatar-input" type="file" name="avatar" accept="image/jpeg,image/png,image/webp" class="sr-only" onchange="this.form.submit()">
                                </form>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="min-h-[38px] w-full rounded-[4px] border border-[#a63228] bg-transparent px-3 text-xs font-semibold text-[#a63228] hover:bg-[#a63228] hover:text-[#f2efe8] dark:border-[#f28b82] dark:text-[#f28b82] dark:hover:bg-[#f28b82] dark:hover:text-[#171717]">
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Mobile Global Search Dropdown --}}
            <div x-show="mobileSearchOpen" x-cloak class="border-t border-[#c6bbaa] px-4 py-3 md:hidden dark:border-[#33312e]">
                <form action="{{ $searchAction }}" method="GET">
                    <label for="mobile-global-search" class="sr-only">Pencarian global mobile</label>
                    <input
                        id="mobile-global-search"
                        name="q"
                        type="search"
                        x-model="searchQuery"
                        @input="runSearch()"
                        placeholder="Cari proyek, klien, invoice..."
                        class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#eae5dc]/60 px-3 text-sm text-[#171717] placeholder:text-[#66625b] dark:border-[#8b877e] dark:bg-[#1f1e1c] dark:text-[#f2efe8] dark:placeholder:text-[#b5b0a6]"
                    >
                </form>
                <div x-show="searchOpen && searchQuery.trim() !== ''" class="mt-2 divide-y divide-[#c6bbaa] rounded-[4px] border border-[#857a69] bg-[#f2efe8] dark:divide-[#33312e] dark:border-[#8b877e] dark:bg-[#1f1e1c]">
                    <div x-show="searchLoading" class="px-3 py-3 text-center text-xs text-[#66625b] dark:text-[#b5b0a6]">Mencari...</div>
                    <div x-show="!searchLoading && searchResults.length === 0" class="px-3 py-3 text-center text-xs text-[#66625b] dark:text-[#b5b0a6]">Tidak ada hasil ditemukan.</div>
                    <template x-for="(item, idx) in searchResults" :key="'m-' + idx">
                        <a :href="item.url" class="block px-3 py-2.5">
                            <span class="block truncate text-xs font-semibold text-[#171717] dark:text-[#f2efe8]" x-text="item.label"></span>
                            <span class="block truncate text-[11px] text-[#66625b] dark:text-[#b5b0a6]" x-text="item.meta"></span>
                        </a>
                    </template>
                </div>
            </div>
        </header>

        <main id="main-content" class="mx-auto w-full max-w-[1440px] flex-1 space-y-6 px-5 py-6 sm:px-8 lg:px-10 lg:py-8">
            @if (session('success'))
                <div role="status" class="rounded-[4px] border border-[#2d5e40] bg-[#eae5dc] px-4 py-3 text-sm font-medium text-[#2d5e40] dark:border-[#7cc494] dark:bg-[#1f1e1c] dark:text-[#7cc494]">
                    Berhasil: {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div role="alert" class="rounded-[4px] border border-[#a63228] bg-[#eae5dc] px-4 py-3 text-sm font-medium text-[#a63228] dark:border-[#f28b82] dark:bg-[#1f1e1c] dark:text-[#f28b82]">
                    Gagal: {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="rounded-[4px] border border-[#a63228] bg-[#eae5dc] px-4 py-3 text-sm text-[#a63228] dark:border-[#f28b82] dark:bg-[#1f1e1c] dark:text-[#f28b82]">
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

    {{-- Global Modal: Catat Transaksi --}}
    <x-editorial-modal show="txModalOpen" title="Catat Transaksi" subtitle="Tercatat langsung pada buku besar perusahaan." maxWidth="max-w-md">
        <form action="{{ route('finance.transactions.store') }}" method="POST" class="space-y-4">
            @csrf
            <div>
                <label for="modal-account-id" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Akun Keuangan</label>
                <select id="modal-account-id" name="account_id" required class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                    @foreach ($navAccounts as $acc)
                        <option value="{{ $acc->id }}" @selected(old('account_id') == $acc->id)>{{ $acc->name }} ({{ $acc->account_type }})</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="modal-tx-type" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Tipe</label>
                    <select id="modal-tx-type" name="type" x-model="txType" required class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                        <option value="income">Pemasukan</option>
                        <option value="expense">Pengeluaran</option>
                        <option value="equity">Modal Masuk</option>
                        <option value="transfer">Transfer Antar Akun</option>
                    </select>
                </div>

                <div>
                    <label for="modal-tx-date" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Tanggal</label>
                    <input id="modal-tx-date" name="transaction_date" type="date" value="{{ old('transaction_date', now()->toDateString()) }}" required class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                </div>
            </div>

            <div x-show="txType === 'transfer'" x-cloak>
                <label for="modal-counter-account-id" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Akun Tujuan Transfer</label>
                <select id="modal-counter-account-id" name="counter_account_id" :required="txType === 'transfer'" class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                    <option value="">Pilih akun tujuan</option>
                    @foreach ($navAccounts as $acc)
                        <option value="{{ $acc->id }}" @selected(old('counter_account_id') == $acc->id)>{{ $acc->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="modal-category" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Kategori</label>
                    <input id="modal-category" name="category" type="text" value="{{ old('category', 'Operasional') }}" required placeholder="Biaya Operasional" class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                </div>

                <div>
                    <label for="modal-amount" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Nominal (Rp)</label>
                    <input id="modal-amount" name="amount" type="number" min="1" step="0.01" value="{{ old('amount') }}" required placeholder="500000" class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] tabular-nums dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
                </div>
            </div>

            <div>
                <label for="modal-description" class="mb-1 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Catatan</label>
                <input id="modal-description" name="description" type="text" value="{{ old('description') }}" placeholder="Contoh: Perpanjangan domain klien" class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8]">
            </div>

            <button type="submit" class="min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] hover:bg-[#2a2926] dark:bg-[#f2efe8] dark:text-[#171717] dark:hover:bg-[#eae5dc]">
                Simpan Transaksi
            </button>
        </form>
    </x-editorial-modal>
</div>
</body>
</html>
