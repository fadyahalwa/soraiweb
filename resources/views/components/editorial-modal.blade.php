@props([
    'show' => 'false',
    'title' => '',
    'subtitle' => '',
    'maxWidth' => 'max-w-lg',
])

<div
    x-show="{{ $show }}"
    x-cloak
    x-transition:enter="sorai-fade-enter"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="sorai-fade-leave"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    role="dialog"
    aria-modal="true"
    aria-label="{{ $title }}"
    class="sorai-glass-backdrop fixed inset-0 z-50 flex items-center justify-center bg-[#336699]/70 p-4"
    @click.self="{{ $show }} = false"
>
    <div
        x-show="{{ $show }}"
        x-transition:enter="sorai-modal-enter"
        x-transition:enter-start="opacity-0 scale-[0.97] translate-y-1.5"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="sorai-modal-leave"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-[0.97] translate-y-1.5"
        class="sorai-glass-panel max-h-[90vh] w-full {{ $maxWidth }} overflow-y-auto rounded-[12px] border border-[#617c96] bg-[#fff6ca] p-6 shadow-xl dark:border-[#9ec2e6] dark:bg-[#2a5682]"
    >
        <div class="mb-5 flex items-start justify-between gap-4 border-b border-[#dfd295] pb-4 dark:border-[#4b79a6]">
            <div>
                <h2 class="font-heading text-base font-semibold text-[#336699] dark:text-[#fff6ca]">{{ $title }}</h2>
                @if ($subtitle !== '')
                    <p class="mt-0.5 text-xs text-[#466482] dark:text-[#d6e4f2]">{{ $subtitle }}</p>
                @endif
            </div>
            <button
                type="button"
                @click="{{ $show }} = false"
                class="inline-flex min-h-[36px] shrink-0 items-center justify-center rounded-[4px] border border-[#617c96] px-3 text-xs font-semibold text-[#336699] hover:bg-[#f5e9b2] dark:border-[#9ec2e6] dark:text-[#fff6ca] dark:hover:bg-[#336699]"
            >
                Tutup
            </button>
        </div>

        {{ $slot }}
    </div>
</div>
