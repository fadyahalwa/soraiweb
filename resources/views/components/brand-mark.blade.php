@props(['crescentClass' => 'fill-[#d4a73b] dark:fill-[#f6e3a9]'])

<svg {{ $attributes->merge(['class' => 'h-6 w-12 shrink-0']) }} viewBox="0 0 64 32" fill="none" aria-hidden="true" focusable="false">
    <path d="M10.6 26.8A21.4 23.2 0 0 1 53.4 26.8A21.4 19.6 0 0 0 10.6 26.8Z" fill="currentColor"/>
    <path d="M2 27.6Q32 25.8 62 27.6Q32 29.4 2 27.6Z" fill="currentColor"/>
    <path d="M30.63 16.99A5 5 0 1 0 36.54 22.65A4.1 4.1 0 0 1 30.63 16.99Z" class="{{ $crescentClass }}"/>
</svg>
