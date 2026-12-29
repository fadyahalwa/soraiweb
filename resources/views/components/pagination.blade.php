@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-wrap items-center justify-between gap-3 text-xs">
        <p class="text-[#66625b] tabular-nums dark:text-[#b5b0a6]">
            Menampilkan <strong class="text-[#171717] dark:text-[#f2efe8]">{{ $paginator->firstItem() }}</strong> sampai <strong class="text-[#171717] dark:text-[#f2efe8]">{{ $paginator->lastItem() }}</strong> dari <strong class="text-[#171717] dark:text-[#f2efe8]">{{ $paginator->total() }}</strong> data
        </p>

        <div class="inline-flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#c6bbaa] px-2.5 text-[#66625b] opacity-60 dark:border-[#33312e] dark:text-[#b5b0a6]">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#857a69] px-2.5 font-semibold text-[#171717] hover:bg-[#171717] hover:text-[#f2efe8] dark:border-[#8b877e] dark:text-[#f2efe8] dark:hover:bg-[#f2efe8] dark:hover:text-[#171717]">Sebelumnya</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-[#66625b] dark:text-[#b5b0a6]">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="inline-flex min-h-[34px] min-w-[34px] items-center justify-center rounded-[4px] border border-[#171717] bg-[#171717] px-2 font-semibold text-[#f2efe8] tabular-nums dark:border-[#f2efe8] dark:bg-[#f2efe8] dark:text-[#171717]">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="inline-flex min-h-[34px] min-w-[34px] items-center justify-center rounded-[4px] border border-[#857a69] px-2 font-medium text-[#171717] tabular-nums hover:bg-[#eae5dc] dark:border-[#8b877e] dark:text-[#f2efe8] dark:hover:bg-[#1f1e1c]">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#857a69] px-2.5 font-semibold text-[#171717] hover:bg-[#171717] hover:text-[#f2efe8] dark:border-[#8b877e] dark:text-[#f2efe8] dark:hover:bg-[#f2efe8] dark:hover:text-[#171717]">Berikutnya</a>
            @else
                <span class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#c6bbaa] px-2.5 text-[#66625b] opacity-60 dark:border-[#33312e] dark:text-[#b5b0a6]">Berikutnya</span>
            @endif
        </div>
    </nav>
@endif
