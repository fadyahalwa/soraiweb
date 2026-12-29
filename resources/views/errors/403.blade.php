<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>403 | Akses Dibatasi</title>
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
        <p class="text-[11px] font-semibold tracking-[0.06em] text-[#a63228] uppercase dark:text-[#f28b82]">Akses Dibatasi</p>
        <h1 class="font-heading mt-2 text-5xl font-medium tracking-[-0.03em] tabular-nums">403</h1>
        <p class="font-editorial mt-2 text-2xl italic text-[#171717] dark:text-[#a18c72]">Anda tidak memiliki izin.</p>
        <p class="mt-3 text-sm leading-relaxed text-[#66625b] dark:text-[#b5b0a6]">
            {{ $exception->getMessage() ?: 'Halaman atau tindakan ini hanya tersedia bagi peran yang berwenang.' }}
        </p>
        <div class="mt-6 flex flex-wrap gap-2.5">
            <a href="{{ url('/') }}" class="inline-flex min-h-[44px] items-center rounded-[4px] bg-[#171717] px-5 text-xs font-semibold text-[#f2efe8] hover:bg-[#2a2926] dark:bg-[#f2efe8] dark:text-[#171717]">Kembali ke Dashboard</a>
        </div>
    </main>
</body>
</html>
