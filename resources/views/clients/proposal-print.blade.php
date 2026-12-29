<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Proposal {{ $proposal->proposal_number }} | {{ $profile?->brand_name ?: 'SORAIWEB' }}</title>
    @vite(['resources/css/app.css'])
    <style>
        @media print {
            body { background: #fff !important; color: #171717 !important; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body class="min-h-screen bg-[#f2efe8] p-6 text-[#171717] sm:p-10">
    <div class="mx-auto max-w-3xl">
        <div class="no-print mb-5 flex items-center justify-between">
            <a href="{{ route('clients.index', ['tab' => 'proposals']) }}" class="text-xs font-semibold text-[#735e46] hover:underline">Kembali ke Proposal</a>
            <button type="button" onclick="window.print()" class="min-h-[40px] rounded-[4px] bg-[#171717] px-4 text-xs font-semibold text-[#f2efe8]">Cetak / Simpan PDF</button>
        </div>

        <article class="rounded-[4px] border border-[#c6bbaa] bg-white p-8 sm:p-10">
            <header class="flex flex-wrap items-start justify-between gap-6 border-b border-[#c6bbaa] pb-6">
                <div>
                    <div class="flex items-center gap-2.5">
                        <span class="font-heading grid h-8 w-8 place-items-center rounded-[2px] bg-[#171717] text-xs font-semibold text-[#f2efe8]">SW</span>
                        <span class="font-heading text-lg font-semibold tracking-[0.06em] uppercase">{{ $profile?->brand_name ?: 'SORAIWEB' }}</span>
                    </div>
                    <p class="mt-2 text-xs text-[#66625b]">{{ $profile?->tagline ?: 'Designed with Purpose. Built with Precision.' }}</p>
                </div>
                <div class="text-right">
                    <p class="text-[11px] font-semibold tracking-[0.06em] text-[#66625b] uppercase">Proposal Penawaran</p>
                    <h1 class="font-heading mt-1 text-2xl font-medium tabular-nums">{{ $proposal->proposal_number }}</h1>
                    <p class="mt-1 text-xs text-[#66625b] tabular-nums">Terbit: {{ $proposal->issued_at?->format('d M Y') }}</p>
                    <p class="text-xs text-[#66625b] tabular-nums">Berlaku hingga: {{ $proposal->valid_until?->format('d M Y') ?? '-' }}</p>
                </div>
            </header>

            <section class="mt-6">
                <p class="text-[10px] font-semibold tracking-[0.06em] text-[#66625b] uppercase">Disiapkan Untuk</p>
                <p class="mt-1 text-base font-semibold text-[#171717]">{{ $proposal->client?->name ?? '-' }}</p>
                <p class="font-heading mt-3 text-lg font-medium">{{ $proposal->title }}</p>
            </section>

            <table class="mt-6 w-full text-left text-xs">
                <thead class="border-y border-[#171717] text-[10px] font-semibold tracking-[0.06em] uppercase">
                    <tr>
                        <th class="py-2.5">Item Pekerjaan</th>
                        <th class="py-2.5 text-right">Qty</th>
                        <th class="py-2.5 text-right">Harga</th>
                        <th class="py-2.5 text-right">Jumlah</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#c6bbaa]">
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
                    <div class="flex justify-between"><dt class="text-[#66625b]">Subtotal</dt><dd class="tabular-nums">Rp {{ number_format((float) $proposal->subtotal, 0, ',', '.') }}</dd></div>
                    @if ((float) $proposal->discount > 0)
                        <div class="flex justify-between"><dt class="text-[#66625b]">Diskon</dt><dd class="tabular-nums">- Rp {{ number_format((float) $proposal->discount, 0, ',', '.') }}</dd></div>
                    @endif
                    @if ((float) $proposal->tax_amount > 0)
                        <div class="flex justify-between"><dt class="text-[#66625b]">PPN (11%)</dt><dd class="tabular-nums">Rp {{ number_format((float) $proposal->tax_amount, 0, ',', '.') }}</dd></div>
                    @endif
                    <div class="flex justify-between border-t border-[#171717] pt-2 text-sm font-semibold">
                        <dt>Total Estimasi</dt>
                        <dd class="tabular-nums">Rp {{ number_format((float) $proposal->total, 0, ',', '.') }}</dd>
                    </div>
                </dl>
            </div>
        </article>
    </div>
</body>
</html>
