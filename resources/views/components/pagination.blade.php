@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-wrap items-center justify-between gap-3 text-xs">
        <p class="text-[#466482] tabular-nums dark:text-[#d6e4f2]">
            Menampilkan <strong class="text-[#336699] dark:text-[#fff6ca]">{{ $paginator->firstItem() }}</strong> sampai <strong class="text-[#336699] dark:text-[#fff6ca]">{{ $paginator->lastItem() }}</strong> dari <strong class="text-[#336699] dark:text-[#fff6ca]">{{ $paginator->total() }}</strong> data
        </p>

        <div class="inline-flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#dfd295] px-2.5 text-[#466482] opacity-60 dark:border-[#4b79a6] dark:text-[#d6e4f2]">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#617c96] px-2.5 font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#fff6ca] dark:hover:text-[#336699]">Sebelumnya</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-[#466482] dark:text-[#d6e4f2]">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page" class="inline-flex min-h-[34px] min-w-[34px] items-center justify-center rounded-[4px] border border-[#336699] bg-[#336699] px-2 font-semibold text-[#fff6ca] tabular-nums dark:border-[#fff6ca] dark:bg-[#fff6ca] dark:text-[#336699]">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="inline-flex min-h-[34px] min-w-[34px] items-center justify-center rounded-[4px] border border-[#617c96] px-2 font-medium text-[#336699] tabular-nums hover:bg-[#f5e9b2] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#2a5682]">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#617c96] px-2.5 font-semibold text-[#336699] hover:bg-[#336699] hover:text-[#fff6ca] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#fff6ca] dark:hover:text-[#336699]">Berikutnya</a>
            @else
                <span class="inline-flex min-h-[34px] items-center rounded-[4px] border border-[#dfd295] px-2.5 text-[#466482] opacity-60 dark:border-[#4b79a6] dark:text-[#d6e4f2]">Berikutnya</span>
            @endif
        </div>
    </nav>
@endif
