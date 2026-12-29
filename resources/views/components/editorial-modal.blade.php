@props([
    'show' => 'false',
    'title' => '',
    'subtitle' => '',
    'maxWidth' => 'max-w-lg',
])

<div
    x-show="{{ $show }}"
    x-cloak
    role="dialog"
    aria-modal="true"
    aria-label="{{ $title }}"
    class="fixed inset-0 z-50 flex items-center justify-center bg-[#171717]/70 p-4"
    @click.self="{{ $show }} = false"
>
    <div class="max-h-[90vh] w-full {{ $maxWidth }} overflow-y-auto rounded-[4px] border border-[#857a69] bg-[#f2efe8] p-6 shadow-xl dark:border-[#8b877e] dark:bg-[#1f1e1c]">
        <div class="mb-5 flex items-start justify-between gap-4 border-b border-[#c6bbaa] pb-4 dark:border-[#33312e]">
            <div>
                <h2 class="font-heading text-base font-semibold text-[#171717] dark:text-[#f2efe8]">{{ $title }}</h2>
                @if ($subtitle !== '')
                    <p class="mt-0.5 text-xs text-[#66625b] dark:text-[#b5b0a6]">{{ $subtitle }}</p>
                @endif
            </div>
            <button
                type="button"
                @click="{{ $show }} = false"
                class="inline-flex min-h-[36px] shrink-0 items-center justify-center rounded-[4px] border border-[#857a69] px-3 text-xs font-semibold text-[#171717] hover:bg-[#eae5dc] dark:border-[#8b877e] dark:text-[#f2efe8] dark:hover:bg-[#171717]"
            >
                Tutup
            </button>
        </div>

        {{ $slot }}
    </div>
</div>
