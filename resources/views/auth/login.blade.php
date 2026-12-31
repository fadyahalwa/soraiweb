<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | {{ $brandLabel ?? 'SORAIWEB' }} Internal</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preload" href="{{ asset('fonts/general-sans-500.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset('fonts/manrope-normal-400.woff2') }}" as="font" type="font/woff2" crossorigin>
    <script>
        (function () {
            try {
                if (localStorage.getItem('sorai_theme') === 'dark') {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#fff6ca] text-[#336699] dark:bg-[#336699] dark:text-[#fff6ca]">
    <div x-data="{ dark: window.soraiTheme ? window.soraiTheme.isDark() : document.documentElement.classList.contains('dark') }" class="grid min-h-screen lg:grid-cols-12">
        {{-- Left Baltic Blue Editorial Panel --}}
        <section class="hidden flex-col justify-between border-r border-[#4b79a6] bg-[#336699] p-12 text-[#fff6ca] lg:col-span-5 lg:flex" aria-label="Tentang {{ $brandLabel ?? 'SORAIWEB' }}">
            <div class="flex items-center gap-3">
                <x-brand-mark class="h-7 w-13 shrink-0 text-[#fff6ca]" crescent-class="fill-[#f6e3a9]" />
                <span class="font-heading text-sm font-semibold tracking-[0.06em] uppercase">{{ $brandLabel ?? 'SORAIWEB' }}</span>
            </div>

            <div class="max-w-md space-y-6">
                <p class="font-heading text-3xl leading-[1.2] font-medium tracking-[-0.02em] text-[#fff6ca]">
                    Ruang kerja internal untuk mengelola studio dengan <span class="font-editorial text-4xl italic text-[#ffe885]">presisi</span>.
                </p>

                <ul class="space-y-2.5 border-t border-[#4b79a6] pt-6 text-sm text-[#d6e4f2]">
                    <li>Papan Kanban proyek dan inspector tugas tim</li>
                    <li>Pembukuan kas, transaksi, dan transfer antar akun</li>
                    <li>Persetujuan pembagian laba dan modal founder</li>
                    <li>Direktori prospek dan klien CRM</li>
                    <li>Arsip dokumen dan kontrak Wiki Legal</li>
                </ul>
            </div>

            <p class="font-editorial text-base italic text-[#ffe885]">
                Designed with Purpose. Built with Precision.
            </p>
        </section>

        {{-- Right Lemon Chiffon Form Panel --}}
        <div class="flex flex-col items-center justify-center px-5 py-10 sm:px-8 lg:col-span-7">
            <div class="w-full min-w-0 max-w-sm">
                <div class="mb-6 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2.5 lg:hidden">
                        <x-brand-mark class="h-[24px] w-[44px] shrink-0 text-[#336699] dark:text-[#fff6ca]" />
                        <span class="font-heading text-sm font-semibold tracking-[0.06em] uppercase">{{ $brandLabel ?? 'SORAIWEB' }}</span>
                    </div>
                    <span class="hidden text-xs font-medium tracking-[0.06em] text-[#466482] uppercase lg:block dark:text-[#d6e4f2]">Portal Internal</span>

                    <button
                        type="button"
                        @click="dark = window.soraiTheme.toggle()"
                        :aria-pressed="dark.toString()"
                        class="min-h-[40px] rounded-[4px] border border-[#617c96] bg-transparent px-3 text-xs font-semibold text-[#336699] hover:bg-[#f5e9b2] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#2a5682]"
                    >
                        <span x-text="dark ? 'Chiffon' : 'Baltic'">Baltic</span>
                    </button>
                </div>

                <main class="sorai-glass-panel break-words rounded-[12px] border border-[#dfd295] bg-[#f5e9b2] p-5 sm:p-7 dark:border-[#4b79a6] dark:bg-[#2a5682]">
                    <h1 class="font-heading break-words text-xl font-medium tracking-[-0.02em] text-[#336699] sm:text-2xl dark:text-[#fff6ca]">Masuk ke Workspace</h1>
                    <p class="mt-2 text-sm leading-relaxed text-[#466482] dark:text-[#d6e4f2]">
                        Masukkan email dan kata sandi akun internal Anda untuk melanjutkan.
                    </p>

                    @if ($errors->any())
                        <div role="alert" class="mt-5 rounded-[4px] border border-[#a62b2b] bg-[#fff6ca] px-3.5 py-2.5 text-sm text-[#a62b2b] dark:border-[#ffe0e0] dark:bg-[#336699] dark:text-[#ffe0e0]">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form action="{{ route('login.attempt') }}" method="POST" class="mt-6 space-y-4">
                        @csrf
                        <div>
                            <label for="email" class="mb-1.5 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Email</label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                required
                                autocomplete="email"
                                placeholder="{{ $brandEmail ?? 'email@soraiweb.com' }}"
                                class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] placeholder:text-[#466482] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca] dark:placeholder:text-[#d6e4f2]"
                            >
                        </div>

                        <div>
                            <label for="password" class="mb-1.5 block text-xs font-semibold text-[#336699] dark:text-[#fff6ca]">Kata Sandi</label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi"
                                class="min-h-[44px] w-full rounded-[4px] border border-[#617c96] bg-[#fff6ca] px-3 text-sm text-[#336699] placeholder:text-[#466482] dark:border-[#9ec2e6] dark:bg-[#336699] dark:text-[#fff6ca] dark:placeholder:text-[#d6e4f2]"
                            >
                        </div>

                        <button type="submit" class="mt-2 min-h-[44px] w-full rounded-[4px] bg-[#336699] px-4 text-sm font-semibold text-[#fff6ca] hover:bg-[#26507a] dark:bg-[#fff6ca] dark:text-[#336699] dark:hover:bg-[#f5e9b2]">
                            Masuk ke Dashboard
                        </button>
                    </form>
                </main>
            </div>
        </div>
    </div>
</body>
</html>
