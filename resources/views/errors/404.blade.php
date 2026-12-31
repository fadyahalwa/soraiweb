<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 | Halaman Tidak Ditemukan</title>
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
<body class="flex min-h-screen items-center justify-center bg-[#fff6ca] px-6 py-12 text-[#336699] dark:bg-[#336699] dark:text-[#fff6ca]">
    <main class="sorai-glass-panel w-full max-w-lg rounded-[12px] border border-[#dfd295] bg-[#f5e9b2] p-8 dark:border-[#4b79a6] dark:bg-[#2a5682]">
        <div class="flex items-center gap-2">
            <x-brand-mark class="h-5 w-5 shrink-0 text-[#336699] dark:text-[#fff6ca]" />
            <p class="text-[11px] font-semibold tracking-[0.06em] text-[#204b75] uppercase dark:text-[#ffe885]">SORAIWEB Internal</p>
        </div>
        <h1 class="font-heading mt-2 text-5xl font-medium tracking-[-0.03em] tabular-nums">404</h1>
        <p class="font-editorial mt-2 text-2xl italic text-[#336699] dark:text-[#ffe885]">Halaman tidak ditemukan.</p>
        <p class="mt-3 text-sm leading-relaxed text-[#466482] dark:text-[#d6e4f2]">
            Tautan yang Anda tuju mungkin sudah dipindahkan atau tidak tersedia di ruang kerja internal ini.
        </p>
        <div class="mt-6 flex flex-wrap gap-2.5">
            <a href="{{ url('/') }}" class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#336699] px-5 text-xs font-semibold text-[#fff6ca] hover:bg-[#26507a] dark:bg-[#fff6ca] dark:text-[#336699]">Kembali ke Dashboard</a>
            <a href="{{ url('/proyek') }}" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#617c96] px-5 text-xs font-semibold text-[#336699] hover:bg-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#336699]">Buka Proyek</a>
        </div>
    </main>
</body>
</html>
