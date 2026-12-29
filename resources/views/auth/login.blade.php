<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk | Soraistudio Internal</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://api.fontshare.com" crossorigin>
    <link rel="stylesheet" href="https://api.fontshare.com/v2/css?f[]=general-sans@500,600&display=swap" media="print" onload="this.media='all'">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Manrope:wght@400;500;600;700&display=swap" media="print" onload="this.media='all'">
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
<body class="min-h-screen bg-[#f2efe8] text-[#171717] dark:bg-[#171717] dark:text-[#f2efe8]">
    <div x-data="{ dark: window.soraiTheme ? window.soraiTheme.isDark() : document.documentElement.classList.contains('dark') }" class="grid min-h-screen lg:grid-cols-12">
        {{-- Left Obsidian Editorial Panel --}}
        <section class="hidden flex-col justify-between border-r border-[#33312e] bg-[#171717] p-12 text-[#f2efe8] lg:col-span-5 lg:flex" aria-label="Tentang Soraistudio">
            <div class="flex items-center gap-3">
                <span class="font-heading grid h-9 w-9 place-items-center rounded-[2px] border border-[#f2efe8] text-xs font-semibold">SW</span>
                <span class="font-heading text-sm font-semibold tracking-[0.06em] uppercase">SORAIWEB</span>
            </div>

            <div class="max-w-md space-y-6">
                <p class="font-heading text-3xl leading-[1.2] font-medium tracking-[-0.02em] text-[#f2efe8]">
                    Ruang kerja internal untuk mengelola studio dengan <span class="font-editorial text-4xl italic text-[#a18c72]">presisi</span>.
                </p>

                <ul class="space-y-2.5 border-t border-[#33312e] pt-6 text-sm text-[#b5b0a6]">
                    <li>Papan Kanban proyek dan inspector tugas tim</li>
                    <li>Pembukuan kas, transaksi, dan transfer antar akun</li>
                    <li>Persetujuan pembagian laba dan modal founder</li>
                    <li>Direktori prospek dan klien CRM</li>
                    <li>Arsip dokumen dan kontrak Wiki Legal</li>
                </ul>
            </div>

            <p class="font-editorial text-base italic text-[#a18c72]">
                Designed with Purpose. Built with Precision.
            </p>
        </section>

        {{-- Right Warm Ivory Form Panel --}}
        <div class="flex flex-col items-center justify-center px-5 py-10 sm:px-8 lg:col-span-7">
            <div class="w-full max-w-sm">
                <div class="mb-6 flex items-center justify-between">
                    <div class="flex items-center gap-2.5 lg:hidden">
                        <span class="font-heading grid h-8 w-8 place-items-center rounded-[2px] border border-[#171717] text-[11px] font-semibold dark:border-[#f2efe8]">SW</span>
                        <span class="font-heading text-sm font-semibold tracking-[0.06em] uppercase">SORAIWEB</span>
                    </div>
                    <span class="hidden text-xs font-medium tracking-[0.06em] text-[#66625b] uppercase lg:block dark:text-[#b5b0a6]">Portal Internal</span>

                    <button
                        type="button"
                        @click="dark = window.soraiTheme.toggle()"
                        :aria-pressed="dark.toString()"
                        class="min-h-[40px] rounded-[4px] border border-[#857a69] bg-transparent px-3 text-xs font-semibold text-[#171717] hover:bg-[#eae5dc] dark:border-[#8b877e] dark:text-[#f2efe8] dark:hover:bg-[#1f1e1c]"
                    >
                        <span x-text="dark ? 'Ivory' : 'Obsidian'">Obsidian</span>
                    </button>
                </div>

                <main class="rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] p-7 dark:border-[#33312e] dark:bg-[#1f1e1c]">
                    <h1 class="font-heading text-2xl font-medium tracking-[-0.02em] text-[#171717] dark:text-[#f2efe8]">Masuk ke Workspace</h1>
                    <p class="mt-2 text-sm leading-relaxed text-[#66625b] dark:text-[#b5b0a6]">
                        Masukkan email dan kata sandi akun internal Anda untuk melanjutkan.
                    </p>

                    @if ($errors->any())
                        <div role="alert" class="mt-5 rounded-[4px] border border-[#a63228] bg-[#f2efe8] px-3.5 py-2.5 text-sm text-[#a63228] dark:border-[#f28b82] dark:bg-[#171717] dark:text-[#f28b82]">
                            {{ $errors->first() }}
                        </div>
                    @endif

                    <form action="{{ route('login.attempt') }}" method="POST" class="mt-6 space-y-4">
                        @csrf
                        <div>
                            <label for="email" class="mb-1.5 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Email</label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ old('email') }}"
                                required
                                autocomplete="email"
                                placeholder="email@soraistudio.com"
                                class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] placeholder:text-[#66625b] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8] dark:placeholder:text-[#b5b0a6]"
                            >
                        </div>

                        <div>
                            <label for="password" class="mb-1.5 block text-xs font-semibold text-[#171717] dark:text-[#f2efe8]">Kata Sandi</label>
                            <input
                                id="password"
                                name="password"
                                type="password"
                                required
                                autocomplete="current-password"
                                placeholder="Masukkan kata sandi"
                                class="min-h-[44px] w-full rounded-[4px] border border-[#857a69] bg-[#f2efe8] px-3 text-sm text-[#171717] placeholder:text-[#66625b] dark:border-[#8b877e] dark:bg-[#171717] dark:text-[#f2efe8] dark:placeholder:text-[#b5b0a6]"
                            >
                        </div>

                        <button type="submit" class="mt-2 min-h-[44px] w-full rounded-[4px] bg-[#171717] px-4 text-sm font-semibold text-[#f2efe8] hover:bg-[#2a2926] dark:bg-[#f2efe8] dark:text-[#171717] dark:hover:bg-[#eae5dc]">
                            Masuk ke Dashboard
                        </button>
                    </form>
                </main>
            </div>
        </div>
    </div>
</body>
</html>
