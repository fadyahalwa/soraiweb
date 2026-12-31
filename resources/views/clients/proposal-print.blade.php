<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proposal {{ $proposal->proposal_number }} | {{ $profile?->brand_name ?: 'SORAIWEB' }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            body { background: #fff !important; color: #336699 !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="min-h-screen bg-[#fff6ca] p-6 text-[#336699] sm:p-10">
    <div class="mx-auto max-w-3xl">
        <div class="no-print mb-5 flex items-center justify-between">
            <a href="{{ route('clients.index', ['tab' => 'pipeline']) }}" class="text-xs font-semibold text-[#204b75] hover:underline">Kembali ke Proposal</a>
            <button type="button" onclick="window.print()" class="min-h-[40px] rounded-[4px] bg-[#336699] px-4 text-xs font-semibold text-[#fff6ca]">Cetak / Simpan PDF</button>
        </div>

        <article class="rounded-[4px] border border-[#dfd295] bg-[#fff6ca] p-8 sm:p-10 print:border-0 print:bg-white">
            <header class="flex flex-wrap items-start justify-between gap-6 border-b border-[#dfd295] pb-6">
                <div>
                    <div class="flex items-center gap-2.5">
                        <x-brand-mark class="h-6 w-11 shrink-0 text-[#336699]" crescent-class="fill-[#d4a73b]" />
                        <span class="font-heading text-lg font-semibold tracking-[0.06em] uppercase">{{ $profile?->brand_name ?: 'SORAIWEB' }}</span>
                    </div>
                    <p class="mt-2 text-xs text-[#466482]">{{ $profile?->tagline ?: 'Designed with Purpose. Built with Precision.' }}</p>
                </div>
                <div class="text-right">
                    <p class="text-[11px] font-semibold tracking-[0.06em] text-[#466482] uppercase">Proposal Penawaran</p>
                    <h1 class="font-heading mt-1 text-2xl font-medium tabular-nums">{{ $proposal->proposal_number }}</h1>
                    <p class="mt-1 text-xs text-[#466482] tabular-nums">Terbit: {{ $proposal->issued_at?->format('d M Y') }}</p>
                    <p class="text-xs text-[#466482] tabular-nums">Berlaku hingga: {{ $proposal->valid_until?->format('d M Y') ?? '-' }}</p>
                </div>
            </header>

            <section class="mt-6">
                <p class="text-[10px] font-semibold tracking-[0.06em] text-[#466482] uppercase">Disiapkan Untuk</p>
                <p class="mt-1 text-base font-semibold text-[#336699]">{{ $proposal->client?->name ?? '-' }}</p>
                <p class="font-heading mt-3 text-lg font-medium">{{ $proposal->title }}</p>
            </section>

            <table class="mt-6 w-full text-left text-xs">
                <thead class="border-y border-[#336699] text-[10px] font-semibold tracking-[0.06em] uppercase">
                    <tr>
                        <th class="py-2.5">Item Pekerjaan</th>
                        <th class="py-2.5 text-right">Qty</th>
                        <th class="py-2.5 text-right">Harga</th>
                        <th class="py-2.5 text-right">Jumlah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#dfd295]">
                    @foreach ($proposal->items as $item)
                        <tr>
                            <td class="py-3 font-medium">{{ $item->description }}</td>
                            <td class="py-3 text-right tabular-nums">{{ rtrim(rtrim((string) $item->quantity, '0'), '.') }}</td>
                            <td class="py-3 text-right tabular-nums">Rp {{ number_format((float) $item->unit_price, 0, ',', '.') }}</td>
                            <td class="py-3 text-right font-semibold tabular-nums">Rp {{ number_format((float) $item->line_total, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="mt-6 flex justify-end">
                <dl class="w-full max-w-xs space-y-2 text-xs">
                    <div class="flex justify-between"><dt class="text-[#466482]">Subtotal</dt><dd class="tabular-nums">Rp {{ number_format((float) $proposal->subtotal, 0, ',', '.') }}</dd></div>
                    @if ((float) $proposal->discount > 0)
                        <div class="flex justify-between"><dt class="text-[#466482]">Diskon</dt><dd class="tabular-nums">- Rp {{ number_format((float) $proposal->discount, 0, ',', '.') }}</dd></div>
                    @endif
                    @if ((float) $proposal->tax_amount > 0)
                        <div class="flex justify-between"><dt class="text-[#466482]">PPN (11%)</dt><dd class="tabular-nums">Rp {{ number_format((float) $proposal->tax_amount, 0, ',', '.') }}</dd></div>
                    @endif
                    <div class="flex justify-between border-t border-[#336699] pt-2 text-sm font-semibold">
                        <dt>Total Estimasi</dt>
                        <dd class="tabular-nums">Rp {{ number_format((float) $proposal->total, 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </div>
        </article>
    </div>
</body>
</html>
