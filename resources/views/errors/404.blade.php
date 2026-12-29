<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 | Halaman Tidak Ditemukan</title>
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
<body class="flex min-h-screen items-center justify-center bg-[#f2efe8] px-6 py-12 text-[#171717] dark:bg-[#171717] dark:text-[#f2efe8]">
    <main class="w-full max-w-lg rounded-[4px] border border-[#c6bbaa] bg-[#eae5dc] p-8 dark:border-[#33312e] dark:bg-[#1f1e1c]">
        <p class="text-[11px] font-semibold tracking-[0.06em] text-[#735e46] uppercase dark:text-[#a18c72]">SORAIWEB Internal</p>
        <h1 class="font-heading mt-2 text-5xl font-medium tracking-[-0.03em] tabular-nums">404</h1>
        <p class="font-editorial mt-2 text-2xl italic text-[#171717] dark:text-[#a18c72]">Halaman tidak ditemukan.</p>
        <p class="mt-3 text-sm leading-relaxed text-[#66625b] dark:text-[#b5b0a6]">
            Tautan yang Anda tuju mungkin sudah dipindahkan atau tidak tersedia di ruang kerja internal ini.
        </p>
        <div class="mt-6 flex flex-wrap gap-2.5">
            <a href="{{ url('/') }}" class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#171717] px-5 text-xs font-semibold text-[#f2efe8] hover:bg-[#2a2926] dark:bg-[#f2efe8] dark:text-[#171717]">Kembali ke Dashboard</a>
            <a href="{{ url('/proyek') }}" class="inline-flex min-h-[44px] items-center rounded-[4px] border border-[#857a69] px-5 text-xs font-semibold text-[#171717] hover:bg-[#f2efe8] dark:border-[#8b877e] dark:text-[#f2efe8] dark:hover:bg-[#171717]">Buka Proyek</a>
        </div>
    </main>
</body>
</html>
